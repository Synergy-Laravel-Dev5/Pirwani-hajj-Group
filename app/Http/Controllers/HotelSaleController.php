<?php

namespace App\Http\Controllers;

use App\Models\HotelSale;
use App\Models\HotelSaleItem;
use App\Models\Hotel;
use App\Models\Company;
use App\Models\Supplier;
use App\Models\Client;
use App\Models\HotelClient;
use App\Models\HotelSalePayment;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Barryvdh\DomPDF\Facade\Pdf;

class HotelSaleController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('hotel_sale_view');
        $query = HotelSale::with(['supplier', 'company', 'client', 'hotelClient', 'items.hotel'])->latest();

        if ($request->filled('sale_for')) {
            $query->where('sale_for', $request->sale_for);
        }

        if ($request->filled('supplier_id')) {
            $supId = $request->supplier_id;
            $query->where(function ($q) use ($supId) {
                $q->where('supplier_id', $supId)
                  ->orWhere('company_id', $supId);
            });
        } elseif ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->filled('hotel_client_id')) {
            $query->where('hotel_client_id', $request->hotel_client_id);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('reservation_title', 'like', "%{$s}%")
                  ->orWhereHas('hotelClient', function ($hc) use ($s) {
                      $hc->where('name', 'like', "%{$s}%")
                         ->orWhere('company_name', 'like', "%{$s}%")
                         ->orWhere('contact', 'like', "%{$s}%");
                  })
                  ->orWhereHas('client', function ($c) use ($s) {
                      $c->where('name', 'like', "%{$s}%");
                  });
            });
        }

        $sales = $query->get();
        $companies = Company::orderBy('company_name')->get();
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        $clients = Client::orderBy('name')->get();
        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();

        // High level KPI metrics
        $totalSalesCount = HotelSale::count();
        $totalSalesAmount = HotelSale::sum('total_amount');
        $totalTillReceived = HotelSale::sum('till_received');
        $totalBalanceRemaining = HotelSale::sum('balance_remaining');

        return view('hotel_sales.index', compact(
            'sales',
            'companies',
            'suppliers',
            'clients',
            'hotelClients',
            'totalSalesCount',
            'totalSalesAmount',
            'totalTillReceived',
            'totalBalanceRemaining'
        ));
    }

    public function create()
    {
        $this->authorize('hotel_sale_create');
        $hotels = Hotel::where('status', 'active')->orWhereNull('status')->orderBy('name')->get();
        $companies = Company::orderBy('company_name')->get();
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        $clients = Client::orderBy('name')->get();
        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();
        $roomTypes = RoomType::where('status', 'active')->orderBy('capacity')->get();

        $nextInvoiceNumber = HotelSale::generateInvoiceNumber();

        // Standard Hajj & Umrah Terms & Conditions from actual contract
        $defaultTerms = "v  Rates are quoted in Saudi Riyal per Bed / Room\n" .
                        "v  Rates are Net & Non Commissionable\n" .
                        "v  Confirmed reservations are non-refundable\n" .
                        "v  15 % VAT & 15 % Muncipalty tax include of above rates\n" .
                        "v  Any other tax if apply will be added your side.";

        $defaultCancellation = "v  100 % charge Applicable once confirmed No Changes / Amendment Permitted.";

        $defaultPayment = "1.  20 % ADVANCE BEFORE DUE DATE\n" .
                         "    BALANCE PAYMENT FROM E.HAJJ";

        return view('hotel_sales.create', compact(
            'hotels',
            'companies',
            'suppliers',
            'clients',
            'hotelClients',
            'roomTypes',
            'nextInvoiceNumber',
            'defaultTerms',
            'defaultCancellation',
            'defaultPayment'
        ));
    }

    public function store(Request $request)
    {
        $this->authorize('hotel_sale_create');

        // Sanitize items: ensure quantity defaults to 1 if empty or invalid
        if ($request->has('items') && is_array($request->items)) {
            $cleaned = $request->items;
            foreach ($cleaned as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '' || $item['quantity'] === null) {
                    $cleaned[$k]['quantity'] = 1;
                } else {
                    $cleaned[$k]['quantity'] = max(1, intval($item['quantity']));
                }
            }
            $request->merge(['items' => $cleaned]);
        }

        $request->validate([
            'sale_for'           => 'required|in:hotel_client,company,supplier,client',
            'customer_name'      => 'required|string|max:255',
            'invoice_date'       => 'required|date',
            'items'              => 'required|array|min:1',
            'items.*.hotel_name' => 'required|string',
            'items.*.quantity'   => 'nullable|numeric|min:1',
        ], [
            'items.*.quantity.min'        => 'Quantity must be at least 1.',
            'items.*.hotel_name.required' => 'Please provide hotel name.',
        ]);

        DB::beginTransaction();
        try {
            $invoiceNumber = $request->invoice_number ?: HotelSale::generateInvoiceNumber();

            $totalAmount = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                if (empty($item['hotel_name'])) {
                    continue;
                }

                $checkIn = !empty($item['check_in']) ? date('Y-m-d', strtotime($item['check_in'])) : null;
                $checkOut = !empty($item['check_out']) ? date('Y-m-d', strtotime($item['check_out'])) : null;

                // Calculate nights from check-in & check-out dates
                $nights = intval($item['no_of_nights'] ?? 0);
                if ($checkIn && $checkOut) {
                    $diffDays = (int)round((strtotime($checkOut) - strtotime($checkIn)) / 86400);
                    if ($diffDays > 0) {
                        $nights = $diffDays;
                    }
                }
                $nights = max(1, $nights);

                // Auto populate Hijri dates if not explicitly provided
                $hijriIn = !empty($item['hijri_check_in']) ? trim($item['hijri_check_in']) : null;
                if (empty($hijriIn) && $checkIn) {
                    $hijriIn = HotelSale::gregorianToHijri($checkIn);
                }

                $hijriOut = !empty($item['hijri_check_out']) ? trim($item['hijri_check_out']) : null;
                if (empty($hijriOut) && $checkOut) {
                    $hijriOut = HotelSale::gregorianToHijri($checkOut);
                }

                $allotmentBasis = strtolower(trim($item['allotment_basis'] ?? 'room'));
                if (!in_array($allotmentBasis, ['room', 'bed', 'per_night'])) {
                    $allotmentBasis = 'room';
                }

                $qty = max(1, intval($item['quantity'] ?? 1));
                $rate = floatval($item['rate_per_unit'] ?? 0);

                if ($allotmentBasis === 'per_night') {
                    $calculatedAmount = $qty * $nights * $rate;
                } else {
                    // 'room' or 'bed' basis: Total stay/contract rate, does not multiply by nights
                    $calculatedAmount = $qty * $rate;
                }

                $amount = floatval($item['amount'] ?? $calculatedAmount);
                if ($amount <= 0 && $rate > 0) {
                    $amount = $calculatedAmount;
                }

                $totalAmount += $amount;

                // Handle room_type (array if multi-select, or string)
                $rawRoomType = $item['room_type'] ?? 'DOUBLE';
                if (is_array($rawRoomType)) {
                    $roomTypeStr = implode(', ', array_filter(array_map('trim', $rawRoomType)));
                } else {
                    $roomTypeStr = trim($rawRoomType);
                }
                if (empty($roomTypeStr)) {
                    $roomTypeStr = ($allotmentBasis === 'bed') ? 'BED' : 'DOUBLE';
                }

                $itemsData[] = [
                    'hotel_id'        => !empty($item['hotel_id']) ? $item['hotel_id'] : null,
                    'hotel_name'      => trim($item['hotel_name']),
                    'allotment_basis' => $allotmentBasis,
                    'room_type'       => strtoupper(trim($roomTypeStr)),
                    'quantity'        => $qty,
                    'male_beds'       => intval($item['male_beds'] ?? 0),
                    'female_beds'     => intval($item['female_beds'] ?? 0),
                    'meal_plan'       => strtoupper(trim($item['meal_plan'] ?? 'HALF BOARD')),
                    'check_in'        => $checkIn,
                    'check_out'       => $checkOut,
                    'hijri_check_in'  => $hijriIn,
                    'hijri_check_out' => $hijriOut,
                    'no_of_nights'    => $nights,
                    'rate_per_unit'   => $rate,
                    'amount'          => $amount,
                ];
            }

            if (empty($itemsData)) {
                return back()->withInput()->withErrors(['error' => 'Please add at least one valid hotel reservation item.']);
            }

            $tillReceived = floatval($request->till_received ?? 0);
            $balanceRemaining = max(0, $totalAmount - $tillReceived);

            $supplierId = null;
            $companyId = null;
            if (in_array($request->sale_for, ['company', 'supplier'])) {
                $supplierId = $request->supplier_id ?: $request->company_id;
                $companyId = $request->company_id ?: null;
            }

            $sale = HotelSale::create([
                'invoice_number'      => $invoiceNumber,
                'reservation_title'   => $request->reservation_title ?: 'HAJJ RESERVATION 1448/2027',
                'sale_for'            => $request->sale_for,
                'supplier_id'         => $supplierId,
                'company_id'          => $companyId,
                'hotel_client_id'     => $request->sale_for === 'hotel_client' ? $request->hotel_client_id : null,
                'client_id'           => $request->sale_for === 'client' ? $request->client_id : null,
                'customer_name'       => $request->customer_name,
                'attn'                => $request->attn ?: null,
                'contact'             => $request->contact ?: null,
                'invoice_date'        => date('Y-m-d', strtotime($request->invoice_date)),
                'currency'            => $request->currency ?: 'SAR',
                'total_amount'        => $totalAmount,
                'till_received'       => $tillReceived,
                'balance_remaining'   => $balanceRemaining,
                'terms_conditions'    => $request->terms_conditions ?: null,
                'cancellation_policy' => $request->cancellation_policy ?: null,
                'payment_procedure'   => $request->payment_procedure ?: null,
                'ceo_name'            => $request->ceo_name ?: 'MUHAMMAD YOUSUF PIRWANI',
                'ceo_title'           => $request->ceo_title ?: 'C.E.O,',
                'status'              => $request->status ?: 'confirmed',
                'notes'               => $request->notes ?: null,
                'created_by'          => auth()->id(),
            ]);

            foreach ($itemsData as $itemData) {
                $sale->items()->create($itemData);
            }

            DB::commit();

            return redirect()
                ->route('hotel-sales.show', $sale->id)
                ->with('success', "Hotel Reservation Invoice {$sale->invoice_number} generated successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'Failed to create hotel sale invoice: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $this->authorize('hotel_sale_show');
        $sale = HotelSale::with(['items.hotel', 'company', 'client', 'hotelClient', 'supplier'])->findOrFail($id);
        return view('hotel_sales.show', compact('sale'));
    }

    public function downloadPdf($id)
    {
        $this->authorize('hotel_sale_show');
        $sale = HotelSale::with(['items.hotel', 'company', 'client', 'hotelClient', 'supplier'])->findOrFail($id);

        $logoPath = public_path('assets/images/PIRWANI PNG FILE.png');
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('hotel_sales.pdf', compact('sale', 'logoBase64'));
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('defaultFont', 'DejaVu Sans');

        $safeInvoice = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sale->invoice_number ?: 'Invoice_' . $sale->id);
        $fileName = 'Hotel_Reservation_' . $safeInvoice . '.pdf';

        if (request()->has('stream')) {
            return $pdf->stream($fileName);
        }
        return $pdf->download($fileName);
    }

    public function edit($id)
    {
        $this->authorize('hotel_sale_edit');
        $sale = HotelSale::with(['items', 'supplier', 'company', 'client', 'hotelClient'])->findOrFail($id);
        $hotels = Hotel::where('status', 'active')->orWhereNull('status')->orderBy('name')->get();
        $companies = Company::orderBy('company_name')->get();
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        $clients = Client::orderBy('name')->get();
        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();
        $roomTypes = RoomType::where('status', 'active')->orderBy('capacity')->get();

        return view('hotel_sales.edit', compact('sale', 'hotels', 'companies', 'suppliers', 'clients', 'hotelClients', 'roomTypes'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('hotel_sale_edit');
        $sale = HotelSale::findOrFail($id);

        // Sanitize items: ensure quantity defaults to 1 if empty or invalid
        if ($request->has('items') && is_array($request->items)) {
            $cleaned = $request->items;
            foreach ($cleaned as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '' || $item['quantity'] === null) {
                    $cleaned[$k]['quantity'] = 1;
                } else {
                    $cleaned[$k]['quantity'] = max(1, intval($item['quantity']));
                }
            }
            $request->merge(['items' => $cleaned]);
        }

        $request->validate([
            'sale_for'           => 'required|in:hotel_client,company,supplier,client',
            'customer_name'      => 'required|string|max:255',
            'invoice_date'       => 'required|date',
            'items'              => 'required|array|min:1',
            'items.*.hotel_name' => 'required|string',
            'items.*.quantity'   => 'nullable|numeric|min:1',
        ], [
            'items.*.quantity.min'        => 'Quantity must be at least 1.',
            'items.*.hotel_name.required' => 'Please provide hotel name.',
        ]);

        DB::beginTransaction();
        try {
            $totalAmount = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                if (empty($item['hotel_name'])) {
                    continue;
                }

                $checkIn = !empty($item['check_in']) ? date('Y-m-d', strtotime($item['check_in'])) : null;
                $checkOut = !empty($item['check_out']) ? date('Y-m-d', strtotime($item['check_out'])) : null;

                // Calculate nights from check-in & check-out dates
                $nights = intval($item['no_of_nights'] ?? 0);
                if ($checkIn && $checkOut) {
                    $diffDays = (int)round((strtotime($checkOut) - strtotime($checkIn)) / 86400);
                    if ($diffDays > 0) {
                        $nights = $diffDays;
                    }
                }
                $nights = max(1, $nights);

                // Auto populate Hijri dates if not explicitly provided
                $hijriIn = !empty($item['hijri_check_in']) ? trim($item['hijri_check_in']) : null;
                if (empty($hijriIn) && $checkIn) {
                    $hijriIn = HotelSale::gregorianToHijri($checkIn);
                }

                $hijriOut = !empty($item['hijri_check_out']) ? trim($item['hijri_check_out']) : null;
                if (empty($hijriOut) && $checkOut) {
                    $hijriOut = HotelSale::gregorianToHijri($checkOut);
                }

                $allotmentBasis = strtolower(trim($item['allotment_basis'] ?? 'room'));
                if (!in_array($allotmentBasis, ['room', 'bed', 'per_night'])) {
                    $allotmentBasis = 'room';
                }

                $qty = max(1, intval($item['quantity'] ?? 1));
                $rate = floatval($item['rate_per_unit'] ?? 0);

                if ($allotmentBasis === 'per_night') {
                    $calculatedAmount = $qty * $nights * $rate;
                } else {
                    // 'room' or 'bed' basis: Total stay/contract rate, does not multiply by nights
                    $calculatedAmount = $qty * $rate;
                }

                $amount = floatval($item['amount'] ?? $calculatedAmount);
                if ($amount <= 0 && $rate > 0) {
                    $amount = $calculatedAmount;
                }

                $totalAmount += $amount;

                // Handle room_type (array if multi-select, or string)
                $rawRoomType = $item['room_type'] ?? 'DOUBLE';
                if (is_array($rawRoomType)) {
                    $roomTypeStr = implode(', ', array_filter(array_map('trim', $rawRoomType)));
                } else {
                    $roomTypeStr = trim($rawRoomType);
                }
                if (empty($roomTypeStr)) {
                    $roomTypeStr = ($allotmentBasis === 'bed') ? 'BED' : 'DOUBLE';
                }

                $itemsData[] = [
                    'hotel_id'        => !empty($item['hotel_id']) ? $item['hotel_id'] : null,
                    'hotel_name'      => trim($item['hotel_name']),
                    'allotment_basis' => $allotmentBasis,
                    'room_type'       => strtoupper(trim($roomTypeStr)),
                    'quantity'        => $qty,
                    'male_beds'       => intval($item['male_beds'] ?? 0),
                    'female_beds'     => intval($item['female_beds'] ?? 0),
                    'meal_plan'       => strtoupper(trim($item['meal_plan'] ?? 'HALF BOARD')),
                    'check_in'        => $checkIn,
                    'check_out'       => $checkOut,
                    'hijri_check_in'  => $hijriIn,
                    'hijri_check_out' => $hijriOut,
                    'no_of_nights'    => $nights,
                    'rate_per_unit'   => $rate,
                    'amount'          => $amount,
                ];
            }

            $tillReceived = floatval($request->till_received ?? 0);
            $balanceRemaining = max(0, $totalAmount - $tillReceived);

            $supplierId = null;
            $companyId = null;
            if (in_array($request->sale_for, ['company', 'supplier'])) {
                $supplierId = $request->supplier_id ?: $request->company_id;
                $companyId = $request->company_id ?: null;
            }

            $sale->update([
                'reservation_title'   => $request->reservation_title ?: $sale->reservation_title,
                'sale_for'            => $request->sale_for,
                'supplier_id'         => $supplierId,
                'company_id'          => $companyId,
                'hotel_client_id'     => $request->sale_for === 'hotel_client' ? $request->hotel_client_id : null,
                'client_id'           => $request->sale_for === 'client' ? $request->client_id : null,
                'customer_name'       => $request->customer_name,
                'attn'                => $request->attn ?: null,
                'contact'             => $request->contact ?: null,
                'invoice_date'        => date('Y-m-d', strtotime($request->invoice_date)),
                'currency'            => $request->currency ?: 'SAR',
                'total_amount'        => $totalAmount,
                'till_received'       => $tillReceived,
                'balance_remaining'   => $balanceRemaining,
                'terms_conditions'    => $request->terms_conditions ?: null,
                'cancellation_policy' => $request->cancellation_policy ?: null,
                'payment_procedure'   => $request->payment_procedure ?: null,
                'ceo_name'            => $request->ceo_name ?: 'MUHAMMAD YOUSUF PIRWANI',
                'ceo_title'           => $request->ceo_title ?: 'C.E.O,',
                'status'              => $request->status ?: 'confirmed',
                'notes'               => $request->notes ?: null,
            ]);

            // Replace items
            $sale->items()->delete();
            foreach ($itemsData as $itemData) {
                $sale->items()->create($itemData);
            }

            DB::commit();

            return redirect()
                ->route('hotel-sales.show', $sale->id)
                ->with('success', "Hotel Reservation Invoice {$sale->invoice_number} updated successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'Failed to update hotel sale invoice: ' . $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        $this->authorize('hotel_sale_trash');
        $sale = HotelSale::findOrFail($id);
        $sale->items()->delete();
        $sale->delete();

        return redirect()
            ->route('hotel-sales.index')
            ->with('success', 'Hotel sale reservation invoice deleted successfully.');
    }

    /**
     * Party-Wise Ledger for Hotel Clients (Filter first, then full ledger for selected client).
     */
    public function partyLedger(Request $request)
    {
        $this->authorize('hotel_sale_view');

        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();
        $hasSelection = $request->filled('hotel_client_id') || $request->filled('party_key');

        if (!$hasSelection) {
            return view('hotel_sales.party_ledger', [
                'hasSelection'  => false,
                'hotelClients'  => $hotelClients,
                'selectedParty' => null,
            ]);
        }

        $selectedParty = $this->buildPartyLedgerData($request);

        return view('hotel_sales.party_ledger', [
            'hasSelection'  => true,
            'hotelClients'  => $hotelClients,
            'selectedParty' => $selectedParty,
        ]);
    }

    /**
     * Download Party-Wise Ledger as PDF for the selected Hotel Client / Party.
     */
    public function partyLedgerPdf(Request $request)
    {
        $this->authorize('hotel_sale_view');

        if (!$request->filled('hotel_client_id') && !$request->filled('party_key')) {
            return redirect()->route('hotel-sales.party-ledger')
                ->with('error', 'Please select a Hotel Client first to export PDF.');
        }

        $selectedParty = $this->buildPartyLedgerData($request);

        $logoPath = public_path('assets/images/PIRWANI PNG FILE.png');
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('hotel_sales.party_ledger_pdf', [
            'selectedParty' => $selectedParty,
            'logoBase64'    => $logoBase64,
            'fromDate'      => $request->from_date,
            'toDate'        => $request->to_date,
        ]);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);
        $pdf->setOption('defaultFont', 'DejaVu Sans');

        $safeName = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $selectedParty->party_name);
        return $pdf->download('Hotel-Ledger-' . trim($safeName, '-') . '.pdf');
    }

    /**
     * Build chronological ledger data for a single selected Hotel Client / Party.
     */
    private function buildPartyLedgerData(Request $request): object
    {
        $query = HotelSale::with(['supplier', 'company', 'client', 'hotelClient', 'items.hotel', 'payments'])
            ->orderBy('invoice_date', 'asc')
            ->orderBy('id', 'asc');

        $selectedClient = null;
        if ($request->filled('hotel_client_id')) {
            $selectedClient = HotelClient::findOrFail($request->hotel_client_id);
            $query->where('hotel_client_id', $selectedClient->id);
        } elseif ($request->filled('party_key')) {
            [$type, $id] = array_pad(explode(':', $request->party_key, 2), 2, null);
            if ($type === 'hotel_client' && $id) {
                $selectedClient = HotelClient::findOrFail($id);
                $query->where('sale_for', 'hotel_client')->where('hotel_client_id', $id);
            } elseif ($type === 'supplier' && $id) {
                $query->where('sale_for', 'supplier')->where('supplier_id', $id);
            } elseif ($type === 'company' && $id) {
                $query->where('sale_for', 'company')->where('company_id', $id);
            } elseif ($type === 'client' && $id) {
                $query->where('sale_for', 'client')->where('client_id', $id);
            } elseif ($type === 'custom' && $id !== null) {
                $query->where('customer_name', $id);
            }
        }

        // Calculate Opening Balance before from_date if date filter is active
        $openingBalance = 0.0;
        if ($request->filled('from_date')) {
            $beforeSalesQuery = HotelSale::with('payments')->whereDate('invoice_date', '<', $request->from_date);
            if ($selectedClient) {
                $beforeSalesQuery->where('hotel_client_id', $selectedClient->id);
            } elseif ($request->filled('party_key')) {
                [$type, $id] = array_pad(explode(':', $request->party_key, 2), 2, null);
                if ($type === 'hotel_client' && $id) {
                    $beforeSalesQuery->where('sale_for', 'hotel_client')->where('hotel_client_id', $id);
                } elseif ($type === 'supplier' && $id) {
                    $beforeSalesQuery->where('sale_for', 'supplier')->where('supplier_id', $id);
                } elseif ($type === 'company' && $id) {
                    $beforeSalesQuery->where('sale_for', 'company')->where('company_id', $id);
                } elseif ($type === 'client' && $id) {
                    $beforeSalesQuery->where('sale_for', 'client')->where('client_id', $id);
                } elseif ($type === 'custom' && $id !== null) {
                    $beforeSalesQuery->where('customer_name', $id);
                }
            }
            $beforeSales = $beforeSalesQuery->get();
            $beforeDebit = (float) $beforeSales->sum('total_amount');
            $beforeDirectCredit = (float) $beforeSales->sum(fn($s) => max(0.0, (float) $s->till_received - (float) $s->payments->sum('amount_sar')));
            $beforePmtCredit = $selectedClient
                ? (float) HotelSalePayment::where('hotel_client_id', $selectedClient->id)->whereDate('payment_date', '<', $request->from_date)->sum('amount_sar')
                : 0.0;
            $openingBalance = $beforeDebit - ($beforeDirectCredit + $beforePmtCredit);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('invoice_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('invoice_date', '<=', $request->to_date);
        }

        $sales = $query->get();

        $payments = collect();
        if ($selectedClient) {
            $paymentsQuery = HotelSalePayment::with('hotelSale')
                ->where('hotel_client_id', $selectedClient->id)
                ->orderBy('payment_date', 'asc')
                ->orderBy('id', 'asc');

            if ($request->filled('from_date')) {
                $paymentsQuery->whereDate('payment_date', '>=', $request->from_date);
            }
            if ($request->filled('to_date')) {
                $paymentsQuery->whereDate('payment_date', '<=', $request->to_date);
            }
            $payments = $paymentsQuery->get();
        }

        $rawEntries = collect();

        foreach ($sales as $sale) {
            $rawEntries->push((object) [
                'sort_date' => optional($sale->invoice_date)->format('Y-m-d') ?? '0000-00-00',
                'sort_type' => 1,
                'sort_id'   => $sale->id,
                'kind'      => 'invoice',
                'date'      => optional($sale->invoice_date)->format('d M, Y') ?? '—',
                'ref'       => $sale->invoice_number,
                'sale'      => $sale,
                'payment'   => null,
                'debit'     => (float) $sale->total_amount,
                'credit'    => 0.0,
            ]);

            $linkedPaymentsSum = (float) $sale->payments->sum('amount_sar');
            $directReceipt = max(0.0, (float) $sale->till_received - $linkedPaymentsSum);
            if ($directReceipt > 0) {
                $rawEntries->push((object) [
                    'sort_date' => optional($sale->invoice_date)->format('Y-m-d') ?? '0000-00-00',
                    'sort_type' => 2,
                    'sort_id'   => $sale->id,
                    'kind'      => 'direct_receipt',
                    'date'      => optional($sale->invoice_date)->format('d M, Y') ?? '—',
                    'ref'       => $sale->invoice_number,
                    'sale'      => $sale,
                    'payment'   => null,
                    'debit'     => 0.0,
                    'credit'    => $directReceipt,
                ]);
            }
        }

        foreach ($payments as $pmt) {
            $rawEntries->push((object) [
                'sort_date' => optional($pmt->payment_date)->format('Y-m-d') ?? '0000-00-00',
                'sort_type' => 3,
                'sort_id'   => $pmt->id,
                'kind'      => 'payment',
                'date'      => optional($pmt->payment_date)->format('d M, Y') ?? '—',
                'ref'       => $pmt->voucher_no,
                'sale'      => $pmt->hotelSale,
                'payment'   => $pmt,
                'debit'     => 0.0,
                'credit'    => (float) $pmt->amount_sar,
            ]);
        }

        $sortedEntries = $rawEntries->sortBy([
            ['sort_date', 'asc'],
            ['sort_type', 'asc'],
            ['sort_id', 'asc'],
        ])->values();

        $running = $openingBalance;
        $ledgerRows = $sortedEntries->map(function ($entry) use (&$running) {
            $running += ($entry->debit - $entry->credit);
            $entry->running_balance = $running;
            return $entry;
        })->values();

        $totalInvoiced = (float) $ledgerRows->sum('debit');
        $totalReceived = (float) $ledgerRows->sum('credit');
        $totalBalance  = $openingBalance + $totalInvoiced - $totalReceived;

        $firstSale = $sales->first();
        $partyName = $selectedClient
            ? $selectedClient->display_name
            : ($firstSale?->customer_name ?: 'Selected Party');
        $partyContact = $selectedClient
            ? $selectedClient->contact
            : ($firstSale?->contact ?: null);
        $typeLabel = $selectedClient
            ? 'Hotel Client'
            : match ($firstSale?->sale_for) {
                'supplier' => 'Supplier',
                'company'  => 'Agent / Company',
                'client'   => 'Direct Client',
                default    => 'Party',
            };

        return (object) [
            'hotel_client_id'   => $selectedClient?->id,
            'party_name'        => $partyName,
            'type_label'        => $typeLabel,
            'contact'           => $partyContact,
            'opening_balance'   => $openingBalance,
            'invoices_count'    => $sales->count(),
            'payments_count'    => $payments->count(),
            'total_amount'      => $totalInvoiced,
            'till_received'     => $totalReceived,
            'balance_remaining' => $totalBalance,
            'ledger_rows'       => $ledgerRows,
        ];
    }
}

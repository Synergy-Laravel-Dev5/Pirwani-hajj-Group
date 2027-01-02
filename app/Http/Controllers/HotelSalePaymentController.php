<?php

namespace App\Http\Controllers;

use App\Models\HotelClient;
use App\Models\HotelSale;
use App\Models\HotelSalePayment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HotelSalePaymentController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('hotel_sale_view');

        $query = HotelSalePayment::with(['hotelClient', 'hotelSale', 'creator'])->latest('payment_date')->latest('id');

        if ($request->filled('hotel_client_id')) {
            $query->where('hotel_client_id', $request->hotel_client_id);
        }

        if ($request->filled('currency') && in_array($request->currency, ['SAR', 'PKR'])) {
            $query->where('currency', $request->currency);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('voucher_no', 'like', "%{$s}%")
                  ->orWhere('reference_no', 'like', "%{$s}%")
                  ->orWhere('narration', 'like', "%{$s}%")
                  ->orWhereHas('hotelClient', function ($hc) use ($s) {
                      $hc->where('name', 'like', "%{$s}%")
                         ->orWhere('company_name', 'like', "%{$s}%");
                  });
            });
        }

        $payments = $query->get();
        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();

        $totalTransactions = $payments->count();
        $totalSarDirect    = (float) $payments->where('currency', 'SAR')->sum('amount');
        $totalPkrDirect    = (float) $payments->where('currency', 'PKR')->sum('amount');
        $totalSarEquiv     = (float) $payments->sum('amount_sar');

        return view('hotel_sale_payments.index', compact(
            'payments',
            'hotelClients',
            'totalTransactions',
            'totalSarDirect',
            'totalPkrDirect',
            'totalSarEquiv'
        ));
    }

    public function create(Request $request)
    {
        $this->authorize('hotel_sale_create');

        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();
        $nextVoucherNo = HotelSalePayment::generateVoucherNo();
        $selectedClientId = $request->query('hotel_client_id');

        return view('hotel_sale_payments.create', compact(
            'hotelClients',
            'nextVoucherNo',
            'selectedClientId'
        ));
    }

    /**
     * Return live Hotel Client balance & invoices JSON for the payment form.
     */
    public function getClientBalance($clientId): JsonResponse
    {
        $this->authorize('hotel_sale_view');

        $client = HotelClient::findOrFail($clientId);
        $sales = HotelSale::with('payments')
            ->where('hotel_client_id', $client->id)
            ->orderBy('invoice_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $totalInvoiced = (float) $sales->sum('total_amount');

        // Unlinked direct receipts already entered on invoices (avoid double-counting linked payments)
        $directInvoiceReceipts = (float) $sales->sum(function ($sale) {
            $linkedSum = (float) $sale->payments->sum('amount_sar');
            return max(0, (float) $sale->till_received - $linkedSum);
        });

        $paymentsTotalSar = (float) HotelSalePayment::where('hotel_client_id', $client->id)->sum('amount_sar');
        $totalReceived = $directInvoiceReceipts + $paymentsTotalSar;
        $balanceRemaining = $totalInvoiced - $totalReceived;

        return response()->json([
            'success' => true,
            'client'  => [
                'id'           => $client->id,
                'display_name' => $client->display_name,
                'contact'      => $client->contact,
            ],
            'summary' => [
                'total_invoiced'    => round($totalInvoiced, 2),
                'total_received'    => round($totalReceived, 2),
                'balance_remaining' => round($balanceRemaining, 2),
                'invoices_count'    => $sales->count(),
            ],
            'invoices' => $sales->map(function ($s) {
                return [
                    'id'                => $s->id,
                    'invoice_number'    => $s->invoice_number,
                    'invoice_date'      => optional($s->invoice_date)->format('d-M-Y'),
                    'reservation_title' => $s->reservation_title,
                    'total_amount'      => (float) $s->total_amount,
                    'till_received'     => (float) $s->till_received,
                    'balance_remaining' => (float) $s->balance_remaining,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('hotel_sale_create');

        $validated = $request->validate([
            'hotel_client_id' => 'required|exists:hotel_clients,id',
            'hotel_sale_id'   => 'nullable|exists:hotel_sales,id',
            'payment_date'    => 'required|date',
            'currency'        => 'required|in:SAR,PKR',
            'amount'          => 'required|numeric|min:0.01',
            'exchange_rate'   => 'required_if:currency,PKR|nullable|numeric|min:0.01',
            'payment_method'  => 'required|string|max:50',
            'reference_no'    => 'nullable|string|max:100',
            'narration'       => 'nullable|string|max:2000',
        ]);

        $currency = $validated['currency'];
        $amount = (float) $validated['amount'];
        $exchangeRate = $currency === 'PKR' ? (float) $validated['exchange_rate'] : 1.0;
        $amountSar = $currency === 'PKR' ? round($amount / $exchangeRate, 2) : $amount;

        DB::transaction(function () use ($validated, $currency, $amount, $exchangeRate, $amountSar) {
            $payment = HotelSalePayment::create([
                'hotel_client_id' => $validated['hotel_client_id'],
                'hotel_sale_id'   => $validated['hotel_sale_id'] ?? null,
                'voucher_no'      => HotelSalePayment::generateVoucherNo(),
                'payment_date'    => $validated['payment_date'],
                'currency'        => $currency,
                'amount'          => $amount,
                'exchange_rate'   => $exchangeRate,
                'amount_sar'      => $amountSar,
                'payment_method'  => $validated['payment_method'],
                'reference_no'    => $validated['reference_no'] ?? null,
                'narration'       => $validated['narration'] ?? null,
                'created_by'      => Auth::id(),
            ]);

            if (!empty($payment->hotel_sale_id)) {
                $sale = HotelSale::find($payment->hotel_sale_id);
                if ($sale) {
                    $newReceived = (float) $sale->till_received + $amountSar;
                    $sale->update([
                        'till_received'     => $newReceived,
                        'balance_remaining' => max(0, (float) $sale->total_amount - $newReceived),
                    ]);
                }
            }
        });

        return redirect()
            ->route('hotel-sales.party-ledger', ['hotel_client_id' => $validated['hotel_client_id']])
            ->with('success', 'Payment recorded successfully and updated in Party Ledger!');
    }

    public function edit($id)
    {
        $this->authorize('hotel_sale_edit');

        $payment = HotelSalePayment::findOrFail($id);
        $hotelClients = HotelClient::where('status', 'active')->orderBy('name')->get();

        return view('hotel_sale_payments.edit', compact('payment', 'hotelClients'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('hotel_sale_edit');

        $payment = HotelSalePayment::findOrFail($id);

        $validated = $request->validate([
            'hotel_client_id' => 'required|exists:hotel_clients,id',
            'hotel_sale_id'   => 'nullable|exists:hotel_sales,id',
            'payment_date'    => 'required|date',
            'currency'        => 'required|in:SAR,PKR',
            'amount'          => 'required|numeric|min:0.01',
            'exchange_rate'   => 'required_if:currency,PKR|nullable|numeric|min:0.01',
            'payment_method'  => 'required|string|max:50',
            'reference_no'    => 'nullable|string|max:100',
            'narration'       => 'nullable|string|max:2000',
        ]);

        $currency = $validated['currency'];
        $amount = (float) $validated['amount'];
        $exchangeRate = $currency === 'PKR' ? (float) $validated['exchange_rate'] : 1.0;
        $amountSar = $currency === 'PKR' ? round($amount / $exchangeRate, 2) : $amount;

        DB::transaction(function () use ($payment, $validated, $currency, $amount, $exchangeRate, $amountSar) {
            // Reverse old invoice amount if previously linked
            if (!empty($payment->hotel_sale_id)) {
                $oldSale = HotelSale::find($payment->hotel_sale_id);
                if ($oldSale) {
                    $reverted = max(0, (float) $oldSale->till_received - (float) $payment->amount_sar);
                    $oldSale->update([
                        'till_received'     => $reverted,
                        'balance_remaining' => max(0, (float) $oldSale->total_amount - $reverted),
                    ]);
                }
            }

            $payment->update([
                'hotel_client_id' => $validated['hotel_client_id'],
                'hotel_sale_id'   => $validated['hotel_sale_id'] ?? null,
                'payment_date'    => $validated['payment_date'],
                'currency'        => $currency,
                'amount'          => $amount,
                'exchange_rate'   => $exchangeRate,
                'amount_sar'      => $amountSar,
                'payment_method'  => $validated['payment_method'],
                'reference_no'    => $validated['reference_no'] ?? null,
                'narration'       => $validated['narration'] ?? null,
            ]);

            // Apply new amount to linked invoice if selected
            if (!empty($payment->hotel_sale_id)) {
                $newSale = HotelSale::find($payment->hotel_sale_id);
                if ($newSale) {
                    $newReceived = (float) $newSale->till_received + $amountSar;
                    $newSale->update([
                        'till_received'     => $newReceived,
                        'balance_remaining' => max(0, (float) $newSale->total_amount - $newReceived),
                    ]);
                }
            }
        });

        return redirect()
            ->route('hotel-sale-payments.index')
            ->with('success', "Payment {$payment->voucher_no} updated successfully!");
    }

    public function destroy($id)
    {
        $this->authorize('hotel_sale_trash');

        $payment = HotelSalePayment::findOrFail($id);

        DB::transaction(function () use ($payment) {
            if (!empty($payment->hotel_sale_id)) {
                $sale = HotelSale::find($payment->hotel_sale_id);
                if ($sale) {
                    $newReceived = max(0, (float) $sale->till_received - (float) $payment->amount_sar);
                    $sale->update([
                        'till_received'     => $newReceived,
                        'balance_remaining' => max(0, (float) $sale->total_amount - $newReceived),
                    ]);
                }
            }

            $payment->delete();
        });

        return back()->with('success', 'Payment deleted successfully.');
    }
}

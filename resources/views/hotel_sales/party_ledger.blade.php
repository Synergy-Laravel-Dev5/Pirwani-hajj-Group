@extends('layout.master')

@section('title', $hasSelection && $selectedParty ? 'Party Ledger - ' . $selectedParty->party_name : 'Hotel Party-Wise Ledger')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container">

            @if(!$hasSelection)
                <!-- STEP 1: SELECT HOTEL CLIENT FILTER (MATCHING COMPANY LEDGER FILTER) -->
                <div class="py-3 d-flex justify-content-between align-items-center">
                    <h4 class="fs-18 fw-semibold m-0">
                        <i class="mdi mdi-book-open-variant text-primary me-1"></i> Hotel Party-Wise Ledger
                    </h4>
                    <a href="{{ route('hotel-sales.index') }}" class="btn btn-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back
                    </a>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white py-3 border-bottom">
                                <h5 class="mb-0 fs-15 fw-semibold text-primary">Search Hotel Client Ledger</h5>
                            </div>
                            <div class="card-body p-4">
                                <form action="{{ route('hotel-sales.party-ledger') }}" method="GET">
                                    <div class="row g-3">
                                        <div class="col-lg-6">
                                            <label class="form-label fw-semibold">
                                                Select Hotel Client <span class="text-danger">*</span>
                                            </label>
                                            <select name="hotel_client_id" class="form-select" required>
                                                <option value="">-- Select Hotel Client --</option>
                                                @foreach($hotelClients as $hc)
                                                    <option value="{{ $hc->id }}" {{ request('hotel_client_id') == $hc->id ? 'selected' : '' }}>
                                                        {{ $hc->display_name }}{{ $hc->contact ? ' (' . $hc->contact . ')' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-lg-3">
                                            <label class="form-label fw-semibold">From Date</label>
                                            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
                                            <small class="text-muted">Optional — filter by date</small>
                                        </div>

                                        <div class="col-lg-3">
                                            <label class="form-label fw-semibold">To Date</label>
                                            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
                                            <small class="text-muted">Optional — filter by date</small>
                                        </div>
                                    </div>

                                    <div class="mt-4 d-flex justify-content-end gap-2">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="mdi mdi-file-chart-outline me-1"></i> Generate Ledger
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <!-- STEP 2: FULL LEDGER FOR THE SELECTED HOTEL CLIENT -->
                <div class="py-3 d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
                    <h4 class="fs-18 fw-semibold m-0">
                        <i class="mdi mdi-book-open-variant text-primary me-1"></i>
                        Party Ledger — {{ $selectedParty->party_name }}
                    </h4>
                    <div class="d-flex gap-2">
                        @if($selectedParty->hotel_client_id)
                            @can('hotel_sale_create')
                                <a href="{{ route('hotel-sale-payments.create', ['hotel_client_id' => $selectedParty->hotel_client_id]) }}"
                                   class="btn btn-success btn-sm">
                                    <i class="mdi mdi-cash-plus me-1"></i> Receive Payment
                                </a>
                            @endcan
                        @endif
                        <a href="{{ route('hotel-sales.party-ledger.pdf', request()->query()) }}" class="btn btn-danger btn-sm shadow-sm">
                            <i class="mdi mdi-file-pdf-box me-1"></i> Export PDF
                        </a>
                        <a href="{{ route('hotel-sales.party-ledger') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Change Client
                        </a>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                        <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 text-white">
                            <i class="mdi mdi-file-document-outline me-2"></i> Ledger Summary
                        </h5>
                        <span class="badge bg-light text-primary">{{ $selectedParty->type_label }}</span>
                    </div>

                    <div class="card-body p-4">
                        @if(request('from_date') || request('to_date'))
                            <div class="alert alert-info py-2 mb-4 rounded-3">
                                <i class="mdi mdi-information-outline me-1"></i>
                                Filtered
                                @if(request('from_date')) from <strong>{{ \Carbon\Carbon::parse(request('from_date'))->format('d M, Y') }}</strong> @endif
                                @if(request('to_date')) to <strong>{{ \Carbon\Carbon::parse(request('to_date'))->format('d M, Y') }}</strong> @endif
                            </div>
                        @endif

                        <!-- Party Information -->
                        <div class="border rounded-3 p-3 mb-4 bg-light">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Party / Client:</strong> {{ $selectedParty->party_name }}</p>
                                    <p class="mb-0"><strong>Contact:</strong> {{ $selectedParty->contact ?: '—' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Total Invoices:</strong> {{ $selectedParty->invoices_count }} | <strong>Payments:</strong> {{ $selectedParty->payments_count }}</p>
                                    <p class="mb-0"><strong>Generated On:</strong> {{ now()->format('d M, Y h:i A') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- 4 KPI Summary Cards -->
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-sm h-100 text-center">
                                    <div class="card-body py-3">
                                        <div class="text-muted small mb-1">Total Invoices</div>
                                        <div class="fs-4 fw-bold text-dark">{{ $selectedParty->invoices_count }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-sm h-100 text-center">
                                    <div class="card-body py-3">
                                        <div class="text-muted small mb-1">Total Debit (Invoiced)</div>
                                        <div class="fs-5 fw-bold text-primary">SAR {{ number_format($selectedParty->total_amount, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-sm h-100 text-center">
                                    <div class="card-body py-3">
                                        <div class="text-muted small mb-1">Total Credit (Received)</div>
                                        <div class="fs-5 fw-bold text-success">SAR {{ number_format($selectedParty->till_received, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-sm h-100 text-center">
                                    <div class="card-body py-3">
                                        <div class="text-muted small mb-1">Remaining Balance</div>
                                        <div class="fs-5 fw-bold {{ $selectedParty->balance_remaining > 0 ? 'text-danger' : 'text-success' }}">
                                            SAR {{ number_format(abs($selectedParty->balance_remaining), 2) }}
                                            {{ $selectedParty->balance_remaining > 0 ? 'Dr' : ($selectedParty->balance_remaining < 0 ? 'Cr' : '') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Ledger Table -->
                        <h6 class="fw-bold text-secondary mb-3">
                            <i class="mdi mdi-format-list-numbered me-1"></i> Account Statement ({{ $selectedParty->ledger_rows->count() }} Entries)
                        </h6>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0 fs-13">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 45px;">#</th>
                                        <th style="width: 115px;">Date</th>
                                        <th style="width: 135px;">Invoice / Voucher #</th>
                                        <th>Particulars (Hotels & Narration)</th>
                                        <th class="text-end" style="width: 140px;">Debit (SAR)</th>
                                        <th class="text-end" style="width: 140px;">Credit (SAR)</th>
                                        <th class="text-end" style="width: 160px;">Balance (SAR)</th>
                                        <th class="text-center no-print" style="width: 90px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(request('from_date') && $selectedParty->opening_balance != 0)
                                        <tr class="table-warning bg-opacity-25">
                                            <td class="text-muted">—</td>
                                            <td>{{ \Carbon\Carbon::parse(request('from_date'))->format('d M, Y') }}</td>
                                            <td><span class="badge bg-soft-warning text-dark">OPENING</span></td>
                                            <td class="fw-semibold">Opening Balance (Before {{ \Carbon\Carbon::parse(request('from_date'))->format('d M, Y') }})</td>
                                            <td class="text-end text-muted">—</td>
                                            <td class="text-end text-muted">—</td>
                                            <td class="text-end fw-bold {{ $selectedParty->opening_balance > 0 ? 'text-danger' : 'text-success' }}">
                                                {{ number_format(abs($selectedParty->opening_balance), 2) }}
                                                <small class="ms-1">{{ $selectedParty->opening_balance > 0 ? 'Dr' : 'Cr' }}</small>
                                            </td>
                                            <td class="text-center no-print">—</td>
                                        </tr>
                                    @endif
                                    @forelse($selectedParty->ledger_rows as $idx => $row)
                                        @if($row->kind === 'invoice')
                                            @php $sale = $row->sale; @endphp
                                            <tr>
                                                <td class="text-muted">{{ $idx + 1 }}</td>
                                                <td>{{ $row->date }}</td>
                                                <td>
                                                    <a href="{{ route('hotel-sales.show', $sale->id) }}" class="fw-bold text-primary text-decoration-none">
                                                        {{ $row->ref }}
                                                    </a>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark">{{ $sale->reservation_title ?: 'Hotel Reservation' }}</div>
                                                    @if($sale->items->count() > 0)
                                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                                            @foreach($sale->items as $item)
                                                                <span class="badge bg-light text-dark border fw-normal">
                                                                    {{ $item->hotel_name }} • {{ $item->room_type }} × {{ $item->quantity }} ({{ $item->no_of_nights }}N)
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-end fw-semibold text-dark">{{ number_format($row->debit, 2) }}</td>
                                                <td class="text-end text-muted">—</td>
                                                <td class="text-end fw-bold {{ $row->running_balance > 0 ? 'text-danger' : 'text-success' }}">
                                                    {{ number_format(abs($row->running_balance), 2) }}
                                                    <small class="ms-1">{{ $row->running_balance > 0 ? 'Dr' : ($row->running_balance < 0 ? 'Cr' : '') }}</small>
                                                </td>
                                                <td class="text-center no-print">
                                                    <a href="{{ route('hotel-sales.show', $sale->id) }}" class="btn btn-soft-primary btn-sm px-2" title="View Invoice">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <a href="{{ route('hotel-sales.download-pdf', $sale->id) }}" class="btn btn-soft-danger btn-sm px-2" title="PDF">
                                                        <i class="mdi mdi-file-pdf-box"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @elseif($row->kind === 'payment')
                                            @php $pmt = $row->payment; @endphp
                                            <tr class="table-success bg-opacity-10">
                                                <td class="text-muted">{{ $idx + 1 }}</td>
                                                <td>{{ $row->date }}</td>
                                                <td><span class="badge bg-soft-success text-success fw-bold">{{ $row->ref }}</span></td>
                                                <td>
                                                    <div class="fw-semibold text-success">
                                                        Payment Received ({{ $pmt->payment_method }})
                                                        @if($pmt->hotelSale)
                                                            <span class="text-muted fw-normal">• Against {{ $pmt->hotelSale->invoice_number }}</span>
                                                        @endif
                                                        @if($pmt->reference_no)
                                                            <span class="text-muted fw-normal">• Ref: {{ $pmt->reference_no }}</span>
                                                        @endif
                                                    </div>
                                                    @if($pmt->currency === 'PKR')
                                                        <small class="text-dark fw-semibold d-block">
                                                            Paid: PKR {{ number_format($pmt->amount, 2) }} @ {{ number_format($pmt->exchange_rate, 2) }}
                                                        </small>
                                                    @endif
                                                    @if($pmt->narration)
                                                        <small class="text-muted d-block">{{ $pmt->narration }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-end text-muted">—</td>
                                                <td class="text-end fw-bold text-success">{{ number_format($row->credit, 2) }}</td>
                                                <td class="text-end fw-bold {{ $row->running_balance > 0 ? 'text-danger' : 'text-success' }}">
                                                    {{ number_format(abs($row->running_balance), 2) }}
                                                    <small class="ms-1">{{ $row->running_balance > 0 ? 'Dr' : ($row->running_balance < 0 ? 'Cr' : '') }}</small>
                                                </td>
                                                <td class="text-center no-print">
                                                    <span class="badge bg-light text-muted border">Receipt</span>
                                                </td>
                                            </tr>
                                        @else
                                            @php $sale = $row->sale; @endphp
                                            <tr class="table-success bg-opacity-10">
                                                <td class="text-muted">{{ $idx + 1 }}</td>
                                                <td>{{ $row->date }}</td>
                                                <td><span class="badge bg-soft-success text-success">{{ $row->ref }}</span></td>
                                                <td>
                                                    <div class="fw-semibold text-success">Direct Receipt on Invoice {{ $sale->invoice_number }}</div>
                                                </td>
                                                <td class="text-end text-muted">—</td>
                                                <td class="text-end fw-bold text-success">{{ number_format($row->credit, 2) }}</td>
                                                <td class="text-end fw-bold {{ $row->running_balance > 0 ? 'text-danger' : 'text-success' }}">
                                                    {{ number_format(abs($row->running_balance), 2) }}
                                                    <small class="ms-1">{{ $row->running_balance > 0 ? 'Dr' : ($row->running_balance < 0 ? 'Cr' : '') }}</small>
                                                </td>
                                                <td class="text-center no-print">
                                                    <a href="{{ route('hotel-sales.show', $sale->id) }}" class="btn btn-soft-primary btn-sm px-2" title="View Invoice">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">
                                                No invoices or payments found for this client.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="4" class="text-end">Closing Totals:</td>
                                        <td class="text-end text-primary">SAR {{ number_format($selectedParty->total_amount, 2) }}</td>
                                        <td class="text-end text-success">SAR {{ number_format($selectedParty->till_received, 2) }}</td>
                                        <td class="text-end {{ $selectedParty->balance_remaining > 0 ? 'text-danger' : 'text-success' }}">
                                            SAR {{ number_format(abs($selectedParty->balance_remaining), 2) }}
                                            {{ $selectedParty->balance_remaining > 0 ? 'Dr' : ($selectedParty->balance_remaining < 0 ? 'Cr' : '') }}
                                        </td>
                                        <td class="no-print"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

<style>
@media print {
    .no-print, .left-side-menu, .navbar-custom, .footer {
        display: none !important;
    }
    .content-page {
        margin-left: 0 !important;
        padding: 0 !important;
    }
}
</style>
@endsection

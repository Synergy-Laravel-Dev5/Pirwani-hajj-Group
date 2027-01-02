@extends('layout.master')

@section('title', 'Hotel Sale Payments / Transactions')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">
                        <i class="mdi mdi-cash-register text-primary me-1"></i> Hotel Sale Payments & Transactions
                    </h4>
                    <p class="text-muted mb-0 fs-13">Receive and manage Hotel Client payments in SAR or PKR with narration.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hotel-sales.party-ledger') }}" class="btn btn-outline-primary btn-sm">
                        <i class="mdi mdi-book-open-variant me-1"></i> Party-Wise Ledger
                    </a>
                    @can('hotel_sale_create')
                    <a href="{{ route('hotel-sale-payments.create') }}" class="btn btn-primary btn-sm">
                        <i class="mdi mdi-plus-circle me-1"></i> Receive Payment
                    </a>
                    @endcan
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- KPI Cards -->
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-3">
                            <span class="fs-12 text-muted fw-semibold text-uppercase">Total Transactions</span>
                            <h3 class="fs-20 fw-bold mb-0 mt-1 text-dark">{{ number_format($totalTransactions) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-3">
                            <span class="fs-12 text-muted fw-semibold text-uppercase">Received in SAR</span>
                            <h3 class="fs-20 fw-bold mb-0 mt-1 text-primary">SAR {{ number_format($totalSarDirect, 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-3">
                            <span class="fs-12 text-muted fw-semibold text-uppercase">Received in PKR</span>
                            <h3 class="fs-20 fw-bold mb-0 mt-1 text-info">PKR {{ number_format($totalPkrDirect, 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-3">
                            <span class="fs-12 text-muted fw-semibold text-uppercase">Total SAR Equivalent</span>
                            <h3 class="fs-20 fw-bold mb-0 mt-1 text-success">SAR {{ number_format($totalSarEquiv, 2) }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-3 border-0 shadow-sm">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('hotel-sale-payments.index') }}">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold mb-1 text-muted">Hotel Client</label>
                                <select name="hotel_client_id" class="form-select form-select-sm">
                                    <option value="">-- All Hotel Clients --</option>
                                    @foreach($hotelClients as $hc)
                                        <option value="{{ $hc->id }}" {{ request('hotel_client_id') == $hc->id ? 'selected' : '' }}>
                                            {{ $hc->display_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold mb-1 text-muted">Currency</label>
                                <select name="currency" class="form-select form-select-sm">
                                    <option value="">-- All --</option>
                                    <option value="SAR" {{ request('currency') == 'SAR' ? 'selected' : '' }}>SAR</option>
                                    <option value="PKR" {{ request('currency') == 'PKR' ? 'selected' : '' }}>PKR</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold mb-1 text-muted">From Date</label>
                                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold mb-1 text-muted">To Date</label>
                                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold mb-1 text-muted">Search</label>
                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Voucher, narration..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-1 d-flex gap-1">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="mdi mdi-filter"></i></button>
                                <a href="{{ route('hotel-sale-payments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="mdi mdi-refresh"></i></a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Payments Table -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fs-15 fw-semibold text-primary mb-0">
                        <i class="mdi mdi-format-list-bulleted me-1"></i> Payment Transactions List
                    </h5>
                    <span class="fs-12 text-muted">{{ $payments->count() }} Transactions</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered table-hover dt-responsive nowrap align-middle fs-13">
                            <thead class="table-light">
                                <tr>
                                    <th>Voucher #</th>
                                    <th>Date</th>
                                    <th>Hotel Client</th>
                                    <th>Invoice #</th>
                                    <th>Currency & Amount</th>
                                    <th class="text-end">SAR Equivalent</th>
                                    <th>Method / Ref</th>
                                    <th>Narration</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $p)
                                    <tr>
                                        <td class="fw-bold text-primary">{{ $p->voucher_no }}</td>
                                        <td>{{ optional($p->payment_date)->format('d-M-Y') }}</td>
                                        <td class="fw-semibold text-dark">
                                            @if($p->hotelClient)
                                                <a href="{{ route('hotel-sales.party-ledger', ['hotel_client_id' => $p->hotelClient->id]) }}" class="text-decoration-none">
                                                    {{ $p->hotelClient->display_name }}
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            @if($p->hotelSale)
                                                <a href="{{ route('hotel-sales.show', $p->hotelSale->id) }}" class="badge bg-soft-info text-info text-decoration-none">
                                                    {{ $p->hotelSale->invoice_number }}
                                                </a>
                                            @else
                                                <span class="text-muted fs-12">On Account</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $p->currency === 'SAR' ? 'bg-soft-primary text-primary' : 'bg-soft-warning text-dark' }}">
                                                {{ $p->currency }} {{ number_format($p->amount, 2) }}
                                            </span>
                                            @if($p->currency === 'PKR')
                                                <small class="text-muted d-block">ROE: {{ number_format($p->exchange_rate, 2) }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold text-success">SAR {{ number_format($p->amount_sar, 2) }}</td>
                                        <td>
                                            <span class="fw-semibold">{{ $p->payment_method }}</span>
                                            @if($p->reference_no)
                                                <small class="text-muted d-block">Ref: {{ $p->reference_no }}</small>
                                            @endif
                                        </td>
                                        <td>{{ Str::limit($p->narration, 60) ?: '—' }}</td>
                                        <td class="text-center">
                                            @can('hotel_sale_edit')
                                                <a href="{{ route('hotel-sale-payments.edit', $p->id) }}"
                                                   class="btn btn-soft-primary btn-sm px-2" title="Edit Payment">
                                                    <i class="mdi mdi-pencil"></i>
                                                </a>
                                            @endcan
                                            @if($p->hotelClient)
                                                <a href="{{ route('hotel-sales.party-ledger', ['hotel_client_id' => $p->hotelClient->id]) }}"
                                                   class="btn btn-soft-info btn-sm px-2" title="View Client Ledger">
                                                    <i class="mdi mdi-book-open-variant"></i>
                                                </a>
                                            @endif
                                            @can('hotel_sale_trash')
                                                <form action="{{ route('hotel-sale-payments.delete', $p->id) }}" method="POST"
                                                      onsubmit="return confirm('Delete this payment transaction?');" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-soft-danger btn-sm px-2" title="Delete">
                                                        <i class="mdi mdi-trash-can-outline"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

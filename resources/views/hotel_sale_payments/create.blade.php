@extends('layout.master')

@section('title', 'Receive Hotel Sale Payment')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">
                        <i class="mdi mdi-cash-plus text-primary me-1"></i> Receive Hotel Sale Payment
                    </h4>
                    <p class="text-muted mb-0 fs-13">Select a Hotel Client to auto-fetch their balance, then receive payment in SAR or PKR.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hotel-sale-payments.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back to Payments
                    </a>
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                <!-- Payment Form -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="fs-15 fw-semibold text-primary mb-0">Payment Voucher Details</h5>
                            <span class="badge bg-soft-primary text-primary fs-12">{{ $nextVoucherNo }}</span>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('hotel-sale-payments.store') }}" method="POST">
                                @csrf

                                <div class="row g-3">
                                    <!-- Hotel Client -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Hotel Client <span class="text-danger">*</span></label>
                                        <select name="hotel_client_id" id="hotel_client_id" class="form-select" required>
                                            <option value="">-- Select Hotel Client --</option>
                                            @foreach($hotelClients as $hc)
                                                <option value="{{ $hc->id }}" {{ old('hotel_client_id', $selectedClientId) == $hc->id ? 'selected' : '' }}>
                                                    {{ $hc->display_name }}{{ $hc->contact ? ' (' . $hc->contact . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Optional Specific Invoice -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Against Invoice (Optional)</label>
                                        <select name="hotel_sale_id" id="hotel_sale_id" class="form-select">
                                            <option value="">-- General / On Account (All Invoices) --</option>
                                        </select>
                                        <small class="text-muted fs-11">Leave as "On Account" or select a specific invoice.</small>
                                    </div>

                                    <!-- Payment Date -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                                    </div>

                                    <!-- Currency -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Currency <span class="text-danger">*</span></label>
                                        <select name="currency" id="currency" class="form-select" required>
                                            <option value="SAR" {{ old('currency', 'SAR') == 'SAR' ? 'selected' : '' }}>SAR (Saudi Riyal)</option>
                                            <option value="PKR" {{ old('currency') == 'PKR' ? 'selected' : '' }}>PKR (Pakistani Rupee)</option>
                                        </select>
                                    </div>

                                    <!-- Payment Method -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="Cash" {{ old('payment_method') == 'Cash' ? 'selected' : '' }}>Cash</option>
                                            <option value="Bank Transfer" {{ old('payment_method') == 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                            <option value="Cheque" {{ old('payment_method') == 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                            <option value="Online" {{ old('payment_method') == 'Online' ? 'selected' : '' }}>Online</option>
                                        </select>
                                    </div>

                                    <!-- Amount -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Amount (<span id="currency_label">SAR</span>) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control" placeholder="0.00" value="{{ old('amount') }}" required>
                                    </div>

                                    <!-- Exchange Rate (PKR -> SAR) -->
                                    <div class="col-md-4" id="exchange_rate_wrap" style="display: none;">
                                        <label class="form-label fw-semibold">Exchange Rate (1 SAR = PKR) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.0001" min="0.01" name="exchange_rate" id="exchange_rate" class="form-control" placeholder="e.g. 74.50" value="{{ old('exchange_rate') }}">
                                    </div>

                                    <!-- SAR Equivalent Preview -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">SAR Equivalent</label>
                                        <input type="text" id="sar_equivalent_preview" class="form-control bg-light fw-bold text-success" value="SAR 0.00" readonly>
                                    </div>

                                    <!-- Reference No -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Reference / Slip #</label>
                                        <input type="text" name="reference_no" class="form-control" placeholder="Cheque / Txn / Slip #" value="{{ old('reference_no') }}">
                                    </div>

                                    <!-- Narration -->
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Narration / Description</label>
                                        <textarea name="narration" rows="3" class="form-control" placeholder="Enter payment narration, bank details, or remarks...">{{ old('narration') }}</textarea>
                                    </div>
                                </div>

                                <div class="mt-4 d-flex justify-content-end gap-2">
                                    <a href="{{ route('hotel-sale-payments.index') }}" class="btn btn-light">Cancel</a>
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="mdi mdi-check-circle me-1"></i> Save Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Live Client Balance Summary Panel -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-primary text-white py-3">
                            <h5 class="fs-15 fw-semibold text-white mb-0">
                                <i class="mdi mdi-account-cash me-1"></i> Client Balance Summary
                            </h5>
                        </div>
                        <div class="card-body p-3">
                            <div id="client_balance_placeholder" class="text-center py-4 text-muted">
                                <i class="mdi mdi-account-search fs-36 d-block mb-2"></i>
                                Select a Hotel Client to view their live invoiced, received, and remaining balance.
                            </div>

                            <div id="client_balance_box" style="display: none;">
                                <h6 class="fw-bold text-dark mb-1" id="cb_name">—</h6>
                                <small class="text-muted d-block mb-3" id="cb_contact">—</small>

                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span class="text-muted">Total Invoiced:</span>
                                    <span class="fw-bold text-primary" id="cb_invoiced">SAR 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span class="text-muted">Total Received:</span>
                                    <span class="fw-bold text-success" id="cb_received">SAR 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between py-2 border-bottom">
                                    <span class="text-muted fw-semibold">Remaining Balance:</span>
                                    <span class="fw-bold text-danger fs-16" id="cb_balance">SAR 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between py-2 bg-light px-2 rounded mt-2">
                                    <span class="text-muted fw-semibold">After This Payment:</span>
                                    <span class="fw-bold text-dark" id="cb_after">SAR 0.00</span>
                                </div>

                                <div class="mt-3">
                                    <a href="#" id="cb_ledger_link" class="btn btn-outline-primary btn-sm w-100">
                                        <i class="mdi mdi-book-open-variant me-1"></i> Open Client Ledger
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const clientSelect = document.getElementById('hotel_client_id');
    const invoiceSelect = document.getElementById('hotel_sale_id');
    const currencySelect = document.getElementById('currency');
    const currencyLabel = document.getElementById('currency_label');
    const rateWrap = document.getElementById('exchange_rate_wrap');
    const rateInput = document.getElementById('exchange_rate');
    const amountInput = document.getElementById('amount');
    const sarPreview = document.getElementById('sar_equivalent_preview');

    const placeholder = document.getElementById('client_balance_placeholder');
    const balanceBox = document.getElementById('client_balance_box');
    let currentBalanceSar = 0;

    function formatSar(val) {
        return 'SAR ' + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateAmounts() {
        const cur = currencySelect.value;
        currencyLabel.textContent = cur;
        if (cur === 'PKR') {
            rateWrap.style.display = 'block';
            rateInput.required = true;
        } else {
            rateWrap.style.display = 'none';
            rateInput.required = false;
        }

        const amt = parseFloat(amountInput.value) || 0;
        const rate = parseFloat(rateInput.value) || 0;
        let sar = cur === 'PKR' ? (rate > 0 ? amt / rate : 0) : amt;

        sarPreview.value = formatSar(sar);
        document.getElementById('cb_after').textContent = formatSar(currentBalanceSar - sar);
    }

    async function loadClientBalance(clientId) {
        if (!clientId) {
            placeholder.style.display = 'block';
            balanceBox.style.display = 'none';
            invoiceSelect.innerHTML = '<option value="">-- General / On Account (All Invoices) --</option>';
            currentBalanceSar = 0;
            updateAmounts();
            return;
        }

        try {
            const url = '{{ url("admin/hotel-sale-payments/client-balance") }}/' + clientId;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (data.success) {
                placeholder.style.display = 'none';
                balanceBox.style.display = 'block';

                document.getElementById('cb_name').textContent = data.client.display_name;
                document.getElementById('cb_contact').textContent = data.client.contact ? 'Contact: ' + data.client.contact : '';
                document.getElementById('cb_invoiced').textContent = formatSar(data.summary.total_invoiced);
                document.getElementById('cb_received').textContent = formatSar(data.summary.total_received);
                document.getElementById('cb_balance').textContent = formatSar(data.summary.balance_remaining);
                document.getElementById('cb_ledger_link').href = '{{ route("hotel-sales.party-ledger") }}?hotel_client_id=' + clientId;

                currentBalanceSar = parseFloat(data.summary.balance_remaining) || 0;

                invoiceSelect.innerHTML = '<option value="">-- General / On Account (All Invoices) --</option>';
                (data.invoices || []).forEach(inv => {
                    const opt = document.createElement('option');
                    opt.value = inv.id;
                    opt.textContent = `${inv.invoice_number} (${inv.invoice_date || ''}) — Total: SAR ${Number(inv.total_amount).toLocaleString()} | Bal: SAR ${Number(inv.balance_remaining).toLocaleString()}`;
                    invoiceSelect.appendChild(opt);
                });

                updateAmounts();
            }
        } catch (err) {
            console.error('Error fetching client balance:', err);
        }
    }

    clientSelect.addEventListener('change', () => loadClientBalance(clientSelect.value));
    currencySelect.addEventListener('change', updateAmounts);
    amountInput.addEventListener('input', updateAmounts);
    rateInput.addEventListener('input', updateAmounts);

    if (clientSelect.value) {
        loadClientBalance(clientSelect.value);
    }
    updateAmounts();
});
</script>
@endsection

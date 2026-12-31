<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Party Ledger - {{ $selectedParty->party_name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 10mm 8mm 10mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9px;
            color: #111111;
            line-height: 1.35;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        /* 1. Official Pirwani Header */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #083747;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }
        .company-name-title {
            font-size: 14.5px;
            font-weight: bold;
            color: #083747;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            line-height: 1.15;
            margin-bottom: 2px;
        }
        .company-reg-line {
            font-size: 8px;
            font-weight: bold;
            color: #A27616;
            margin-bottom: 2px;
        }
        .company-contact-line {
            font-size: 7.3px;
            color: #333333;
            line-height: 1.3;
        }
        .header-accreditation {
            text-align: right;
            vertical-align: middle;
        }
        .iata-title {
            font-size: 10.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #083747;
        }
        .iata-code {
            font-size: 8.5px;
            color: #222222;
            font-weight: bold;
        }
        .hoap-member {
            font-size: 8px;
            color: #A27616;
            margin-top: 1px;
            font-weight: bold;
        }

        /* 2. Document Title Banner */
        .doc-banner {
            background: #083747;
            color: #ffffff;
            text-align: center;
            padding: 6px 10px;
            font-size: 11.5px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            border-bottom: 3px solid #D1A843;
            margin-bottom: 8px;
        }

        /* 3. Party Metadata Box */
        .meta-box {
            background: #FAF5EB;
            border: 1px solid #D1A843;
            padding: 7px 10px;
            margin-bottom: 8px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 4px;
            font-size: 9px;
            border: none;
        }

        /* 4. KPI Summary Grid */
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .kpi-table td {
            width: 25%;
            border: 1px solid #D1A843;
            padding: 6px 5px;
            text-align: center;
            background: #ffffff;
        }
        .kpi-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #555555;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .kpi-val {
            font-size: 11px;
            font-weight: bold;
        }

        /* 5. Ledger Table */
        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
        }
        .ledger-table th {
            background: #083747;
            color: #ffffff;
            padding: 5px 5px;
            text-align: left;
            border: 1px solid #083747;
            font-size: 8px;
            text-transform: uppercase;
        }
        .ledger-table td {
            padding: 5px 5px;
            border: 1px solid #d9d9d9;
            vertical-align: top;
        }
        .ledger-table tr:nth-child(even) {
            background: #f9fafb;
        }
        .ledger-table tr.payment-row {
            background: #eefaf3;
        }
        .ledger-table tr.opening-row {
            background: #fff8e6;
        }
        .ledger-table tfoot td {
            background: #FAF5EB;
            font-weight: bold;
            border-top: 2px solid #083747;
            border-bottom: 2px solid #083747;
            padding: 6px 5px;
            font-size: 9px;
        }

        .text-end { text-align: right; }
        .text-navy { color: #083747; }
        .text-success { color: #157347; }
        .text-danger { color: #bb2d3b; }
        .small-muted { font-size: 7.6px; color: #555555; margin-top: 2px; }

        .footer-note {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #cccccc;
            font-size: 7.5px;
            color: #666666;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- 1. Official Header with Pirwani Logo -->
    <table class="header-table">
        <tr>
            <td style="width: 72%;">
                <table style="border: none; border-collapse: collapse;">
                    <tr>
                        @if(!empty($logoBase64))
                            <td style="border: none; padding-right: 10px; vertical-align: middle; width: 65px;">
                                <img src="{{ $logoBase64 }}" alt="Pirwani Logo" style="height: 60px; width: auto;">
                            </td>
                        @endif
                        <td style="border: none; vertical-align: middle;">
                            <div class="company-name-title">PIRWANI HAJJ GROUP (PVT) LTD.</div>
                            <div class="company-reg-line">Govt. Licence No. 2990 &nbsp;|&nbsp; Hajj Reg. No. 4171 &nbsp;|&nbsp; Munazzam # 20187</div>
                            <div class="company-contact-line">
                                Office # 106, 1st Floor, Balad Trade Center, Alamgir Road, BMCHS, Sharafabad, Karachi.<br>
                                Tel: 021-34133006, 021-34133007 &nbsp;|&nbsp; Email: pirwanihajjgroup@gmail.com
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="header-accreditation" style="width: 28%;">
                <div class="iata-title">IATA ACCREDITED</div>
                <div class="iata-code">Numeric Code: 27-3 1018 3</div>
                <div class="hoap-member">HOAP Member</div>
            </td>
        </tr>
    </table>

    <!-- 2. Banner -->
    <div class="doc-banner">
        HOTEL PARTY LEDGER STATEMENT
    </div>

    <!-- 3. Party Metadata -->
    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td style="width: 55%;"><strong>Party / Client:</strong> {{ strtoupper($selectedParty->party_name) }}</td>
                <td style="width: 45%;"><strong>Party Type:</strong> {{ $selectedParty->type_label }}</td>
            </tr>
            <tr>
                <td><strong>Contact:</strong> {{ $selectedParty->contact ?: '—' }}</td>
                <td><strong>Invoices / Payments:</strong> {{ $selectedParty->invoices_count }} Invoices &nbsp;|&nbsp; {{ $selectedParty->payments_count }} Payments</td>
            </tr>
            <tr>
                <td>
                    <strong>Statement Period:</strong>
                    @if($fromDate || $toDate)
                        {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('d M, Y') : 'Start' }} to {{ $toDate ? \Carbon\Carbon::parse($toDate)->format('d M, Y') : 'Present' }}
                    @else
                        All Records
                    @endif
                </td>
                <td><strong>Generated On:</strong> {{ now()->format('d M, Y h:i A') }}</td>
            </tr>
        </table>
    </div>

    <!-- 4. Summary KPI Boxes -->
    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Total Invoices</div>
                <div class="kpi-val text-navy">{{ $selectedParty->invoices_count }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Debit (Invoiced)</div>
                <div class="kpi-val text-navy">SAR {{ number_format($selectedParty->total_amount, 2) }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Credit (Received)</div>
                <div class="kpi-val text-success">SAR {{ number_format($selectedParty->till_received, 2) }}</div>
            </td>
            <td>
                <div class="kpi-label">Remaining Balance</div>
                <div class="kpi-val {{ $selectedParty->balance_remaining > 0 ? 'text-danger' : 'text-success' }}">
                    SAR {{ number_format(abs($selectedParty->balance_remaining), 2) }}
                    {{ $selectedParty->balance_remaining > 0 ? 'Dr' : ($selectedParty->balance_remaining < 0 ? 'Cr' : '') }}
                </div>
            </td>
        </tr>
    </table>

    <!-- 5. Chronological Statement Table -->
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 22px;">#</th>
                <th style="width: 62px;">Date</th>
                <th style="width: 78px;">Ref #</th>
                <th>Particulars (Hotels, Allotment & Narration)</th>
                <th class="text-end" style="width: 68px;">Debit (SAR)</th>
                <th class="text-end" style="width: 68px;">Credit (SAR)</th>
                <th class="text-end" style="width: 78px;">Balance (SAR)</th>
            </tr>
        </thead>
        <tbody>
            @if($fromDate && $selectedParty->opening_balance != 0)
                <tr class="opening-row">
                    <td>—</td>
                    <td>{{ \Carbon\Carbon::parse($fromDate)->format('d M, Y') }}</td>
                    <td><strong>OPENING</strong></td>
                    <td><strong>Opening Balance (Before {{ \Carbon\Carbon::parse($fromDate)->format('d M, Y') }})</strong></td>
                    <td class="text-end">—</td>
                    <td class="text-end">—</td>
                    <td class="text-end {{ $selectedParty->opening_balance > 0 ? 'text-danger' : 'text-success' }}">
                        <strong>{{ number_format(abs($selectedParty->opening_balance), 2) }} {{ $selectedParty->opening_balance > 0 ? 'Dr' : 'Cr' }}</strong>
                    </td>
                </tr>
            @endif

            @forelse($selectedParty->ledger_rows as $idx => $row)
                @if($row->kind === 'invoice')
                    @php $sale = $row->sale; @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->date }}</td>
                        <td class="text-navy"><strong>{{ $row->ref }}</strong></td>
                        <td>
                            <div><strong>{{ $sale->reservation_title ?: 'Hotel Reservation' }}</strong></div>
                            @if($sale->items->count() > 0)
                                <div class="small-muted">
                                    {{ $sale->items->map(fn($i) => $i->hotel_name . ' (' . $i->room_type . ' x ' . $i->quantity . ', ' . $i->no_of_nights . 'N)')->implode(' | ') }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end">{{ number_format($row->debit, 2) }}</td>
                        <td class="text-end">—</td>
                        <td class="text-end {{ $row->running_balance > 0 ? 'text-danger' : 'text-success' }}">
                            <strong>{{ number_format(abs($row->running_balance), 2) }} {{ $row->running_balance > 0 ? 'Dr' : ($row->running_balance < 0 ? 'Cr' : '') }}</strong>
                        </td>
                    </tr>
                @elseif($row->kind === 'payment')
                    @php $pmt = $row->payment; @endphp
                    <tr class="payment-row">
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->date }}</td>
                        <td class="text-success"><strong>{{ $row->ref }}</strong></td>
                        <td>
                            <div class="text-success">
                                <strong>Payment Received ({{ $pmt->payment_method }})</strong>
                                @if($pmt->hotelSale) &bull; Against {{ $pmt->hotelSale->invoice_number }} @endif
                                @if($pmt->reference_no) &bull; Ref: {{ $pmt->reference_no }} @endif
                            </div>
                            @if($pmt->currency === 'PKR')
                                <div class="small-muted"><strong>Paid:</strong> PKR {{ number_format($pmt->amount, 2) }} @ {{ number_format($pmt->exchange_rate, 2) }}</div>
                            @endif
                            @if($pmt->narration)
                                <div class="small-muted"><strong>Narration:</strong> {{ $pmt->narration }}</div>
                            @endif
                        </td>
                        <td class="text-end">—</td>
                        <td class="text-end text-success"><strong>{{ number_format($row->credit, 2) }}</strong></td>
                        <td class="text-end {{ $row->running_balance > 0 ? 'text-danger' : 'text-success' }}">
                            <strong>{{ number_format(abs($row->running_balance), 2) }} {{ $row->running_balance > 0 ? 'Dr' : ($row->running_balance < 0 ? 'Cr' : '') }}</strong>
                        </td>
                    </tr>
                @else
                    @php $sale = $row->sale; @endphp
                    <tr class="payment-row">
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->date }}</td>
                        <td class="text-success"><strong>{{ $row->ref }}</strong></td>
                        <td><span class="text-success"><strong>Direct Receipt on Invoice {{ $sale->invoice_number }}</strong></span></td>
                        <td class="text-end">—</td>
                        <td class="text-end text-success"><strong>{{ number_format($row->credit, 2) }}</strong></td>
                        <td class="text-end {{ $row->running_balance > 0 ? 'text-danger' : 'text-success' }}">
                            <strong>{{ number_format(abs($row->running_balance), 2) }} {{ $row->running_balance > 0 ? 'Dr' : ($row->running_balance < 0 ? 'Cr' : '') }}</strong>
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 15px;">No entries found for the selected period.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-end">Closing Totals:</td>
                <td class="text-end text-navy">SAR {{ number_format($selectedParty->total_amount, 2) }}</td>
                <td class="text-end text-success">SAR {{ number_format($selectedParty->till_received, 2) }}</td>
                <td class="text-end {{ $selectedParty->balance_remaining > 0 ? 'text-danger' : 'text-success' }}">
                    SAR {{ number_format(abs($selectedParty->balance_remaining), 2) }}
                    {{ $selectedParty->balance_remaining > 0 ? 'Dr' : ($selectedParty->balance_remaining < 0 ? 'Cr' : '') }}
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="footer-note">
        This is a computer-generated statement from Pirwani Hajj Group (Pvt.) Ltd. &mdash; All amounts are shown in Saudi Riyal (SAR).
    </div>

</body>
</html>

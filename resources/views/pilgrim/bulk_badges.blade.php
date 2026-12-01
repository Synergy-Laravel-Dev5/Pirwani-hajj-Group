<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hajji ID Badges Sheet — Booking #{{ $booking->voucher_number ?? $booking->id }} ({{ $booking->persons->count() }} Pilgrims) | Pirwani Hajj Group</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Cinzel:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/MaterialDesign-Webfont/7.2.96/css/materialdesignicons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    @php
        $pkgType = strtolower($booking->package_type ?? 'hajj');
        $appName = 'PIRWANI HAJJ GROUP';
        $agencyPhone = $booking->emergency_phone ?? ($booking->phone ?? '+92 300 0000000');
        $saudiHelpline = '911 / 1966';
        $packageYear = $booking->package_year ?? date('Y');
    @endphp

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            background-color: #0b1320;
            font-family: 'Plus Jakarta Sans', sans-serif;
            padding: 24px 16px;
            color: #0f172a;
        }

        /* ── Top Bar (Screen Only) ── */
        .no-print-bar {
            max-width: 900px;
            margin: 0 auto 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 14px 24px;
            border-radius: 14px;
            border: 1px solid #d4af37;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            flex-wrap: wrap;
            gap: 12px;
        }

        .bar-title {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .bar-title .icon-circle {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, #091322 0%, #162a4a 100%);
            color: #d4af37;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            border: 1.5px solid #d4af37;
        }

        .bar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-action {
            background: linear-gradient(135deg, #d4af37 0%, #aa8010 100%);
            color: #091322;
            border: 1px solid #fef08a;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            box-shadow: 0 4px 14px rgba(212, 175, 55, 0.35);
            transition: all 0.2s;
        }

        .btn-action:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            box-shadow: none;
        }

        .btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .btn-pdf {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: #ffffff;
            border: 1px solid #f87171;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.35);
        }

        .btn-pdf:hover {
            filter: brightness(1.15);
            transform: translateY(-1px);
            color: #ffffff;
        }

        /* ── Sheet Container (A4 2-Column Grid) ── */
        .badges-grid {
            max-width: 190mm;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 86mm);
            gap: 10mm 12mm;
            justify-content: center;
        }

        /* ── Print Styling ── */
        @media print {
            body {
                background: none !important;
                padding: 4mm 2mm;
                margin: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .badges-grid {
                max-width: 100%;
                gap: 6mm 10mm;
            }
            .badge-card {
                box-shadow: none !important;
                border: 1.5px solid #b8860b;
                page-break-inside: avoid;
            }
            @page {
                size: A4 portrait;
                margin: 6mm 6mm;
            }
        }
    </style>
    @include('pilgrim._badge_card_styles')
</head>
<body>

    <!-- ── Screen Control Bar ── -->
    <div class="no-print-bar">
        <div class="bar-title">
            <div class="icon-circle">
                <i class="mdi mdi-badge-account"></i>
            </div>
            <div>
                <strong style="font-size: 15px; color: #091322; display: flex; align-items: center; gap: 8px;">
                    Hajji ID Badges Sheet
                    <span style="font-size: 11px; font-weight: 800; background: #091322; color: #fde047; border: 1px solid #d4af37; padding: 2px 8px; border-radius: 12px;">
                        {{ $booking->persons->count() }} Badges
                    </span>
                </strong>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                    Voucher: <strong>#{{ $booking->voucher_number ?? $booking->id }}</strong> · {{ $booking->client->name ?? 'Client' }} · Ready for 2×2 A4 Card Print
                </div>
            </div>
        </div>
        <div class="bar-actions">
            <button type="button" class="btn-action btn-pdf" id="btnDownloadPdf" onclick="downloadBadgesPdf()">
                <i class="mdi mdi-file-pdf-box"></i> Download PDF
            </button>
            <button class="btn-action" onclick="window.print()">
                <i class="mdi mdi-printer"></i> Print All Badges (A4 Sheet)
            </button>
            <a href="{{ route('booking.show', $booking->id) }}" class="btn-action btn-secondary">
                <i class="mdi mdi-arrow-left"></i> Back to Booking
            </a>
        </div>
    </div>

    <!-- ── 2x2 Printable Badges Grid (A4 Layout) ── -->
    <div class="badges-grid" id="printableBadgesGrid">
        @foreach($booking->persons as $person)
            @include('pilgrim._badge_card', [
                'person' => $person,
                'booking' => $booking,
                'makkahHotel' => $makkahHotel,
                'aziziaHotel' => $aziziaHotel,
                'madinahHotel' => $madinahHotel,
                'appName' => $appName,
                'saudiHelpline' => $saudiHelpline,
                'packageYear' => $packageYear,
            ])
        @endforeach
    </div>

    <script>
        function downloadBadgesPdf() {
            const btn = document.getElementById('btnDownloadPdf');
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Preparing PDF...';
            btn.disabled = true;

            const grid = document.getElementById('printableBadgesGrid');
            const opt = {
                margin:       [4, 4, 4, 4],
                filename:     'Hajji_ID_Badges_Booking_{{ $booking->voucher_number ?? $booking->id }}.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2.2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(grid).save().then(() => {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }).catch(err => {
                console.error('PDF generation error, fallback to print:', err);
                btn.innerHTML = origHtml;
                btn.disabled = false;
                window.print();
            });
        }
    </script>
</body>
</html>

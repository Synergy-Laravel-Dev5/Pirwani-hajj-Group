<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hajji ID Badge — {{ $person->full_name }} ({{ $person->hajj_id ?? 'Badge' }}) | Pirwani Hajj Group</title>
    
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
        $hajjId = \App\Models\BookingPerson::formatHajjId($person->hajj_id) ?? ('PW27' . str_pad($person->id, 3, '0', STR_PAD_LEFT));
        $hbNumber = \App\Models\BookingPerson::formatHbNumber($person->hb_number) ?? 'HB0001';
        $epassUrl = url('/pilgrim/e-pass/' . $person->id);
        $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($epassUrl);
        
        $pilgrimPhoto = null;
        if (!empty($person->photo) && file_exists(public_path($person->photo))) {
            $pilgrimPhoto = asset($person->photo);
        } elseif (!empty($person->passport_image) && file_exists(public_path($person->passport_image))) {
            $pilgrimPhoto = asset($person->passport_image);
        }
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
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 24px 16px;
            color: #0f172a;
        }

        /* ── Top Bar (Screen Only) ── */
        .no-print-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            justify-content: center;
            background: #ffffff;
            padding: 12px 20px;
            border-radius: 12px;
            border: 1px solid #d4af37;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        }

        .btn-action {
            background: linear-gradient(135deg, #d4af37 0%, #aa8010 100%);
            color: #091322;
            border: 1px solid #fef08a;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.35);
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

        /* ── Print Styling ── */
        @media print {
            body {
                background: none !important;
                padding: 0;
                margin: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .badge-card {
                box-shadow: none !important;
                border: 1.5px solid #b8860b;
                page-break-inside: avoid;
                margin: auto;
            }
            @page {
                size: 86mm 126mm;
                margin: 0;
            }
        }
    </style>
    @include('pilgrim._badge_card_styles')
</head>
<body>

    <!-- ── Top Actions ── -->
    <div class="no-print-bar">
        <button class="btn-action" onclick="window.print()">
            <i class="mdi mdi-printer"></i> Print ID Badge
        </button>
        <button type="button" class="btn-action btn-pdf" id="btnDownloadPdf" onclick="downloadBadgePdf()">
            <i class="mdi mdi-file-pdf-box"></i> Download PDF
        </button>
        <a href="{{ route('pilgrim.epass', $person->id) }}" target="_blank" class="btn-action btn-secondary">
            <i class="mdi mdi-cellphone-link"></i> Live E-Pass
        </a>
        <a href="{{ route('pilgrim.bulk-badges', $booking->id) }}" class="btn-action btn-secondary">
            <i class="mdi mdi-badge-account-horizontal"></i> All Badges Sheet
        </a>
        <a href="{{ route('booking.show', $booking->id) }}" class="btn-action btn-secondary">
            <i class="mdi mdi-arrow-left"></i> Back to Booking
        </a>
    </div>

    <!-- ── Standard Lanyard Badge ── -->
    @include('pilgrim._badge_card', [
        'person' => $person,
        'booking' => $booking,
        'makkahHotel' => $makkahHotel,
        'aziziaHotel' => $aziziaHotel,
        'madinahHotel' => $madinahHotel,
        'appName' => $appName,
        'saudiHelpline' => $saudiHelpline,
        'packageYear' => $packageYear,
        'cardId' => 'printableBadgeCard',
    ])

    <script>
        function downloadBadgePdf() {
            const btn = document.getElementById('btnDownloadPdf');
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Preparing PDF...';
            btn.disabled = true;

            const card = document.getElementById('printableBadgeCard');
            const opt = {
                margin:       [0, 0, 0, 0],
                filename:     'Hajji_ID_{{ preg_replace("/[^A-Za-z0-9]/", "_", $person->full_name) }}_{{ $hajjId }}.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2.5, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: [86, 126], orientation: 'portrait' }
            };

            html2pdf().set(opt).from(card).save().then(() => {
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

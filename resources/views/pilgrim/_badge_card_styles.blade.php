    <style>
        /* ── Official Hajji Lanyard ID Card (86mm x 126mm) — Pirwani Logo Palette ── */
        .badge-card {
            width: 86mm;
            height: 126mm;
            background: #ffffff;
            border-radius: 10px;
            border: 2px solid #9f7d08;
            box-shadow: 0 14px 34px rgba(0, 0, 0, 0.38);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            page-break-inside: avoid;
        }

        /* Subtle Gold Seal Watermark */
        .badge-watermark {
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(circle at 50% 48%, rgba(181, 142, 23, 0.05) 0%, transparent 64%),
                repeating-linear-gradient(45deg, rgba(159, 125, 8, 0.018) 0px, rgba(159, 125, 8, 0.018) 1px, transparent 1px, transparent 10px);
            pointer-events: none;
            z-index: 1;
        }

        /* ── Top Lanyard Punch Bar + Ministry Header (Zero Overlap) ── */
        .badge-top-header {
            background: #141518;
            border-bottom: 1.5px solid #c9a84c;
            padding: 6.2mm 3mm 1.5mm;
            position: relative;
            z-index: 5;
            text-align: center;
        }

        .lanyard-hole-guide {
            position: absolute;
            top: 1.7mm;
            left: 50%;
            transform: translateX(-50%);
            width: 13mm;
            height: 2.8mm;
            border: 1px dashed rgba(212, 175, 55, 0.65);
            border-radius: 999px;
            background: #090a0c;
        }

        .badge-top-strip-text {
            color: #f3dc9b;
            font-size: 6px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            line-height: 1.1;
        }

        /* ── Brand Identity Plate ── */
        .badge-header-wrapper {
            position: relative;
            z-index: 5;
            background: #ffffff;
        }

        .badge-brand-plate {
            background: #ffffff;
            padding: 2mm 3.2mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 7px;
        }

        .badge-brand-left {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
        }

        .badge-logo-img {
            height: 31px;
            width: auto;
            max-width: 38px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .badge-brand-text {
            text-align: left;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
        }

        .badge-brand-title {
            font-family: 'Cinzel', serif;
            font-size: 10.6px;
            font-weight: 900;
            letter-spacing: 0.35px;
            text-transform: uppercase;
            color: #141518;
            line-height: 1.12;
            white-space: nowrap;
        }

        .badge-brand-reg {
            font-size: 5.5px;
            font-weight: 800;
            color: #8c6b05;
            letter-spacing: 0.15px;
            text-transform: uppercase;
            margin-top: 1.5px;
            white-space: nowrap;
        }

        .vip-ribbon-badge {
            background: #141518;
            color: #f3dc9b;
            font-size: 6.2px;
            font-weight: 900;
            padding: 2px 6px;
            border-radius: 3px;
            letter-spacing: 0.55px;
            text-transform: uppercase;
            border: 1px solid #b58e17;
            flex-shrink: 0;
        }

        /* Gold Official Hajj ID Banner */
        .badge-vip-ribbon {
            background: linear-gradient(90deg, #8e6c06 0%, #c49b24 50%, #8e6c06 100%);
            padding: 2.5px 3.2mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid #e6ca75;
            border-bottom: 1.5px solid #141518;
        }

        .vip-ribbon-title {
            font-size: 7.2px;
            font-weight: 900;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-shadow: 0 1px 1px rgba(0, 0, 0, 0.25);
        }

        .vip-ribbon-year {
            background: #141518;
            color: #f3dc9b;
            font-size: 6.4px;
            font-weight: 800;
            padding: 1px 5px;
            border-radius: 3px;
            letter-spacing: 0.4px;
        }

        /* ── Card Body ── */
        .badge-body {
            padding: 2.4mm 3mm;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 2mm;
            position: relative;
            z-index: 5;
        }

        /* Pilgrim Identity Card */
        .profile-card {
            background: #ffffff;
            border: 1px solid #dfd1a7;
            border-left: 3px solid #9f7d08;
            border-radius: 7px;
            padding: 2.2mm;
            display: flex;
            gap: 2.6mm;
            align-items: center;
            box-shadow: 0 2px 6px rgba(20, 21, 24, 0.05);
        }

        .photo-container {
            position: relative;
            flex-shrink: 0;
        }

        .photo-box {
            width: 24.5mm;
            height: 30.5mm;
            border-radius: 6px;
            border: 2px solid #9f7d08;
            object-fit: cover;
            background: #faf6ea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 900;
            color: #141518;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.14);
        }

        .verified-stamp {
            position: absolute;
            bottom: -3px;
            right: -3px;
            background: #9f7d08;
            color: #ffffff;
            border-radius: 50%;
            width: 14px;
            height: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            border: 1.5px solid #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        }

        .profile-meta {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
        }

        .id-tags-row {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 3px;
        }

        .haji-pill {
            background: #141518;
            color: #f3dc9b;
            border: 1px solid #9f7d08;
            font-size: 7.6px;
            font-weight: 900;
            padding: 1.2px 5.5px;
            border-radius: 3px;
            display: inline-block;
            letter-spacing: 0.4px;
        }

        .hb-pill {
            background: #faf6ea;
            color: #7c5e04;
            border: 1px solid #c9a84c;
            font-size: 7.6px;
            font-weight: 900;
            padding: 1.2px 5.5px;
            border-radius: 3px;
            display: inline-block;
            letter-spacing: 0.3px;
        }

        .pax-name {
            font-size: 10.6px;
            font-weight: 900;
            color: #141518;
            line-height: 1.18;
            margin-bottom: 3px;
            padding-bottom: 3px;
            border-bottom: 1px solid #efe6c8;
            text-transform: uppercase;
            word-break: break-word;
        }

        .pax-details-grid {
            display: flex;
            flex-direction: column;
            gap: 2.5px;
        }

        .pax-kv {
            font-size: 7.6px;
            color: #4b5563;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pax-kv strong {
            color: #141518;
            font-weight: 800;
        }

        .pax-kv-split {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            font-size: 7.6px;
            color: #4b5563;
            line-height: 1.25;
        }

        .pax-kv-split strong {
            color: #141518;
            font-weight: 800;
        }

        .gender-chip {
            display: inline-block;
            font-weight: 800;
            font-size: 7.2px;
            padding: 0.5px 5px;
            border-radius: 3px;
            text-transform: uppercase;
            background: #faf6ea;
            color: #141518;
            border: 1px solid #d4af37;
        }

        /* ── Accommodation & Rooming Card ── */
        .hotel-summary-box {
            background: #ffffff;
            border: 1px solid #dfd1a7;
            border-radius: 7px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(20, 21, 24, 0.04);
        }

        .hotel-box-header {
            background: #faf6ea;
            border-bottom: 1px solid #e7d9b0;
            padding: 1.4mm 2.4mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 6.8px;
            font-weight: 900;
            color: #141518;
            text-transform: uppercase;
            letter-spacing: 0.45px;
        }

        .hotel-box-header-tag {
            color: #8c6b05;
            font-weight: 900;
        }

        .hotel-rows-wrap {
            padding: 1.3mm 2.2mm;
        }

        .hotel-row {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 7.4px;
            padding: 2.2px 0;
            border-bottom: 1px dashed #ece2c6;
        }

        .hotel-row:last-child {
            border-bottom: none;
        }

        .hotel-loc-tag {
            font-weight: 900;
            font-size: 6.3px;
            text-transform: uppercase;
            padding: 1.5px 4px;
            border-radius: 3px;
            width: 14.5mm;
            text-align: center;
            flex-shrink: 0;
            letter-spacing: 0.25px;
            background: #141518;
            color: #f3dc9b;
            border: 1px solid #9f7d08;
        }

        .hotel-loc-tag.loc-azizia {
            background: #faf6ea;
            color: #7c5e04;
            border: 1px solid #c9a84c;
        }

        .hotel-loc-tag.loc-madinah {
            background: #8c6b05;
            color: #ffffff;
            border: 1px solid #755803;
        }

        .hotel-name-trunc {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-weight: 800;
            color: #141518;
            font-size: 7.3px;
        }

        .room-badge {
            background: #141518;
            color: #f3dc9b;
            border: 1px solid #9f7d08;
            font-weight: 800;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 6.7px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .room-badge-pending {
            background: #faf6ea;
            color: #8c6b05;
            border: 1px solid #d4af37;
            font-weight: 800;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 6.5px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* ── QR + Live E-Pass Box ── */
        .qr-emergency-row {
            display: flex;
            gap: 2.5mm;
            align-items: center;
            background: #faf6ea;
            border: 1px solid #dfd1a7;
            border-radius: 7px;
            padding: 1.8mm 2.2mm;
        }

        .qr-img {
            width: 15.5mm;
            height: 15.5mm;
            border-radius: 4px;
            border: 1.5px solid #9f7d08;
            padding: 1px;
            background: #ffffff;
            flex-shrink: 0;
        }

        .qr-text-col {
            flex: 1;
            font-size: 7px;
            color: #4b5563;
            line-height: 1.28;
            min-width: 0;
        }

        .qr-text-col strong {
            font-size: 7.9px;
            color: #141518;
            display: block;
            margin-bottom: 1.5px;
            text-transform: uppercase;
            font-weight: 900;
            letter-spacing: 0.25px;
        }

        .verified-pill {
            background: #141518;
            color: #f3dc9b;
            border: 1px solid #9f7d08;
            font-weight: 800;
            padding: 1.2px 5.5px;
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            margin-top: 2.5px;
            font-size: 6.4px;
            letter-spacing: 0.35px;
            text-transform: uppercase;
        }

        /* ── Footer ── */
        .badge-footer {
            background: #141518;
            color: #e5e7eb;
            text-align: center;
            padding: 1.7mm 3mm;
            font-size: 6.8px;
            font-weight: 700;
            letter-spacing: 0.4px;
            border-top: 1.5px solid #c9a84c;
            position: relative;
            z-index: 5;
        }

        .badge-footer strong {
            color: #f3dc9b;
            font-weight: 800;
        }
    </style>

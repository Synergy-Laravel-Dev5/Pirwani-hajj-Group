@php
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

    $genderRaw = ucfirst(strtolower(trim((string) ($person->gender ?: 'Male'))));
    $isFemale = strtolower($genderRaw) === 'female';
    $bloodGroup = !empty($person->blood_group) ? strtoupper(trim((string) $person->blood_group)) : null;

    $allocs = $person->relationLoaded('roomAllocations') ? $person->roomAllocations : collect();
    $resolveStageRoom = function (string $locKey, $bookingHotel) use ($allocs, $person): array {
        $alloc = $allocs->first(function ($ra) use ($locKey) {
            return strtolower(trim((string) ($ra->location ?? ''))) === $locKey;
        });
        $hotelName = $alloc?->hotel_name ?: ($bookingHotel?->hotel_name ?? null);
        $rawRoom = $alloc?->room_number ?: ($bookingHotel?->room_number ?? null);

        if (empty($rawRoom) && strtolower(trim((string) ($person->location ?? ''))) === $locKey) {
            $rawRoom = $person->room_number;
        }

        $cleanRoom = trim((string) ($rawRoom ?? ''));
        $isPending = empty($cleanRoom) || in_array(strtoupper($cleanRoom), ['PENDING', 'UNASSIGNED', '—', '-'], true);

        return [
            'hotel' => $hotelName,
            'room' => $isPending ? 'PENDING' : $cleanRoom,
            'is_pending' => $isPending,
        ];
    };

    $makkahInfo = $makkahHotel ? $resolveStageRoom('makkah', $makkahHotel) : null;
    $aziziaInfo = $aziziaHotel ? $resolveStageRoom('azizia', $aziziaHotel) : null;
    $madinahInfo = $madinahHotel ? $resolveStageRoom('madinah', $madinahHotel) : null;

    $voucherNo = $booking->voucher_number ?? $booking->id;
@endphp

<div class="badge-card" @if(!empty($cardId)) id="{{ $cardId }}" @endif>
    <div class="badge-watermark"></div>

    <!-- Top Lanyard Punch Bar + Ministry Strip -->
    <div class="badge-top-header">
        <div class="lanyard-hole-guide"></div>
        <div class="badge-top-strip-text">
            PAKISTAN HAJJ MISSION · MINISTRY OF RELIGIOUS AFFAIRS
        </div>
    </div>

    <!-- Pirwani Header + Gold Hajj ID Ribbon -->
    <div class="badge-header-wrapper">
        <div class="badge-brand-plate">
            <div class="badge-brand-left">
                <img src="{{ asset('assets/images/PIRWANI PNG FILE.png') }}" alt="Pirwani Hajj Group" class="badge-logo-img" onerror="this.src='{{ asset('assets/images/logo.png') }}'">
                <div class="badge-brand-text">
                    <div class="badge-brand-title">{{ $appName }}</div>
                    <div class="badge-brand-reg">G.L. #2990 · REG. #4171 · MUNAZZAM #3109</div>
                </div>
            </div>
            <span class="vip-ribbon-badge">OFFICIAL</span>
        </div>
        <div class="badge-vip-ribbon">
            <span class="vip-ribbon-title">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="4" y="4" width="16" height="16" rx="2" fill="#141518" stroke="#f3dc9b" stroke-width="2"/>
                    <rect x="4" y="8" width="16" height="2.5" fill="#f3dc9b"/>
                    <rect x="10.5" y="13" width="3" height="7" fill="#d4af37"/>
                </svg>
                HAJJ ID CARD · {{ $packageYear }}
            </span>
            <span class="vip-ribbon-year">VOUCHER #{{ $voucherNo }}</span>
        </div>
    </div>

    <!-- Body -->
    <div class="badge-body">
        <!-- Pilgrim Identity Card -->
        <div class="profile-card">
            <div class="photo-container">
                @if($pilgrimPhoto)
                    <img src="{{ $pilgrimPhoto }}" alt="{{ $person->full_name }}" class="photo-box">
                @else
                    <div class="photo-box">
                        {{ strtoupper(substr($person->full_name, 0, 1) ?: 'P') }}
                    </div>
                @endif
                <div class="verified-stamp" title="Verified Pilgrim">
                    <i class="mdi mdi-check"></i>
                </div>
            </div>

            <div class="profile-meta">
                <div class="id-tags-row">
                    <span class="haji-pill">{{ $hajjId }}</span>
                    <span class="hb-pill">{{ $hbNumber }}</span>
                </div>

                <div class="pax-name" title="{{ $person->full_name }}">{{ $person->full_name }}</div>

                <div class="pax-details-grid">
                    @if($person->father_name)
                        <div class="pax-kv" title="{{ $person->father_name }}">
                            <span>{{ $isFemale ? 'D/O / W/O:' : 'S/O:' }}</span>
                            <strong>{{ $person->father_name }}</strong>
                        </div>
                    @endif
                    <div class="pax-kv">
                        <span>Passport:</span>
                        <strong>{{ $person->passport_number ?? ($booking->passport_number ?? '—') }}</strong>
                    </div>
                    <div class="pax-kv-split">
                        <span>
                            Gender:
                            <span class="gender-chip">{{ $genderRaw }}</span>
                        </span>
                        <span style="white-space: nowrap;">
                            Origin: <strong>{{ $person->city ?? 'Pakistan' }}</strong>
                        </span>
                    </div>
                    @if($bloodGroup)
                        <div class="pax-kv">
                            <span>Blood Group:</span>
                            <strong style="color:#991b1b;">{{ $bloodGroup }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Accommodation & Rooming Card -->
        <div class="hotel-summary-box">
            <div class="hotel-box-header">
                <span><i class="mdi mdi-office-building-outline"></i> Accommodation &amp; Rooming</span>
                <span class="hotel-box-header-tag">{{ $booking->camp ? strtoupper($booking->camp) : 'KSA STAY' }}</span>
            </div>
            <div class="hotel-rows-wrap">
                @if($makkahInfo)
                    <div class="hotel-row">
                        <span class="hotel-loc-tag">MAKKAH</span>
                        <span class="hotel-name-trunc" title="{{ $makkahInfo['hotel'] }}">{{ $makkahInfo['hotel'] ?? 'Designated Hotel' }}</span>
                        <span class="{{ $makkahInfo['is_pending'] ? 'room-badge-pending' : 'room-badge' }}">
                            {{ $makkahInfo['is_pending'] ? 'PENDING' : 'Rm: ' . $makkahInfo['room'] }}
                        </span>
                    </div>
                @endif

                @if($aziziaInfo)
                    <div class="hotel-row">
                        <span class="hotel-loc-tag loc-azizia">AZIZIA</span>
                        <span class="hotel-name-trunc" title="{{ $aziziaInfo['hotel'] }}">{{ $aziziaInfo['hotel'] ?? 'Azizia Stay' }}</span>
                        <span class="{{ $aziziaInfo['is_pending'] ? 'room-badge-pending' : 'room-badge' }}">
                            {{ $aziziaInfo['is_pending'] ? 'PENDING' : 'Rm: ' . $aziziaInfo['room'] }}
                        </span>
                    </div>
                @endif

                @if($madinahInfo)
                    <div class="hotel-row">
                        <span class="hotel-loc-tag loc-madinah">MADINAH</span>
                        <span class="hotel-name-trunc" title="{{ $madinahInfo['hotel'] }}">{{ $madinahInfo['hotel'] ?? 'Designated Hotel' }}</span>
                        <span class="{{ $madinahInfo['is_pending'] ? 'room-badge-pending' : 'room-badge' }}">
                            {{ $madinahInfo['is_pending'] ? 'PENDING' : 'Rm: ' . $madinahInfo['room'] }}
                        </span>
                    </div>
                @endif

                @if(!$makkahInfo && !$aziziaInfo && !$madinahInfo)
                    <div class="hotel-row">
                        <span class="hotel-name-trunc" style="color:#6b7280; text-align:center;">
                            Hotel &amp; room allocation details available on Live E-Pass
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <!-- QR Verification & Live E-Pass -->
        <div class="qr-emergency-row">
            <img src="{{ $qrCodeUrl }}" alt="Scan Live Pass" class="qr-img">
            <div class="qr-text-col">
                <strong>Scan for Live E-Pass</strong>
                <div>Live Flight · Hotel Maps · Support</div>
                <div class="verified-pill">
                    <i class="mdi mdi-shield-check"></i> Official Hajj E-Pass
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="badge-footer">
        VOUCHER <strong>#{{ $voucherNo }}</strong> · KSA EMERGENCY: <strong>{{ $saudiHelpline }}</strong>
    </div>
</div>

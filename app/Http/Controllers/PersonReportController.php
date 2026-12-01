<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\Package;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class PersonReportController extends Controller
{
    use AuthorizesRequests;
    private function getFilteredPersons(Request $request)
    {
        $search     = $request->get('search');
        $gender     = $request->get('gender', 'all');
        $maktab     = $request->get('maktab', 'all');
        $packageId  = $request->get('package_id');

        // Query BookingPerson with active bookings
        $query = BookingPerson::with(['booking.client', 'booking.company', 'booking.package'])
            ->whereHas('booking', function ($q) {
                $q->whereNull('deleted_at')->whereNotIn('status', ['cancelled', 'rejected']);
            });

        // Search Filter
        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'LIKE', $term)
                  ->orWhere('given_name', 'LIKE', $term)
                  ->orWhere('surname', 'LIKE', $term)
                  ->orWhere('father_name', 'LIKE', $term)
                  ->orWhere('passport_number', 'LIKE', $term)
                  ->orWhere('cnic', 'LIKE', $term)
                  ->orWhere('phone', 'LIKE', $term)
                  ->orWhere('hajj_id', 'LIKE', $term)
                  ->orWhere('hb_number', 'LIKE', $term)
                  ->orWhereHas('booking', function ($bq) use ($term) {
                      $bq->where('voucher_number', 'LIKE', $term)
                         ->orWhere('camp', 'LIKE', $term)
                         ->orWhereHas('client', function ($cq) use ($term) {
                             $cq->where('name', 'LIKE', $term)->orWhere('phone', 'LIKE', $term);
                         })
                         ->orWhereHas('company', function ($comQ) use ($term) {
                             $comQ->where('company_name', 'LIKE', $term);
                         });
                  });
            });
        }

        // Gender Filter
        if (!empty($gender) && $gender !== 'all') {
            $query->whereRaw('LOWER(gender) = ?', [strtolower($gender)]);
        }

        // Maktab / Camp Filter
        if (!empty($maktab) && $maktab !== 'all') {
            $query->whereHas('booking', function ($bq) use ($maktab) {
                if ($maktab === 'maktab_a') {
                    $bq->where(function ($sub) {
                        $sub->where(function ($q) {
                            $q->whereNotNull('camp')->where('camp', '!=', '')
                              ->where(function ($c) {
                                  $c->where('camp', 'LIKE', '%Maktab A%')
                                    ->orWhere('camp', 'LIKE', '%Zone 1%')
                                    ->orWhere('camp', 'LIKE', '%Zone 2%');
                              })
                              ->where('camp', 'NOT LIKE', '%Maktab C%')
                              ->where('camp', 'NOT LIKE', '%Zone 5%');
                        })->orWhere(function ($q) {
                            $q->where(function ($empty) {
                                $empty->whereNull('camp')->orWhere('camp', '');
                            })->whereHas('package', function ($pq) {
                                $pq->where(function ($pSub) {
                                    $pSub->where('camp_category', '=', 'A')
                                         ->orWhere('camp_category', 'LIKE', 'A (%')
                                         ->orWhere('camp_zone', 'LIKE', '%ZONE 1%')
                                         ->orWhere('camp_zone', 'LIKE', '%ZONE 2%');
                                })->where('camp_category', 'NOT LIKE', '%C%');
                            });
                        });
                    });
                } elseif ($maktab === 'maktab_c') {
                    $bq->where(function ($sub) {
                        $sub->where(function ($q) {
                            $q->whereNotNull('camp')->where('camp', '!=', '')
                              ->where(function ($c) {
                                  $c->where('camp', 'LIKE', '%Maktab C%')
                                    ->orWhere('camp', 'LIKE', '%Zone 5%');
                              })
                              ->where('camp', 'NOT LIKE', '%Maktab A%')
                              ->where('camp', 'NOT LIKE', '%Zone 1%')
                              ->where('camp', 'NOT LIKE', '%Zone 2%');
                        })->orWhere(function ($q) {
                            $q->where(function ($empty) {
                                $empty->whereNull('camp')->orWhere('camp', '');
                            })->whereHas('package', function ($pq) {
                                $pq->where(function ($pSub) {
                                    $pSub->where('camp_category', '=', 'C')
                                         ->orWhere('camp_category', 'LIKE', 'C (%')
                                         ->orWhere('camp_zone', 'LIKE', '%ZONE 5%');
                                })->where('camp_category', 'NOT LIKE', '%A%');
                            });
                        });
                    });
                } elseif ($maktab === 'combo') {
                    $bq->where(function ($sub) {
                        $sub->where('camp', 'LIKE', '%Combo%')
                            ->orWhere('camp', 'LIKE', '%A & C%')
                            ->orWhereHas('package', function ($pq) {
                                $pq->where('camp_category', 'LIKE', '%Combo%')
                                   ->orWhere('camp_category', 'LIKE', '%A & C%')
                                   ->orWhere('camp_category', 'LIKE', '%C /A%');
                            });
                    });
                } else {
                    $term = '%' . $maktab . '%';
                    $bq->where('camp', 'LIKE', $term);
                }
            });
        }

        // Package Filter
        if (!empty($packageId) && $packageId !== 'all') {
            $query->whereHas('booking', function ($bq) use ($packageId) {
                $bq->where('package_id', $packageId);
            });
        }

        $persons = $query->orderBy('booking_id', 'desc')->orderBy('id', 'asc')->get();

        // KPI Statistics
        $totalPersons   = $persons->count();
        $maleCount      = $persons->filter(fn($p) => strtolower($p->gender ?? '') === 'male')->count();
        $femaleCount    = $persons->filter(fn($p) => strtolower($p->gender ?? '') === 'female')->count();
        $passportCount  = $persons->filter(fn($p) => !empty($p->passport_number) && trim($p->passport_number) !== '-')->count();
        $cnicCount      = $persons->filter(fn($p) => !empty($p->cnic) && trim($p->cnic) !== '-')->count();
        $photoCount     = $persons->filter(fn($p) => !empty($p->photo))->count();

        // Dropdown Data (cached for performance)
        $packages = \Illuminate\Support\Facades\Cache::remember('person_report_packages', 300, function () {
            return Package::latest()->get();
        });
        $distinctCamps = \Illuminate\Support\Facades\Cache::remember('person_report_distinct_camps', 180, function () {
            return Booking::whereNotNull('camp')->where('camp', '!=', '')->distinct()->pluck('camp')->toArray();
        });

        return compact(
            'persons',
            'totalPersons',
            'maleCount',
            'femaleCount',
            'passportCount',
            'cnicCount',
            'photoCount',
            'packages',
            'distinctCamps',
            'search',
            'gender',
            'maktab',
            'packageId'
        );
    }

    public function index(Request $request)
    {
        $this->authorize('person_report_view');
        $data = $this->getFilteredPersons($request);

        return view('reports.person', $data);
    }

    private function parseVisibleColumns(Request $request): ?array
    {
        if (!$request->has('columns')) {
            return null;
        }
        $raw = trim((string) $request->get('columns'));
        if ($raw === 'none' || $raw === '') {
            return [];
        }
        return array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            fn($v) => $v !== '' && $v !== 'action'
        ));
    }

    private function resolvePhotoPath(?string $photoPath): ?string
    {
        if (empty($photoPath)) {
            return null;
        }
        $clean = ltrim($photoPath, '/\\');
        $candidates = [
            public_path($clean),
            $clean,
            $photoPath,
            public_path('uploads/' . $clean),
            public_path('storage/' . $clean),
            storage_path('app/public/' . $clean),
            storage_path('app/' . $clean),
            base_path($clean),
        ];
        foreach ($candidates as $cand) {
            if (!empty($cand) && file_exists($cand) && is_file($cand)) {
                return $cand;
            }
        }
        return null;
    }

    /**
     * Create or reuse a lightweight cached JPEG thumbnail so DomPDF & Excel never exhaust memory on full-res photos.
     */
    private function getFastThumbnail(?string $photoPath, string $thumbDir, int $maxW = 80, int $maxH = 95): ?string
    {
        $fullPath = $this->resolvePhotoPath($photoPath);
        if (!$fullPath) {
            return null;
        }

        $ext       = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $supported = ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp', 'png', 'webp', 'gif', 'bmp'];
        if (!in_array($ext, $supported, true)) {
            return $fullPath;
        }

        $mtime     = filemtime($fullPath);
        $fileSize  = filesize($fullPath);
        $hash      = md5($fullPath . '_' . $mtime . "_{$maxW}x{$maxH}");
        $thumbPath = $thumbDir . '/' . $hash . '.jpg';

        if (file_exists($thumbPath) && filesize($thumbPath) > 0) {
            return $thumbPath;
        }

        if ($fileSize <= 25600 && in_array($ext, ['jpg', 'jpeg'], true)) {
            return $fullPath;
        }

        try {
            $info      = @getimagesize($fullPath);
            $imageType = $info ? ($info[2] ?? null) : null;
            $srcImg    = null;

            if ($imageType === IMAGETYPE_JPEG || in_array($ext, ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp'], true)) {
                $srcImg = @imagecreatefromjpeg($fullPath);
            } elseif ($imageType === IMAGETYPE_PNG || $ext === 'png') {
                $srcImg = @imagecreatefrompng($fullPath);
            } elseif ($imageType === IMAGETYPE_WEBP || $ext === 'webp') {
                $srcImg = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fullPath) : null;
            } elseif ($imageType === IMAGETYPE_GIF || $ext === 'gif') {
                $srcImg = @imagecreatefromgif($fullPath);
            } elseif ((defined('IMAGETYPE_BMP') && $imageType === IMAGETYPE_BMP) || $ext === 'bmp') {
                $srcImg = function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($fullPath) : null;
            }

            if (!$srcImg && function_exists('imagecreatefromstring')) {
                $rawContent = @file_get_contents($fullPath);
                if ($rawContent) {
                    $srcImg = @imagecreatefromstring($rawContent);
                }
            }

            if (!$srcImg) {
                return $fullPath;
            }

            $w = imagesx($srcImg);
            $h = imagesy($srcImg);
            if ($w <= 0 || $h <= 0) {
                imagedestroy($srcImg);
                return $fullPath;
            }

            $ratio  = min($maxW / $w, $maxH / $h, 1.0);
            $newW   = max(1, (int) round($w * $ratio));
            $newH   = max(1, (int) round($h * $ratio));
            $dstImg = imagecreatetruecolor($newW, $newH);
            $white  = imagecolorallocate($dstImg, 255, 255, 255);
            imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $white);

            imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $w, $h);
            imagejpeg($dstImg, $thumbPath, 80);

            imagedestroy($srcImg);
            imagedestroy($dstImg);

            if (file_exists($thumbPath) && filesize($thumbPath) > 0) {
                return $thumbPath;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('PersonReportController thumbnail failed: ' . $e->getMessage());
        }

        return $fullPath;
    }

    private function colLetter(int $colIndex): string
    {
        $letters = '';
        while ($colIndex > 0) {
            $mod = ($colIndex - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $colIndex = (int) (($colIndex - $mod) / 26);
        }
        return $letters;
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('person_report_export');
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredPersons($request);
        $visibleCols = $this->parseVisibleColumns($request);
        $data['visibleColumns'] = $visibleCols;

        $showPictures = ($visibleCols === null || in_array('picture', $visibleCols, true));
        if ($showPictures) {
            $thumbDir = storage_path('app/temp_thumbnails');
            if (!is_dir($thumbDir)) {
                @mkdir($thumbDir, 0777, true);
            }
            foreach ($data['persons'] as $person) {
                if (!empty($person->photo)) {
                    $person->thumb_photo = $this->getFastThumbnail($person->photo, $thumbDir, 80, 95);
                }
            }
        }

        $paperOrientation = ($visibleCols === null || count($visibleCols) > 7) ? 'landscape' : 'portrait';
        $data['paperOrientation'] = $paperOrientation;

        $pdf = Pdf::loadView('reports.person_pdf', $data);
        $pdf->setPaper('A4', $paperOrientation);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isFontSubsettingEnabled', true);
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('dpi', 96);

        $maktabPart = (!empty($data['maktab']) && $data['maktab'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['maktab'])) : '';
        $genderPart = (!empty($data['gender']) && $data['gender'] !== 'all') ? '_' . strtoupper($data['gender']) : '';
        $fileName = 'Official_Person_Manifest' . $maktabPart . $genderPart . '_' . date('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('person_report_export');
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredPersons($request);
        $persons = $data['persons'];
        $visibleCols = $this->parseVisibleColumns($request);

        $defaultCols = ['sr', 'picture', 'hajj-id', 'hb', 'name', 'gender', 'passport', 'cnic', 'phone', 'voucher', 'package', 'maktab'];
        $showCol = function (string $key) use ($visibleCols, $defaultCols): bool {
            if ($visibleCols === null) {
                return in_array($key, $defaultCols, true);
            }
            return in_array($key, $visibleCols, true);
        };

        $allCols = [
            'sr'           => ['label' => 'SR',                    'width' => 6,  'html_width' => '40px',  'align' => 'center'],
            'picture'      => ['label' => 'PICTURE',               'width' => 10, 'html_width' => '65px',  'align' => 'center'],
            'hajj-id'      => ['label' => 'HAJJ ID',               'width' => 14, 'html_width' => '90px',  'align' => 'center'],
            'hb'           => ['label' => 'HB NUMBER',             'width' => 12, 'html_width' => '80px',  'align' => 'center'],
            'name'         => ['label' => 'FULL NAME',             'width' => 28, 'html_width' => '200px', 'align' => 'left'],
            'given-name'   => ['label' => 'GIVEN NAME',            'width' => 18, 'html_width' => '130px', 'align' => 'left'],
            'surname'      => ['label' => 'SURNAME',               'width' => 18, 'html_width' => '130px', 'align' => 'left'],
            'father-name'  => ['label' => 'HUSBAND / FATHER NAME', 'width' => 24, 'html_width' => '160px', 'align' => 'left'],
            'gender'       => ['label' => 'GENDER',                'width' => 11, 'html_width' => '75px',  'align' => 'center'],
            'dob'          => ['label' => 'DOB',                   'width' => 13, 'html_width' => '90px',  'align' => 'center'],
            'passport'     => ['label' => 'PASSPORT NO',           'width' => 16, 'html_width' => '110px', 'align' => 'center'],
            'passport-doi' => ['label' => 'DATE OF ISSUE',         'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'passport-exp' => ['label' => 'PASSPORT EXPIRY',       'width' => 15, 'html_width' => '95px',  'align' => 'center'],
            'cnic'         => ['label' => 'CNIC',                  'width' => 18, 'html_width' => '125px', 'align' => 'center'],
            'phone'        => ['label' => 'PHONE / CONTACT',       'width' => 16, 'html_width' => '110px', 'align' => 'center'],
            'voucher'      => ['label' => 'VOUCHER / REF',         'width' => 15, 'html_width' => '100px', 'align' => 'center'],
            'client'       => ['label' => 'CLIENT / GROUP',        'width' => 22, 'html_width' => '150px', 'align' => 'left'],
            'package'      => ['label' => 'PACKAGE',               'width' => 24, 'html_width' => '160px', 'align' => 'left'],
            'maktab'       => ['label' => 'MAKTAB / CAMP',         'width' => 18, 'html_width' => '120px', 'align' => 'center'],
        ];

        $activeCols = [];
        foreach ($allCols as $ck => $cdef) {
            if ($showCol($ck)) {
                $activeCols[$ck] = $cdef;
            }
        }
        if (empty($activeCols)) {
            foreach ($defaultCols as $dk) {
                $activeCols[$dk] = $allCols[$dk];
            }
        }

        $maktabLabel = strtoupper((string) ($data['maktab'] ?: 'ALL'));
        $genderLabel = strtoupper((string) ($data['gender'] ?: 'ALL'));
        $maktabPart = (!empty($data['maktab']) && $data['maktab'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['maktab'])) : '';
        $genderPart = (!empty($data['gender']) && $data['gender'] !== 'all') ? '_' . strtoupper($data['gender']) : '';
        $baseFilePart = 'Official_Person_Manifest' . $maktabPart . $genderPart . '_' . date('Ymd_His');
        $filterSummary = 'Generated: ' . date('d M Y, h:i A') . ' | Maktab: ' . $maktabLabel . ' | Gender: ' . $genderLabel . ' | Total: ' . $data['totalPersons'];

        $kpis = [
            ['label' => 'Total Pilgrims',     'val' => number_format($data['totalPersons'])],
            ['label' => 'Male Pilgrims',      'val' => number_format($data['maleCount'])],
            ['label' => 'Female Pilgrims',    'val' => number_format($data['femaleCount'])],
            ['label' => 'Passports Recorded', 'val' => number_format($data['passportCount'])],
        ];

        $storageDir = storage_path('app');
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }
        $tempDir  = (is_dir($storageDir) && is_writable($storageDir)) ? $storageDir : sys_get_temp_dir();
        $thumbDir = $tempDir . '/temp_thumbnails';
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0777, true);
        }

        if (class_exists(\ZipArchive::class)) {
            $xlsxResponse = $this->buildPersonXlsxResponse($persons, $activeCols, $filterSummary, $kpis, $baseFilePart, $tempDir, $thumbDir);
            if ($xlsxResponse !== null) {
                return $xlsxResponse;
            }
        }

        return $this->buildPersonMhtmlResponse($persons, $activeCols, $filterSummary, $kpis, $baseFilePart, $tempDir, $thumbDir);
    }

    private function buildPersonXlsxResponse($persons, array $activeCols, string $filterSummary, array $kpis, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        try {
            $colKeys  = array_keys($activeCols);
            $colCount = count($activeCols);
            $lastCol  = $this->colLetter($colCount);

            $tempZipPath = $tempDir . '/person_manifest_' . uniqid() . '.xlsx';
            @unlink($tempZipPath);

            $zip = new \ZipArchive();
            if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                return null;
            }

            $xmlEscape = fn($v) => htmlspecialchars((string) $v, ENT_XML1, 'UTF-8');

            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Default Extension="jpg" ContentType="image/jpeg"/>
  <Default Extension="jpeg" ContentType="image/jpeg"/>
  <Default Extension="png" ContentType="image/png"/>
  <Default Extension="gif" ContentType="image/gif"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>
</Types>');

            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Pilgrims Manifest" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>
</Relationships>');

            $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="8">
    <font><name val="Arial"/><sz val="10"/></font>
    <font><name val="Arial"/><sz val="13"/><b/><color rgb="FFF3DC9B"/></font>
    <font><name val="Arial"/><sz val="9.5"/><i/><color rgb="FF475569"/></font>
    <font><name val="Arial"/><sz val="8.5"/><b/><color rgb="FF64748B"/></font>
    <font><name val="Arial"/><sz val="10.5"/><b/><color rgb="FF000000"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF1E3A8A"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF9D174D"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF0F172A"/></font>
  </fonts>
  <fills count="6">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF071527"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FF000000"/></left>
      <right style="thin"><color rgb="FF000000"/></right>
      <top style="thin"><color rgb="FF000000"/></top>
      <bottom style="thin"><color rgb="FF000000"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="14">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="7" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="7" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="6" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
  </cellXfs>
</styleSheet>');

            $mergeCells     = [];
            $drawingsXmlArr = [];
            $drawingRelsArr = [];
            $mediaCount     = 0;

            $rowsXml = '';
            $rowsXml .= '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $xmlEscape('PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL BOOKING PERSON & PILGRIM MANIFEST') . '</t></is></c></row>';
            $mergeCells[] = "A1:{$lastCol}1";

            $rowsXml .= '<row r="2" ht="20" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . $xmlEscape($filterSummary) . '</t></is></c></row>';
            $mergeCells[] = "A2:{$lastCol}2";
            $rowsXml .= '<row r="3" ht="8" customHeight="1"/>';

            $kpiCount = count($kpis);
            $step = $colCount / $kpiCount;
            $row4Cells = '';
            $row5Cells = '';
            for ($k = 0; $k < $kpiCount; $k++) {
                $sIdx = (int) floor($k * $step) + 1;
                $eIdx = ($k === $kpiCount - 1) ? $colCount : (int) floor(($k + 1) * $step);
                if ($eIdx < $sIdx) {
                    $eIdx = $sIdx;
                }
                $sLetter = $this->colLetter($sIdx);
                $eLetter = $this->colLetter($eIdx);
                if ($sLetter !== $eLetter) {
                    $mergeCells[] = "{$sLetter}4:{$eLetter}4";
                    $mergeCells[] = "{$sLetter}5:{$eLetter}5";
                }
                $row4Cells .= '<c r="' . $sLetter . '4" s="3" t="inlineStr"><is><t>' . $xmlEscape($kpis[$k]['label']) . '</t></is></c>';
                $row5Cells .= '<c r="' . $sLetter . '5" s="4" t="inlineStr"><is><t>' . $xmlEscape($kpis[$k]['val']) . '</t></is></c>';
            }
            $rowsXml .= '<row r="4" ht="18" customHeight="1">' . $row4Cells . '</row>';
            $rowsXml .= '<row r="5" ht="22" customHeight="1">' . $row5Cells . '</row>';
            $rowsXml .= '<row r="6" ht="10" customHeight="1"/>';

            $headerRowNum = 7;
            $thCells = '';
            foreach ($colKeys as $ci => $ck) {
                $cLetter = $this->colLetter($ci + 1);
                $sId = ($activeCols[$ck]['align'] === 'left') ? 6 : 5;
                $thCells .= '<c r="' . $cLetter . $headerRowNum . '" s="' . $sId . '" t="inlineStr"><is><t>' . $xmlEscape($activeCols[$ck]['label']) . '</t></is></c>';
            }
            $rowsXml .= '<row r="' . $headerRowNum . '" ht="28" customHeight="1">' . $thCells . '</row>';

            $curRow = 8;
            $sr = 1;
            $picColIdx = array_search('picture', $colKeys);

            foreach ($persons as $p) {
                if ($picColIdx !== false && !empty($p->photo)) {
                    $photoPath = $this->getFastThumbnail($p->photo, $thumbDir, 90, 110);
                    if ($photoPath && file_exists($photoPath)) {
                        $mediaCount++;
                        $rawExt = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION)) ?: 'jpg';
                        $ext = in_array($rawExt, ['jfif', 'pjpeg', 'pjp']) ? 'jpg' : $rawExt;
                        $mediaName = "image{$mediaCount}.{$ext}";
                        $zip->addFile($photoPath, "xl/media/{$mediaName}");
                        $drawingRelsArr[] = '<Relationship Id="rId' . $mediaCount . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $mediaName . '"/>';

                        $r0 = $curRow - 1;
                        $c0 = $picColIdx;
                        $drawingsXmlArr[] = '  <xdr:oneCellAnchor>
    <xdr:from>
      <xdr:col>' . $c0 . '</xdr:col>
      <xdr:colOff>76200</xdr:colOff>
      <xdr:row>' . $r0 . '</xdr:row>
      <xdr:rowOff>38100</xdr:rowOff>
    </xdr:from>
    <xdr:ext cx="342900" cy="400050"/>
    <xdr:pic>
      <xdr:nvPicPr>
        <xdr:cNvPr id="' . ($mediaCount + 1) . '" name="Photo ' . $mediaCount . '"/>
        <xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>
      </xdr:nvPicPr>
      <xdr:blipFill>
        <a:blip r:embed="rId' . $mediaCount . '"/>
        <a:stretch><a:fillRect/></a:stretch>
      </xdr:blipFill>
      <xdr:spPr>
        <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
      </xdr:spPr>
    </xdr:pic>
    <xdr:clientData/>
  </xdr:oneCellAnchor>';
                    }
                }

                $booking = $p->booking;
                $campName = $booking ? ($booking->camp ?: ($booking->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : 'Standard Camp')) : '—';
                $pkgTitle = $booking && $booking->package ? ($booking->package->package_title ?: $booking->package->name) : ($booking ? strtoupper($booking->package_type ?? '—') : '—');
                $voucherNo = $booking ? ($booking->voucher_number ?: ('UB' . str_pad($booking->id, 6, '0', STR_PAD_LEFT))) : '—';
                $clientName = $booking ? ($booking->client?->name ?? ($booking->company?->company_name ?? 'Direct Booking')) : '—';
                $pGender = strtoupper($p->gender ?? 'MALE');
                $isFemale = ($pGender === 'FEMALE');
                $rawDoi = $p->date_of_issue ?: $p->passport_issue_date;
                $doiStr = !empty($rawDoi) ? date('d M Y', strtotime($rawDoi)) : '—';
                $expStr = !empty($p->passport_expiry_date) ? date('d M Y', strtotime($p->passport_expiry_date)) : '—';
                $dobStr = !empty($p->dob) ? date('d M Y', strtotime($p->dob)) : '—';

                $cells = '';
                foreach ($colKeys as $ci => $ck) {
                    $cLetter = $this->colLetter($ci + 1);
                    switch ($ck) {
                        case 'sr':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="9" t="inlineStr"><is><t>' . $sr . '</t></is></c>';
                            break;
                        case 'picture':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="7"/>';
                            break;
                        case 'hajj-id':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="9" t="inlineStr"><is><t>' . $xmlEscape($p->hajj_id ?? '—') . '</t></is></c>';
                            break;
                        case 'hb':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="9" t="inlineStr"><is><t>' . $xmlEscape($p->hb_number ?? '—') . '</t></is></c>';
                            break;
                        case 'name':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="10" t="inlineStr"><is><t>' . $xmlEscape($p->full_name ?? trim(($p->given_name ?? '') . ' ' . ($p->surname ?? ''))) . '</t></is></c>';
                            break;
                        case 'given-name':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="8" t="inlineStr"><is><t>' . $xmlEscape($p->given_name ?? '—') . '</t></is></c>';
                            break;
                        case 'surname':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="8" t="inlineStr"><is><t>' . $xmlEscape($p->surname ?? '—') . '</t></is></c>';
                            break;
                        case 'father-name':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="8" t="inlineStr"><is><t>' . $xmlEscape($p->father_name ?? '—') . '</t></is></c>';
                            break;
                        case 'gender':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="' . ($isFemale ? 12 : 11) . '" t="inlineStr"><is><t>' . $xmlEscape($pGender) . '</t></is></c>';
                            break;
                        case 'dob':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>' . $xmlEscape($dobStr) . '</t></is></c>';
                            break;
                        case 'passport':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="9" t="inlineStr"><is><t>' . $xmlEscape($p->passport_number ?? '—') . '</t></is></c>';
                            break;
                        case 'passport-doi':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>' . $xmlEscape($doiStr) . '</t></is></c>';
                            break;
                        case 'passport-exp':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>' . $xmlEscape($expStr) . '</t></is></c>';
                            break;
                        case 'cnic':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>' . $xmlEscape($p->cnic ?? '—') . '</t></is></c>';
                            break;
                        case 'phone':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>' . $xmlEscape($p->phone ?? '—') . '</t></is></c>';
                            break;
                        case 'voucher':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="9" t="inlineStr"><is><t>' . $xmlEscape($voucherNo) . '</t></is></c>';
                            break;
                        case 'client':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="8" t="inlineStr"><is><t>' . $xmlEscape($clientName) . '</t></is></c>';
                            break;
                        case 'package':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="8" t="inlineStr"><is><t>' . $xmlEscape($pkgTitle) . '</t></is></c>';
                            break;
                        case 'maktab':
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="9" t="inlineStr"><is><t>' . $xmlEscape($campName) . '</t></is></c>';
                            break;
                    }
                }

                $rowHeight = ($picColIdx !== false) ? 42 : 24;
                $rowsXml .= '<row r="' . $curRow . '" ht="' . $rowHeight . '" customHeight="1">' . $cells . '</row>';
                $sr++;
                $curRow++;
            }

            if ($mediaCount > 0) {
                $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
' . implode("\n", $drawingRelsArr) . '
</Relationships>');
                $zip->addFromString('xl/drawings/drawing1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
' . implode("\n", $drawingsXmlArr) . '
</xdr:wsDr>');
            }

            $colsXml = '<cols>';
            foreach ($colKeys as $ci => $ck) {
                $cIdx = $ci + 1;
                $colsXml .= '<col min="' . $cIdx . '" max="' . $cIdx . '" width="' . $activeCols[$ck]['width'] . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';

            $mergeCellsXml = '';
            if (!empty($mergeCells)) {
                $mergeCellsXml = '<mergeCells count="' . count($mergeCells) . '">';
                foreach ($mergeCells as $mc) {
                    $mergeCellsXml .= '<mergeCell ref="' . $mc . '"/>';
                }
                $mergeCellsXml .= '</mergeCells>';
            }

            $drawingTag = ($mediaCount > 0) ? '<drawing r:id="rId1"/>' : '';
            $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheetViews>
    <sheetView tabSelected="1" workbookViewId="0">
      <pane ySplit="' . $headerRowNum . '" topLeftCell="A' . ($headerRowNum + 1) . '" activePane="bottomLeft" state="frozen"/>
    </sheetView>
  </sheetViews>
  ' . $colsXml . '
  <sheetData>
    ' . $rowsXml . '
  </sheetData>
  ' . $mergeCellsXml . '
  ' . $drawingTag . '
</worksheet>';
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
            $zip->close();

            if (file_exists($tempZipPath) && filesize($tempZipPath) > 500) {
                $fileName = $baseFilePart . '.xlsx';
                return response()->download($tempZipPath, $fileName, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                    'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
                    'Cache-Control' => 'max-age=0, must-revalidate',
                ])->deleteFileAfterSend(true);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('PersonReportController ZipArchive failed, falling back to Excel HTML: ' . $e->getMessage());
        }

        return null;
    }

    private function buildPersonMhtmlResponse($persons, array $activeCols, string $filterSummary, array $kpis, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        $totalColsCount = count($activeCols);
        $fileName = $baseFilePart . '.xls';
        $boundary = '----=_Part_Person_' . md5((string) microtime(true));
        $imagesToEmbed = [];
        $imgCounter = 0;

        ob_start();
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Pilgrims Manifest</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        echo '<style>
            body { font-family: Arial, sans-serif; font-size: 11px; }
            table { border-collapse: collapse; width: 100%; }
            th { background-color: #1E293B; color: #FFFFFF; font-weight: bold; border: 1px solid #000; text-align: center; vertical-align: middle; height: 28px; font-size: 11px; }
            td { border: 1px solid #CBD5E1; vertical-align: middle; padding: 5px; font-size: 11px; }
            .center { text-align: center; }
            .text-cell { mso-number-format: "\@"; }
            .gender-male { color: #1E3A8A; font-weight: bold; }
            .gender-female { color: #9D174D; font-weight: bold; }
        </style></head><body><table>';
        echo '<tr><th colspan="' . $totalColsCount . '" style="font-size: 15px; height: 36px; background-color: #071527; color: #F3DC9B; border: none;">PIRWANI HAJJ GROUP - OFFICIAL BOOKING PERSON & PILGRIM MANIFEST</th></tr>';
        echo '<tr><td colspan="' . $totalColsCount . '" style="text-align: center; font-style: italic; color: #64748B; border: none; height: 24px;">' . htmlspecialchars($filterSummary) . '</td></tr>';
        echo '<tr>';
        foreach ($activeCols as $cdef) {
            echo '<th>' . htmlspecialchars($cdef['label']) . '</th>';
        }
        echo '</tr>';

        $sr = 1;
        foreach ($persons as $p) {
            $booking = $p->booking;
            $campName = $booking ? ($booking->camp ?: ($booking->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : 'Standard Camp')) : '—';
            $pkgTitle = $booking && $booking->package ? ($booking->package->package_title ?: $booking->package->name) : ($booking ? strtoupper($booking->package_type ?? '—') : '—');
            $voucherNo = $booking ? ($booking->voucher_number ?: ('UB' . str_pad($booking->id, 6, '0', STR_PAD_LEFT))) : '—';
            $clientName = $booking ? ($booking->client?->name ?? ($booking->company?->company_name ?? 'Direct Booking')) : '—';
            $pGender = strtoupper($p->gender ?? 'MALE');
            $genderClass = ($pGender === 'FEMALE') ? 'gender-female' : 'gender-male';
            $rawDoi = $p->date_of_issue ?: $p->passport_issue_date;
            $doiStr = !empty($rawDoi) ? date('d M Y', strtotime($rawDoi)) : '—';
            $expStr = !empty($p->passport_expiry_date) ? date('d M Y', strtotime($p->passport_expiry_date)) : '—';
            $dobStr = !empty($p->dob) ? date('d M Y', strtotime($p->dob)) : '—';

            echo '<tr style="height: 46px;">';
            foreach (array_keys($activeCols) as $ck) {
                switch ($ck) {
                    case 'sr': echo '<td class="center">' . ($sr++) . '</td>'; break;
                    case 'picture':
                        $photoFile = !empty($p->photo) ? $this->getFastThumbnail($p->photo, $thumbDir, 90, 110) : null;
                        if ($photoFile && file_exists($photoFile) && ($imgRaw = @file_get_contents($photoFile))) {
                            $imgCounter++;
                            $rawExt = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)) ?: 'jpg';
                            $ext = in_array($rawExt, ['jfif', 'pjpeg', 'pjp']) ? 'jpg' : $rawExt;
                            $mime = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
                            $imgItem = ['cid' => "photo_{$imgCounter}", 'filename' => "photo_{$imgCounter}.{$ext}", 'mime' => $mime, 'data' => base64_encode($imgRaw)];
                            $imagesToEmbed[] = $imgItem;
                            echo '<td class="center"><img src="http://report.local/' . $imgItem['filename'] . '" width="36" height="42" alt="Photo"></td>';
                        } else {
                            echo '<td class="center">—</td>';
                        }
                        break;
                    case 'hajj-id': echo '<td class="center text-cell"><strong>' . htmlspecialchars($p->hajj_id ?? '—') . '</strong></td>'; break;
                    case 'hb': echo '<td class="center text-cell">' . htmlspecialchars($p->hb_number ?? '—') . '</td>'; break;
                    case 'name': echo '<td><strong>' . htmlspecialchars($p->full_name ?? trim(($p->given_name ?? '') . ' ' . ($p->surname ?? ''))) . '</strong></td>'; break;
                    case 'given-name': echo '<td>' . htmlspecialchars($p->given_name ?? '—') . '</td>'; break;
                    case 'surname': echo '<td>' . htmlspecialchars($p->surname ?? '—') . '</td>'; break;
                    case 'father-name': echo '<td>' . htmlspecialchars($p->father_name ?? '—') . '</td>'; break;
                    case 'gender': echo '<td class="center ' . $genderClass . '">' . htmlspecialchars($pGender) . '</td>'; break;
                    case 'dob': echo '<td class="center text-cell">' . htmlspecialchars($dobStr) . '</td>'; break;
                    case 'passport': echo '<td class="center text-cell"><strong>' . htmlspecialchars($p->passport_number ?? '—') . '</strong></td>'; break;
                    case 'passport-doi': echo '<td class="center text-cell">' . htmlspecialchars($doiStr) . '</td>'; break;
                    case 'passport-exp': echo '<td class="center text-cell">' . htmlspecialchars($expStr) . '</td>'; break;
                    case 'cnic': echo '<td class="center text-cell">' . htmlspecialchars($p->cnic ?? '—') . '</td>'; break;
                    case 'phone': echo '<td class="center text-cell">' . htmlspecialchars($p->phone ?? '—') . '</td>'; break;
                    case 'voucher': echo '<td class="center text-cell">' . htmlspecialchars($voucherNo) . '</td>'; break;
                    case 'client': echo '<td>' . htmlspecialchars($clientName) . '</td>'; break;
                    case 'package': echo '<td>' . htmlspecialchars($pkgTitle) . '</td>'; break;
                    case 'maktab': echo '<td class="center"><strong>' . htmlspecialchars($campName) . '</strong></td>'; break;
                }
            }
            echo '</tr>';
        }
        echo '</table></body></html>';
        $htmlBody = ob_get_clean();

        $mhtml = "MIME-Version: 1.0\r\n";
        $mhtml .= "Content-Type: multipart/related; boundary=\"{$boundary}\"; type=\"text/html\"\r\n\r\n";
        $mhtml .= "--{$boundary}\r\nContent-Type: text/html; charset=\"utf-8\"\r\nContent-Transfer-Encoding: 8bit\r\nContent-Location: http://report.local/index.html\r\n\r\n{$htmlBody}\r\n\r\n";
        foreach ($imagesToEmbed as $img) {
            $mhtml .= "--{$boundary}\r\nContent-Type: {$img['mime']}\r\nContent-Transfer-Encoding: base64\r\nContent-Location: http://report.local/{$img['filename']}\r\nContent-ID: <{$img['cid']}>\r\n\r\n" . chunk_split($img['data']) . "\r\n";
        }
        $mhtml .= "--{$boundary}--\r\n";

        $tempMhtmlPath = $tempDir . '/person_manifest_' . uniqid() . '.xls';
        file_put_contents($tempMhtmlPath, $mhtml);

        return response()->download($tempMhtmlPath, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
            'Cache-Control' => 'max-age=0, must-revalidate',
        ])->deleteFileAfterSend(true);
    }
}

<?php
// Menampilkan foto mobil. Kalau admin belum mengunggah foto, dibuatkan ilustrasi SVG
// sesuai tipe mobil, dengan warna bodi dari kolom "warna" di database.

function gambar_mobil(array $m): string
{
    global $akar;
    if (!empty($m['foto'])) {
        return '<img src="' . $akar . 'uploads/mobil/' . e($m['foto']) . '" alt="Foto ' . e($m['nama']) . '" loading="lazy">';
    }

    // Tiap tipe: bentuk bodi, daftar kaca, posisi dua roda [x], jari-jari roda, garis pintu [x].
    $bentuk = [
        'City Car' => [
            'M52 140V96Q52 88 57 82L74 50Q80 38 92 38H194Q206 38 216 46L258 82L326 93Q346 97 348 114V132Q348 140 340 140Z',
            ['M80 80L95 52H140V80Z', 'M148 52H192Q200 52 206 57L233 80H148Z'], [104, 290], 24, [144, 238],
        ],
        'Sedan' => [
            'M18 138V106Q18 94 30 92L82 84L122 50Q131 42 144 42H204Q217 42 228 49L278 84L350 94Q376 98 378 114V130Q378 138 370 138Z',
            ['M106 82L133 57Q138 53 145 53H174V82Z', 'M182 53H202Q211 53 218 57L253 82H182Z'], [90, 306], 24, [178, 258],
        ],
        'MPV' => [
            'M22 140V92Q22 84 27 77L44 44Q49 34 61 34H210Q223 34 233 42L284 82L352 92Q374 96 376 114V132Q376 140 368 140Z',
            ['M52 78L66 48H100V78Z', 'M108 48H164V78H108Z', 'M172 48H208Q216 48 222 53L254 78H172Z'], [90, 306], 24, [104, 168, 260],
        ],
        'SUV' => [
            'M24 134V84Q24 76 28 69L43 38Q48 28 60 28H212Q225 28 234 37L274 74L354 84Q376 88 378 106V126Q378 134 370 134Z',
            ['M50 72L65 42H100V72Z', 'M108 42H164V72H108Z', 'M172 42H210Q218 42 224 47L248 72H172Z'], [92, 308], 29, [104, 168, 254],
        ],
        'Minibus' => [
            'M16 140V40Q16 24 32 24H288Q303 24 312 36L344 84L366 93Q380 99 380 116V132Q380 140 372 140Z',
            ['M30 42H86V80H30Z', 'M94 42H152V80H94Z', 'M160 42H218V80H160Z', 'M226 42H270V80H226Z', 'M278 42H290Q297 42 301 48L321 80H278Z'], [86, 312], 24, [156, 222, 274],
        ],
        'Pikap' => [
            'M14 92H190V140H14ZM196 140V52Q196 40 208 40H270Q283 40 290 50L314 88L352 96Q372 100 374 116V132Q374 140 366 140Z',
            ['M212 84V58Q212 54 216 54H266Q274 54 278 60L294 84Z'], [84, 318], 24, [206, 300],
        ],
    ];
    [$bodi, $kaca, $roda, $r, $pintu] = $bentuk[$m['tipe']] ?? $bentuk['MPV'];
    $warna = preg_match('/^#[0-9a-f]{6}$/i', $m['warna']) ? $m['warna'] : '#c9ced3';
    $depan = $m['tipe'] === 'City Car' ? 346 : 376; // ujung depan mobil

    $svg  = '<svg class="ilustrasi" viewBox="0 0 400 176" role="img" aria-label="Ilustrasi ' . e($m['nama']) . '">';
    $svg .= '<ellipse cx="200" cy="166" rx="180" ry="6" fill="#16211c" opacity=".16"/>';
    if ($m['tipe'] === 'SUV') {
        $svg .= '<path d="M70 28V22H204V28" fill="none" stroke="#16211c" stroke-width="4"/>';
    }
    $svg .= '<path d="' . $bodi . '" fill="' . $warna . '" stroke="#16211c" stroke-opacity=".35" stroke-width="1.5"/>';
    foreach ($kaca as $k) {
        $svg .= '<path d="' . $k . '" fill="#22343c"/>';
    }
    foreach ($pintu as $x) {
        $svg .= '<path d="M' . $x . ' 84V128" stroke="#16211c" stroke-opacity=".3" stroke-width="1.5"/>';
    }
    // Lampu depan, lampu belakang, dan garis bawah bodi
    $belakang = ['City Car' => 52, 'Sedan' => 18, 'MPV' => 22, 'SUV' => 24, 'Minibus' => 16, 'Pikap' => 14][$m['tipe']] ?? 22;
    $svg .= '<path d="M' . $depan . ' 104l-24-4q2 11 12 12h12z" fill="#fff3c4" stroke="#16211c" stroke-opacity=".3"/>';
    $svg .= '<rect x="' . $belakang . '" y="98" width="8" height="16" rx="2" fill="#b3261e"/>';
    $svg .= '<rect x="' . ($belakang + 2) . '" y="130" width="' . ($depan - $belakang - 2) . '" height="8" rx="3" fill="#16211c" opacity=".75"/>';
    foreach ($roda as $x) {
        $y = 164 - $r;
        $svg .= "<circle cx='$x' cy='$y' r='" . ($r + 5) . "' fill='#16211c'/>"
              . "<circle cx='$x' cy='$y' r='" . ($r - 1) . "' fill='#2b3330'/>"
              . "<circle cx='$x' cy='$y' r='" . ($r * 0.58) . "' fill='#cfd6d2'/>"
              . "<circle cx='$x' cy='$y' r='" . ($r * 0.18) . "' fill='#2b3330'/>";
    }
    return $svg . '</svg>';
}

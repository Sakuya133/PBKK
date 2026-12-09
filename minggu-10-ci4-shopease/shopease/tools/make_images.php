<?php

/**
 * Membuat gambar produk dan banner (SVG) buatan sendiri.
 * Jalankan: php tools/make_images.php
 * Semua gambar berupa ilustrasi geometri sederhana, tanpa sumber luar.
 */

require __DIR__ . '/../app/Database/Seeds/ShopData.php';

use App\Database\Seeds\ShopData;

$out  = __DIR__ . '/../public/uploads/products/';
$dark = '#1c2a24';
$cream = '#fbf8f1';

function icon(string $nama, string $c, string $d): string
{
    $w = '#ffffff';
    switch ($nama) {
        case 'headphones':
            return "<path d='M250 430 V400 a150 150 0 0 1 300 0 V430' fill='none' stroke='$d' stroke-width='28' stroke-linecap='round'/>"
                . "<rect x='215' y='410' width='70' height='130' rx='32' fill='$c'/><rect x='515' y='410' width='70' height='130' rx='32' fill='$c'/>"
                . "<rect x='235' y='440' width='30' height='70' rx='14' fill='$w' opacity='.55'/><rect x='535' y='440' width='30' height='70' rx='14' fill='$w' opacity='.55'/>";
        case 'watch':
            return "<rect x='345' y='190' width='110' height='420' rx='30' fill='$d' opacity='.85'/>"
                . "<rect x='290' y='290' width='220' height='220' rx='56' fill='$c'/><rect x='312' y='312' width='176' height='176' rx='40' fill='$w'/>"
                . "<path d='M400 350 V404 L436 424' stroke='$d' stroke-width='14' fill='none' stroke-linecap='round' stroke-linejoin='round'/><circle cx='400' cy='404' r='9' fill='$c'/>";
        case 'speaker':
            return "<rect x='260' y='250' width='280' height='300' rx='60' fill='$c'/>"
                . "<circle cx='400' cy='360' r='62' fill='$w' opacity='.9'/><circle cx='400' cy='360' r='26' fill='$d'/><circle cx='400' cy='478' r='26' fill='$w' opacity='.9'/><circle cx='400' cy='478' r='10' fill='$d'/>";
        case 'battery':
            return "<rect x='265' y='215' width='270' height='370' rx='46' fill='$c'/><rect x='300' y='255' width='200' height='110' rx='20' fill='$w'/>"
                . "<path d='M410 275 L370 330 H400 L388 360 L432 300 H402 Z' fill='$d'/>"
                . "<rect x='300' y='410' width='200' height='16' rx='8' fill='$w' opacity='.8'/><rect x='300' y='444' width='140' height='16' rx='8' fill='$w' opacity='.8'/>";
        case 'shirt':
            return "<path d='M300 230 L215 290 L255 355 L300 330 V570 H500 V330 L545 355 L585 290 L500 230 Q400 300 300 230 Z' fill='$c'/>"
                . "<path d='M300 230 Q400 300 500 230' fill='none' stroke='$d' stroke-width='14' stroke-linecap='round'/><path d='M400 275 V570' stroke='$w' stroke-width='8' opacity='.6'/>"
                . "<circle cx='400' cy='330' r='7' fill='$w'/><circle cx='400' cy='400' r='7' fill='$w'/><circle cx='400' cy='470' r='7' fill='$w'/>";
        case 'jacket':
            return "<path d='M290 235 L200 300 L225 470 H285 V580 H515 V470 H575 L600 300 L510 235 Q400 305 290 235 Z' fill='$c'/>"
                . "<path d='M400 280 V580' stroke='$d' stroke-width='14'/><rect x='285' y='545' width='230' height='36' fill='$d' opacity='.35'/><rect x='200' y='440' width='85' height='30' fill='$d' opacity='.35'/><rect x='515' y='440' width='85' height='30' fill='$d' opacity='.35'/>";
        case 'shoe':
            return "<path d='M205 470 C205 420 240 395 280 395 L320 395 C340 440 380 455 440 455 C510 455 560 485 590 515 V545 H205 Z' fill='$c'/>"
                . "<rect x='205' y='535' width='400' height='34' rx='17' fill='$d'/><path d='M320 400 L370 360 M345 428 L395 388' stroke='$w' stroke-width='11' stroke-linecap='round'/>"
                . "<path d='M205 470 H260' stroke='$w' stroke-width='10' opacity='.6'/>";
        case 'bag':
            return "<path d='M300 330 V290 a100 100 0 0 1 200 0 V330' fill='none' stroke='$d' stroke-width='24' stroke-linecap='round'/>"
                . "<rect x='235' y='320' width='330' height='260' rx='42' fill='$c'/><rect x='235' y='320' width='330' height='100' rx='42' fill='$d' opacity='.2'/><circle cx='400' cy='430' r='22' fill='$w'/>";
        case 'pot':
            return "<rect x='235' y='380' width='330' height='190' rx='38' fill='$c'/><rect x='215' y='345' width='370' height='44' rx='22' fill='$d'/>"
                . "<rect x='160' y='410' width='75' height='26' rx='13' fill='$d'/><rect x='565' y='410' width='75' height='26' rx='13' fill='$d'/><rect x='375' y='300' width='50' height='52' rx='18' fill='$d'/>"
                . "<rect x='265' y='415' width='24' height='120' rx='12' fill='$w' opacity='.45'/>";
        case 'bottle':
            return "<rect x='355' y='215' width='90' height='70' rx='16' fill='$d'/><rect x='330' y='280' width='140' height='300' rx='48' fill='$c'/>"
                . "<rect x='330' y='380' width='140' height='90' fill='$w' opacity='.9'/><rect x='352' y='312' width='20' height='230' rx='10' fill='$w' opacity='.4'/>";
        case 'lamp':
            return "<rect x='290' y='545' width='220' height='34' rx='17' fill='$d'/><path d='M400 545 L400 400 L470 295' stroke='$d' stroke-width='22' fill='none' stroke-linecap='round' stroke-linejoin='round'/>"
                . "<path d='M410 262 L535 300 L500 380 L375 340 Z' fill='$c'/><circle cx='470' cy='355' r='16' fill='$w'/>";
        case 'mug':
            return "<path d='M520 380 h40 a55 55 0 0 1 0 110 h-45' fill='none' stroke='$d' stroke-width='26' stroke-linecap='round'/>"
                . "<rect x='250' y='320' width='280' height='260' rx='46' fill='$c'/><rect x='250' y='320' width='280' height='56' rx='28' fill='$w' opacity='.3'/>"
                . "<path d='M330 270 q20 -30 0 -60 M395 270 q20 -30 0 -60 M460 270 q20 -30 0 -60' stroke='$d' stroke-width='12' fill='none' stroke-linecap='round' opacity='.45'/>";
        case 'mat':
            return "<rect x='240' y='270' width='320' height='260' rx='28' fill='$c'/><circle cx='260' cy='400' r='130' fill='$d' opacity='.18'/>"
                . "<ellipse cx='255' cy='400' rx='65' ry='130' fill='$c'/><ellipse cx='255' cy='400' rx='38' ry='80' fill='$w' opacity='.65'/><ellipse cx='255' cy='400' rx='14' ry='30' fill='$c'/>"
                . "<path d='M330 330 H520 M330 400 H520 M330 470 H520' stroke='$w' stroke-width='9' opacity='.45' stroke-linecap='round'/>";
        case 'dumbbell':
            return "<rect x='315' y='388' width='170' height='28' rx='14' fill='$d'/><rect x='215' y='320' width='70' height='164' rx='26' fill='$c'/><rect x='285' y='345' width='36' height='114' rx='12' fill='$d' opacity='.7'/>"
                . "<rect x='515' y='320' width='70' height='164' rx='26' fill='$c'/><rect x='479' y='345' width='36' height='114' rx='12' fill='$d' opacity='.7'/>";
        case 'ball':
            return "<circle cx='400' cy='410' r='170' fill='$w'/><circle cx='400' cy='410' r='170' fill='none' stroke='$d' stroke-width='14'/>"
                . "<polygon points='400,335 470,386 443,468 357,468 330,386' fill='$c'/>"
                . "<path d='M400 335 V260 M470 386 L540 362 M443 468 L488 535 M357 468 L312 535 M330 386 L260 362' stroke='$d' stroke-width='12' stroke-linecap='round'/>";
        case 'wallet':
            return "<rect x='230' y='305' width='340' height='250' rx='40' fill='$c'/><path d='M230 345 a40 40 0 0 1 40 -40 H520' fill='none' stroke='$d' stroke-width='14'/>"
                . "<rect x='455' y='390' width='145' height='80' rx='30' fill='$d'/><circle cx='500' cy='430' r='14' fill='$w'/><path d='M262 345 H538' stroke='$w' stroke-width='8' stroke-dasharray='16 12' opacity='.6'/>";
        case 'glasses':
            return "<circle cx='305' cy='430' r='85' fill='$c'/><circle cx='495' cy='430' r='85' fill='$c'/><circle cx='305' cy='430' r='85' fill='none' stroke='$d' stroke-width='16'/><circle cx='495' cy='430' r='85' fill='none' stroke='$d' stroke-width='16'/>"
                . "<path d='M385 420 Q400 395 415 420' fill='none' stroke='$d' stroke-width='16' stroke-linecap='round'/><path d='M220 420 L185 385 M580 420 L615 385' stroke='$d' stroke-width='16' stroke-linecap='round'/>"
                . "<path d='M262 400 q20 -22 52 -16' stroke='$w' stroke-width='10' fill='none' stroke-linecap='round' opacity='.7'/>";
        case 'cap':
            return "<path d='M250 450 a150 150 0 0 1 300 0 Z' fill='$c'/><path d='M250 450 H575 Q640 450 640 480 Q640 505 575 505 H300 Q250 505 250 450 Z' fill='$d' opacity='.85'/>"
                . "<circle cx='400' cy='308' r='16' fill='$d'/><path d='M400 320 V450' stroke='$w' stroke-width='8' opacity='.5'/>";
        default:
            return "<circle cx='400' cy='400' r='120' fill='$c'/>";
    }
}

function productSvg(string $icon, string $color, string $cream): string
{
    $svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 800' width='800' height='800'>";
    $svg .= "<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='$color' stop-opacity='.22'/><stop offset='1' stop-color='$color' stop-opacity='.07'/></linearGradient></defs>";
    $svg .= "<rect width='800' height='800' fill='$cream'/><rect width='800' height='800' fill='url(#g)'/>";
    $svg .= "<circle cx='400' cy='410' r='290' fill='#ffffff' opacity='.7'/><circle cx='620' cy='170' r='70' fill='$color' opacity='.14'/><circle cx='150' cy='650' r='46' fill='$color' opacity='.16'/>";
    $svg .= "<ellipse cx='400' cy='605' rx='170' ry='20' fill='#1c2a24' opacity='.08'/>";
    $svg .= icon($icon, $color, '#1c2a24') . '</svg>';

    return $svg;
}

$colors = [];
foreach (ShopData::categories() as $slug => $cat) {
    $colors[$slug] = $cat[3];
}
foreach (ShopData::products() as $p) {
    file_put_contents($out . $p[2] . '.svg', productSvg($p[3], $colors[$p[0]], $cream));
}
file_put_contents($out . 'placeholder.svg', productSvg('bag', '#8a948e', $cream));

// Banner 1600x640
function banner(string $a, string $b, string $motif): string
{
    $svg  = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1600 640' width='1600' height='640' preserveAspectRatio='xMidYMid slice'>";
    $svg .= "<defs><linearGradient id='b' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='$a'/><stop offset='1' stop-color='$b'/></linearGradient></defs>";
    $svg .= "<rect width='1600' height='640' fill='url(#b)'/>";
    $svg .= "<circle cx='1330' cy='320' r='300' fill='#fff' opacity='.07'/><circle cx='1180' cy='560' r='120' fill='#fff' opacity='.08'/><circle cx='1500' cy='90' r='90' fill='#fff' opacity='.09'/>";
    $svg .= "<path d='M0 560 Q400 480 800 560 T1600 540 V640 H0 Z' fill='#000' opacity='.08'/>";
    $svg .= $motif . '</svg>';

    return $svg;
}
$bag = "<g transform='translate(1010 120)'><path d='M180 150 V110 a90 90 0 0 1 180 0 V150' fill='none' stroke='#fbf8f1' stroke-width='22' stroke-linecap='round'/><rect x='110' y='140' width='340' height='300' rx='46' fill='#fbf8f1'/><rect x='110' y='140' width='340' height='96' rx='46' fill='#ff7a64'/><path d='M280 285 q-60 -40 -30 -85 q30 20 30 60 q0 -50 40 -70 q20 50 -40 95 Z' fill='#1F4D3A'/></g>";
$tag = "<g transform='translate(1040 110)'><path d='M60 120 H330 L470 260 L330 400 H60 Z' fill='#fbf8f1'/><circle cx='150' cy='260' r='26' fill='#ff7a64'/><text x='215' y='290' font-family='Arial, sans-serif' font-size='96' font-weight='700' fill='#1F4D3A'>%</text></g>";
$box = "<g transform='translate(1020 130)'><path d='M100 180 L280 110 L460 180 V380 L280 450 L100 380 Z' fill='#fbf8f1'/><path d='M100 180 L280 250 L460 180 M280 250 V450' stroke='#1F4D3A' stroke-width='14' fill='none' stroke-linejoin='round'/><path d='M190 145 L370 215' stroke='#ff7a64' stroke-width='22' stroke-linecap='round'/></g>";
file_put_contents($out . 'banner-1.svg', banner('#1F4D3A', '#2f7355', $bag));
file_put_contents($out . 'banner-2.svg', banner('#d9604a', '#f08a62', $tag));
file_put_contents($out . 'banner-3.svg', banner('#173b2c', '#3a7d63', $box));

// Gambar statis halaman lain
$img = __DIR__ . '/../public/assets/img/';
file_put_contents($img . 'map-placeholder.svg',
    "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 420' width='800' height='420'><rect width='800' height='420' fill='#e6efe9'/>"
    . "<g stroke='#fff' stroke-width='14' fill='none'><path d='M-20 120 H820 M-20 300 H820 M180 -20 V440 M520 -20 V440'/><path d='M0 380 L800 40' stroke-width='22'/></g>"
    . "<g fill='#cfe0d5'><rect x='215' y='145' width='270' height='130' rx='14'/><rect x='555' y='145' width='200' height='130' rx='14'/><rect x='30' y='145' width='120' height='130' rx='14'/><rect x='215' y='330' width='270' height='70' rx='14'/></g>"
    . "<circle cx='400' cy='205' r='64' fill='#ff7a64' opacity='.2'/><path d='M400 120 a44 44 0 0 1 44 44 c0 34 -44 80 -44 80 s-44 -46 -44 -80 a44 44 0 0 1 44 -44 Z' fill='#1F4D3A'/><circle cx='400' cy='164' r='16' fill='#fff'/></svg>");
file_put_contents($img . 'about.svg',
    "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 640' width='800' height='640'><rect width='800' height='640' rx='36' fill='#1F4D3A'/>"
    . "<circle cx='610' cy='150' r='150' fill='#fff' opacity='.07'/><circle cx='130' cy='520' r='110' fill='#ff7a64' opacity='.25'/>"
    . "<rect x='170' y='230' width='460' height='290' rx='26' fill='#fbf8f1'/><path d='M170 290 H630 L600 200 H200 Z' fill='#ff7a64'/>"
    . "<g fill='#1F4D3A'><rect x='210' y='330' width='150' height='190' rx='12' opacity='.9'/><rect x='400' y='330' width='190' height='100' rx='12' opacity='.25'/></g>"
    . "<circle cx='330' cy='430' r='9' fill='#fbf8f1'/><path d='M410 470 H580' stroke='#1F4D3A' stroke-width='12' stroke-linecap='round' opacity='.35'/></svg>");
file_put_contents($img . 'logo.svg',
    "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48' width='48' height='48'><rect width='48' height='48' rx='14' fill='#1F4D3A'/>"
    . "<path d='M16 20 V17 a8 8 0 0 1 16 0 V20' fill='none' stroke='#fbf8f1' stroke-width='3' stroke-linecap='round'/><rect x='11' y='19' width='26' height='19' rx='5' fill='#fbf8f1'/>"
    . "<path d='M24 34 q-8 -3 -5 -10 q5 1 5 6 q0 -6 5 -8 q3 7 -5 12 Z' fill='#ff7a64'/></svg>");
echo "Selesai: " . count(glob($out . '*.svg')) . " gambar produk/banner\n";

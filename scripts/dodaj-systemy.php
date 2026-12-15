<?php

/**
 * Dodaje produkty-konfiguratory (kategoria "Systemy") na podstawie definicji z Exceli.
 * Wzór: "Roleta rzymska zamknięta". Składniki są szukane po SKU, nie po ID.
 * Produkt, którego SKU już istnieje, jest pomijany.
 *
 *   wp eval-file scripts/dodaj-systemy.php          próba, nic nie zapisuje
 *   wp eval-file scripts/dodaj-systemy.php zapisz   zapis
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

$write   = ($args[0] ?? '') === 'zapisz';
$missing = [];

$id = function (string $sku) use (&$missing): int {
    $found = (int) wc_get_product_id_by_sku($sku);
    if (! $found) {
        $missing[$sku] = true;
    }
    return $found;
};

// --- Budowanie opcji -------------------------------------------------------

$qty = fn($q) => is_string($q) ? [1, $q] : [$q, ''];

$key = fn(string $label) => trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(remove_accents($label))), '_');

/** Stały składnik; $q = liczba albo wzór (tekst). */
$const = function (string $sku, $q = 1) use ($id, $qty, $key): array {
    $product = $id($sku);
    $label   = $product ? wc_get_product($product)->get_name() : $sku;
    [$number, $formula] = $qty($q);

    return [
        'key'                  => $key("$label $sku"), // SKU, bo np. magnesy (+) i (-) dają ten sam klucz
        'label'                => $label,
        'type'                 => 'constant_product',
        'required'             => 1,
        'constant_product'     => $product,
        'constant_qty'         => $number,
        'constant_qty_formula' => $formula,
    ];
};

/** Lista wyboru; wartość = [sku (może być puste), etykieta, dopłata]. */
$select = function (string $label, array $values, $q = 1) use ($id, $qty, $key): array {
    [$number, $formula] = $qty($q);

    return [
        'key'          => $key($label),
        'label'        => $label,
        'type'         => 'product_select',
        'required'     => 1,
        'constant_qty' => 1,
        'values'       => array_map(fn($v) => [
            'value_key'         => $key($v[0] !== '' ? $v[0] : $v[1]),
            'value_label'       => $v[1],
            'value_product'     => $v[0] !== '' ? $id($v[0]) : '',
            'value_qty'         => $number,
            'value_qty_formula' => $formula,
            'value_price_add'   => $v[2] ?? 0,
        ], $values),
    ];
};

/** Etykiety "Szerokość"/"Wysokość" dają klucze szerokosc/wysokosc, których używają wzory. */
$dim = fn(string $label, bool $primary = false, $max = '') => [
    'key'                  => $key($label),
    'label'                => $label,
    'type'                 => 'dimension',
    'required'             => 1,
    'unit'                 => 'cm',
    'option_min'           => '',
    'option_max'           => $max,
    'is_primary_dimension' => $primary ? 1 : 0,
    'constant_qty'         => 1,
];

$w  = $dim('Szerokość', true);
$h  = $dim('Wysokość');

// --- Plisa -----------------------------------------------------------------

$fabrics = [
    ['PL000335', 'Aria Duo BO AD301'],
    ['PL000361', 'Aria Duo BO AD303'],
    ['PL000407', 'Aria Duo BO AD304'],
    ['PL000384', 'Aria Duo BO AD305'],
    ['PL000396', 'Aria Duo BO AD306'],
    ['PL000336', 'Aria Duo BO AD308'],
    ['PL000420', 'Aria Duo BO AD309'],
    ['PL000401', 'Aria Pearl 1-3405'],
    ['PL000184', 'Aria Pearl 1-3407'],
    ['PL000417', 'Aria Pearl 1-3443'],
    ['PL000375', 'Aria Pearl 1-3447'],
    ['PL000102', 'Aria Pearl 1-3449'],
    ['PL000183', 'Aria Pearl 1-3450'],
    ['PL000124', 'Aria Pearl 1-3469'],
    ['PL000392', 'Aria Pearl 1-3475'],
    ['PL000400', 'Aria Pearl 1-3493'],
    ['PL000208', 'Ballett; 3-0430'],
    ['Pli000002', 'Bianca'],
    ['PL000001', 'Bianca; 0-401'],
    ['PL000002', 'Bianca; 0-402'],
    ['PL000370', 'Bianca; 0-403'],
    ['PL000378', 'Bianca; 0-406'],
    ['PL000003', 'Bianca; 0-407'],
    ['PL000224', 'Bianca; 2-010'],
    ['PL000123', 'Butterfly pearl 2-21006'],
    ['PL000218', 'Butterfly pearl 2-29091'],
    ['PL000280', 'Carioca 2-1500'],
    ['PL000245', 'Carioca 2-1501'],
    ['PL000282', 'Carioca 2-1502'],
    ['PL000182', 'Carioca 2-1508'],
    ['PL000195', 'Carioca 2-1510'],
    ['PL000347', 'Carioca 2-1511'],
    ['PL000173', 'Carioca 2-1512'],
    ['PL000138', 'Conga 1-5631'],
    ['PL000287', 'Conga 1-5632'],
    ['PL000157', 'Conga 1-5633'],
    ['PL000225', 'Conga 1-5645'],
    ['PL000194', 'Conga 1-5655'],
    ['PL000172', 'Conga Pearl 2-5641'],
    ['PL000315', 'Conga Pearl 2-5642'],
    ['PL000220', 'Conga Pearl 2-5643'],
    ['PL000314', 'Conga Pearl 2-5644'],
    ['PL000203', 'Conga Pearl 2-5647'],
    ['PL000103', 'Conga Pearl 2-5648'],
    ['PL000143', 'Corrida; 0-1120'],
    ['PL000389', 'Corrida; 0-1121'],
    ['PL000281', 'Corrida; 0-1125'],
    ['PL000345', 'Corrida; 0-1127'],
    ['PL000187', 'Corrida; 0-1128'],
    ['PL000418', 'Corrida; 0-1129'],
    ['PL000169', 'Corrida; 0-1134'],
    ['Pli000005', 'Dance 1-5489'],
    ['PL000175', 'Dance 1-5491'],
    ['Pli000004', 'Dance 1-5945'],
    ['PL000299', 'Disco ; S-8151'],
    ['PL000399', 'Disco ; S-8162'],
    ['PL000021', 'Disco Blackout; A-9201'],
    ['PL000394', 'Disco Blackout; A-9205'],
    ['PL000227', 'Disco Blackout; A-9206'],
    ['PL000219', 'Disco Blackout; A-9207'],
    ['PL000155', 'Disco Blackout; A-9208'],
    ['PL000398', 'Disco Blackout; A-9209'],
    ['PL000422', 'Disco Blackout; A-9211'],
    ['PL000240', 'Disco Blackout; A-9212'],
    ['PL000393', 'Disco Blackout; A-9213'],
    ['PL000297', 'Disco Blackout; A-9214'],
    ['PL000391', 'Disco Blackout; A-9215'],
    ['PL000408', 'Disco Blackout; A-9217'],
    ['PL000099', 'Disco Blackout; A-9218'],
    ['PL000295', 'Disco Blackout; A-9219'],
    ['PL000340', 'Disco Blackout; A-9220'],
    ['PL000190', 'Disco Blackout; A-9221'],
    ['PL000343', 'Disco Blackout; A-9223'],
    ['PL000214', 'Disco Blackout; A-9226'],
    ['PL000216', 'Falliero metalic 2-101'],
    ['PL000211', 'Falliero metalic 2-102'],
    ['PL000126', 'Falliero metalic 2-103'],
    ['PL000324', 'Falliero metalic 2-1044'],
    ['PL000321', 'Falliero metalic 2-1077'],
    ['PL000130', 'Falliero metalic 2-1088'],
    ['PL000196', 'Falliero metalic 2-112'],
    ['PL000249', 'Flamenco 1-0194'],
    ['PL000159', 'Flamenco 1-0230'],
    ['PL000333', 'Flamenco 1-0274'],
    ['PL000188', 'Flamenco 1-0293'],
    ['PL000174', 'Flamenco 1-0296'],
    ['PL000320', 'Flamenco 1-0311'],
    ['PL000178', 'Gioconda Blackout; 3-7821'],
    ['PL000368', 'Gioconda Blackout; 3-7950'],
    ['PL000160', 'Gioconda Blackout; 3-7952'],
    ['PL000205', 'Gioconda Blackout; 3-7953'],
    ['PL000206', 'Gioconda Blackout; 3-7954'],
    ['PL000115', 'Gioconda Blackout; 3-7955'],
    ['PL000207', 'Gioconda Print 4-301'],
    ['PL000161', 'Lakme; 2-010'],
    ['PL000330', 'Lakme; 2-020'],
    ['PL000098', 'Lakme; 2-180'],
    ['PL000162', 'Lakme; 2-230'],
    ['PL000004', 'Marica; 0-430'],
    ['PL000005', 'Marica; 0-431'],
    ['PL000248', 'Marica; 0-432'],
    ['PL000186', 'Marica; 0-433'],
    ['PL000309', 'Marica; 0-434'],
    ['PL000180', 'Nabucco 2-4139'],
    ['PL000179', 'Nabucco 2-4140'],
    ['PL000326', 'Opera Dimout 3-21000'],
    ['PL000371', 'Opera Dimout 3-22011'],
    ['PL000257', 'Opera Dimout 3-28138'],
    ['PL000111', 'Opera Dimout 3-29058'],
    ['PL000104', 'Opera Dimout 3-29135'],
    ['PL000348', 'Opera Dimout 3-29136'],
    ['PL000149', 'Opera Metalic; 1-8046'],
    ['PL000014', 'Opera Pearl; 0-11029'],
    ['PL000145', 'Opera Pearl; 0-11048'],
    ['PL000015', 'Opera Pearl; 0-12320'],
    ['PL000113', 'Opera Pearl; 0-12371'],
    ['PL000202', 'Opera Pearl; 0-12372'],
    ['PL000395', 'Opera Pearl; 0-12381'],
    ['PL000112', 'Opera Pearl; 0-12437'],
    ['PL000132', 'Opera Pearl; 0-12438'],
    ['PL000170', 'Opera Pearl; 0-14159'],
    ['PL000077', 'Opera Pearl; 0-14163'],
    ['PL000346', 'Opera Pearl; 0-15226'],
    ['PL000322', 'Opera Pearl; 0-15227'],
    ['PL000012', 'Opera Pearl; 0-19090'],
    ['PL000013', 'Opera Pearl; 0-19178'],
    ['PL000122', 'Opera Pearl; 0-19179'],
    ['PL000128', 'Opera Pearl; 0-19180'],
    ['PL000011', 'Opera Pearl; 0-19181'],
    ['PL000107', 'Opera Pearl; 0-19186'],
    ['PL000108', 'Opera Pearl; 0-19242'],
    ['PL000139', 'Opera Pearl; 0-19243'],
    ['PL000246', 'Opera Pearl; 0-19244'],
    ['PL000156', 'Opera Pearl; 0-19245'],
    ['PL000171', 'Opera Pearl; 0-19248'],
    ['PL000007', 'Opera; X-10291'],
    ['PL000008', 'Opera; X-10481'],
    ['PL000010', 'Opera; X-23201'],
    ['PL000213', 'Opera; X-23711'],
    ['PL000372', 'Opera; X-23811'],
    ['PL000154', 'Opera; X-24371'],
    ['PL000255', 'Opera; X-24381'],
    ['PL000388', 'Opera; X-52011'],
    ['PL000369', 'Opera; X-60651'],
    ['PL000199', 'Opera; X-90901'],
    ['PL000129', 'Opera; X-91791'],
    ['PL000341', 'Opera; X-91801'],
    ['PL000141', 'Opera; X-91811'],
    ['PL000380', 'Opera; X-91861'],
    ['PL000247', 'Opera; X-92431'],
    ['PL000009', 'Opera; X-92441'],
    ['PL000006', 'Opera; X-92451'],
    ['PL000223', 'Opera; X-92481'],
    ['PL000125', 'Pasodoble 2-7779'],
    ['PL000354', 'Pers Metallic Blackout P919'],
    ['PL000292', 'Pers Metallic Blackout P920'],
    ['PL000423', 'Pers Metallic Blackout P922'],
    ['PL000352', 'Pers Metallic Blackout P923'],
    ['PL000362', 'Pers Metallic Blackout P924'],
    ['PL000365', 'Pers Metallic Blackout P925'],
    ['PL000353', 'Pers Metallic Blackout P926'],
    ['PL000413', 'Pers Metallic P301'],
    ['PL000406', 'Pers Metallic P302'],
    ['PL000358', 'Pers Metallic P307'],
    ['PL000286', 'Poly Blackout; PBO102'],
    ['PL000379', 'Poly Blackout; PBO103'],
    ['PL000405', 'Poly Blackout; PBO105'],
    ['PL000383', 'Poly Blackout; PBO106'],
    ['PL000181', 'Rock 3-5503'],
    ['PL000137', 'Rumba 2-2346'],
    ['PL000419', 'Rustic 2-6119'],
    ['PL000189', 'Samba  0-0462'],
    ['PL000158', 'Samba  0-1992'],
    ['PL000258', 'Samba  0-1993'],
    ['PL000334', 'Samba  0-7220'],
    ['PL000210', 'Samba  0-7231'],
    ['PL000197', 'Samba  0-7232'],
    ['PL000142', 'Samba  0-7234'],
    ['PL000376', 'Samba  0-7235'],
    ['PL000328', 'Samba  0-7236'],
    ['PL000387', 'Samba  0-7237'],
    ['PL000260', 'Samba  0-7242'],
    ['PL000243', 'Samba Pearl; 1-0432'],
    ['PL000329', 'Samba Pearl; 1-0456'],
    ['PL000018', 'Samba Pearl; 1-0459'],
    ['PL000020', 'Samba Pearl; 1-0460'],
    ['PL000222', 'Samba Pearl; 1-0461'],
    ['PL000337', 'Samba Pearl; 1-0463'],
    ['PL000296', 'Samba Pearl; 1-0464'],
    ['PL000019', 'Samba Pearl; 1-7702'],
    ['PL000147', 'Samba Pearl; 1-7703'],
    ['PL000140', 'Samba Pearl; 1-7704'],
    ['PL000131', 'Samba Pearl; 1-7705'],
    ['PL000204', 'Samba Pearl; 1-7706'],
    ['PL000402', 'Scala Blackout; 3-240'],
    ['PL000105', 'Scala Blackout; 3-241'],
    ['PL000016', 'Scala Blackout; 3-242'],
    ['PL000135', 'Scala Blackout; 3-474'],
    ['PL000106', 'Scala Blackout; 3-7573'],
    ['PL000097', 'Scala Blackout; 3-7639'],
    ['PL000146', 'Scala Blackout; 3-7640'],
    ['PL000411', 'Scala Blackout; 3-7641'],
    ['PL000017', 'Scala Blackout; 3-7642'],
    ['PL000360', 'Scala Blackout; 3-7644'],
    ['PL000192', 'Scala Blackout; 3-7646'],
    ['PL000191', 'Scala Blackout; 3-7647'],
    ['PL000217', 'Scala Blackout; 3-7648'],
    ['PL000374', 'Stone Pearl PR4015'],
    ['PL000421', 'Strip Pearl PR604'],
    ['PL000294', 'Strip Pearl PR607'],
    ['PL000359', 'Strip Pearl PR611'],
    ['PL000363', 'Strip Pearl PR613'],
    ['PL000293', 'Strip Pearl PR616'],
    ['PL000373', 'Strip Pearl PR619'],
    ['PL000397', 'Swing Blackout; 2-9209'],
    ['PL000148', 'Swing Blackout; 2-9291'],
    ['PL000263', 'Swing Blackout; 2-9292'],
    ['PL000215', 'Swing Blackout; 2-9293'],
    ['PL000127', 'Tango Blackout; 4-7301'],
    ['PL000114', 'Tango Blackout; 4-7310'],
    ['PL000193', 'Tango Blackout; 4-7311'],
    ['PL000119', 'Tango Blackout; 4-7313'],
    ['PL000109', 'Tango Blackout; 4-7840'],
    ['PL000212', 'Tango Blackout; 4-7841'],
    ['PL000120', 'Tango Blackout; 4-7842'],
    ['PL000121', 'Tango Blackout; 4-7843'],
    ['PL000301', 'Toned Pearl TP 251'],
    ['PL000306', 'Toned Pearl TP 252'],
    ['PL000319', 'Toned Pearl TP 253'],
    ['PL000366', 'Toned Pearl TP 255'],
    ['PL000344', 'Toned Pearl TP 257'],
    ['PL000262', 'Toned Pearl TP 258'],
    ['PL000261', 'Toned Pearl TP 259'],
    ['PL000364', 'Toned Pearl TP 260'],
    ['PL000390', 'Toned Pearl TP 261'],
    ['PL000338', 'Toned Pearl TP 264'],
    ['PL000377', 'Toned TP 151'],
    ['PL000325', 'Toned TP 152'],
    ['PL000259', 'Toned TP 153'],
    ['PL000382', 'Toned TP 157'],
    ['PL000318', 'Toned TP 158'],
    ['PL000316', 'Toned TP 159'],
    ['PL000349', 'Toned TP 160'],
    ['PL000339', 'Toned TP 161'],
    ['PL000385', 'Toned TP 167'],
    ['PL000256', 'Zumba 2-5020'],
    ['PL000242', 'Zumba 2-5024'],
    ['PL000264', 'Zumba 2-5026'],
    ['PL000283', 'Zumba 2-5032'],
    ['PL000265', 'Zumba 2-5033'],
];

$plisa = [
    $select('Tkanina', $fabrics, 'szerokosc*wysokosc/10000'),
    $select('Kolor sznurka', [
        ['PL000081', 'Biały (B00)'],
        ['PL000082', 'Szary (B01)'],
        ['PL000083', 'Ciemnoszary (B02)'],
        ['PL000084', 'Czarny (B03)'],
        ['PL000085', 'Jasnoniebieski (B04)'],
        ['PL000086', 'Różowy (B07)'],
        ['PL000087', 'Czerwony (B08)'],
        ['PL000088', 'Liliowy (B09)'],
        ['PL000089', 'Zielony (B10)'],
        ['PL000090', 'Złamana biel (B15)'],
        ['PL000091', 'Brązowy (B16)'],
        ['PL000092', 'Mysi (B17)'],
        ['PL000093', 'Kremowy (B23)'],
        ['PL000094', 'Żółty (B24)'],
        ['PL000095', 'Czekoladowy (B25)'],
        ['PL000096', 'Beżowy (B70)'],
    ], 10),
    $select('Kolor mocowania sznurka', [
        ['PL000069', 'Beżowy'],
        ['PL000073', 'Biały'],
        ['PL000072', 'Brązowy'],
        ['PL000068', 'Czarny'],
        ['PL000070', 'Jasnobrązowy'],
        ['PL000067', 'Kremowy'],
        ['PL000071', 'Szary'],
    ], 4),
    $h,
    $dim('Szerokość', true, 170),
    $const('PL000165', 4),
    $const('PL000046', 6),
    $const('PL000045', '4+2*min(1,floor(szerokosc/120))'),
    $const('PL000035', '2+2*min(1,floor(szerokosc/120))'),
    $const('PL000040', '4+4*min(1,floor(szerokosc/115))'),
    $const('PL000110', '8+4*min(1,floor(szerokosc/115))'),
    $const('PL000041', '6+2*min(1,floor(szerokosc/120))'),
    $const('PL000054', '2*szerokosc/100'),
    $const('PL000167', '2*szerokosc/100'),
    $const('PL000042', '2*szerokosc/100'),
];

// --- Auto Shade ------------------------------------------------------------

$autoshade = [
    $select('Strona hamulca', [['AUT000007', 'lewa'], ['AUT000006', 'prawa']]),
    $select('Kolor sznurka', [
        ['AUT000049', 'Beżowy'],
        ['AUT000046', 'Biały'],
        ['AUT000048', 'Brązowy'],
        ['AUT000047', 'Czarny'],
        ['AUT000050', 'Szary'],
    ], '6*bebenki(szerokosc)'),
    $dim('Szerokość', true, 300),
    $const('AUT000009'),
    $const('AUT000008'),
    $const('AUT000001'),
    $const('AUT000005'),
    $const('001142', 4),
    $const('AUT000011', '2*bebenki(szerokosc)'),
    $const('000090', '2*bebenki(szerokosc)'),
    $const('AUT000015', 'uchwyty(szerokosc)'),
    $const('AUT000003', '2*szerokosc/100'),
    $const('AUT000004', '2*szerokosc/100'),
    $const('000976', '2*szerokosc/100'),
    $const('AUT000002', 'ceil_to(szerokosc/100,0.5)'),
];

// --- Moskitiery plisowane (osobno 1S i 2S, bo od tego zależą ilości) --------

$micro = function (int $sides, array $packs) use ($select, $const, $h, $w): array {
    return [
        $select('Pakiet siatki', $packs),
        $h,
        $w,
        $const('32-16011-0-5', 'wysokosc/100-0.1'),
        $const('32-16001-0-5', 'wysokosc/100-0.1'),
        $const('32-16042-0-5', 'wysokosc/100-0.1'),
        $const('32-16031-0-5', 'wysokosc/100-0.1'),
        $const('32-00030-2-3', '2*(wysokosc-10)/500'),
        $const('09-00041-2-3', 'wysokosc/500-0.02'),
        $const('32-00000-2-3', 'szerokosc/500'),
        $const('32-00010-2-3', 'szerokosc/500'),
        $const('32-13050-0-5', 'szerokosc/100'),
        $const('32-13030-0-5', $sides),
        $const('32-13040-0-5', $sides),
        $const('32-13010-0-5', $sides),
        $const('32-13020-0-5', $sides),
        $const('00-13180-0-0', 2),
    ];
};

$midi = function (int $sides, array $packs) use ($select, $const, $h, $w): array {
    return [
        $select('Pakiet siatki', $packs),
        $h,
        $w,
        $const('31-16031-0-5', 'wysokosc/100'),
        $const('09-16001-0-5', 'wysokosc/100'),
        $const('09-16021-0-5', 'wysokosc/100'),
        $const('31-01050-2-5', 'wysokosc/500'),
        $const('31-01060-2-3', '2*wysokosc/500+szerokosc/500'),
        $const('31-01000-2-3', 'szerokosc/500'),
        $const('31-01020-2-5', 'szerokosc/500'),
        $const('31-13550-0-5', 'szerokosc/100'),
        $const('31-13530-0-5', 2 * $sides),
        $const('31-13500-0-5', 2 * $sides),
        $const('31-13520-0-5', 2 * $sides),
        $const('09-13070-0-0', 2 * $sides),
        $const('00-13180-0-0', 2 * $sides),
        $const('09-13050-0-5', 3),
    ];
};

$micro1 = [
    ['32-10000-4-5', '100 x 190/225'], ['32-10100-4-5', '100 x 225/260'],
    ['32-10010-4-5', '125 x 190/225'], ['32-10110-4-5', '125 x 225/260'],
    ['32-10020-4-5', '150 x 190/225'], ['32-10120-4-5', '150 x 225/260'],
    ['32-10030-4-5', '180 x 190/225'], ['32-10130-4-5', '180 x 225/260'],
    ['32-10300-4-5', '240 x 190/225'], ['32-10310-4-5', '240 x 225/260'],
];

$micro2 = [];
foreach ([100 => ['32-11080-4-5', '32-11040-4-5', '32-11000-4-5'], 125 => ['32-11090-4-5', '32-11050-4-5', '32-11010-4-5'],
    150 => ['32-11100-4-5', '32-11060-4-5', '32-11020-4-5'], 180 => ['32-11110-4-5', '32-11070-4-5', '32-11030-4-5']] as $size => $skus) {
    foreach (['225,7/236,7 - 186,7/199,7', '236,7/250,7 - 199,7/212,7', '250,7/260,2 - 212,7/225,7'] as $i => $range) {
        $micro2[] = [$skus[$i], "$size x $range"];
    }
}

$midi1 = [];
foreach ([100, 125, 150, 180, 240] as $i => $size) {
    foreach ([45 => '60/120', 40 => '120/180', 35 => '180/240', 30 => '240/300'] as $base => $range) {
        $midi1[] = ['31-12' . ($base * 10 + $i * 10) . '-4-5', "$size x $range"];
    }
}

$midi2 = [];
foreach ([100, 125, 150, 180, 240] as $i => $size) {
    $midi2[] = ['31-12' . (780 + $i * 10) . '-4-5', "$size x 208/230 - 169/188"];
    $midi2[] = ['31-12' . (830 + $i * 10) . '-4-5', "$size x 228/250 - 189/208"];
}

// --- Moskitiery ramkowe ------------------------------------------------------
// Ilości w jednostkach z Excela (100 szt / 100 m), siatka w metrach.

$perimeter = fn(string $extra = '') => '2*(szerokosc+wysokosc)/10000' . $extra;

/** Kolor A/B/C: dopłata 5% i 10% od ceny bazowej. */
$colour = fn(float $base) => $select('Kolor', [
    ['', 'A'],
    ['', 'B (+5%)', round($base * 0.05, 2)],
    ['', 'C (+10%)', round($base * 0.10, 2)],
]);

$zg = [
    $colour(119.31), $h, $w,
    $const('S-160-02-600-9017', $perimeter()),
    $const('S-140-01-9003', '0.04'),
    $const('S-130-01-9016-350', $perimeter()),
    $const('S-170-02-9017', '0.01'),
    $const('S-101-01-12', '0.08'),
    $const('S-107-01', '0.08'),
    $const('S-106-01', '0.08'),
    $const('Mos000131', 'szerokosc/100'),
];

$mdp = [
    $colour(1279.20), $h, $w,
    $const('Mos000102', '0.04'),
    $const('Mos000097', $perimeter()),
    $const('Mos000156', 'wysokosc/100+0.1'),
    $const('Mos000104', '0.02'),
    $const('Mos000040', $perimeter()),
    $const('Mos000105', $perimeter()),
    $const('Mos000103', '0.02'),
];

$mdu = [
    $colour(810.63),
    $select('Strona otwierania', [['', 'lewa'], ['', 'prawa']]),
    $h, $w,
    $const('Mos000140', '0.03'),
    $const('Mos000086', '0.01'),
    $const('Mos000139', '0.03'),
    $const('Mos000072', '0.04'),
    $const('Mos000071', $perimeter()),
    $const('Mos000091', '0.03'),
    $const('Mos000131', 'wysokosc/100+0.1'),
    $const('Mos000087', '0.02'),
    $const('Mos000040', $perimeter('+0.001')),
    $const('Mos000089', $perimeter('+0.001')),
    $const('Mos000094', '0.06'),
];

$mr = [
    $colour(184.50), $h, $w,
    $const('Mos000030', '0.04'),
    $const('Mos000197', '0.08'),
    $const('Mos000020', $perimeter()),
    $const('Mos000159', 'szerokosc/100'),
    $const('Mos000043', '0.01'),
    $const('Mos000167', '0.0015'),
    $const('Mos000039', $perimeter()),
    $const('Mos000196', '0.08'),
    $const('S-101-01-07', '0.08'),
];

$ms = [
    $colour(253.83), $h, $w,
    $const('Mos000061', '0.04'),
    $const('Mos000054', $perimeter('+0.001')),
    $const('Mos000159', 'szerokosc/100+0.2'),
    $const('Mos000042', '0.08'),
    $const('Mos000167', '0.01'),
    $const('Mos000039', $perimeter('+0.002')),
];

// --- Produkty: nazwa, SKU, cena, status, dodatkowa kategoria, opcje ----------

$products = [
    ['Plisa Antracyt', 'Plisa-0001', '114.39', 'publish', 'Plisy', $plisa],
    ['AUTO SHADE mechanizm rolety rzymskiej podwójnej', 'AShade-0001', '749.07', 'publish', 'Rolety rzymskie', $autoshade],
    ['Moskitiera drzwiowa plisowana 13 – 1S (jednostronna)', 'MPlis13-1S', '', 'draft', 'Moskitiery', $micro(1, $micro1)],
    ['Moskitiera drzwiowa plisowana 13 – 2S (dwustronna)', 'MPlis13-2S', '', 'draft', 'Moskitiery', $micro(2, $micro2)],
    ['Moskitiera drzwiowa plisowana 22 – 1S (jednostronna)', 'MPlis22-1S', '', 'draft', 'Moskitiery', $midi(1, $midi1)],
    ['Moskitiera drzwiowa plisowana 22 – 2S (dwustronna)', 'MPlis22-2S', '', 'draft', 'Moskitiery', $midi(2, $midi2)],
    ['Moskitiera ZG', 'MoskZG-0001', '119.31', 'draft', 'Moskitiery', $zg],
    ['Moskitiera MDP', 'MoskMDP-0001', '1279.20', 'draft', 'Moskitiery', $mdp],
    ['Moskitiera MDU', 'MoskMDU-0001', '810.63', 'draft', 'Moskitiery', $mdu],
    ['Moskitiera MR', 'MoskMR-0001', '184.50', 'draft', 'Moskitiery', $mr],
    ['Moskitiera MS', 'MoskMS-0001', '253.83', 'draft', 'Moskitiery', $ms],
];

if ($missing) {
    WP_CLI::error('Brak składników o SKU: ' . implode(', ', array_keys($missing)));
}

$term = function (string $name): int {
    $found = get_terms(['taxonomy' => 'product_cat', 'name' => $name, 'hide_empty' => false, 'fields' => 'ids']);
    if (is_wp_error($found) || count($found) !== 1) {
        WP_CLI::error("Kategoria \"$name\": oczekiwano jednej.");
    }
    return (int) $found[0];
};

foreach ($products as [$name, $sku, $price, $status, $category, $options]) {
    $categories = [$term('Wszystkie'), $term('Systemy'), $term($category)];

    if (wc_get_product_id_by_sku($sku)) {
        WP_CLI::line("pominięty (już jest): $name");
        continue;
    }

    if (! $write) {
        WP_CLI::line(sprintf('%s | %s | %s zł | %s | opcji: %d', $name, $sku, $price ?: '-', $status, count($options)));
        continue;
    }

    $product = new WC_Product_Simple();
    $product->set_name($name);
    $product->set_sku($sku);
    $product->set_status($status);
    $product->set_regular_price($price);
    $product->set_category_ids($categories);
    $product_id = $product->save();

    update_field('field_product_configurator_is_configurator', 1, $product_id);
    update_field('field_product_configurator_configurator_options', $options, $product_id);

    WP_CLI::line("dodany: $product_id  $name");
}

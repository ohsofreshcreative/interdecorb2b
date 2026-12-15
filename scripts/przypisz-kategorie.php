<?php

/**
 * Tworzy drzewko kategorii produktów i przypisuje do nich opublikowane produkty na podstawie nazwy i SKU.
 *
 * Próba (nic nie zapisuje, tylko raport CSV):
 *   wp eval-file scripts/przypisz-kategorie.php /sciezka/raport.csv
 * Zapis:
 *   wp eval-file scripts/przypisz-kategorie.php /sciezka/raport.csv zapisz
 *
 * - Dotychczasowe kategorie produktu (np. "Wszystkie") zostają, nowe są tylko dopisywane.
 * - Produkty, które mają już jakąkolwiek kategorię inną niż "Wszystkie", są pomijane – skrypt można
 *   puszczać ponownie (np. po synchronizacji z WAPRO) bez nadpisywania ręcznych poprawek.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

$report_path = $args[0] ?? '';
$write       = ($args[1] ?? '') === 'zapisz';

if ($report_path === '') {
    WP_CLI::error('Podaj ścieżkę raportu CSV.');
}

const CAT_OTHER = 'Pozostałe';

// Kolejność = kolejność na liście w sklepie
$tree = [
    'Żaluzje'                => ['Drewniane', 'Drewniane abachi', 'Bambusowe', 'Bambusowe szczotkowane'],
    'Komponenty do żaluzji'  => ['Taśmy i lamele', 'Rynny i osłony', 'Sznurki i pokrętła'],
    'Rolety'                 => ['Rolety i zestawy', 'Rolety rzymskie'],
    'Plisy'                  => [],
    'Moskitiery'             => [],
    'Karnisze i szyny'       => ['Karnisze elektryczne', 'Karnisze i drążki', 'Systemy panelowe', 'Szyny i akcesoria'],
    'Tkaniny'                => ['Tkaniny', 'Podszewki'],
    'Taśmy do zasłon'        => [],
    'Automatyka'             => ['Silniki', 'Piloty i sterowanie'],
    'Łańcuchy i obciążniki'  => [],
    'Pergole'                => [],
    'Próbniki i wzorniki'    => [],
    CAT_OTHER                => [],
];

// Koszty, usługi, pojazdy itp. z WAPRO – to nie towar, nie trafiają do żadnej nowej kategorii
$not_goods = '/samoch[oó]d|motocykl|opona|czynsz|odsetki|^usług|wywóz|^koszty|zwrot koszt|transport-|wypożyczenie|badanie techn|^złom|pobranie|wysyłka na|przesyłk|^naprawa|^montaż |pomiar z dojazdem|^dopłata|^zaprogramowanie|^lakierowanie|^reklamówka|okresowe|^zwrot towaru|^przygotowanie koloru/u';

// [wzorzec nazwy, kategoria, podkategoria] – wygrywa pierwsze trafienie
$by_name = [
    ['/próbnik|wzornik|katalog|\bwzor\.|collection book|col\.? ?book|karta kolor|ekspozytor|próbki|^wieszak - /u', 'Próbniki i wzorniki', null],

    ['/^żal\. bamb\. szczot/u', 'Żaluzje', 'Bambusowe szczotkowane'],
    ['/^żal\. bamb/u', 'Żaluzje', 'Bambusowe'],
    ['/^żal\. drew\. abachi/u', 'Żaluzje', 'Drewniane abachi'],
    ['/^żal\. drew/u', 'Żaluzje', 'Drewniane'],
    ['/^żal\. alu|^żaluzja /u', 'Żaluzje', null],

    ['/pergol|zip ?- ?screen/u', 'Pergole', null],
    ['/moskit|^z?msk\b|^ms uszczelka|^narożnik (zewn|do profilu)|szpros|^mg (micro|midi|uszcz|taśma)|antyinsekt|\bmd-\d|siatk[aęi] .*pcv|siatka (czarna|szara)|prowadząca siatkę/u', 'Moskitiery', null],
    ['/^pl tkanina|^tk\.? ?roletowa/u', 'Tkaniny', 'Tkaniny'],
    ['/^plisa|\bplis|^pl /u', 'Plisy', null],

    ['/rzymsk|auto shade/u', 'Rolety', 'Rolety rzymskie'],
    ['/^pakiet elektr|silnik|^napęd|siłownik|sonesse|^am(35|68|75)\b|limit switch|^sta am|tilt &/u', 'Automatyka', 'Silniki'],
    ['/^(led )?pilot (?!napęd|regul)|nadajnik|odbiornik|tahoma|zasilacz|akumulator|ładowark|^sterownik|czujnik|smart home|smoove|centralis|modulis|connexoon|^centrala|smart hub|^inis |ysia|przycisk ścienny/u', 'Automatyka', 'Piloty i sterowanie'],
    ['/glydea|autoline|movelite|irismo|^como20|karnisz.*(elektr|triq|dts)|do karnisz.*elektr/u', 'Karnisze i szyny', 'Karnisze elektryczne'],

    ['/podszew/u', 'Tkaniny', 'Podszewki'],
    ['/^tkanina|^firana|^muratex|textile|^darken|blackout|^tk\.|^tk |^lining|\bcol\.\d|^(mimos|turia|river|venus|como c|maria|matey|diva-fr|thermo-fr|tala|sisa|sepalo|india|caple|agadir|dream c|hope c|laives|silesia|carinthia|lallio|lavanda|linden|riviera|tafista|liuan)\b|cuba collection|^voile|^tablecloth|^curtain|murestor/u', 'Tkaniny', 'Tkaniny'],

    ['/panel/u', 'Karnisze i szyny', 'Systemy panelowe'],
    ['/^system sznurk|szyn[ay] (ds|ts|ks|cks|cts|hs|as|at ?\d+ (?!.*kaset))|^szyna-/u', 'Karnisze i szyny', 'Szyny i akcesoria'],

    ['/rolet|^(pro_)?zw\. ?rol|^rcm? |kaset|\btdu\b|bęben|^dzień i noc|^rt\d*[abe]\b|^r rura|^mech\.korb|^ham\. ?kas|zamk\.|^pro_/u', 'Rolety', 'Rolety i zestawy'],

    ['/rynn|osłona.*(ft|bamb|bass|abachi|mm)|maskownic/u', 'Komponenty do żaluzji', 'Rynny i osłony'],
    ['/taśma.*(basswood|bamboo|abachi|\bft\b)|^taśma (lam\. ?)?(25|35|50) ?mm|drabin|lamel|^d\d+ jk|^(25|50)-\w+ drewno/u', 'Komponenty do żaluzji', 'Taśmy i lamele'],
    ['/^taśma napędowa/u', 'Karnisze i szyny', 'Karnisze elektryczne'],
    ['/sznur|pokrętł|dzwonek/u', 'Komponenty do żaluzji', 'Sznurki i pokrętła'],
    ['/żaluz|^\w+ korek|\bzrg\b|żyłk|prowadzenie boczne|^v\d+ |^(25|50) ?(c|t|aw) |^acz? |\br\.? ?g\.?\b/u', 'Komponenty do żaluzji', null],

    ['/taśma|^bandex|sztywnik|vliesofix|automatica/u', 'Taśmy do zasłon', null],
    ['/łańcu|^ł\. ?kulk|obciąż|ciężar/u', 'Łańcuchy i obciążniki', null],

    ['/^karnisz|^listwa karnisz|^pręt do zasłon|^rurka metal|drąż|rozet|^wspornik|^końcówka \d+ ?mm|zabala|^przelotka/u', 'Karnisze i szyny', 'Karnisze i drążki'],
    ['/szyn|suwak|ślizgacz|stoper|uchwyt|kółk|łącznik|agrafk|haczyk|zaślepk|giętar|zblocze|^ramię|zwijacz|wózek|pierścień zamyk|stożek|^wieszak (twist|klip|spręż)|^zakończenie|biegi|^klips|\bfes\b|\bcts\b|\bcks\b|\bdts\b|microflex/u', 'Karnisze i szyny', 'Szyny i akcesoria'],
];

// Gdy nazwa nic nie mówi – początek SKU
$by_sku = [
    ['/^mos\d/u', 'Moskitiery', null],
    ['/^(plm|pl)\d/u', 'Plisy', null],
    ['/^(żal|żba|zd|dew|ba\d)/u', 'Komponenty do żaluzji', null],
    ['/^(obs|cbs|rol|top|aut|sto|rc)/u', 'Rolety', 'Rolety i zestawy'],
    ['/^gly/u', 'Karnisze i szyny', 'Karnisze elektryczne'],
    ['/^(ks|ts|sys\d)/u', 'Karnisze i szyny', 'Szyny i akcesoria'],
    ['/^(dr|karn)/u', 'Karnisze i szyny', 'Karnisze i drążki'],
    ['/^(tka|tk)[\d-]/u', 'Tkaniny', 'Tkaniny'],
    ['/^per/u', 'Pergole', null],
];

$classify = function (string $title, string $sku) use ($not_goods, $by_name, $by_sku): ?array {
    $title = mb_strtolower(trim(html_entity_decode($title, ENT_QUOTES, 'UTF-8')));
    $sku   = mb_strtolower(trim($sku));

    if (preg_match($not_goods, $title)) {
        return null;
    }
    foreach ($by_name as [$regex, $parent, $child]) {
        if (preg_match($regex, $title)) {
            return [$parent, $child];
        }
    }
    foreach ($by_sku as [$regex, $parent, $child]) {
        if (preg_match($regex, $sku)) {
            return [$parent, $child];
        }
    }
    return [CAT_OTHER, null];
};

/*--- KTÓRE PRODUKTY ---*/

global $wpdb;

$products = $wpdb->get_results(
    "SELECT p.ID, p.post_title, COALESCE(MAX(m.meta_value), '') AS sku
     FROM {$wpdb->posts} p
     LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_sku'
     WHERE p.post_type = 'product' AND p.post_status = 'publish'
     GROUP BY p.ID, p.post_title
     ORDER BY p.ID"
);

$has_category = array_flip($wpdb->get_col(
    "SELECT DISTINCT r.object_id
     FROM {$wpdb->term_relationships} r
     JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'product_cat'
     JOIN {$wpdb->terms} t ON t.term_id = x.term_id
     WHERE t.slug NOT IN ('wszystkie', 'bez-kategorii', 'uncategorized')"
));

/*--- KLASYFIKACJA + RAPORT ---*/

$groups  = [];
$counts  = [];
$skipped = 0;
$file    = fopen($report_path, 'w');
if (! $file) {
    WP_CLI::error("Nie mogę zapisać raportu: $report_path");
}
fwrite($file, "\xEF\xBB\xBF");
fputcsv($file, ['ID', 'SKU', 'Nazwa', 'Kategoria', 'Podkategoria'], ';', '"', '');

foreach ($products as $product) {
    if (isset($has_category[$product->ID])) {
        $skipped++;
        continue;
    }
    $result = $classify($product->post_title, $product->sku);
    [$parent, $child] = $result ?? ['(nie towar – pominięte)', null];
    fputcsv($file, [$product->ID, trim($product->sku), $product->post_title, $parent, $child ?? ''], ';', '"', '');

    $key = $parent . ($child ? " > $child" : '');
    $counts[$key] = ($counts[$key] ?? 0) + 1;
    if ($result) {
        $groups[$key] ??= ['parent' => $parent, 'child' => $child, 'ids' => []];
        $groups[$key]['ids'][] = (int) $product->ID;
    }
}
fclose($file);

ksort($counts);
foreach ($counts as $key => $count) {
    WP_CLI::line(sprintf('%6d  %s', $count, $key));
}
WP_CLI::line("Razem: " . array_sum($counts) . ", pominięte (mają już kategorię): $skipped");

if (! $write) {
    WP_CLI::success('Próba – nic nie zapisano.');
    return;
}

/*--- ZAPIS ---*/

$ensure_term = function (string $name, int $parent, int $order): int {
    $existing = term_exists($name, 'product_cat', $parent);
    if ($existing) {
        return (int) $existing['term_id'];
    }
    $created = wp_insert_term($name, 'product_cat', ['parent' => $parent]);
    if (is_wp_error($created)) {
        WP_CLI::error("$name: " . $created->get_error_message());
    }
    update_term_meta($created['term_id'], 'order', $order);
    return (int) $created['term_id'];
};

$term_ids = [];
$order    = 1;
foreach ($tree as $parent => $children) {
    $parent_id = $ensure_term($parent, 0, $order++);
    $term_ids[$parent] = $parent_id;
    foreach ($children as $child) {
        $term_ids["$parent > $child"] = $ensure_term($child, $parent_id, $order++);
    }
}

wp_defer_term_counting(true);
$assigned = 0;
foreach ($groups as $key => $group) {
    foreach ($group['ids'] as $product_id) {
        $set = wp_set_object_terms($product_id, $term_ids[$key], 'product_cat', true);
        if (is_wp_error($set)) {
            WP_CLI::warning("Produkt $product_id: " . $set->get_error_message());
            continue;
        }
        $assigned++;
    }
}
wp_defer_term_counting(false);
wc_recount_all_terms();

WP_CLI::success("Przypisano produktów: $assigned");

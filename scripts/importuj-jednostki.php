<?php

/**
 * Importuje jednostki miary z pliku CSV (eksport z WAPRO) i przypisuje je produktom po SKU.
 * Pierwszy wiersz to nagłówki: kolumna "SKU" (albo "Indeks handlowy"/"Indeks") i "Jednostka" (albo "Jednostka miary"/"JM").
 * Separator: średnik, przecinek lub tabulator. Kodowanie: UTF-8 lub Windows-1250.
 *
 *   wp eval-file scripts/importuj-jednostki.php /sciezka/plik.csv          próba, nic nie zapisuje
 *   wp eval-file scripts/importuj-jednostki.php /sciezka/plik.csv zapisz   zapis
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

$file  = $args[0] ?? '';
$write = ($args[1] ?? '') === 'zapisz';

if (! is_file($file)) {
    WP_CLI::error('Podaj plik CSV.');
}

$text = file_get_contents($file);
if (! mb_check_encoding($text, 'UTF-8')) {
    $text = iconv('WINDOWS-1250', 'UTF-8//IGNORE', $text);
}
$text = preg_replace('/^\xEF\xBB\xBF/', '', $text);

$firstLine  = strtok($text, "\r\n");
$separators = [';' => 0, ',' => 0, "\t" => 0];
foreach ($separators as $separator => $n) {
    $separators[$separator] = substr_count((string) $firstLine, $separator);
}
arsort($separators);
$separator = array_key_first($separators);

$stream = fopen('php://temp', 'r+');
fwrite($stream, $text);
rewind($stream);

$header = array_map(fn($h) => mb_strtolower(trim((string) $h)), fgetcsv($stream, 0, $separator, '"', '') ?: []);
$column = function (array $names) use ($header) {
    foreach ($names as $name) {
        $index = array_search($name, $header, true);
        if ($index !== false) return $index;
    }
    return null;
};

$skuColumn  = $column(['sku', 'indeks handlowy', 'indeks']);
$unitColumn = $column(['jednostka', 'jednostka miary', 'jm', 'j.m.']);

if ($skuColumn === null || $unitColumn === null) {
    WP_CLI::error('Brak kolumny SKU lub Jednostka. Nagłówki w pliku: ' . implode(' | ', $header));
}

$changed = $same = $empty = 0;
$missing = [];
$units   = [];

while (($row = fgetcsv($stream, 0, $separator, '"', '')) !== false) {
    $sku  = trim((string) ($row[$skuColumn] ?? ''));
    $unit = sanitize_text_field((string) ($row[$unitColumn] ?? ''));

    if ($sku === '' || $unit === '') {
        $empty++;
        continue;
    }

    $productId = (int) wc_get_product_id_by_sku($sku);
    if (! $productId) {
        $missing[] = $sku;
        continue;
    }

    $units[$unit] = ($units[$unit] ?? 0) + 1;

    if (get_post_meta($productId, \App\WooCommerce\PriceDisplay::UNIT_META, true) === $unit) {
        $same++;
        continue;
    }

    $changed++;
    if ($write) {
        update_post_meta($productId, \App\WooCommerce\PriceDisplay::UNIT_META, $unit);
    }
}

foreach ($units as $unit => $n) {
    WP_CLI::line("$unit: $n");
}
if ($missing) {
    WP_CLI::warning(count($missing) . ' SKU nie ma w sklepie (jeśli brakuje zer na początku, uciął je Excel), np. ' . implode(', ', array_slice($missing, 0, 20)));
}
WP_CLI::line(($write ? 'Zapisane' : 'Do zapisania') . ": $changed, bez zmian: $same, puste wiersze: $empty");

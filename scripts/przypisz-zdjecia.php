<?php

/**
 * Importuje poglądowe zdjęcia (rendery) i przypisuje je grupom produktów po nazwie.
 * Jedno zdjęcie trafia do wielu produktów. Produkt, który ma już zdjęcie, jest pomijany.
 *
 *   wp eval-file scripts/przypisz-zdjecia.php /sciezka/do/zdjec          próba, nic nie zapisuje
 *   wp eval-file scripts/przypisz-zdjecia.php /sciezka/do/zdjec zapisz   zapis
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

$dir   = rtrim($args[0] ?? '', '/');
$write = ($args[1] ?? '') === 'zapisz';

if (! is_dir($dir)) {
    WP_CLI::error('Podaj folder ze zdjęciami.');
}

// Pierwsza pasująca reguła wygrywa; null = celowo bez zdjęcia.
// [wzorzec nazwy, plik bez rozszerzenia, tekst alternatywny]
$rules = [
    ['/próbnik|wystawka/iu', null, ''],

    ['/^żal\.? ?bamb\.? szczot\.?\s+25 ?mm/iu', 'zal-bambus-szczot-25', 'Żaluzja bambusowa szczotkowana 25 mm'],
    ['/^żal\.? ?bamb\.? szczot\.?\s+50 ?mm/iu', 'zal-bambus-szczot-50', 'Żaluzja bambusowa szczotkowana 50 mm'],
    ['/^żal\.? ?bamb\.?\s+25 ?mm/iu', 'zal-bambus-25', 'Żaluzja bambusowa 25 mm'],
    ['/^żal\.? ?bamb\.?\s+50 ?mm/iu', 'zal-bambus-50', 'Żaluzja bambusowa 50 mm'],
    ['/^żal\.? ?drew\.? abachi\s+50 ?mm/iu', 'zal-abachi-50', 'Żaluzja drewniana abachi 50 mm'],
    ['/^żal\.? ?drew\.?\s+(elektryczna\s+)?25 ?mm/iu', 'zal-drewno-25', 'Żaluzja drewniana 25 mm'],
    ['/^(żal\.? ?drew\.?\s+(elektryczna\s+)?|żaluzja drewniana elektr\. )50 ?mm/iu', 'zal-drewno-50', 'Żaluzja drewniana 50 mm'],
    ['/^(żal\. alu\. ?|żaluzja aluminiowa |żaluzja pozioma .*aluminiowa )50 ?mm/iu', 'zal-alu-50', 'Żaluzja aluminiowa 50 mm'],
    ['/^(żal\. alu\. ?|żaluzja aluminiowa |żaluzja pozioma .*aluminiowa )(16|25) ?mm/iu', 'zal-alu-25', 'Żaluzja aluminiowa 25 mm'],

    ['/^plisa biały/iu', 'plisa-bialy', 'Plisa, profil biały'],
    ['/^plisa srebrny/iu', 'plisa-srebrny', 'Plisa, profil srebrny'],
    ['/^plisa antracyt/iu', 'plisa-antracyt', 'Plisa, profil antracyt'],
    ['/^plisa czarny/iu', 'plisa-czarny', 'Plisa, profil czarny'],
    ['/^plisa br[ąa]z/iu', 'plisa-braz', 'Plisa, profil brązowy'],
    ['/^plisa kremowy/iu', 'plisa-kremowy', 'Plisa, profil kremowy'],
    ['/^plisa mahoń/iu', 'plisa-mahon', 'Plisa, profil mahoń'],
    ['/^plisa dąb bag/iu', 'plisa-dab-bagienny', 'Plisa, profil dąb bagienny'],
    ['/^plisa orzech/iu', 'plisa-orzech', 'Plisa, profil orzech'],
    ['/^plisa sosna/iu', 'plisa-sosna', 'Plisa, profil sosna'],
    ['/^plisa winchest/iu', 'plisa-winchester', 'Plisa, profil winchester'],
    ['/^plisa złoty d/iu', 'plisa-zloty-dab', 'Plisa, profil złoty dąb'],

    ['/^auto shade mechanizm rolety rzymskiej podwójnej/iu', 'rzymska-podwojna', 'Roleta rzymska podwójna Auto Shade'],
    ['/^(roleta rzymska elektr|zestaw rolety rzymskiej 230 ?v)/iu', 'rzymska-elektryczna', 'Roleta rzymska elektryczna'],
    ['/^(roleta rzymska|zestaw rolety rzymskiej)/iu', 'rzymska', 'Roleta rzymska'],
    ['/^dzień i noc/iu', 'dzien-noc', 'Roleta dzień i noc'],
    ['/^(zestaw rolety|(pro_)?zw\. ?rol|roleta (wolnowisząca|kasetowa))/iu', 'roleta', 'Roleta materiałowa'],

    ['/^moskitiera drzwiowa plisowana.*2S/iu', 'moskitiera-plis-2s', 'Moskitiera drzwiowa plisowana dwustronna'],
    ['/^moskitiera drzwiowa plisowana/iu', 'moskitiera-plis-1s', 'Moskitiera drzwiowa plisowana'],
    ['/^moskitiera mdp\b/iu', 'moskitiera-przesuwna', 'Moskitiera przesuwna'],
    ['/^moskitiera mdu\b/iu', 'moskitiera-drzwi', 'Moskitiera drzwiowa'],
    ['/^moskitiera (mr|ms|zg)\b.*cm\s*[bc]$/iu', 'moskitiera-okno-braz', 'Moskitiera okienna, rama brązowa'],
    ['/^moskitiera (mr|ms|zg)\b/iu', 'moskitiera-okno', 'Moskitiera okienna'],

    ['/^karnisz (sling|święcący)/iu', null, ''],
    ['/^karnisz .*czarny/iu', 'karnisz-elektryczny-czarny', 'Karnisz elektryczny czarny'],
    ['/^karnisz (elektr|glydea|dts|triq|movelite|irismo)/iu', 'karnisz-elektryczny', 'Karnisz elektryczny'],
    ['/^system sznurk.*czarny/iu', 'system-sznurkowy-czarny', 'System sznurkowy do zasłon czarny'],
    ['/^system sznurk/iu', 'system-sznurkowy', 'System sznurkowy do zasłon'],
    ['/^system panelowy/iu', 'system-panelowy', 'System panelowy'],

    ['/^pergola manualna .*white/iu', 'pergola-biala', 'Pergola biała'],
    ['/^pergola( manualna .*| bioklimatyczna .*| [\d.,]+ ?x ?[\d.,]+ ?m)?$/iu', 'pergola-antracyt', 'Pergola antracytowa'],
];

global $wpdb;
$products = $wpdb->get_results("SELECT p.ID, p.post_title FROM {$wpdb->posts} p
    LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id' AND m.meta_value > 0
    WHERE p.post_type = 'product' AND p.post_status = 'publish' AND m.meta_id IS NULL ORDER BY p.ID");

$groups = [];
foreach ($products as $product) {
    foreach ($rules as $i => [$pattern, $file]) {
        if (preg_match($pattern, trim($product->post_title))) {
            if ($file) {
                $groups[$i][] = $product;
            }
            break;
        }
    }
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$total = 0;
foreach ($rules as $i => [, $file, $alt]) {
    if (! $file) {
        continue;
    }
    $items = $groups[$i] ?? [];
    $path  = "$dir/$file.webp";
    WP_CLI::line(sprintf('%5d  %-28s %s%s', count($items), $file, is_file($path) ? '' : '[BRAK PLIKU] ', $items ? 'np. ' . $items[0]->post_title : ''));

    if (! $write || ! $items || ! is_file($path)) {
        continue;
    }

    $attachment = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_zdjecie_pogladowe' AND meta_value = %s LIMIT 1", $file
    ));

    if (! $attachment) {
        $tmp = wp_tempnam("$file.webp");
        copy($path, $tmp);
        $attachment = media_handle_sideload(['name' => "$file.webp", 'tmp_name' => $tmp], 0, $alt);
        if (is_wp_error($attachment)) {
            WP_CLI::warning("$file: " . $attachment->get_error_message());
            continue;
        }
        update_post_meta($attachment, '_wp_attachment_image_alt', $alt);
        update_post_meta($attachment, '_zdjecie_pogladowe', $file);
    }

    foreach ($items as $product) {
        update_post_meta($product->ID, '_thumbnail_id', $attachment);
        $total++;
    }
}

$write ? WP_CLI::success("Przypisano zdjęcie do $total produktów.") : WP_CLI::success('Próba – nic nie zapisano. Pasuje: ' . array_sum(array_map('count', $groups)));

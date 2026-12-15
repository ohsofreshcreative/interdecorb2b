<?php

namespace App;

use App\WooCommerce\Configurator;
use App\WooCommerce\WaproDefinitions;

// Inicjalizacja konfiguratora produktów złożonych
add_action('init', function () {
    (new Configurator())->init();
});

// Eksport definicji (składu wyrobu) do WAPRO – REST API + CSV w panelu zamówienia.
// Rejestrowane poza "init", bo rest_api_init / admin_post_* muszą być podpięte wcześniej.
(new WaproDefinitions())->init();

// Auto-generowanie klucza z etykiety w ACF (panel admina, edycja produktu)
add_action('admin_footer', function () {
    $screen = get_current_screen();
    if (! $screen || $screen->post_type !== 'product') {
        return;
    }
    ?>
    <style>
    .cfg-hidden-field { display: none !important; }
    </style>
    <script>
    jQuery(document).ready(function ($) {
        function slugify(text) {
            var map = {ą:'a',ć:'c',ę:'e',ł:'l',ń:'n',ó:'o',ś:'s',ź:'z',ż:'z'};
            return (text || '').toLowerCase()
                .replace(/[ąćęłńóśźż]/g, function(m){ return map[m] || m; })
                .replace(/[^a-z0-9]+/g, '_')
                .replace(/^_+|_+$/g, '');
        }

        // Dokłada sufiks _2, _3... jeśli dany slug jest już użyty przez sąsiedni wiersz
        // (np. po zduplikowaniu wiersza w repeaterze, gdzie klucz kopiuje się razem z resztą pól)
        function uniqueSlug(base, usedSlugs) {
            if (!base) return base;
            var slug = base, i = 2;
            while (usedSlugs.indexOf(slug) !== -1) {
                slug = base + '_' + i;
                i++;
            }
            return slug;
        }

        // Przelicza klucz danego wiersza na bazie etykiety, pilnując unikalności względem rodzeństwa
        function regenerateRowKey($row, $keyInput, labelValue, keySelector) {
            if (!$keyInput.length) return;
            var base = slugify(labelValue);
            if (!base) {
                $keyInput.val('');
                return;
            }
            var used = [];
            $row.siblings('.acf-row').each(function () {
                var $k = $(this).find(keySelector);
                if ($k.length && $k.val()) used.push($k.val());
            });
            $keyInput.val(uniqueSlug(base, used));
        }

        // Klucz opcji (zewnętrzny repeater) ← z Etykiety
        function syncOptionKey($row) {
            var keySelector = '> .acf-fields > [data-name="key"] input[type="text"]';
            var $label = $row.find('> .acf-fields > [data-name="label"] input[type="text"]');
            var $key   = $row.find(keySelector);
            if (!$label.length || !$key.length) return;
            regenerateRowKey($row, $key, $label.val(), keySelector);
        }

        $(document).on('input', '[data-name="configurator_options"] > .acf-input [data-name="label"] input[type="text"]', function () {
            syncOptionKey($(this).closest('.acf-row'));
        });

        // Klucz wartości (wewnętrzny repeater values) ← z Etykiety wartości
        function syncValueKey($row) {
            var keySelector = '[data-name="value_key"] input[type="text"]';
            var $label = $row.find('[data-name="value_label"] input[type="text"]');
            var $key   = $row.find(keySelector);
            if (!$label.length || !$key.length) return;
            regenerateRowKey($row, $key, $label.val(), keySelector);
        }

        $(document).on('input', '[data-name="values"] [data-name="value_label"] input[type="text"]', function () {
            syncValueKey($(this).closest('.acf-row'));
        });

        // Po zduplikowaniu wiersza (ACF kopiuje też ukryty klucz) – od razu przelicz klucz na nowo,
        // żeby dwa wiersze nigdy nie współdzieliły tej samej zmiennej na froncie.
        if (typeof acf !== 'undefined' && acf.addAction) {
            acf.addAction('append', function ($el) {
                if (!$el || !$el.hasClass || !$el.hasClass('acf-row')) return;

                if ($el.closest('[data-name="values"]').length) {
                    syncValueKey($el);
                } else if ($el.closest('[data-name="configurator_options"]').length) {
                    syncOptionKey($el);
                }
            });
        }
    });
    </script>
    <?php
});

/**
 * Dodaje nową pozycję "Zamów ponownie" do menu "Moje konto" w WooCommerce.
 */
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
    // Umieszczenie nowej pozycji przed "Wyloguj się"
    $logout = $items['customer-logout'];
    unset( $items['customer-logout'] );
    $items['reorder'] = __( 'Zamów ponownie', 'woocommerce' );
    $items['customer-logout'] = $logout;
    return $items;
}, 25 );

/**
 * Dodaje endpoint dla nowej podstrony.
 */
add_action( 'init', function () {
    add_rewrite_endpoint( 'reorder', EP_PAGES );
} );

/**
 * Wyświetla zawartość podstrony "Zamów ponownie".
 */
add_action( 'woocommerce_account_reorder_endpoint', function () {
    $customer_id = get_current_user_id();
    if ( ! $customer_id ) {
        return;
    }

    $customer_orders = wc_get_orders( [
        'customer_id' => $customer_id,
        'status'      => ['wc-completed', 'wc-processing'],
        'limit'       => -1,
    ] );

    $products_ordered = [];
    if ($customer_orders) {
        foreach ( $customer_orders as $order ) {
            foreach ( $order->get_items() as $item ) {
                $product = $item->get_product();
                if ( $product && $product->exists() && $product->is_purchasable() ) {
                    $products_ordered[ $product->get_id() ] = $product;
                }
            }
        }
    }

    echo \Roots\view('woocommerce.myaccount.reorder-page', [
        'products' => $products_ordered,
    ])->render();
} );


/**
 * Pozostałe funkcje WooCommerce
 */

// Wyłącz liczniki w widgetach/warstwach Woo
add_filter('woocommerce_layered_nav_count', '__return_false');
add_filter('woocommerce_product_categories_widget_args', function ($args) {
  $args['show_count'] = 0;
  return $args;
});

add_action('wp', function () {
  if (is_product()) {
    remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
  }
});
/*--- MOJE KONTO: ZAMÓWIENIA ---*/

// Lista zamówień (endpoint /my-account/orders/) – 10 zamówień na stronę.
add_filter('woocommerce_my_account_my_orders_query', function ($args) {
    if (is_wc_endpoint_url('orders')) {
        $args['limit'] = 10;
    }
    return $args;
});

// AJAX "Załaduj więcej" – zwraca kolejne wiersze tabeli zamówień zalogowanego klienta.
add_action('wp_ajax_load_more_orders', function () {
    if (! check_ajax_referer('load_more_orders', 'nonce', false) || ! is_user_logged_in()) {
        wp_send_json_error('Brak uprawnień.', 401);
    }

    $page = max(1, absint($_POST['page'] ?? 1));

    $customer_orders = wc_get_orders([
        'customer' => get_current_user_id(),
        'limit'    => 10,
        'page'     => $page,
        'orderby'  => 'date',
        'order'    => 'DESC',
        'paginate' => true,
    ]);

    $wp_button_class = wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : '';

    ob_start();
    wc_get_template('myaccount/orders-rows.php', [
        'customer_orders' => $customer_orders,
        'wp_button_class' => $wp_button_class,
    ]);
    $html = ob_get_clean();

    wp_send_json_success([
        'html'     => $html,
        'has_more' => $page < (int) $customer_orders->max_num_pages,
    ]);
});

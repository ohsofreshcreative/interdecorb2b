<?php

namespace App;

use App\WooCommerce\Configurator;
use App\WooCommerce\PriceDisplay;
use App\WooCommerce\WaproDefinitions;

// Inicjalizacja konfiguratora produktów złożonych
add_action('init', function () {
    (new Configurator())->init();
    (new PriceDisplay())->init(); // ceny netto/brutto i jednostki miary
});

// Liczba produktów na stronę (strona główna, sklep, kategorie)
add_filter('loop_shop_per_page', fn () => 30, 20);

/**
 * Strzałki paginacji (żółte kółka).
 */
function pagination_arrow(string $dir = 'next'): string
{
    $path = $dir === 'prev' ? 'M19 12H5M11 18l-6-6 6-6' : 'M5 12h14M13 6l6 6-6 6';
    $label = $dir === 'prev' ? 'Poprzednia strona' : 'Następna strona';

    return '<span class="sr-only">' . $label . '</span><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $path . '"/></svg>';
}

add_filter('woocommerce_pagination_args', function ($args) {
    $args['prev_text'] = pagination_arrow('prev');
    $args['next_text'] = pagination_arrow('next');
    return $args;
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

// Edycja produktu: krótki opis zaraz pod opisem (przed danymi produktu i polami ACF).
add_action('add_meta_boxes', function (string $screen) {
    global $wp_meta_boxes;

    if ($screen !== 'product') {
        return;
    }

    foreach ($wp_meta_boxes['product'] ?? [] as $context => $priorities) {
        foreach ($priorities as $priority => $boxes) {
            if (empty($boxes['postexcerpt'])) {
                continue;
            }

            $box = $boxes['postexcerpt'];
            $box['title'] = 'Krótki opis';
            unset($wp_meta_boxes['product'][$context][$priority]['postexcerpt']);
            $wp_meta_boxes['product']['normal']['high'] = ['postexcerpt' => $box] + ($wp_meta_boxes['product']['normal']['high'] ?? []);

            return;
        }
    }
}, 99);

// Zapisana kolejność z przeciągania nie może przesunąć krótkiego opisu spod opisu.
add_filter('get_user_option_meta-box-order_product', function ($order) {
    if (! is_array($order)) {
        return $order;
    }

    return array_map(
        fn ($ids) => implode(',', array_diff(explode(',', (string) $ids), ['postexcerpt'])),
        $order
    );
});

// Opis produktu zwija się jak pozostałe panele (WooCommerce robi z niego panel, ale bez przycisku).
// Stan zapamiętuje przeglądarka (localStorage). Wygląd: "OPIS PRODUKTU" w resources/css/admin.css.
add_action('admin_footer', function () {
    $screen = get_current_screen();
    if (! $screen || $screen->post_type !== 'product' || $screen->base !== 'post') {
        return;
    }
    ?>
    <script>
    jQuery(function ($) {
        var key = 'interdecor-desc-closed';
        var tries = 0;

        function init() {
            var $box = $('#postdivrich');
            var $head = $box.children('.postbox-header');

            if (!$head.length) {
                if ($box.length && tries++ < 40) setTimeout(init, 50);
                return;
            }

            var $btn = $('<button type="button" class="handlediv desc-toggle" aria-expanded="true">' +
                '<span class="screen-reader-text">Przełącz panel: Opis produktu</span>' +
                '<span class="toggle-indicator" aria-hidden="true"></span></button>');

            $head.addClass('desc-head').append($('<div class="handle-actions hide-if-no-js"></div>').append($btn));

            function set(closed) {
                $box.toggleClass('closed', closed);
                $btn.attr('aria-expanded', closed ? 'false' : 'true');
                try { localStorage.setItem(key, closed ? '1' : '0'); } catch (e) {}
                if (!closed) $(window).trigger('resize');
            }

            var stored = null;
            try { stored = localStorage.getItem(key); } catch (e) {}
            if (stored === '1') set(true);

            $head.on('click', function (e) {
                if ($(e.target).closest('a, input, select, textarea').length) return;
                set(!$box.hasClass('closed'));
            });
        }

        init();
    });
    </script>
    <?php
});

// Opcje konfiguratora w edycji produktu: każdy wiersz (opcja i wartość) ma nagłówek ze streszczeniem,
// który zwija/rozwija wiersz, a listy mają "Rozwiń/Zwiń wszystkie". Domyślnie wiersze są zwinięte –
// rozwinięte zostają te, które otwierano w tej karcie przeglądarki (sessionStorage), nowe i te z błędem.
// Wygląd: sekcja "KONFIGURATOR W EDYCJI PRODUKTU" w resources/css/admin.css.
add_action('admin_footer', function () {
    $screen = get_current_screen();
    if (! $screen || $screen->post_type !== 'product' || $screen->base !== 'post') {
        return;
    }
    ?>
    <script>
    jQuery(function ($) {
        var REPEATERS = { configurator_options: 'option', values: 'value' };
        var TYPES = { product_select: 'Wybór produktu', dimension: 'Wymiar', constant_product: 'Element stały' };
        var storeKey = 'cfg-open-' + ($('#post_ID').val() || '0');
        var open = [];

        try { open = JSON.parse(sessionStorage.getItem(storeKey) || '[]'); } catch (e) {}

        function remember(path, isOpen) {
            open = open.filter(function (p) { return p !== path; });
            if (isOpen) open.push(path);
            try { sessionStorage.setItem(storeKey, JSON.stringify(open)); } catch (e) {}
        }

        function kind($row) {
            return REPEATERS[$row.closest('.acf-field-repeater').data('name')] || null;
        }

        function path($row) {
            return $row.parents('.acf-row').addBack().map(function () { return $(this).data('id'); }).get().join('/');
        }

        function sub($row, name) {
            return $row.children('.acf-fields').children('.acf-field[data-name="' + name + '"]');
        }

        function val($row, name) {
            return String(sub($row, name).find('input:not([type="hidden"]), select, textarea').first().val() || '').trim();
        }

        function picked($row, name) {
            var $select = sub($row, name).find('select').first();
            return $select.val() ? $.trim($select.find('option:selected').text()) : '';
        }

        function rows($field) {
            return $field.find('> .acf-input > .acf-repeater > .acf-table > tbody > .acf-row:not(.acf-clone)');
        }

        function plural(n, one, few, many) {
            if (n === 1) return one;
            return n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 10 || n % 100 >= 20) ? few : many;
        }

        function money(value) {
            return Number(value).toLocaleString('pl-PL', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' zł';
        }

        function chip(text, mod) {
            return $('<span class="cfg-chip"></span>').addClass(mod ? 'is-' + mod : '').text(text);
        }

        function summary($row) {
            var chips = [];
            var title;

            if (kind($row) === 'option') {
                var type = val($row, 'type');
                title = val($row, 'label');
                chips.push(chip(TYPES[type] || 'Bez typu', 'type'));

                if (type === 'product_select') {
                    var count = rows(sub($row, 'values')).length;
                    chips.push(count ? chip(count + ' ' + plural(count, 'wartość', 'wartości', 'wartości')) : chip('brak wartości', 'warn'));
                    if (sub($row, 'required').find('input[type="checkbox"]').prop('checked')) chips.push(chip('wymagane'));
                } else if (type === 'dimension') {
                    var min = val($row, 'option_min'), max = val($row, 'option_max'), unit = val($row, 'unit');
                    if (min || max) chips.push(chip((min || '…') + '–' + (max || '…') + (unit ? ' ' + unit : '')));
                    if (sub($row, 'is_primary_dimension').find('input[type="checkbox"]').prop('checked')) chips.push(chip('główny wymiar'));
                    if (picked($row, 'dimension_product')) chips.push(chip(picked($row, 'dimension_product')));
                    var ranges = rows(sub($row, 'price_ranges')).length;
                    if (ranges) chips.push(chip('cennik: ' + ranges + ' ' + plural(ranges, 'przedział', 'przedziały', 'przedziałów')));
                } else if (type === 'constant_product') {
                    var product = picked($row, 'constant_product');
                    chips.push(product ? chip(product) : chip('brak produktu', 'warn'));
                    var formula = val($row, 'constant_qty_formula');
                    chips.push(chip(formula ? 'wzór ' + formula : '× ' + (val($row, 'constant_qty') || 1)));
                }
            } else {
                title = val($row, 'value_label');
                var valueProduct = picked($row, 'value_product');
                chips.push(valueProduct ? chip(valueProduct) : chip('brak produktu', 'warn'));
                var valueFormula = val($row, 'value_qty_formula');
                chips.push(chip(valueFormula ? 'wzór ' + valueFormula : '× ' + (val($row, 'value_qty') || 1)));
                var price = parseFloat(val($row, 'value_price_add').replace(',', '.'));
                if (price > 0) chips.push(chip('+ ' + money(price), 'type'));
                var extras = rows(sub($row, 'value_extras')).length;
                if (extras) chips.push(chip('+ ' + extras + ' ' + plural(extras, 'składnik', 'składniki', 'składników')));
            }

            return { title: title, chips: chips };
        }

        function refresh($row) {
            var $head = $row.children('.acf-fields').children('.cfg-head');
            if (!$head.length) return;

            var data = summary($row);
            $head.find('.cfg-head__title').text(data.title || 'Bez etykiety').toggleClass('is-empty', !data.title);
            $head.find('.cfg-head__chips').empty().append(data.chips);
        }

        function setOpen($row, isOpen, store) {
            $row.toggleClass('cfg-collapsed', !isOpen);
            $row.children('.acf-fields').children('.cfg-head').attr('aria-expanded', isOpen ? 'true' : 'false');
            if (store !== false) remember(path($row), isOpen);
        }

        function setup($row, isOpen) {
            var type = kind($row);
            if (!type || $row.hasClass('acf-clone')) return;

            var $fields = $row.children('.acf-fields');
            if (!$fields.children('.cfg-head').length) {
                $fields.prepend(
                    '<button type="button" class="cfg-head cfg-head--' + type + '" aria-expanded="true">' +
                        '<span class="cfg-head__chevron" aria-hidden="true"></span>' +
                        '<span class="cfg-head__title"></span>' +
                        '<span class="cfg-head__chips"></span>' +
                    '</button>'
                );
            }

            refresh($row);
            setOpen($row, isOpen, false);
        }

        function tools($field) {
            var $label = $field.children('.acf-label');
            if (!$label.length || $label.children('.cfg-tools').length) return;

            $label.prepend(
                '<span class="cfg-tools">' +
                    '<button type="button" class="button-link" data-cfg-all="1">Rozwiń wszystkie</button>' +
                    '<button type="button" class="button-link" data-cfg-all="0">Zwiń wszystkie</button>' +
                '</span>'
            );
        }

        function init($scope, isOpen) {
            $scope.find('.acf-field-repeater').addBack('.acf-field-repeater').filter(function () {
                return REPEATERS[$(this).data('name')];
            }).each(function () { tools($(this)); });

            $scope.find('.acf-row').addBack('.acf-row').each(function () {
                var $row = $(this);
                setup($row, isOpen === undefined ? open.indexOf(path($row)) !== -1 : isOpen);
            });
        }

        var $root = $('.acf-field[data-name="configurator_options"]');
        if (!$root.length) return;

        init($root);

        $(document).on('click', '.cfg-head', function () {
            var $row = $(this).closest('.acf-row');
            setOpen($row, $row.hasClass('cfg-collapsed'));
        });

        $(document).on('click', '.cfg-tools [data-cfg-all]', function (event) {
            event.preventDefault();
            var isOpen = $(this).data('cfg-all') === 1;
            rows($(this).closest('.acf-field-repeater')).each(function () { setOpen($(this), isOpen); });
        });

        $(document).on('input change', '.acf-field[data-name="configurator_options"] :input', function () {
            $(this).parents('.acf-row').each(function () { refresh($(this)); });
        });

        if (window.acf && acf.addAction) {
            // Nowy lub zduplikowany wiersz: rozwinięty, z nagłówkiem; licznik wartości w opcji nadrzędnej od razu aktualny.
            acf.addAction('append', function ($el) {
                if (!$el || !$el.closest('.acf-field[data-name="configurator_options"]').length) return;
                init($el, true);
                $el.parents('.acf-row').each(function () { refresh($(this)); });
            });

            acf.addAction('remove', function ($el) {
                var $parents = $el.parents('.acf-row');
                setTimeout(function () { $parents.each(function () { refresh($(this)); }); }, 400);
            });

            // Błąd walidacji w zwiniętym wierszu musi być widoczny.
            acf.addAction('invalid_field', function (field) {
                field.$el.parents('.acf-row.cfg-collapsed').each(function () { setOpen($(this), true); });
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

<?php

namespace App\WooCommerce;

/**
 * Konfigurator produktów złożonych (np. żaluzja drewniana).
 *
 * Produkt główny jest tylko konfiguratorem – nie posiada własnego SKU/stanu.
 * Każda opcja (kolor drabinki, maskownica, mechanizm...) mapuje na realny produkt WC.
 * Klient widzi w koszyku jedną pozycję (cena bazowa + dopłaty z opcji/wymiarów).
 *
 * Integracja WAPRO (RTNET SubSync): przy składaniu zamówienia każdy produkt składowy jest
 * dokładany jako OSOBNA, realna pozycja zamówienia w cenie 0 zł (cała wartość jest już
 * wliczona w produkt główny) – dzięki temu każda integracja ERP czytająca standardowe pozycje
 * zamówienia ($order->get_items()) widzi i rozlicza faktyczny skład magazynowy, a nie tylko
 * jedną zbiorczą pozycję. WooCommerce automatycznie zmniejsza dla nich stan magazynowy przy
 * opłaceniu zamówienia (standardowy mechanizm rdzenia, bez własnej logiki – patrz uwaga przy
 * historii tej klasy: NIE dodawaj tu ręcznego zdejmowania stanów, bo zdejmie się podwójnie).
 */
class Configurator
{
    /** Klucz metadanych w cart item i order item – pełna konfiguracja z etykietami */
    const CART_CONFIG_KEY = '_configurator_config';

    /** Klucz metadanych – lista produktów składowych [{product_id, sku, name, qty}] */
    const CART_COMPONENTS_KEY = '_configurator_components';

    public function init(): void
    {
        // Zastąp domyślny przycisk "Dodaj do koszyka" na stronie produktu
        add_action('woocommerce_single_product_summary', [$this, 'maybeRenderConfigurator'], 25);

        // Usuń standardową cenę WC przed jej wyrenderowaniem (priorytet 5 < 10 = cena)
        add_action('woocommerce_single_product_summary', [$this, 'removeDefaultHooks'], 5);

        // Zapisz konfigurację do pozycji koszyka
        add_filter('woocommerce_add_cart_item_data', [$this, 'addCartItemData'], 10, 2);

        // Wyświetl konfigurację w koszyku i zamówieniu
        add_filter('woocommerce_get_item_data', [$this, 'displayCartItemData'], 10, 2);

        // Zachowaj unikalne pozycje koszyka (różne konfiguracje = osobne pozycje)
        add_filter('woocommerce_add_to_cart_hash', [$this, 'cartItemHash'], 10, 2);

        // Zapisz konfigurację do pozycji zamówienia
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'saveToOrderItem'], 10, 4);

        // Ukryj pozycje-składniki przed klientem (podsumowanie zamówienia, "Moje zamówienia", maile) –
        // pozostają w $order->get_items(), więc integracje ERP (WAPRO/RTNET) nadal je widzą.
        add_filter('woocommerce_order_item_visible', [$this, 'hideComponentOrderItem'], 10, 2);

        // Ustaw cenę produktu w koszyku (cena bazowa + dopłaty z opcji)
        add_action('woocommerce_before_calculate_totals', [$this, 'setCartItemPrice'], 20);

        // Wyświetl składowe w panelu admina (szczegóły zamówienia)
        add_action('woocommerce_after_order_itemmeta', [$this, 'displayComponentsAdmin'], 10, 3);

        // Wyświetl składowe na stronie "Moje zamówienia" i w mailach (HTML + plain text)
        add_action('woocommerce_order_item_meta_end', [$this, 'displayComponentsFrontendAndEmail'], 10, 4);

        // Live-podgląd składu na stronie produktu – liczony tą samą metodą co dodanie do koszyka
        add_action('wp_ajax_configurator_preview', [$this, 'ajaxPreviewComponents']);
        add_action('wp_ajax_nopriv_configurator_preview', [$this, 'ajaxPreviewComponents']);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function isConfigurator(int $productId): bool
    {
        return (bool) get_field('is_configurator', $productId);
    }

    // -------------------------------------------------------------------------
    // Renderowanie konfiguratora (zastępuje standard. formularz)
    // -------------------------------------------------------------------------

    public function removeDefaultHooks(): void
    {
        global $product;
        if (! $product || ! $this->isConfigurator($product->get_id())) {
            return;
        }
        // Wywołane na priorytecie 5 – przed ceną (10) i add_to_cart (30)
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
    }

    public function maybeRenderConfigurator(): void
    {
        global $product;

        if (! $product || ! $this->isConfigurator($product->get_id())) {
            return;
        }

        $options = get_field('configurator_options', $product->get_id()) ?: [];

        echo \Roots\view('woocommerce.single-product.configurator', [
            'product' => $product,
            'options' => $options,
        ])->render();
    }

    // -------------------------------------------------------------------------
    // Koszyk
    // -------------------------------------------------------------------------

    public function addCartItemData(array $data, int $productId): array
    {
        if (! $this->isConfigurator($productId)) {
            return $data;
        }

        if (empty($_POST['configurator_config'])) {
            return $data;
        }

        // Sanityzacja wejścia
        $raw = sanitize_text_field(wp_unslash($_POST['configurator_config']));
        $input = json_decode($raw, true);

        if (! is_array($input)) {
            return $data;
        }

        // Buduj wzbogaconą konfigurację wyłącznie na bazie danych z ACF (nie ufamy klientowi)
        $enriched   = $this->enrichConfig($productId, $input);
        $components = $this->buildComponents($enriched);

        // Cena finalna = cena bazowa produktu + suma dopłat z wybranych opcji
        $wcProduct    = wc_get_product($productId);
        $basePrice    = $wcProduct ? $this->basePrice($wcProduct, $enriched) : 0.0;
        $priceModifier = array_sum(array_column($enriched['options'], 'price_add'))
            + array_sum(array_column($enriched['dimensions'], 'price_add'));

        $data[self::CART_CONFIG_KEY]       = $enriched;
        $data[self::CART_COMPONENTS_KEY]   = $components;
        $data['_configurator_final_price'] = round($basePrice + $priceModifier, 2);

        return $data;
    }

    /**
     * Live-podgląd składu na stronie produktu (AJAX), liczony dokładnie tą samą metodą
     * co dodanie do koszyka (enrichConfig + buildComponents) – bez żadnych wzorów "na oko" w JS.
     */
    public function ajaxPreviewComponents(): void
    {
        check_ajax_referer('configurator_preview', 'nonce');

        $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        if ($productId <= 0 || ! $this->isConfigurator($productId)) {
            wp_send_json_error(['message' => 'invalid_product']);
        }

        $raw   = isset($_POST['config']) ? wp_unslash($_POST['config']) : '';
        $input = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($input)) {
            $input = ['dimensions' => [], 'options' => []];
        }

        $enriched   = $this->enrichConfig($productId, $input);
        $components = $this->buildComponents($enriched);

        wp_send_json_success([
            'components' => array_map(fn($c) => [
                'name' => $c['name'],
                'sku'  => $c['sku'],
                'qty'  => $c['qty'],
            ], $components),
        ]);
    }

    /**
     * Buduje wzbogaconą konfigurację: raw input (klucze) → etykiety + product_id z ACF.
     * Nigdy nie używa danych przesłanych przez klienta do product_id.
     */
    protected function enrichConfig(int $productId, array $input): array
    {
        $acfOptions = get_field('configurator_options', $productId) ?: [];

        $enriched = [
            'dimensions'         => [],
            'options'            => [],
            '_primary_dimension' => null,
        ];

        foreach ($acfOptions as $opt) {
            $key  = $opt['key'];
            $type = $opt['type'];

            if ($type === 'dimension') {
                $rawVal = $input['dimensions'][$key] ?? null;
                $val    = is_numeric($rawVal) ? (float) $rawVal : 0.0;

                $optMin = isset($opt['option_min']) && is_numeric($opt['option_min']) ? (float) $opt['option_min'] : null;
                $optMax = isset($opt['option_max']) && is_numeric($opt['option_max']) ? (float) $opt['option_max'] : null;

                // Clamp do zdefiniowanego zakresu
                if ($optMin !== null) $val = max($optMin, $val);
                if ($optMax !== null) $val = min($optMax, $val);

                // Dopłata za wymiar: co "priceStep" jednostek cena rośnie o "priceAddPerStep" zł
                $priceStep       = isset($opt['dimension_price_step']) && is_numeric($opt['dimension_price_step']) ? (float) $opt['dimension_price_step'] : 0.0;
                $priceAddPerStep = isset($opt['dimension_price_add']) && is_numeric($opt['dimension_price_add']) ? (float) $opt['dimension_price_add'] : 0.0;
                $priceAdd        = ($priceStep > 0 && $priceAddPerStep > 0) ? floor($val / $priceStep) * $priceAddPerStep : 0.0;

                $enriched['dimensions'][$key] = [
                    'label'              => $opt['label'],
                    'value'              => $val,
                    'unit'               => $opt['unit'] ?? '',
                    'product_id'         => (int) ($opt['dimension_product'] ?? 0),
                    'qty_formula'        => trim($opt['dimension_qty_formula'] ?? ''),
                    'price_add'          => $priceAdd,
                    // Cena z cennika według przedziałów (null = wymiar nie ma cennika albo wypada poza nim)
                    'range_price'        => $this->rangePrice(($opt['price_ranges'] ?? null) ?: [], $val),
                ];

                if (! empty($opt['is_primary_dimension']) && $enriched['_primary_dimension'] === null) {
                    $enriched['_primary_dimension'] = $key;
                }

                continue;
            }

            if ($type === 'constant_product') {
                $productIdFromAcf = (int) ($opt['constant_product'] ?? 0);
                if ($productIdFromAcf <= 0) continue;

                $enriched['options'][$key] = [
                    'label'           => $opt['label'],
                    'value_key'       => 'constant',
                    'value_label'     => '(Element stały)',
                    'product_id'      => $productIdFromAcf,
                    'qty'             => (float) ($opt['constant_qty'] ?: 1),
                    'qty_formula'     => trim($opt['constant_qty_formula'] ?? ''),
                    'price_add'       => 0.0, // Stałe elementy zazwyczaj mają cenę wliczoną w bazową
                ];
                continue;
            }

            if ($type === 'product_select') {
                $selectedKey = $input['options'][$key] ?? null;
                if (! $selectedKey) continue;

                foreach (($opt['values'] ?? null) ?: [] as $v) {
                    if ($v['value_key'] !== $selectedKey) continue;

                    $productIdFromAcf = (int) $v['value_product']; // return_format = 'id'

                    $enriched['options'][$key] = [
                        'label'           => $opt['label'],
                        'value_key'       => $v['value_key'],
                        'value_label'     => $v['value_label'],
                        'product_id'      => $productIdFromAcf,
                        'qty'             => (float) ($v['value_qty'] ?: 1),
                        'qty_formula'     => trim($v['value_qty_formula'] ?? ''),
                        'price_add'       => (float) ($v['value_price_add'] ?? 0),
                        'extras'          => array_values(array_filter(array_map(fn($e) => [
                            'product_id'  => (int) ($e['extra_product'] ?? 0),
                            'qty'         => (float) (($e['extra_qty'] ?? '') !== '' ? $e['extra_qty'] : 1),
                            'qty_formula' => trim($e['extra_qty_formula'] ?? ''),
                        ], ($v['value_extras'] ?? null) ?: []),fn($e) => $e['product_id'] > 0)),
                    ];
                    break;
                }
            }
        }

        return $enriched;
    }

    /**
     * Na podstawie wzbogaconej konfiguracji buduje listę produktów składowych.
     */
    protected function buildComponents(array $enriched): array
    {
        $components = [];

        // Wyciąg czystych wartości wymiarów do wzorów
        $dims       = array_map(fn($d) => $d['value'], $enriched['dimensions']);
        $primaryKey = $enriched['_primary_dimension'] ?? null;

        // 1. Dodaj stałe i wybrane warianty produktów z opcji
        // Wzór, który daje 0 (np. "1 - min(1, floor(width/184))"), oznacza: tego składnika przy tych wymiarach nie ma –
        // tak dobierane są warianty zależne od wymiaru (np. osłona 6FT do 183 cm, 8FT powyżej).
        foreach ($enriched['options'] as $opt) {
            // Wartość wyboru może nie mieć własnego produktu (np. "Strona sterowania") – wtedy liczą się tylko dodatkowe składniki
            $wc = $opt['product_id'] ? wc_get_product($opt['product_id']) : null;

            $qty = $opt['qty_formula']
                ? $this->evalFormula($opt['qty_formula'], $dims, $primaryKey)
                : $opt['qty'];

            if ($wc && ! ($opt['qty_formula'] && $qty <= 0)) {
                $components[] = [
                    'product_id' => $opt['product_id'],
                    'sku'        => $wc->get_sku(),
                    'name'       => $wc->get_name(),
                    'qty'        => max(1, (int) ceil($qty)),
                ];
            }

            // Dodatkowe składniki przypięte do wybranej wartości (np. zaślepki tylko do profilu alu)
            foreach ($opt['extras'] ?? [] as $extra) {
                $wcExtra = wc_get_product($extra['product_id']);
                if (! $wcExtra) continue;

                $extraQty = $extra['qty_formula']
                    ? $this->evalFormula($extra['qty_formula'], $dims, $primaryKey)
                    : $extra['qty'];

                if ($extra['qty_formula'] && $extraQty <= 0) continue;

                $components[] = [
                    'product_id' => $extra['product_id'],
                    'sku'        => $wcExtra->get_sku(),
                    'name'       => $wcExtra->get_name(),
                    'qty'        => max(1, (int) ceil($extraQty)),
                ];
            }
        }

        // 2. Dodaj opcjonalne produkty przypisane bezpośrednio do wymiarów (np. szyna cięta wg wpisanego wymiaru)
        foreach ($enriched['dimensions'] as $dim) {
            if (empty($dim['product_id'])) continue;

            $wc = wc_get_product($dim['product_id']);
            if (! $wc) continue;

            $qty = $dim['qty_formula']
                ? $this->evalFormula($dim['qty_formula'], $dims, $primaryKey)
                : $dim['value'];

            $components[] = [
                'product_id' => $dim['product_id'],
                'sku'        => $wc->get_sku(),
                'name'       => $wc->get_name(),
                'qty'        => max(1, (int) ceil($qty)),
            ];
        }

        return $components;
    }

    /**
     * Bezpieczny ewaluator prostych wzorów arytmetycznych (np. "width*height/10000").
     * Obsługuje wbudowane funkcje matematyczne oraz dedykowane progi dla rolet rzymskich.
     *
     * @param string      $formula   Wzór wpisany w ACF.
     * @param array       $dims      Wartości wymiarów [klucz_acf => wartość].
     * @param string|null $primaryKey Klucz wymiaru oznaczonego jako "Główny wymiar" (is_primary_dimension) –
     *                                używany pod uproszczonymi aliasami "width"/"szerokosc"/"x" oraz gdy wzór
     *                                zaczyna się od samego operatora (np. "/50"). Bez niego brany jest pierwszy
     *                                z tablicy $dims (zachowanie sprzed wprowadzenia wielu wymiarów).
     */
    protected function evalFormula(string $formula, array $dims, ?string $primaryKey = null): float
    {
        $expr = trim(strtolower($formula));

        // Wartość "głównego" wymiaru (oznaczonego w ACF jako is_primary_dimension) pod zmienną
        // "width", "szerokosc" i "x" – ułatwienie dla użytkownika, by nie musiał znać dokładnego sluga ACF.
        // Jeśli żaden wymiar nie jest oznaczony jako główny, użyj pierwszego zdefiniowanego (dawne zachowanie).
        $firstVal = 0.0;
        if ($primaryKey !== null && isset($dims[$primaryKey])) {
            $firstVal = (float) $dims[$primaryKey];
        } elseif (! empty($dims)) {
            $firstVal = (float) reset($dims);
        }

        // Jeśli użytkownik wpisał super uproszczony wzór zaczynający się od operatora np. "/ 50" lub "* 2"
        // to automatycznie dodajemy wartość pierwszego wymiaru na początku.
        if (preg_match('/^[+\-*\/.()]+/', $expr)) {
            $expr = $firstVal . ' ' . $expr;
        }

        // Zastąp uniwersalne uproszczone nazwy rzeczywistą wartością pierwszego pola
        $expr = str_replace('width', $firstVal, $expr);
        $expr = str_replace('szerokosc', $firstVal, $expr);
        $expr = str_replace('x', $firstVal, $expr);

        // Zastąp pozostałe zmienione specyficzne klucze wartościami
        // Tylko całe słowa – inaczej krótki klucz (np. "w") psuje nazwy funkcji (np. "uchwyty")
        foreach ($dims as $key => $val) {
            $expr = preg_replace('/\b' . preg_quote(strtolower($key), '/') . '\b/', (string) (float) $val, $expr);
        }

        // Nazwy dopuszczonych funkcji do mapowania na metody statyczne klasy lub wbudowane
        $allowedFunctions = [
            'ceil', 'floor', 'round', 'max', 'min',
            'bebenki', 'uchwyty', 'bebenki_rzymskie', 'uchwyty_rzymskie', 'ceil_to'
        ];

        // Wyciągnij wszystkie słowa z wyrażenia i upewnij się, że są to tylko liczby lub dozwolone funkcje
        preg_match_all('/[a-zA-Z_]+/', $expr, $matches);
        if (! empty($matches[0])) {
            foreach ($matches[0] as $word) {
                if (! in_array($word, $allowedFunctions)) {
                    // Niedozwolone słowo we wzorze
                    return 1.0;
                }
            }
        }

        // Dopuść tylko bezpieczne znaki we wzorze
        if (! preg_match('/^[\d+\-*\/.() a-zA-Z_,]+$/', $expr)) {
            return 1.0;
        }

        // Mapowanie bezpiecznych funkcji na metody PHP
        $expr = str_replace('bebenki_rzymskie(', '\\App\\WooCommerce\\Configurator::bebenki_rzymskie(', $expr);
        $expr = str_replace('bebenki(', '\\App\\WooCommerce\\Configurator::bebenki_rzymskie(', $expr);
        $expr = str_replace('uchwyty_rzymskie(', '\\App\\WooCommerce\\Configurator::uchwyty_rzymskie(', $expr);
        $expr = str_replace('uchwyty(', '\\App\\WooCommerce\\Configurator::uchwyty_rzymskie(', $expr);
        $expr = str_replace('ceil_to(', '\\App\\WooCommerce\\Configurator::ceil_to(', $expr);

        try {
            // phpcs:ignore Squiz.PHP.Eval.Discouraged -- formula validated by whitelist logic
            $result = eval("return (float)($expr);");
            return is_numeric($result) ? max(0.0, (float) $result) : 1.0;
        } catch (\Throwable $e) {
            return 1.0;
        }
    }

    /**
     * Cena bazowa konfiguracji: cena z cennika według przedziałów pierwszego wymiaru, który go ma,
     * a bez cennika cena regularna produktu (pomija aktualne promocje WC).
     */
    protected function basePrice(\WC_Product $product, array $enriched): float
    {
        foreach ($enriched['dimensions'] ?? [] as $dim) {
            if (isset($dim['range_price']) && $dim['range_price'] !== null) {
                return (float) $dim['range_price'];
            }
        }

        $price = (float) $product->get_regular_price();

        return $price > 0 ? $price : (float) $product->get_price();
    }

    /**
     * Cena produktu z przedziału, w który wpada wymiar. Przedziały liczą się po polu "Do" (rosnąco):
     * wygrywa pierwszy, którego "Do" jest >= wymiar, więc ułamki między przedziałami (np. 100,5 przy 91-100
     * i 101-110) trafiają do następnego. Wymiar ponad ostatnim przedziałem = null (zwykła cena produktu).
     */
    public static function rangePrice(array $ranges, float $value): ?float
    {
        $rows = array_values(array_filter(
            $ranges ?: [],
            fn ($r) => is_numeric($r['range_to'] ?? null) && (int) ($r['range_product'] ?? 0) > 0
        ));
        usort($rows, fn ($a, $b) => (float) $a['range_to'] <=> (float) $b['range_to']);

        foreach ($rows as $row) {
            if ($value <= (float) $row['range_to']) {
                $product = wc_get_product((int) $row['range_product']);

                return $product ? (float) $product->get_price() : null;
            }
        }

        return null;
    }

    /**
     * Zaokrągla wartość w górę do wielokrotności podanego kroku (np. do najbliższej połówki: ceil_to(1.11, 0.5) = 1.5).
     */
    public static function ceil_to(float $value, float $step): float
    {
        if ($step <= 0) return $value;
        return ceil($value / $step) * $step;
    }

    /**
     * Zwraca ilość bębenków rzymskich w zależności od szerokości rolety (w cm).
     */
    public static function bebenki_rzymskie(float $width): float
    {
        if ($width < 30) return 1.0;
        if ($width <= 60) return 2.0;
        if ($width <= 90) return 3.0;
        if ($width <= 160) return 4.0;
        if ($width <= 200) return 5.0;
        return 6.0;
    }

    /**
     * Zwraca ilość uchwytów rzymskich w zależności od szerokości rolety (w cm).
     */
    public static function uchwyty_rzymskie(float $width): float
    {
        if ($width < 30) return 1.0;
        if ($width <= 90) return 2.0;
        if ($width <= 160) return 3.0;
        if ($width <= 200) return 4.0;
        return 5.0;
    }

    /**
     * Ustawia cenę produktu konfiguratora w koszyku.
     * Przelicza ZAWSZE od nowa z zapisanej konfiguracji + cena regularna produktu,
     * aby uniknąć błędów z cenami promocyjnymi lub wielokrotnym uruchomieniem hooka.
     */
    public function setCartItemPrice(\WC_Cart $cart): void
    {
        if (is_admin() && ! defined('DOING_AJAX')) {
            return;
        }

        foreach ($cart->get_cart() as $cartItem) {
            $config = $cartItem[self::CART_CONFIG_KEY] ?? null;
            if (! $config) {
                continue;
            }

            /** @var \WC_Product $wcProduct */
            $wcProduct = $cartItem['data'];

            // Cena z cennika według przedziałów albo cena regularna produktu (pomija aktualne promocje WC)
            $basePrice = $this->basePrice($wcProduct, $config);

            // Suma dopłat z wybranych opcji i wymiarów (przeliczona ze Śródła, nie z cache)
            $priceModifier = array_sum(array_column($config['options'], 'price_add'))
                + array_sum(array_column($config['dimensions'], 'price_add'));

            $wcProduct->set_price(round($basePrice + $priceModifier, 2));
        }
    }

    /**
     * Zapewnia, że różne konfiguracje tego samego produktu tworzą osobne pozycje koszyka.
     */
    public function cartItemHash(string $hash, array $cartItemData): string
    {
        if (! empty($cartItemData[self::CART_CONFIG_KEY])) {
            $hash = md5($hash . serialize($cartItemData[self::CART_CONFIG_KEY]));
        }
        return $hash;
    }

    /**
     * Wyświetla szczegóły konfiguracji w koszyku i podsumowaniu zamówienia.
     */
    public function displayCartItemData(array $itemData, array $cartItem): array
    {
        $config = $cartItem[self::CART_CONFIG_KEY] ?? null;
        if (! $config) {
            return $itemData;
        }

        foreach ($config['dimensions'] as $dim) {
            $itemData[] = [
                'key'   => esc_html($dim['label']),
                'value' => esc_html($dim['value'] . ($dim['unit'] ? ' ' . $dim['unit'] : '')),
            ];
        }

        foreach ($config['options'] as $opt) {
            $itemData[] = [
                'key'   => esc_html($opt['label']),
                'value' => esc_html($opt['value_label']),
            ];
        }

        return $itemData;
    }

    // -------------------------------------------------------------------------
    // Zamówienie
    // -------------------------------------------------------------------------

    public function saveToOrderItem(
        \WC_Order_Item_Product $item,
        string $cartItemKey,
        array $cartItemData,
        \WC_Order $order
    ): void {
        $config = $cartItemData[self::CART_CONFIG_KEY] ?? null;
        if ($config) {
            $item->add_meta_data('_configurator_config', $config, true);

            // Dopisz wymiary do nazwy pozycji – to jedyne pole, którego integracje ERP (np. WAPRO
            // Mag przez RTNET SubSync) na pewno używają przy tworzeniu dokumentu, więc to najpewniejszy
            // sposób, żeby wpisana szerokość/wysokość faktycznie tam dotarła (nie tylko w metadanych,
            // o których generyczny konektor nic nie wie).
            if (! empty($config['dimensions'])) {
                $dimensionParts = [];
                foreach ($config['dimensions'] as $dim) {
                    $dimensionParts[] = $dim['label'] . ': ' . $dim['value'] . ($dim['unit'] ? ' ' . $dim['unit'] : '');
                }
                if ($dimensionParts) {
                    $item->set_name($item->get_name() . ' (' . implode(', ', $dimensionParts) . ')');
                }
            }
        }

        $components = $cartItemData[self::CART_COMPONENTS_KEY] ?? null;
        if ($components) {
            $item->add_meta_data('_configurator_components', $components, true);
        }

        if ($components && is_array($components)) {
            $this->addComponentOrderItems($order, $components);
        }
    }

    /**
     * Dokłada każdy składnik konfiguracji jako osobną, realną pozycję zamówienia w cenie 0 zł
     * (cała wartość jest już wliczona w cenę produktu głównego – patrz setCartItemPrice()).
     *
     * Dzięki temu integracje ERP czytające standardowe pozycje zamówienia (np. WAPRO Mag przez
     * RTNET SubSync) widzą i rozliczają faktyczny skład magazynowy, a nie tylko jedną zbiorczą
     * pozycję "Roleta...". WooCommerce automatycznie zmniejszy dla nich stan magazynowy przy
     * opłaceniu zamówienia – standardowym mechanizmem rdzenia, bez potrzeby własnej logiki.
     */
    protected function addComponentOrderItems(\WC_Order $order, array $components): void
    {
        foreach ($components as $component) {
            $product = wc_get_product($component['product_id'] ?? 0);
            if (! $product) continue;

            $orderItem = new \WC_Order_Item_Product();
            $orderItem->set_product($product);
            $orderItem->set_quantity(max(1, (int) ($component['qty'] ?? 1)));
            $orderItem->set_subtotal(0);
            $orderItem->set_total(0);
            $orderItem->add_meta_data('_configurator_component', 'yes', true);

            $order->add_item($orderItem);
        }
    }

    /**
     * Ukrywa pozycje-składniki (dodane przez addComponentOrderItems) przed klientem – nie pokazują
     * się w podsumowaniu zamówienia, "Moje zamówienia" ani w mailach. Pozycja nadal istnieje w
     * $order->get_items(), więc integracje ERP (WAPRO/RTNET) i panel admina dalej ją widzą.
     */
    public function hideComponentOrderItem(bool $visible, \WC_Order_Item $item): bool
    {
        if ($item->get_meta('_configurator_component')) {
            return false;
        }

        return $visible;
    }

    // -------------------------------------------------------------------------
    // Wyświetlanie składowych w zamówieniu i mailach
    // -------------------------------------------------------------------------

    /**
     * Panel admina – szczegóły zamówienia (meta box pozycji).
     * Sygnatura hooka: ($item_id, $item, $product)
     */
    public function displayComponentsAdmin(int $itemId, \WC_Order_Item $item, ?\WC_Product $product): void
    {
        if (! ($item instanceof \WC_Order_Item_Product)) {
            return;
        }

        $config     = $item->get_meta('_configurator_config');
        $components = $item->get_meta('_configurator_components');

        if ((! $config || ! is_array($config)) && (! $components || ! is_array($components))) {
            return;
        }

        if ($config && ! empty($config['dimensions'])) {
            echo '<div class="configurator-dimensions" style="margin-top:8px;font-size:12px;">';
            echo '<strong style="display:block;margin-bottom:3px;">Wpisane wymiary:</strong>';
            echo '<ul style="margin:0;padding-left:16px;list-style:disc;">';
            foreach ($config['dimensions'] as $dim) {
                printf(
                    '<li>%s: <strong>%s%s</strong></li>',
                    esc_html($dim['label']),
                    esc_html($dim['value']),
                    esc_html($dim['unit'] ? ' ' . $dim['unit'] : '')
                );
            }
            echo '</ul></div>';
        }

        if ($components && is_array($components)) {
            echo '<div class="configurator-components" style="margin-top:8px;font-size:12px;">';
            echo '<strong style="display:block;margin-bottom:3px;">Skład konfiguracji:</strong>';
            echo '<ul style="margin:0;padding-left:16px;list-style:disc;">';
            foreach ($components as $c) {
                printf(
                    '<li>%s &nbsp;<code style="font-size:11px;background:#f0f0f0;padding:1px 4px;">%s</code> &times; %d</li>',
                    esc_html($c['name']),
                    esc_html($c['sku']),
                    (int) $c['qty']
                );
            }
            echo '</ul></div>';
        }
    }

    /**
     * Frontend (Moje zamówienia) i maile WooCommerce (HTML + plain text).
     * Sygnatura hooka: ($item_id, $item, $order, $plain_text)
     */
    public function displayComponentsFrontendAndEmail(
        int $itemId,
        \WC_Order_Item $item,
        \WC_Order $order,
        bool $plainText
    ): void {
        if (! ($item instanceof \WC_Order_Item_Product)) {
            return;
        }

        $config     = $item->get_meta('_configurator_config');
        $components = $item->get_meta('_configurator_components');

        if ((! $config || ! is_array($config)) && (! $components || ! is_array($components))) {
            return;
        }

        if ($plainText) {
            if ($config && ! empty($config['dimensions'])) {
                echo "\nWpisane wymiary:\n";
                foreach ($config['dimensions'] as $dim) {
                    printf("  - %s: %s%s\n", $dim['label'], $dim['value'], $dim['unit'] ? ' ' . $dim['unit'] : '');
                }
            }
            if ($components && is_array($components)) {
                echo "\nSkład konfiguracji:\n";
                foreach ($components as $c) {
                    printf("  - %s (SKU: %s) x%d\n", $c['name'], $c['sku'], (int) $c['qty']);
                }
            }
        } else {
            if ($config && ! empty($config['dimensions'])) {
                echo '<div class="configurator-dimensions" style="margin-top:8px;font-size:13px;line-height:1.5;">';
                echo '<strong>Wpisane wymiary:</strong>';
                echo '<ul style="margin:4px 0 0;padding-left:18px;">';
                foreach ($config['dimensions'] as $dim) {
                    printf(
                        '<li>%s: <strong>%s%s</strong></li>',
                        esc_html($dim['label']),
                        esc_html($dim['value']),
                        esc_html($dim['unit'] ? ' ' . $dim['unit'] : '')
                    );
                }
                echo '</ul></div>';
            }

            if ($components && is_array($components)) {
                echo '<div class="configurator-components" style="margin-top:8px;font-size:13px;line-height:1.5;">';
                echo '<strong>Skład konfiguracji:</strong>';
                echo '<ul style="margin:4px 0 0;padding-left:18px;">';
                foreach ($components as $c) {
                    printf(
                        '<li>%s <small style="color:#888;">(SKU: %s)</small> &times; %d</li>',
                        esc_html($c['name']),
                        esc_html($c['sku']),
                        (int) $c['qty']
                    );
                }
                echo '</ul></div>';
            }
        }
    }

    // -------------------------------------------------------------------------
    // API publiczne (np. dla integracji WAPRO)
    // -------------------------------------------------------------------------

    /**
     * Zwraca listę produktów składowych dla danej pozycji zamówienia.
     * Format: [ ['product_id' => int, 'sku' => string, 'name' => string, 'qty' => int], ... ]
     */
    public static function getOrderItemComponents(\WC_Order_Item_Product $item): array
    {
        return $item->get_meta('_configurator_components') ?: [];
    }

    /**
     * Zwraca pełną konfigurację dla danej pozycji zamówienia.
     */
    public static function getOrderItemConfig(\WC_Order_Item_Product $item): array
    {
        return $item->get_meta('_configurator_config') ?: [];
    }
}

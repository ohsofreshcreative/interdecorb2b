<?php

namespace App\WooCommerce;

/**
 * Eksport "Definicji" (składu wyrobu) do WAPRO – po jednej definicji na każdą skonfigurowaną pozycję zamówienia.
 *
 * Każda konfiguracja jest inna (wymiary, materiał, mechanizm), więc NIE nadpisujemy wspólnej definicji
 * produktu głównego (np. RRzym-0001) – zamiast tego każda pozycja dostaje własny kod definicji
 * {SKU produktu głównego}-{nr zamówienia}-{nr pozycji}, np. RRzym-0001-1234-1.
 *
 * Skład liczony jest na 1 szt. wyrobu (dokładnie ten zapisany przez Configurator w _configurator_components),
 * a ilość wyrobów do wykonania to ilość pozycji w zamówieniu.
 *
 * Dane są dostępne:
 *  - w panelu zamówienia (kod definicji przy pozycji + przycisk pobrania CSV),
 *  - przez REST API (dla skryptu/usługi po stronie WAPRO):
 *      GET /wp-json/interdecor/v1/wapro/definitions/{order_id}
 *      GET /wp-json/interdecor/v1/wapro/definitions?after=2026-10-01
 *    Autoryzacja: użytkownik z uprawnieniem edit_shop_orders (np. Application Password).
 *
 * Nie zmienia pozycji zamówienia ani SKU wysyłanych przez RTNET SubSync – to działa jak dotychczas.
 */
class WaproDefinitions
{
    const REST_NAMESPACE = 'interdecor/v1';

    const CSV_ACTION = 'wapro_definitions_csv';

    public function init(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);

        // Kod definicji przy pozycji w panelu zamówienia
        add_action('woocommerce_after_order_itemmeta', [$this, 'displayDefinitionCodeAdmin'], 5, 3);

        // Przycisk pobrania CSV w szczegółach zamówienia
        add_action('woocommerce_admin_order_data_after_order_details', [$this, 'renderCsvButton']);
        add_action('admin_post_' . self::CSV_ACTION, [$this, 'downloadCsv']);
    }

    // -------------------------------------------------------------------------
    // Budowanie definicji
    // -------------------------------------------------------------------------

    /**
     * Zwraca definicje dla wszystkich skonfigurowanych pozycji zamówienia.
     * Format: [ ['code', 'product_sku', 'product_name', 'qty', 'dimensions' => [...], 'components' => [...]], ... ]
     */
    public static function getOrderDefinitions(\WC_Order $order): array
    {
        $definitions = [];
        $position    = 0;

        foreach ($order->get_items() as $item) {
            if (! ($item instanceof \WC_Order_Item_Product)) continue;
            if ($item->get_meta('_configurator_component')) continue;

            $components = Configurator::getOrderItemComponents($item);
            if (! $components) continue;

            $position++;
            $config  = Configurator::getOrderItemConfig($item);
            $product = $item->get_product();
            $sku     = $product ? $product->get_sku() : '';

            $dimensions = [];
            foreach ($config['dimensions'] ?? [] as $key => $dim) {
                $dimensions[$key] = [
                    'label' => $dim['label'],
                    'value' => $dim['value'],
                    'unit'  => $dim['unit'] ?? '',
                ];
            }

            $definitions[] = [
                'code'         => self::definitionCode($sku ?: (string) $item->get_product_id(), $order, $position),
                'item_id'      => $item->get_id(),
                'product_sku'  => $sku,
                'product_name' => $item->get_name(),
                'qty'          => (int) $item->get_quantity(),
                'dimensions'   => $dimensions,
                'components'   => array_map(fn($c) => [
                    'sku'  => $c['sku'],
                    'name' => $c['name'],
                    'qty'  => $c['qty'],
                ], $components),
            ];
        }

        return $definitions;
    }

    protected static function definitionCode(string $sku, \WC_Order $order, int $position): string
    {
        return $sku . '-' . $order->get_order_number() . '-' . $position;
    }

    // -------------------------------------------------------------------------
    // REST API
    // -------------------------------------------------------------------------

    public function registerRoutes(): void
    {
        $permission = fn() => current_user_can('edit_shop_orders');

        register_rest_route(self::REST_NAMESPACE, '/wapro/definitions/(?P<order_id>\d+)', [
            'methods'             => 'GET',
            'callback'            => [$this, 'restOrderDefinitions'],
            'permission_callback' => $permission,
        ]);

        register_rest_route(self::REST_NAMESPACE, '/wapro/definitions', [
            'methods'             => 'GET',
            'callback'            => [$this, 'restDefinitionsList'],
            'permission_callback' => $permission,
            'args'                => [
                'after' => ['required' => true, 'type' => 'string'],
            ],
        ]);
    }

    public function restOrderDefinitions(\WP_REST_Request $request)
    {
        $order = wc_get_order((int) $request['order_id']);
        if (! $order) {
            return new \WP_Error('not_found', 'Nie znaleziono zamówienia', ['status' => 404]);
        }

        return rest_ensure_response($this->orderPayload($order));
    }

    public function restDefinitionsList(\WP_REST_Request $request)
    {
        $after = strtotime((string) $request['after']);
        if (! $after) {
            return new \WP_Error('invalid_date', 'Nieprawidłowa data w parametrze "after"', ['status' => 400]);
        }

        $orders = wc_get_orders([
            'date_created' => '>' . $after,
            'limit'        => 200,
            'orderby'      => 'date',
            'order'        => 'ASC',
        ]);

        $result = [];
        foreach ($orders as $order) {
            $payload = $this->orderPayload($order);
            if ($payload['definitions']) {
                $result[] = $payload;
            }
        }

        return rest_ensure_response($result);
    }

    protected function orderPayload(\WC_Order $order): array
    {
        return [
            'order_id'     => $order->get_id(),
            'order_number' => $order->get_order_number(),
            'status'       => $order->get_status(),
            'date_created' => $order->get_date_created() ? $order->get_date_created()->date('c') : null,
            'definitions'  => self::getOrderDefinitions($order),
        ];
    }

    // -------------------------------------------------------------------------
    // Panel admina
    // -------------------------------------------------------------------------

    public function displayDefinitionCodeAdmin(int $itemId, \WC_Order_Item $item, ?\WC_Product $product): void
    {
        if (! ($item instanceof \WC_Order_Item_Product) || ! Configurator::getOrderItemComponents($item)) {
            return;
        }

        foreach (self::getOrderDefinitions($item->get_order()) as $def) {
            if ($def['item_id'] !== $itemId) continue;

            printf(
                '<div style="margin-top:8px;font-size:12px;">Kod definicji WAPRO: <code style="font-size:11px;background:#f0f0f0;padding:1px 4px;">%s</code></div>',
                esc_html($def['code'])
            );
        }
    }

    public function renderCsvButton(\WC_Order $order): void
    {
        if (! self::getOrderDefinitions($order)) {
            return;
        }

        $url = wp_nonce_url(
            admin_url('admin-post.php?action=' . self::CSV_ACTION . '&order_id=' . $order->get_id()),
            self::CSV_ACTION . '_' . $order->get_id()
        );

        printf(
            '<p class="form-field form-field-wide"><a class="button" href="%s">Pobierz definicje WAPRO (CSV)</a></p>',
            esc_url($url)
        );
    }

    /**
     * CSV: jeden wiersz = jeden składnik definicji (separator ";", UTF-8 z BOM – otwiera się poprawnie w Excelu).
     */
    public function downloadCsv(): void
    {
        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

        if (! current_user_can('edit_shop_orders')) {
            wp_die('Brak uprawnień');
        }
        check_admin_referer(self::CSV_ACTION . '_' . $orderId);

        $order = wc_get_order($orderId);
        if (! $order) {
            wp_die('Nie znaleziono zamówienia');
        }

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="definicje-wapro-' . $order->get_order_number() . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'kod_definicji', 'sku_wyrobu', 'nazwa_wyrobu', 'ilosc_wyrobow',
            'sku_skladnika', 'nazwa_skladnika', 'ilosc_skladnika_na_1_szt',
        ], ';');

        foreach (self::getOrderDefinitions($order) as $def) {
            foreach ($def['components'] as $c) {
                fputcsv($out, [
                    $def['code'], $def['product_sku'], $def['product_name'], $def['qty'],
                    $c['sku'], $c['name'], $c['qty'],
                ], ';');
            }
        }

        fclose($out);
        exit;
    }
}

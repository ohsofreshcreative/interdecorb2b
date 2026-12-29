<?php

namespace App\WooCommerce;

/**
 * Ceny netto (główna) i brutto oraz jednostka miary produktu.
 *
 * Ceny z WAPRO są zapisane w sklepie jako BRUTTO, a podatki w WooCommerce są wyłączone. Netto jest tu tylko
 * wyliczane do wyświetlenia – kwoty w koszyku, zamówieniu i eksporcie do WAPRO pozostają bez zmian.
 * Po włączeniu podatków w WooCommerce dopiski znikają (wtedy netto/brutto obsługuje sam sklep).
 */
class PriceDisplay
{
    /** Mnożnik VAT 23% */
    const VAT = 1.23;

    /** Metadana produktu z jednostką miary (np. "szt.", "m", "kpl.") */
    const UNIT_META = '_jednostka_miary';

    public function init(): void
    {
        // Pole "Jednostka miary" w danych produktu
        add_action('woocommerce_product_options_pricing', [$this, 'renderUnitField']);
        add_action('woocommerce_admin_process_product_object', [$this, 'saveUnitField']);

        // Lista produktów, strona produktu, "Zamów ponownie"
        add_filter('woocommerce_get_price_html', [$this, 'productPrice'], 20, 2);

        // Koszyk i kasa
        add_filter('woocommerce_cart_item_price', [$this, 'cartItemPrice'], 20, 2);
        add_filter('woocommerce_cart_item_subtotal', [$this, 'cartItemSubtotal'], 20, 2);
        add_filter('woocommerce_cart_subtotal', [$this, 'cartSubtotal'], 20, 3);
        add_filter('woocommerce_cart_totals_order_total_html', [$this, 'cartTotal'], 20);

        // Zamówienia ("Moje konto", podziękowanie, maile)
        add_filter('woocommerce_order_formatted_line_subtotal', [$this, 'orderLineSubtotal'], 20, 3);
        add_filter('woocommerce_order_subtotal_to_display', [$this, 'orderSubtotal'], 20, 3);
        add_filter('woocommerce_get_formatted_order_total', [$this, 'orderTotal'], 20, 2);
        add_filter('woocommerce_get_order_item_totals', [$this, 'orderTotalsRows'], 20, 2);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public static function net(float $gross): float
    {
        return round($gross / self::VAT, 2);
    }

    public static function unit(\WC_Product $product): string
    {
        $unit = (string) $product->get_meta(self::UNIT_META);

        if ($unit === '' && $product->get_parent_id()) {
            $unit = (string) get_post_meta($product->get_parent_id(), self::UNIT_META, true);
        }

        return $unit;
    }

    /** "93,00 zł netto / m" i pod spodem "114,39 zł brutto". */
    protected function markup(string $netHtml, string $grossHtml, string $unit = ''): string
    {
        return $netHtml
            . ' <small>netto' . ($unit !== '' ? ' / ' . esc_html($unit) : '') . '</small>'
            . ' <small class="block text-sm font-normal text-gray-500">' . $grossHtml . ' brutto</small>';
    }

    protected function amount(float $gross, string $unit = '', array $args = []): string
    {
        return $this->markup(wc_price(self::net($gross), $args), wc_price($gross, $args), $unit);
    }

    protected function isAdminScreen(): bool
    {
        return is_admin() && ! wp_doing_ajax();
    }

    // -------------------------------------------------------------------------
    // Produkt
    // -------------------------------------------------------------------------

    public function productPrice(string $html, \WC_Product $product): string
    {
        if ($html === '' || wc_tax_enabled() || $this->isAdminScreen()) {
            return $html;
        }

        $unit = self::unit($product);

        if ($product->is_type('variable')) {
            $min = (float) $product->get_variation_price('min');
            $max = (float) $product->get_variation_price('max');

            return $min === $max
                ? $this->amount($min, $unit)
                : $this->markup(wc_format_price_range(self::net($min), self::net($max)), wc_format_price_range($min, $max), $unit);
        }

        // Zestawy itp. mają własne wyliczanie ceny
        if (! $product->is_type(['simple', 'variation']) || $product->get_price() === '') {
            return $html;
        }

        $price = (float) $product->get_price();

        if ($product->is_on_sale()) {
            $regular = (float) $product->get_regular_price();

            return $this->markup(wc_format_sale_price(self::net($regular), self::net($price)), wc_price($price), $unit);
        }

        return $this->amount($price, $unit);
    }

    // -------------------------------------------------------------------------
    // Koszyk
    // -------------------------------------------------------------------------

    public function cartItemPrice($html, $cartItem)
    {
        if (wc_tax_enabled()) return $html;

        return $this->amount((float) $cartItem['data']->get_price(), self::unit($cartItem['data']));
    }

    public function cartItemSubtotal($html, $cartItem)
    {
        if (wc_tax_enabled()) return $html;

        return $this->amount((float) $cartItem['data']->get_price() * $cartItem['quantity']);
    }

    public function cartSubtotal($html, $compound, $cart)
    {
        return wc_tax_enabled() ? $html : $this->amount((float) $cart->get_subtotal());
    }

    public function cartTotal($html)
    {
        return wc_tax_enabled() ? $html : $this->amount((float) WC()->cart->get_total('edit'));
    }

    // -------------------------------------------------------------------------
    // Zamówienie
    // -------------------------------------------------------------------------

    public function orderLineSubtotal($html, $item, $order)
    {
        if (wc_tax_enabled()) return $html;

        return $this->amount((float) $order->get_line_subtotal($item, true), '', ['currency' => $order->get_currency()]);
    }

    public function orderSubtotal($html, $compound, $order)
    {
        if (wc_tax_enabled()) return $html;

        return $this->amount((float) $order->get_subtotal(), '', ['currency' => $order->get_currency()]);
    }

    /** Lista zamówień w panelu admina zostaje bez zmian; zwroty pokazuje standardowo WooCommerce. */
    public function orderTotal($html, $order)
    {
        return $this->isAdminScreen() ? $html : $this->orderTotalMarkup($html, $order);
    }

    /** Maile wysyłane z panelu admina (np. po zmianie statusu) – tam orderTotal() celowo nic nie zmienia. */
    public function orderTotalsRows($rows, $order)
    {
        if ($this->isAdminScreen() && isset($rows['order_total'])) {
            $rows['order_total']['value'] = $this->orderTotalMarkup($rows['order_total']['value'], $order);
        }

        return $rows;
    }

    protected function orderTotalMarkup($html, $order)
    {
        if (wc_tax_enabled() || (float) $order->get_total_refunded() > 0) {
            return $html;
        }

        return $this->amount((float) $order->get_total(), '', ['currency' => $order->get_currency()]);
    }

    // -------------------------------------------------------------------------
    // Panel admina
    // -------------------------------------------------------------------------

    public function renderUnitField(): void
    {
        woocommerce_wp_text_input([
            'id'          => self::UNIT_META,
            'label'       => 'Jednostka miary',
            'placeholder' => 'np. szt., m, kpl.',
            'desc_tip'    => true,
            'description' => 'Pokazywana przy cenie, np. „9,90 zł netto / m”. Puste = bez jednostki.',
        ]);
    }

    public function saveUnitField(\WC_Product $product): void
    {
        if (isset($_POST[self::UNIT_META])) {
            $product->update_meta_data(self::UNIT_META, sanitize_text_field(wp_unslash($_POST[self::UNIT_META])));
        }
    }
}

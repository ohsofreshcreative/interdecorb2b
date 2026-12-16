<?php

namespace App\Admin;

use Illuminate\Support\Facades\Vite;

/**
 * Wygląd panelu admina (wp-admin, ekran logowania, ekrany WooCommerce) w krojach i kolorach strony.
 *
 * Wygląd: resources/css/admin.css. Kolory są wpisane w arkuszu (motyw nie ma ich w opcjach),
 * logo na logowaniu pochodzi z opcji motywu (pole ACF "logo").
 */
class Panel
{
    /**
     * Kroje strony (te same co na froncie). Adres bez przecinków, bo TinyMCE dzieli content_css po przecinkach.
     */
    private const FONTS_URL = 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Marcellus&display=swap';

    /** Moduły WooCommerce Admin z podpowiedziami, banerami i ankietami. */
    private const OFF_FEATURES = [
        'activity-panels',
        'customer-effort-score-tracks',
        'marketing',
        'mobile-app-banner',
        'printful',
        'remote-free-extensions',
        'remote-inbox-notifications',
        'shipping-label-banner',
        'wc-pay-promotion',
        'wc-pay-welcome-page',
        'woo-mobile-welcome',
    ];

    public static function register(): void
    {
        add_action('admin_head', [self::class, 'assets']);
        add_action('login_head', [self::class, 'assets']);
        add_filter('login_headerurl', fn () => home_url('/'));
        add_filter('login_headertext', fn () => get_bloginfo('name'));

        // Jeden schemat kolorów: arkusz panelu nadpisuje domyślny, a wybór schematu w profilu nic by nie zmieniał.
        add_filter('get_user_option_admin_color', fn () => 'fresh');
        remove_action('admin_color_scheme_picker', 'admin_color_scheme_picker');
        // Schematy rejestrują się na admin_init z priorytetem 1 – podmiana kolorów ikon musi być później.
        add_action('admin_init', [self::class, 'iconColors'], 20);

        add_action('admin_bar_menu', [self::class, 'adminBar'], 999);
        add_filter('admin_footer_text', fn () => esc_html(get_bloginfo('name')) . ' · panel administracyjny');
        add_filter('update_footer', fn () => '', 20);
        add_filter('tiny_mce_before_init', [self::class, 'classicEditor']);

        // Porządki WooCommerce: bez reklam rozszerzeń, banerów i ankiet.
        add_filter('woocommerce_admin_features', fn (array $features) => array_values(array_diff($features, self::OFF_FEATURES)));
        add_filter('woocommerce_allow_marketplace_suggestions', '__return_false');
    }

    public static function assets(): void
    {
        echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
        echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
        echo '<link rel="stylesheet" href="' . esc_url(self::FONTS_URL) . '">';
        // Brak wpisu w manifeście (np. przed buildem) nie może zablokować panelu ani logowania.
        try {
            echo Vite::withEntryPoints(['resources/css/admin.css'])->toHtml();
        } catch (\Throwable $e) {
            return;
        }

        if (! did_action('login_init')) {
            return;
        }

        $logo = function_exists('get_field') ? get_field('logo', 'option') : null;
        $url = is_array($logo) ? ($logo['url'] ?? '') : (is_string($logo) ? $logo : '');

        $css = $url !== ''
            ? ':root{--login-logo:url("' . esc_url($url) . '")}'
            // Bez logo pokazujemy nazwę strony zamiast znaku WordPressa.
            : '.login h1 a{height:auto;text-indent:0;font:400 26px/1.2 var(--font-heading);color:var(--ink)}';

        echo '<style id="site-login-logo">' . $css . '</style>';
    }

    /**
     * Klasyczny edytor (np. opis produktu) pisze krojem panelu, a nie szeryfowym krojem TinyMCE.
     * TinyMCE wczytuje arkusze do swojej ramki; działa w niej tylko reguła .mce-content-body i kroje.
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function classicEditor(array $settings): array
    {
        try {
            $css = [self::FONTS_URL, Vite::asset('resources/css/admin.css')];
        } catch (\Throwable $e) {
            return $settings;
        }

        $settings['content_css'] = trim(($settings['content_css'] ?? '') . ',' . implode(',', $css), ',');

        return $settings;
    }

    /**
     * Ikony SVG w menu (np. WooCommerce) koloruje WordPress kolorami schematu, a nie arkuszem –
     * w "fresh" najechana jest niebieska, a aktywna biała. Tu dostają te same kolory co ikony z czcionki
     * w admin.css: spoczynek --ink-muted, najechana i aktywna --brand (wartości hex, bo skrypt nie zna zmiennych CSS).
     */
    public static function iconColors(): void
    {
        global $_wp_admin_css_colors;

        if (! empty($_wp_admin_css_colors['fresh'])) {
            $_wp_admin_css_colors['fresh']->icon_colors = [
                'base' => '#8f9190',
                'focus' => '#dca63d',
                'current' => '#181918',
            ];
        }
    }

    public static function adminBar(\WP_Admin_Bar $bar): void
    {
        $bar->remove_node('wp-logo');
    }
}

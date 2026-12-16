<?php

namespace App\Admin;

use Automattic\WooCommerce\Utilities\OrderUtil;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Pulpit sprzedaży w wp-admin (zamiast pulpitu WordPressa) i kolejność menu panelu.
 *
 * Liczby: sprzedaż netto (wartość zamówienia bez VAT), liczba i średnia wartość zamówień, sprzedane sztuki,
 * klienci, wykres 12 miesięcy, najlepsze produkty i klienci, statusy, ostatnie zamówienia, stan katalogu.
 * Sprzedaż = zamówienia w statusach SALE_STATUSES. Składniki konfiguratora (pozycje 0 zł dla WAPRO,
 * meta _configurator_component) nie są liczone jako osobne produkty ani sztuki.
 *
 * Wyniki są trzymane 10 minut w transiencie; każda zmiana zamówienia unieważnia je od razu.
 * Wygląd: sekcja "PULPIT" w resources/css/admin.css.
 */
class Dashboard
{
    public const PAGE = 'interdecor-panel';

    private const CAPABILITY = 'edit_shop_orders';

    private const SALE_STATUSES = ['processing', 'completed', 'on-hold'];

    private const LOST_STATUSES = ['cancelled', 'failed', 'refunded'];

    private const CACHE_VERSION = 'interdecor_dashboard_version';

    private const PERIODS = [
        'miesiac' => 'Ten miesiąc',
        'poprzedni' => 'Poprzedni miesiąc',
        '30' => 'Ostatnie 30 dni',
        '90' => 'Ostatnie 90 dni',
        'rok' => 'Ten rok',
    ];

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_menu', [self::class, 'cleanMenu'], 999);
        add_action('admin_menu', [self::class, 'labelSeparators'], 1000);
        add_filter('custom_menu_order', '__return_true');
        add_filter('menu_order', [self::class, 'menuOrder']);
        add_action('load-index.php', [self::class, 'redirectDashboard']);

        foreach (['woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_order_refunded', 'woocommerce_delete_order', 'woocommerce_trash_order'] as $hook) {
            add_action($hook, [self::class, 'flush']);
        }
    }

    // -------------------------------------------------------------------------
    // Menu
    // -------------------------------------------------------------------------

    public static function menu(): void
    {
        // Bez podmenu: "Aktualizacje" schowane (strona dalej działa pod wp-admin/update-core.php)
        add_menu_page('Pulpit', 'Pulpit', self::CAPABILITY, self::PAGE, [self::class, 'page'], 'dashicons-chart-area', 1);
    }

    /**
     * Pulpit WordPressa zastępuje pulpit sprzedaży; bez reklam rozszerzeń WooCommerce.
     */
    public static function cleanMenu(): void
    {
        if (current_user_can(self::CAPABILITY)) {
            remove_menu_page('index.php');
        }

        remove_menu_page('woocommerce-marketing');
    }

    /**
     * @param string[] $order
     * @return string[]
     */
    public static function menuOrder(array $order): array
    {
        // Grupy oddzielają separatory z nazwą (labelSeparators): Sprzedaż, Treści, Ustawienia; reszta (wtyczki, narzędzia) na końcu
        $first = [
            self::PAGE,
            'separator1',
            'woocommerce',
            'edit.php?post_type=product',
            'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM',
            'wc-admin&path=/analytics/overview',
            'users.php',
            'separator2',
            'edit.php?post_type=page',
            'edit.php',
            'upload.php',
            'nav-menus.php',
            'separator-last',
            'theme-settings',
            'bottom',
        ];

        return array_values(array_unique(array_merge(array_intersect($first, $order), $order)));
    }

    private const SEPARATOR_LABELS = [
        'separator1' => 'sales',
        'separator2' => 'content',
        'separator-last' => 'settings',
    ];

    /**
     * Separatory menu dostają klasę grupy, po której admin.css dopisuje nazwę (Sprzedaż, Treści, Ustawienia).
     */
    public static function labelSeparators(): void
    {
        global $menu;

        foreach ($menu as $position => $item) {
            $group = self::SEPARATOR_LABELS[$item[2] ?? ''] ?? null;

            if ($group) {
                $menu[$position][4] = ($item[4] ?? '') . ' menu-group menu-group--' . $group;
            }
        }
    }

    public static function redirectDashboard(): void
    {
        if (current_user_can(self::CAPABILITY) && empty($_GET)) {
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE));
            exit;
        }
    }

    public static function flush(): void
    {
        update_option(self::CACHE_VERSION, (string) microtime(true), false);
    }

    // -------------------------------------------------------------------------
    // Dane
    // -------------------------------------------------------------------------

    /**
     * @return array{0:int, 1:int, 2:int, 3:int, 4:string} [od, do, poprzedni od, poprzedni do, opis porównania]
     */
    private static function range(string $period): array
    {
        $tz = wp_timezone();
        $now = new \DateTimeImmutable('now', $tz);
        $today = $now->setTime(0, 0);

        switch ($period) {
            case 'poprzedni':
                $from = $today->modify('first day of last month');
                $to = $today->modify('first day of this month');
                $prevFrom = $from->modify('-1 month');

                return [$from->getTimestamp(), $to->getTimestamp() - 1, $prevFrom->getTimestamp(), $from->getTimestamp() - 1, 'vs miesiąc wcześniej'];

            case '30':
            case '90':
                $days = (int) $period;
                $from = $now->modify("-{$days} days");
                $prevFrom = $from->modify("-{$days} days");

                return [$from->getTimestamp(), $now->getTimestamp(), $prevFrom->getTimestamp(), $from->getTimestamp() - 1, "vs poprzednie {$days} dni"];

            case 'rok':
                $from = $today->setDate((int) $today->format('Y'), 1, 1);
                $prevFrom = $from->modify('-1 year');
                $prevTo = $now->modify('-1 year');

                return [$from->getTimestamp(), $now->getTimestamp(), $prevFrom->getTimestamp(), $prevTo->getTimestamp(), 'vs ten sam okres rok temu'];

            default: // bieżący miesiąc do dziś, porównany z tym samym odcinkiem poprzedniego miesiąca
                $from = $today->modify('first day of this month');
                $prevFrom = $from->modify('-1 month');
                $elapsed = $now->getTimestamp() - $from->getTimestamp();
                $prevTo = min($prevFrom->getTimestamp() + $elapsed, $from->getTimestamp() - 1);

                return [$from->getTimestamp(), $now->getTimestamp(), $prevFrom->getTimestamp(), $prevTo, 'vs ten sam okres miesiąc temu'];
        }
    }

    /**
     * @param string[] $statuses
     * @return WC_Order[]
     */
    private static function orders(int $from, int $to, array $statuses): array
    {
        return array_filter(wc_get_orders([
            'type' => 'shop_order',
            'limit' => -1,
            'status' => $statuses,
            'date_created' => $from . '...' . $to,
        ]), fn ($order) => $order instanceof WC_Order);
    }

    private static function net(WC_Order $order): float
    {
        return (float) $order->get_total() - (float) $order->get_total_tax() - (float) $order->get_total_refunded();
    }

    /**
     * @return WC_Order_Item_Product[] pozycje bez składników konfiguratora
     */
    private static function items(WC_Order $order): array
    {
        return array_filter(
            $order->get_items(),
            fn ($item) => $item instanceof WC_Order_Item_Product && ! $item->get_meta('_configurator_component')
        );
    }

    public static function customerLabel(WC_Order $order): string
    {
        return $order->get_billing_company() ?: trim($order->get_formatted_billing_full_name()) ?: $order->get_billing_email() ?: 'Gość';
    }

    /**
     * @param WC_Order[] $orders
     * @return array<string, mixed>
     */
    private static function summarize(array $orders, bool $details): array
    {
        $sum = ['net' => 0.0, 'count' => count($orders), 'qty' => 0, 'configured' => 0, 'customers' => [], 'products' => [], 'clients' => []];

        foreach ($orders as $order) {
            $net = self::net($order);
            $sum['net'] += $net;

            $clientKey = $order->get_customer_id() ? 'u' . $order->get_customer_id() : 'e' . strtolower($order->get_billing_email());
            $sum['customers'][$clientKey] = true;

            foreach (self::items($order) as $item) {
                $qty = (int) $item->get_quantity();
                $sum['qty'] += $qty;

                if ($item->get_meta('_configurator_config')) {
                    $sum['configured'] += $qty;
                }

                if ($details) {
                    $id = $item->get_product_id() ?: 'n' . md5($item->get_name());
                    $sum['products'][$id] ??= ['name' => $item->get_name(), 'qty' => 0, 'net' => 0.0, 'product_id' => (int) $item->get_product_id()];
                    $sum['products'][$id]['qty'] += $qty;
                    $sum['products'][$id]['net'] += (float) $item->get_total();
                }
            }

            if ($details) {
                $sum['clients'][$clientKey] ??= ['name' => self::customerLabel($order), 'email' => $order->get_billing_email(), 'orders' => 0, 'net' => 0.0];
                $sum['clients'][$clientKey]['orders']++;
                $sum['clients'][$clientKey]['net'] += $net;
            }
        }

        $sum['customers'] = count($sum['customers']);
        $sum['avg'] = $sum['count'] ? $sum['net'] / $sum['count'] : 0.0;

        if ($details) {
            $byNet = fn ($a, $b) => $b['net'] <=> $a['net'];
            uasort($sum['products'], $byNet);
            uasort($sum['clients'], $byNet);
            $sum['products'] = array_slice(array_values($sum['products']), 0, 8);
            $sum['clients'] = array_slice(array_values($sum['clients']), 0, 8);
        } else {
            unset($sum['products'], $sum['clients']);
        }

        return $sum;
    }

    /**
     * Sprzedaż netto i liczba zamówień w 12 ostatnich miesiącach (z bieżącym) oraz dzisiejsza sprzedaż.
     *
     * @return array{months: array<int, array{label:string, short:string, net:float, count:int, current:bool}>, today: array{net:float, count:int}}
     */
    private static function months(): array
    {
        $tz = wp_timezone();
        $now = new \DateTimeImmutable('now', $tz);
        $start = $now->setTime(0, 0)->modify('first day of this month')->modify('-11 months');
        $todayKey = $now->format('Y-m-d');

        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->modify("+{$i} months");
            $months[$month->format('Y-m')] = [
                'label' => wp_date('F Y', $month->getTimestamp()),
                'short' => wp_date('M', $month->getTimestamp()),
                'net' => 0.0,
                'count' => 0,
                'current' => $i === 11,
            ];
        }

        $today = ['net' => 0.0, 'count' => 0];

        foreach (self::orders($start->getTimestamp(), $now->getTimestamp(), self::SALE_STATUSES) as $order) {
            $created = $order->get_date_created();
            if (! $created) continue;

            $local = (clone $created)->setTimezone($tz); // WC_DateTime jest mutowalny – nie zmieniamy daty zamówienia
            $key = $local->format('Y-m');
            if (! isset($months[$key])) continue;

            $net = self::net($order);
            $months[$key]['net'] += $net;
            $months[$key]['count']++;

            if ($local->format('Y-m-d') === $todayKey) {
                $today['net'] += $net;
                $today['count']++;
            }
        }

        return ['months' => array_values($months), 'today' => $today];
    }

    /**
     * @return array<string, int>
     */
    private static function catalog(): array
    {
        global $wpdb;

        $counts = wp_count_posts('product');
        $configurators = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
             WHERE m.meta_key = 'is_configurator' AND m.meta_value = '1' AND p.post_type = 'product' AND p.post_status = 'publish'"
        );
        $outOfStock = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
             WHERE m.meta_key = '_stock_status' AND m.meta_value = 'outofstock' AND p.post_type = 'product' AND p.post_status = 'publish'"
        );

        return [
            'publish' => (int) ($counts->publish ?? 0),
            'draft' => (int) ($counts->draft ?? 0),
            'configurators' => $configurators,
            'outofstock' => $outOfStock,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function data(string $period): array
    {
        $key = 'interdecor_dash_' . md5($period . '|' . get_option(self::CACHE_VERSION, '0'));
        $cached = get_transient($key);

        if (is_array($cached)) {
            return $cached;
        }

        [$from, $to, $prevFrom, $prevTo, $compare] = self::range($period);

        $data = [
            'current' => self::summarize(self::orders($from, $to, self::SALE_STATUSES), true),
            'previous' => self::summarize(self::orders($prevFrom, $prevTo, self::SALE_STATUSES), false),
            'lost' => count(self::orders($from, $to, self::LOST_STATUSES)),
            'compare' => $compare,
            'range' => wp_date('j.m.Y', $from) . ' – ' . wp_date('j.m.Y', $to),
            'catalog' => self::catalog(),
        ] + self::months();

        set_transient($key, $data, 10 * MINUTE_IN_SECONDS);

        return $data;
    }

    // -------------------------------------------------------------------------
    // Widok
    // -------------------------------------------------------------------------

    public static function page(): void
    {
        $period = isset($_GET['okres']) && isset(self::PERIODS[$_GET['okres']]) ? (string) $_GET['okres'] : 'miesiac';
        $data = self::data($period);
        $cur = $data['current'];
        $prev = $data['previous'];

        $user = wp_get_current_user();
        $hour = (int) wp_date('G');
        $greeting = $hour < 12 ? 'Dzień dobry' : ($hour < 18 ? 'Witaj' : 'Dobry wieczór');

        $toShip = wc_orders_count('processing') + wc_orders_count('on-hold');
        $pending = wc_orders_count('pending');

        $kpis = [
            ['label' => 'Sprzedaż netto', 'value' => self::money($cur['net']), 'delta' => self::delta($cur['net'], $prev['net']), 'note' => 'poprzednio ' . self::money($prev['net'])],
            ['label' => 'Zamówienia', 'value' => (string) $cur['count'], 'delta' => self::delta($cur['count'], $prev['count']), 'note' => 'poprzednio ' . $prev['count']],
            ['label' => 'Średnia wartość zamówienia', 'value' => self::money($cur['avg']), 'delta' => self::delta($cur['avg'], $prev['avg']), 'note' => 'poprzednio ' . self::money($prev['avg'])],
            ['label' => 'Sprzedane sztuki', 'value' => (string) $cur['qty'], 'delta' => self::delta($cur['qty'], $prev['qty']), 'note' => $cur['configured'] . ' z konfiguratora'],
        ];

        $ops = [
            ['label' => 'Do realizacji', 'value' => $toShip, 'note' => 'w trakcie i wstrzymane', 'url' => self::ordersUrl('processing'), 'attention' => $toShip > 0],
            ['label' => 'Czekają na płatność', 'value' => $pending, 'note' => 'status „oczekujące”', 'url' => self::ordersUrl('pending'), 'attention' => false],
            ['label' => 'Sprzedaż dziś', 'value' => self::money($data['today']['net']), 'note' => $data['today']['count'] . ' ' . self::plural($data['today']['count'], 'zamówienie', 'zamówienia', 'zamówień'), 'url' => '', 'attention' => false],
            ['label' => 'Klienci w okresie', 'value' => $cur['customers'], 'note' => 'anulowane, nieudane i zwrócone: ' . $data['lost'], 'url' => '', 'attention' => false],
        ];

        $latest = wc_get_orders([
            'type' => 'shop_order',
            'limit' => 8,
            'orderby' => 'date',
            'order' => 'DESC',
            'status' => array_diff(array_keys(wc_get_order_statuses()), ['wc-checkout-draft']),
        ]);

        $statuses = [];
        foreach (wc_get_order_statuses() as $slug => $label) {
            $slug = substr($slug, 3);
            if ($slug === 'checkout-draft') continue;
            $statuses[$slug] = ['label' => $label, 'count' => wc_orders_count($slug)];
        }
        $maxStatus = max(1, ...array_column($statuses, 'count'));

        $catalog = $data['catalog'];
        $links = [
            ['dashicons-plus-alt2', 'Dodaj produkt', 'Nowy produkt lub konfigurator', admin_url('post-new.php?post_type=product')],
            ['dashicons-products', 'Produkty', number_format_i18n($catalog['publish']) . ' opublikowanych', admin_url('edit.php?post_type=product')],
            ['dashicons-cart', 'Zamówienia', 'Lista i realizacja', self::ordersUrl()],
            ['dashicons-category', 'Kategorie', 'Kategorie produktów', admin_url('edit-tags.php?taxonomy=product_cat&post_type=product')],
            ['dashicons-groups', 'Klienci', 'Konta klientów B2B', admin_url('users.php?role=customer')],
            ['dashicons-admin-page', 'Strony', 'Treści strony', admin_url('edit.php?post_type=page')],
            ['dashicons-menu', 'Menu', 'Nawigacja', admin_url('nav-menus.php')],
            ['dashicons-admin-appearance', 'Ustawienia motywu', 'Logo i dane strony', admin_url('admin.php?page=theme-settings')],
        ];
        ?>
        <div class="dash">
            <div class="dash__head">
                <div>
                    <h1><?php echo esc_html($greeting . ($user->first_name ? ', ' . $user->first_name : '')); ?></h1>
                    <p><?php echo esc_html(get_bloginfo('name')); ?> — <?php echo esc_html(wp_date('l, j F Y')); ?></p>
                </div>
                <a class="button" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener">Zobacz stronę</a>
            </div>

            <nav class="dash__periods" aria-label="Okres">
                <?php foreach (self::PERIODS as $key => $label) : ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE . '&okres=' . $key)); ?>"<?php echo $key === $period ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
                <span class="dash__range"><?php echo esc_html($data['range'] . ' · ' . $data['compare']); ?></span>
            </nav>

            <div class="dash__stats">
                <?php foreach ($kpis as $kpi) : ?>
                    <div class="dash__stat">
                        <span class="dash__stat-label"><?php echo esc_html($kpi['label']); ?></span>
                        <span class="dash__stat-value"><?php echo esc_html($kpi['value']); ?></span>
                        <span class="dash__stat-note">
                            <?php echo $kpi['delta']; // phpcs:ignore -- zbudowane w delta() z esc_html ?>
                            <?php echo esc_html($kpi['note']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="dash__stats dash__stats--ops">
                <?php foreach ($ops as $op) : ?>
                    <?php $tag = $op['url'] ? 'a' : 'div'; ?>
                    <<?php echo $tag; ?> class="dash__stat dash__stat--small<?php echo $op['attention'] ? ' is-attention' : ''; ?>"<?php echo $op['url'] ? ' href="' . esc_url($op['url']) . '"' : ''; ?>>
                        <span class="dash__stat-label"><?php echo esc_html($op['label']); ?></span>
                        <span class="dash__stat-value"><?php echo esc_html((string) $op['value']); ?></span>
                        <span class="dash__stat-note"><?php echo esc_html($op['note']); ?></span>
                    </<?php echo $tag; ?>>
                <?php endforeach; ?>
            </div>

            <section class="dash__box">
                <div class="dash__box-head">
                    <h2>Sprzedaż netto – ostatnie 12 miesięcy</h2>
                    <span class="dash__muted"><?php echo esc_html(self::money(array_sum(array_column($data['months'], 'net'))) . ' · ' . array_sum(array_column($data['months'], 'count')) . ' zamówień'); ?></span>
                </div>
                <?php self::chart($data['months']); ?>
            </section>

            <div class="dash__grid">
                <section class="dash__box">
                    <div class="dash__box-head">
                        <h2>Ostatnie zamówienia</h2>
                        <a href="<?php echo esc_url(self::ordersUrl()); ?>">Wszystkie</a>
                    </div>
                    <?php if ($latest) : ?>
                        <table class="dash__table">
                            <thead>
                                <tr>
                                    <th>Numer</th>
                                    <th>Klient</th>
                                    <th>Status</th>
                                    <th class="num">Pozycje</th>
                                    <th class="num">Netto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($latest as $order) : ?>
                                    <?php if (! $order instanceof WC_Order) continue; ?>
                                    <tr>
                                        <td>
                                            <a href="<?php echo esc_url($order->get_edit_order_url()); ?>">#<?php echo esc_html($order->get_order_number()); ?></a>
                                            <small><?php echo esc_html($order->get_date_created() ? wp_date('j.m.Y, H:i', $order->get_date_created()->getTimestamp()) : ''); ?></small>
                                        </td>
                                        <td>
                                            <?php echo esc_html(self::customerLabel($order)); ?>
                                            <small><?php echo esc_html($order->get_billing_email()); ?></small>
                                        </td>
                                        <td><span class="dash__status <?php echo esc_attr(self::statusClass($order->get_status())); ?>"><?php echo esc_html(wc_get_order_status_name($order->get_status())); ?></span></td>
                                        <td class="num"><?php echo (int) array_sum(array_map(fn ($i) => $i->get_quantity(), self::items($order))); ?></td>
                                        <td class="num"><?php echo esc_html(self::money(self::net($order))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p class="dash__empty">Nie ma jeszcze zamówień. Pierwsze pojawią się tutaj.</p>
                    <?php endif; ?>
                </section>

                <aside>
                    <section class="dash__box">
                        <div class="dash__box-head"><h2>Na skróty</h2></div>
                        <ul class="dash__links">
                            <?php foreach ($links as [$icon, $label, $note, $url]) : ?>
                                <li>
                                    <a href="<?php echo esc_url($url); ?>">
                                        <span class="dashicons <?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
                                        <span><?php echo esc_html($label); ?><small><?php echo esc_html($note); ?></small></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </aside>
            </div>

            <div class="dash__grid dash__grid--even">
                <section class="dash__box">
                    <div class="dash__box-head">
                        <h2>Najlepiej sprzedające się produkty</h2>
                        <span class="dash__muted"><?php echo esc_html(self::PERIODS[$period]); ?></span>
                    </div>
                    <?php self::rankTable($cur['products'], 'Produkt', 'Sztuk', fn ($p) => [
                        $p['product_id'] ? '<a href="' . esc_url(get_edit_post_link($p['product_id']) ?: '') . '">' . esc_html($p['name']) . '</a>' : esc_html($p['name']),
                        (string) $p['qty'],
                        $p['net'],
                    ]); ?>
                </section>

                <section class="dash__box">
                    <div class="dash__box-head">
                        <h2>Najlepsi klienci</h2>
                        <span class="dash__muted"><?php echo esc_html(self::PERIODS[$period]); ?></span>
                    </div>
                    <?php self::rankTable($cur['clients'], 'Klient', 'Zamówień', fn ($c) => [
                        esc_html($c['name']) . ($c['email'] ? '<small>' . esc_html($c['email']) . '</small>' : ''),
                        (string) $c['orders'],
                        $c['net'],
                    ]); ?>
                </section>
            </div>

            <div class="dash__grid dash__grid--even">
                <section class="dash__box">
                    <div class="dash__box-head">
                        <h2>Zamówienia według statusu</h2>
                        <span class="dash__muted">wszystkie</span>
                    </div>
                    <ul class="dash__bars">
                        <?php foreach ($statuses as $slug => $status) : ?>
                            <li>
                                <a href="<?php echo esc_url(self::ordersUrl($slug)); ?>"><?php echo esc_html($status['label']); ?></a>
                                <span class="dash__bar" aria-hidden="true"><span style="width: <?php echo esc_attr((string) round($status['count'] / $maxStatus * 100, 1)); ?>%"></span></span>
                                <span class="num"><?php echo (int) $status['count']; ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="dash__box">
                    <div class="dash__box-head">
                        <h2>Katalog</h2>
                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=product')); ?>">Produkty</a>
                    </div>
                    <dl class="dash__facts">
                        <div><dt>Opublikowane produkty</dt><dd><?php echo esc_html(number_format_i18n($catalog['publish'])); ?></dd></div>
                        <div><dt>Szkice</dt><dd><a href="<?php echo esc_url(admin_url('edit.php?post_type=product&post_status=draft')); ?>"><?php echo esc_html(number_format_i18n($catalog['draft'])); ?></a></dd></div>
                        <div><dt>Produkty z konfiguratorem</dt><dd><?php echo esc_html(number_format_i18n($catalog['configurators'])); ?></dd></div>
                        <div><dt>Brak w magazynie</dt><dd><a href="<?php echo esc_url(admin_url('edit.php?post_type=product&stock_status=outofstock')); ?>"><?php echo esc_html(number_format_i18n($catalog['outofstock'])); ?></a></dd></div>
                    </dl>
                </section>
            </div>
        </div>
        <?php
    }

    /**
     * Wykres słupkowy sprzedaży (jedna seria): etykiety tylko przy najwyższym i bieżącym miesiącu,
     * pełne wartości w dymku po najechaniu/fokusie i w ukrytej tabeli dla czytników ekranu.
     *
     * @param array<int, array{label:string, short:string, net:float, count:int, current:bool}> $months
     */
    private static function chart(array $months): void
    {
        $max = max(array_column($months, 'net'));
        $scale = self::niceMax($max);
        $maxIndex = $max > 0 ? array_search($max, array_column($months, 'net'), true) : -1;
        ?>
        <div class="dash-chart">
            <div class="dash-chart__plot">
                <div class="dash-chart__grid" aria-hidden="true">
                    <span data-value="<?php echo esc_attr(self::moneyShort($scale)); ?>"></span>
                    <span data-value="<?php echo esc_attr(self::moneyShort($scale / 2)); ?>"></span>
                    <span data-value="0"></span>
                </div>
                <ol class="dash-chart__bars" aria-hidden="true">
                    <?php foreach ($months as $i => $month) : ?>
                        <?php $height = $scale > 0 ? round($month['net'] / $scale * 100, 2) : 0; ?>
                        <li class="<?php echo $month['current'] ? 'is-current' : ''; ?>" tabindex="0">
                            <span class="dash-chart__bar" style="height: <?php echo esc_attr((string) $height); ?>%">
                                <?php if ($i === $maxIndex || ($month['current'] && $month['net'] > 0)) : ?>
                                    <span class="dash-chart__value"><?php echo esc_html(self::moneyShort($month['net'])); ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="dash-chart__tip">
                                <strong><?php echo esc_html($month['label']); ?></strong>
                                <?php echo esc_html(self::money($month['net'])); ?><br>
                                <?php echo esc_html($month['count'] . ' ' . self::plural($month['count'], 'zamówienie', 'zamówienia', 'zamówień')); ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <ol class="dash-chart__axis" aria-hidden="true">
                <?php foreach ($months as $month) : ?>
                    <li><?php echo esc_html($month['short']); ?></li>
                <?php endforeach; ?>
            </ol>
            <?php /* tabela dla czytników ekranu; ukrywa ją otoczka, bo klasa na samej tabeli nie chowa podpisu (caption) */ ?>
            <div class="screen-reader-text">
            <table>
                <caption>Sprzedaż netto w ostatnich 12 miesiącach</caption>
                <thead><tr><th>Miesiąc</th><th>Sprzedaż netto</th><th>Zamówienia</th></tr></thead>
                <tbody>
                    <?php foreach ($months as $month) : ?>
                        <tr><td><?php echo esc_html($month['label']); ?></td><td><?php echo esc_html(self::money($month['net'])); ?></td><td><?php echo (int) $month['count']; ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param callable(array<string, mixed>): array{0:string, 1:string, 2:float} $map [HTML nazwy, liczba, netto]
     */
    private static function rankTable(array $rows, string $nameLabel, string $countLabel, callable $map): void
    {
        if (! $rows) {
            echo '<p class="dash__empty">Brak sprzedaży w wybranym okresie.</p>';

            return;
        }
        ?>
        <table class="dash__table">
            <thead>
                <tr>
                    <th><?php echo esc_html($nameLabel); ?></th>
                    <th class="num"><?php echo esc_html($countLabel); ?></th>
                    <th class="num">Netto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <?php [$name, $count, $net] = $map($row); ?>
                    <tr>
                        <td><?php echo $name; // phpcs:ignore -- escapowane w $map ?></td>
                        <td class="num"><?php echo esc_html($count); ?></td>
                        <td class="num"><?php echo esc_html(self::money($net)); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    // -------------------------------------------------------------------------
    // Pomocnicze
    // -------------------------------------------------------------------------

    private static function delta(float $current, float $previous): string
    {
        if ($previous <= 0) {
            return $current > 0 ? '<span class="dash__delta is-up">▲ nowa sprzedaż</span>' : '';
        }

        $change = ($current - $previous) / $previous * 100;

        if (abs($change) < 0.5) {
            return '<span class="dash__delta">● bez zmian</span>';
        }

        $up = $change > 0;

        return sprintf(
            '<span class="dash__delta %s">%s %s%%</span>',
            $up ? 'is-up' : 'is-down',
            $up ? '▲' : '▼',
            esc_html(number_format(abs($change), 0, ',', "\u{00A0}"))
        );
    }

    private static function money(float $value): string
    {
        return number_format($value, 2, ',', "\u{00A0}") . "\u{00A0}zł";
    }

    private static function moneyShort(float $value): string
    {
        if ($value >= 1000000) {
            return number_format($value / 1000000, 1, ',', '') . "\u{00A0}mln\u{00A0}zł";
        }

        if ($value >= 1000) {
            return number_format($value / 1000, $value >= 10000 ? 0 : 1, ',', '') . "\u{00A0}tys.\u{00A0}zł";
        }

        return number_format($value, 0, ',', '') . "\u{00A0}zł";
    }

    /**
     * Zaokrągla maksimum osi w górę do "ładnej" liczby (1, 2, 2,5, 5, 10 × 10^n).
     */
    private static function niceMax(float $value): float
    {
        if ($value <= 0) {
            return 0.0;
        }

        $magnitude = 10 ** floor(log10($value));

        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($value <= $step * $magnitude) {
                return $step * $magnitude;
            }
        }

        return 10 * $magnitude;
    }

    /**
     * Adres listy zamówień (z HPOS albo bez), opcjonalnie z filtrem statusu.
     */
    private static function ordersUrl(string $status = ''): string
    {
        $hpos = class_exists(OrderUtil::class) && OrderUtil::custom_orders_table_usage_is_enabled();
        $url = $hpos ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';

        if ($status !== '') {
            $url .= ($hpos ? '&status=' : '&post_status=') . 'wc-' . $status;
        }

        return admin_url($url);
    }

    /**
     * Polska odmiana rzeczownika przy liczbie (1 zamówienie, 2 zamówienia, 5 zamówień).
     */
    public static function plural(int $count, string $one, string $few, string $many): string
    {
        if ($count === 1) {
            return $one;
        }

        return $count % 10 >= 2 && $count % 10 <= 4 && ($count % 100 < 10 || $count % 100 >= 20) ? $few : $many;
    }

    private static function statusClass(string $status): string
    {
        return match ($status) {
            'pending', 'on-hold' => 'is-warning',
            'processing' => 'is-processing',
            'completed' => 'is-completed',
            'cancelled', 'failed', 'refunded' => 'is-danger',
            default => '',
        };
    }
}

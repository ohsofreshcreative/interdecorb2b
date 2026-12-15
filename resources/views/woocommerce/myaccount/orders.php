<?php

/**
 * Orders
 *
 * Shows orders on the account page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/orders.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.5.0
 */

defined('ABSPATH') || exit;

$wp_button_class = isset($wp_button_class) ? $wp_button_class : (wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : '');

do_action('woocommerce_before_account_orders', $has_orders); ?>

<?php if ($has_orders) : ?>
	<div class="bg-white p-6 rounded-xl shadow-sm">

		<div class="flex justify-between items-center mb-4">
			<h6 class="text-h7 font-bold">Ostatnie zamówienia</h6>
			<a href="<?php echo esc_url(wc_get_endpoint_url('orders')); ?>" class="text-sm !underline hover:underline">Zobacz wszystkie</a>
		</div>
		<table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table">
			<thead>
				<tr>
					<?php foreach (wc_get_account_orders_columns() as $column_id => $column_name) : ?>
						<th scope="col" class="woocommerce-orders-table__header woocommerce-orders-table__header-<?php echo esc_attr($column_id); ?>"><span class="nobr"><?php echo esc_html($column_name); ?></span></th>
					<?php endforeach; ?>
				</tr>
			</thead>

			<tbody id="account-orders-rows">
				<?php wc_get_template('myaccount/orders-rows.php', ['customer_orders' => $customer_orders, 'wp_button_class' => $wp_button_class]); ?>
			</tbody>
		</table>
	</div>

	<?php do_action('woocommerce_before_account_orders_pagination'); ?>

	<?php if (1 < $customer_orders->max_num_pages) : ?>
		<?php if (! empty($context) && 'dashboard' === $context) : ?>
			<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination mt-4">
				<a class="btn btn-outline-primary" href="<?php echo esc_url(wc_get_endpoint_url('orders')); ?>">Zobacz wszystkie zamówienia</a>
			</div>
		<?php else : ?>
			<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination mt-4 text-center">
				<button
					type="button"
					id="account-orders-load-more"
					class="btn btn-primary"
					data-page="<?php echo esc_attr($current_page); ?>"
					data-max="<?php echo esc_attr($customer_orders->max_num_pages); ?>"
					data-nonce="<?php echo esc_attr(wp_create_nonce('load_more_orders')); ?>"
					data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
				>Załaduj więcej</button>
			</div>
		<?php endif; ?>
	<?php endif; ?>

<?php else : ?>

	<?php wc_print_notice(esc_html__('No order has been made yet.', 'woocommerce') . ' <a class="woocommerce-Button wc-forward button' . esc_attr($wp_button_class) . '" href="' . esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))) . '">' . esc_html__('Browse products', 'woocommerce') . '</a>', 'notice'); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment 
	?>

<?php endif; ?>

<?php do_action('woocommerce_after_account_orders', $has_orders); ?>
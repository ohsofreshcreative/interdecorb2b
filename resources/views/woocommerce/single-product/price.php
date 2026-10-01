<?php
/**
 * Single Product Price
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/price.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

global $product;

// Ukryj cenę dla produktów konfigurowalnych – mają własny wyświetlacz ceny
if (function_exists('get_field') && get_field('is_configurator', $product->get_id())) {
    return;
}

?>
<div class="border-t border-dashed border-primary pt-8 mt-8" >
	<p class="">Cena:</p>
	<p class="<?php echo esc_attr( apply_filters( 'woocommerce_product_price_class', 'price text-h4 !text-primary' ) ); ?>"> <?php echo $product->get_price_html(); ?></p>
</div>

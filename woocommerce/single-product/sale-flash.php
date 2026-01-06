<?php
/**
 * Single Product Sale Flash
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/sale-flash.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     1.6.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

global $post, $product;

?>
<?php if ( $product->is_on_sale() ) : ?>

	<?php //echo apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html__( 'Sale!', 'woocommerce' ) . '</span>', $post, $product ); ?>

	<?php
endif;





global $post, $product;

?>
<?php if ( $product->is_on_sale() ) : ?>

	<?php  //echo apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html__( 'Sale!', 'woocommerce' ) . '</span>', $post, $product ); ?>

	<?php
endif;

echo '<div class="labeled_div">';

 // Check if the product is out of stock
 if ( ! $product->is_in_stock() ) {
	echo '<span class="product-label out-of-stock">Out of Stock</span>';
}

// Check if the product is on sale (Bestseller example)
if ( $product->is_on_sale() ) {
	echo '<span class="product-label bestseller">Bestseller</span>';
}

// Check if the product stock is low (Limited Stock example)
if ( $product->is_in_stock() ) {
	echo '<span class="product-label limited-stock">InStock</span>';
}

// Check if the product is trending based on a custom tag (Trending example)
if ( has_term( 'trending', 'product_tag' ) ) {
	echo '<span class="product-label trending">Trending</span>';
}

// // Check if the product is trending based on a custom tag (Trending example)
// if ( has_term( 'oversized', 'product_tag' ) ) {
// 	echo '<span class="product-label oversized">Oversized</span>';
// }
$shipping_class = get_the_terms( get_the_ID(), 'product_shipping_class' );

// Check if the product has the "Oversize" shipping class
if ( $shipping_class ) {
    foreach ( $shipping_class as $class ) {
        if ( strtolower( $class->name ) === 'LTL' ) { // Match the "Oversize" shipping class
            echo '<span class="product-label oversized">Oversized</span>';
            break;
        }
    }
}

$publish_date = get_the_date( 'Y-m-d', $product->get_id() );

// Set a threshold for "new arrival" (e.g., products added in the last 30 days)
$new_arrival_days = 5;
$date_threshold = date( 'Y-m-d', strtotime( '-' . $new_arrival_days . ' days' ) );

// Check if the product is a new arrival (published within the last 30 days)
if ( $publish_date >= $date_threshold ) {
	echo '<span class="product-label new-arrival">New Arrival</span>';
}




/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */
echo '</div>';
/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */

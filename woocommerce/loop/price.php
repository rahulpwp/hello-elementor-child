<?php
/**
 * Loop Price
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/loop/price.php.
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

global $product;
?>



<?php if ( $price_html = $product->get_price_html() ) : 
if ( is_user_logged_in() ) {

 $wishlist_button = do_shortcode( '[yith_wcwl_add_to_wishlist product_id="' . $product->get_ID() . '"]' );
}
else
{
	$wishlist_button  = ''; 
}
	//  echo $wishlist_button;
if ( is_user_logged_in() ) {
$text = '<span class="from_text">From</span>';?>


	<span class="price">  <?php echo $text.''.$price_html; //echo $wishlist_button ?></span>
<?php  } else { 
 // Get the My Account page URL
    $my_account_url = site_url().'/my-account'; // Get the default My Account URL

    // Display the My Account button
    echo '<a href="' . esc_url( $my_account_url ) . '" class="my-account-button">Login to See Price</a>';
	
} endif; 



// // Example Usage
// $image_url = 'https://drive.google.com/uc?id=1kAgBQewWSEJlgbDlNFWPQ8DxaT3ICs5D&export=download';
// $attachment_id = upload_image_to_media_library($image_url);

// if (is_numeric($attachment_id)) {
//     echo 'Image uploaded successfully! Attachment ID: ' . $attachment_id;
// } else {
//     echo $attachment_id; // Output error message
// }

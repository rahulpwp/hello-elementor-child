<?php 

// add_action('add_meta_boxes', 'add_dynamic_pricing_meta_box');
function add_dynamic_pricing_meta_box()
{

    add_meta_box(
        'dynamic_pricing_meta_box',
        'Custom Quantity-Based Pricing',
        'render_dynamic_pricing_meta_box',
        'product',
        'normal',
        'default'
    );
}


function render_dynamic_pricing_meta_box($post)
{
    $price_rules = get_post_meta($post->ID, '_custom_price_rules', true) ?: [];

    echo '<div id="dynamic-pricing-container">';
    foreach ($price_rules as $index => $rule) {
        echo '<div class="pricing-row" style="margin-bottom: 10px;">';
        echo '<label>Quantity Threshold: <input type="number" name="price_rules[' . $index . '][quantity]" value="' . esc_attr($rule['quantity']) . '" /></label>';
        echo '<label>Price: <input type="number" step="0.01" name="price_rules[' . $index . '][price]" value="' . esc_attr($rule['price']) . '" /></label>';
        echo '<button type="button" class="remove-pricing-rule" style="background: #dc3545; color: #fff; border: none; padding: 5px;">Remove</button>';
        echo '</div>';
    }
    echo '</div>';
    echo '<button type="button" id="add-pricing-rule" style="background: #007cba; color: #fff; border: none; padding: 10px;">Add More</button>';

    // JavaScript for dynamic rows
    echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('dynamic-pricing-container');
        const addButton = document.getElementById('add-pricing-rule');
        
        addButton.addEventListener('click', function() {
            const index = container.children.length;
            const newRow = document.createElement('div');
            newRow.classList.add('pricing-row');
            newRow.style.marginBottom = '10px';
            newRow.innerHTML = `
                <label>Quantity Threshold: <input type='number' name='price_rules[\${index}][quantity]' /></label>
                <label>Price: <input type='number' step='0.01' name='price_rules[\${index}][price]' /></label>
                <button type='button' class='remove-pricing-rule' style='background: #dc3545; color: #fff; border: none; padding: 5px;'>Remove</button>
            `;
            container.appendChild(newRow);
        });

        container.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-pricing-rule')) {
                e.target.parentElement.remove();
            }
        });
    });
    </script>";

}
// add_action('save_post', 'save_dynamic_pricing_meta_fields');
function save_dynamic_pricing_meta_fields($post_id)
{

    if (isset($_POST['custom_unit_value'])) {
        $unit_value = intval($_POST['custom_unit_value']); // Sanitize the input
        update_post_meta($post_id, '_custom_unit_value', $unit_value);
    }
    if (isset($_POST['price_rules']) && is_array($_POST['price_rules'])) {
        $price_rules = array_map(function ($rule) {
            return [
                'quantity' => intval($rule['quantity']),
                'price' => floatval($rule['price']),
            ];
        }, $_POST['price_rules']);
        update_post_meta($post_id, '_custom_price_rules', $price_rules);
    } else {
        delete_post_meta($post_id, '_custom_price_rules'); // Clear meta if no rules are provided
    }
}


// Shortcode to display dynamic pricing table
function dynamic_pricing_table_shortcode($atts) {
    global $post;
    global $wpdb;

    // if(is_user_logged_in() ) {
    // // Get the price rules and unit value from product meta
    // $price_rules = get_post_meta($post->ID, '_custom_price_rules', true);
    // $unit_value = get_post_meta($post->ID, '_custom_unit_value', true) ?: 1;
    // $price_rules_json = $price_rules ? json_encode($price_rules) : '[]';

    ob_start();
    // if ($price_rules && is_array($price_rules)) {
        echo '<style>tr.highlight {
            background: #01aef0;
        }</style>';

        $table_name = $wpdb->prefix . 'csv_data';
        $results = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC");
        $dataArray = json_decode($results->json, true);
        $existing_components = get_post_meta($post->ID, '_components_data', true);
        $components = array_column($existing_components, 'component');
        $filteredData = array_filter($dataArray, fn($item) => in_array($item['Components'], $components));
        // echo "<pre>"; print_r($filteredData);
        $result = array_combine(
            array_column($filteredData, 'Components'),
            array_map(fn($item) => [
                'Available Now' => get_qty_by_component_forcsv($item['Components']),
                'On Water (less than 6 weeks)' => get_qty_by_component_forcsv_2($item['Components']),
                'In Production (6-14 weeks)' => $item['In Production (6-14 weeks)']
            ], $filteredData)
        );
        
        $totalAvailableNow = array_sum(array_column($result, "Available Now"));
        $totalOnWater = array_sum(array_column($result, "On Water (less than 6 weeks)"));
        $totalInProduction = array_sum(array_column($result, "In Production (6-14 weeks)"));


        $availableNowValues = array_column($result, 'Available Now');

        if (in_array(0, $availableNowValues)) {
            $minAvailableNow = 0;
        } else {
            // Otherwise, get the minimum of the 'Available Now' values
            $minAvailableNow = min($availableNowValues);
        }
        echo '<input type="hidden" id="available_qty" name="available_qty" value="'.$minAvailableNow.'" />';
        // echo "<pre>"; print_r($result); print_r($totalOnWater);
        echo'<table class="dynamic-pricing-table" style="width: 100%; margin-top: 20px; border-collapse: collapse;">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Available Now</th>';
        echo '<th>On Water (less than 6 weeks)</th>';
        echo '<th>In Production (6-14 weeks)</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        echo "<tr>";
        echo "<td>".$minAvailableNow."</td>";
        echo "<td>".$totalOnWater."</td>";
        echo "<td>".$totalInProduction."</td>";
        echo "</tr>";

        echo '</tbody>';
        echo '</table>';
    // } 
    // else {
    //     echo '';
    // }
     return ob_get_clean();
// }
}
add_shortcode('dynamic_pricing_table', 'dynamic_pricing_table_shortcode');



// Handle AJAX update when quantity changes
function update_cart_price_based_on_quantity() {
    if (isset($_POST['cart_item_key']) && isset($_POST['new_quantity'])) {
        $cart_item_key = sanitize_text_field($_POST['cart_item_key']);
        $new_quantity = intval($_POST['new_quantity']);
       
        // Get price rules for this product
        $product_id = WC()->cart->get_cart_item($cart_item_key)['product_id'];
        $price_rules = get_post_meta($product_id, '_custom_price_rules', true) ?: [];

        // Determine the price based on the new quantity
        $new_price = get_regular_price_based_on_quantity($price_rules, $new_quantity); // Implement this function
        
        // Update the price for this item
        WC()->cart->set_quantity($cart_item_key, $new_quantity, false);
        WC()->cart->cart_contents[$cart_item_key]['data']->set_price($new_price);
        
        wp_send_json_success(array('new_price' => wc_price($new_price)));
    }
}
// add_action('wp_ajax_update_cart_price', 'update_cart_price_based_on_quantity');
// add_action('wp_ajax_nopriv_update_cart_price', 'update_cart_price_based_on_quantity');

// Function to get the price based on quantity rules
function get_regular_price_based_on_quantity($price_rules, $quantity) {
    $default_price = 0;
    foreach ($price_rules as $rule) {
        if ($quantity >= $rule['quantity']) {
            $default_price = $rule['price'];
        }
    }
    return $default_price;
}







function custom_cart_price_based_on_quantity($cart) {
    // Ensure this runs on the front-end and not during AJAX in the admin
    if (is_admin() && !defined('DOING_AJAX')) return;

    // Loop through all cart items
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        $product_id = $cart_item['product_id']; // Get product ID
        $product = $cart_item['data']; // Get product object
        
        // Get custom pricing rules from the product meta (replace '_custom_price_rules' with your actual meta key)
        $price_rules = get_post_meta($product_id, '_custom_price_rules', true);
        $unit_value = get_post_meta($product_id, '_custom_unit_value', true) ?: 1;

        

        if ($price_rules) {
            $quantity = $cart_item['quantity'];
            $new_qty =  $quantity * $unit_value;
            // Get quantity from cart

            // Iterate through pricing rules and find the right price based on the quantity
            foreach ($price_rules as $rule) {
                if ($quantity >= $rule['quantity']) {
                    // Set the price based on the quantity range
                    $unit_price = $rule['price'];


                    // $new_pricce  =  $unit_price;
                    $total_price = $unit_price * $new_qty; // Total price for this quantity


                    // Update the product price in the cart
                    $product->set_price($unit_price); // Update price per unit
                    $cart_item['line_total'] = $total_price; // Update the total price for this cart item
                }
            }
        }
    }
}

// Hook into WooCommerce before the totals are calculated
// add_action('woocommerce_before_calculate_totals', 'custom_cart_price_based_on_quantity');





function add_dynamic_color_to_filter() {
    // Get all terms in your taxonomy (replace 'pa_finish' with your taxonomy slug)
    $terms = get_terms(array(
        'taxonomy' => 'pa_finish', // Change this to your taxonomy
        'orderby' => 'name',
        'order' => 'ASC',
        'hide_empty' => false,
    ));



    // Check if terms are available and valid
    if (!empty($terms) && !is_wp_error($terms)) {
        // Start the style block for the dynamic CSS
        echo '<style type="text/css">';

        // Loop through each term
        foreach ($terms as $term) {
            // Get the custom field value for the background color (replace with your custom field name)
            $bg_color = get_field('finish_color','pa_finish_'.$term->term_id);


            // echo "<pre>"; var_dump($bg_color);
            // If the custom field has a value, generate the CSS
            if ($bg_color) {
                echo '.yith-wcan-filter .filter-item.color a[data-term-slug="' . esc_attr($term->slug) . '"] {';
                echo 'background-color: ' . esc_attr($bg_color) . ';'; // Set the background color dynamically
                echo 'background-size: cover;'; // Make sure the background is fully covered
                echo 'background-position: center;'; // Center the background image
                echo 'border-radius: 4px;'; // Optional: Add rounded corners
                echo 'color: #fff;'; // Optional: Set the text color to white (or adjust as needed)
                echo '}'; // Close the CSS rule
            }
        }

        // Close the style block
        echo '</style>';
    }
}
// add_action('wp_head', 'add_dynamic_color_to_filter');




function custom_stock_table_shortcode($atts) {
    // Get the current product ID
    $product_id = get_the_ID();
    
    // Get the WooCommerce product object
    $product = wc_get_product($product_id);

    // Get real stock quantity for the product
    $current_stock = $product->get_stock_quantity();

    // Retrieve ACF fields for other data
    $total_available_3_weeks = get_field('total_available__3_week', $product_id);
    $total_available_4_14_weeks = get_field('total_available_4-14_weeks', $product_id);

    // Fallback values in case fields are empty
    if (!$current_stock) {
        $current_stock = 'N/A';
    }
    if (!$total_available_3_weeks) {
        $total_available_3_weeks = 'N/A';
    }
    if (!$total_available_4_14_weeks) {
        $total_available_4_14_weeks = 'N/A';
    }

    if($current_stock > 0)
    {
    // Build the table HTML
    $output = '
    <table border="1">
        <thead>
            <tr>
                <th>In Stock Today</th>
                <th>Total Available < 3 Weeks</th>
                <th>Total Available 4-14 Weeks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>' . esc_html($current_stock) . '</td>
                <td>' . esc_html($total_available_3_weeks) . '</td>
                <td>' . esc_html($total_available_4_14_weeks) . '</td>
            </tr>
        </tbody>
    </table>';
    }
    return $output;
}

add_shortcode('stock_table', 'custom_stock_table_shortcode');



// Create the shortcode to display the wishlist count
function wishlist_count_shortcode() {
    if ( function_exists( 'YITH_WCWL' ) ) {
        $wishlist_count = YITH_WCWL()->count_products();
        
        // Return the wishlist count or '0' if there are no products
        $count =   $wishlist_count > 0 ? $wishlist_count : '0';
    }
 return  '<div class="wishlist-header">
 <a href="/wishlist" class="wishlist-link">
     <span class="wishlist-icon">
         <i class="fa fa-heart"></i> <!-- Heart Icon -->
     </span>
     <span class="wishlist-count">'.$count.'</span> <!-- Example count -->
 </a>
</div>';
}
add_shortcode( 'wishlist_count', 'wishlist_count_shortcode' );



// cart checout 


add_filter('woocommerce_quantity_input_args', 'limit_max_quantity_per_product', 10, 2);
function limit_max_quantity_per_product($args, $product) {
    if (!$product->is_type('simple') && !$product->is_type('variable')) {
        return $args; // Apply only to simple/variable products
    }

    $existing_components = get_post_meta($product->get_id(), '_components_data', true);

    if (!$existing_components) {
        return $args; // No components, return default quantity rules
    }

    // Get the latest stock data
    $components = array_column($existing_components, 'component');
    $dataArray = get_latest_csv_data(); // Function to fetch CSV data dynamically
    $filteredData = array_filter($dataArray, fn($item) => in_array($item['Components'], $components));

    $result = array_combine(
        array_column($filteredData, 'Components'),
        array_map(fn($item) => [
            'Available Now' => get_qty_by_component_forcsv($item['Components']),
            'On Water (less than 6 weeks)' => get_qty_by_component_forcsv_2($item['Components']),
            'In Production (6-14 weeks)' => $item['In Production (6-14 weeks)']
        ], $filteredData)
    );

    $totalAvailableNow = array_sum(array_column($result, "Available Now"));
    // $totalOnWater = array_sum(array_column($result, "On Water (less than 6 weeks)"));

    $availableNowValues = array_column($result, 'Available Now');

    if (in_array(0, $availableNowValues)) {
        // remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);

        $minAvailableNow = 0;
    } else {
        // Otherwise, get the minimum of the 'Available Now' values
        $minAvailableNow = min($availableNowValues);
    }

    // if($totalAvailableNow  >= 0 && $totalOnWater >= 0) 
    // {
    // // Set max quantity based on availability
    // if ($totalAvailableNow == 0) {
    //     $args['max_value'] = $totalOnWater; // Limit to On Water stock
    // } else {
    //     $args['max_value'] = $totalAvailableNow; // Default Available stock
    // }
    // }
    // else
    // {
    //     $args['max_value'] = 0;
    // }
    if($minAvailableNow == 0)
    {
    // $args['min_value'] = 0; 
    $args['max_value'] = $minAvailableNow; 
    }

    // if($minAvailableNow  > 0 ) 
    // {
   
    //     $args['max_value'] = $minAvailableNow; // Limit to On Water stock
    // }
    // else
    // {
    //     $args['max_value'] = 0;
    // }

    // var_dump($minAvailableNow);
    return $args;
}



function get_latest_csv_data() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'csv_data';

    // Get the latest active record
    $last_active_record = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC");

    if (!$last_active_record) {
        return []; // Return an empty array if no active record is found
    }

    return json_decode($last_active_record->json, true); // Convert JSON to array
}



//  request  Quate button 
function check_stock_and_display_button() {
    global $product;

    // Fetch components for the product
    $existing_components = get_post_meta($product->get_id(), '_components_data', true);

    if (!$existing_components) {
        return ''; // No components, return empty string
    }

    // Get the latest stock data
    $components = array_column($existing_components, 'component');
    $dataArray = get_latest_csv_data(); // Replace with your own function to fetch CSV data
    $filteredData = array_filter($dataArray, fn($item) => in_array($item['Components'], $components));

    $result = array_combine(
        array_column($filteredData, 'Components'),
        array_map(fn($item) => [
            'Available Now' => get_qty_by_component_forcsv($item['Components']),
            'On Water (less than 6 weeks)' => get_qty_by_component_forcsv_2($item['Components']),
            'In Production (6-14 weeks)' => $item['In Production (6-14 weeks)']
        ], $filteredData)
    );

    $availableNowValues = array_column($result, 'Available Now');

    if (in_array(0, $availableNowValues)) {
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);

        $minAvailableNow = 0;
    } else {
        // Otherwise, get the minimum of the 'Available Now' values
        $minAvailableNow = min($availableNowValues);
    }
    // Check if stock is zero and return custom button HTML
    if ($minAvailableNow === 0 && is_user_logged_in()) {
$script = '<script>jQuery( document ).ready(function() {
    jQuery(".single_add_to_cart_button").hide();
});</script>';
$class=' show_qt';
    }
    else
    {
        $class=' hide_qt';
    }
        return ' 
        <div id="request-quote-section" class="'.$class.'">
        <a href="#" class="custom-button open-quote-popup" 
           data-product-id="'.$product->get_id().'" 
           data-product-name="'.get_the_title($product->get_id()).'"
           data-product-link="'.get_permalink($product->get_id()).'"
           data-product-sku="'.$product->get_sku().'"
           data-product-qty="1" 
           style="background: #34a853; color: #fff; padding: 10px 20px;  margin: 0px 10px;  text-align: center; text-decoration: none; border-radius: 0px;">
           Request a Quote
        </a>
    </div>
                
                <style>
                // .single-document {
                //     display: none;
                // }
                </style>'.$script;
    

    return ''; // Return nothing if stock is available
}

add_shortcode('check_stock_quote_button', 'check_stock_and_display_button');



// before add cart validate 

function validate_max_quantity_before_add_to_cart1($passed, $product_id, $quantity, $variation_id = 0, $cart_item_data = array()) {
    $existing_components = get_post_meta($product_id, '_components_data', true);
    if (!$existing_components) {
        return $passed;
    }

    $components = array_column($existing_components, 'component');
    $dataArray = get_latest_csv_data();
    $filteredData = array_filter($dataArray, fn($item) => in_array($item['Components'], $components));

    $result = array_combine(
        array_column($filteredData, 'Components'),
        array_map(fn($item) => [
            'Available Now' => get_qty_by_component_forcsv($item['Components']),
            'On Water (less than 6 weeks)' => get_qty_by_component_forcsv_2($item['Components']),
            'In Production (6-14 weeks)' => $item['In Production (6-14 weeks)']
        ], $filteredData)
    );

    $availableNowValues = array_column($result, 'Available Now');

    if (in_array(0, $availableNowValues)) {
        wc_add_notice("This product is out of stock and cannot be added to the cart.", 'error');
        return false;
    }

    return $passed;
}
add_filter('woocommerce_add_to_cart_validation', 'validate_max_quantity_before_add_to_cart1', 10, 3);




function enqueue_custom_popup_script() {
?>
<style>

    /* Style for the button */
.open-quote-popup {
    background-color: #ff0000;
    color: white;
    padding: 10px 20px;
    border-radius: 5px;
    text-align: center;
    cursor: pointer;
    display: inline-block;
    text-decoration: none;
}

/* Popup Overlay (background dimming) */
#popup-overlay1 {
    display: none;  /* Initially hidden */
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7); /* Semi-transparent black */
    z-index: 999;
}

/* Popup itself */
#quote-popup{
    display: none;  /* Initially hidden */
    position: fixed;
    left: 0;
    right: 0;
    top: 0;
    bottom: 0;
    background-color: #00000090;
    z-index: 9999;
}
#quote-popup .popup-content-main{
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    z-index: 1000;
    width: 80%;
    max-width: 500px;
}

/* Close button for the popup */
#close-quote-popup {
    position: absolute;
    top: 0;
    right: 20px;
    font-size: 40px;
    color: #000;
    cursor: pointer;
}

/* Style the form inside the popup */
#quote-popup form {
    display: flex;
    flex-direction: column;
}

#quote-popup textarea {
    width: 100%;
    height: 150px;
    padding: 10px;
    margin-bottom: 15px;
}

#quote-popup input[type="submit"] {
    background-color: #34a853;
    color: white;
    padding: 10px;
    border-radius: 5px;
    border: none;
    cursor: pointer;
}

</style>
    <div id="popup-overlay1" style="display: none;"></div>

<!-- Quote Popup Form -->
<div id="quote-popup" style="display: none;">
    <div class="overlay"></div>
    <div class="popup-content-main">
    <span id="close-quote-popup" style="cursor: pointer;">&times;</span>
    
    <h3>Request a Quote</h3>

    <!-- Contact Form 7 Shortcode with a hidden field for product details -->
   
        <?php echo do_shortcode('[contact-form-7 id="7bf657b" title="Contact form 1"]'); ?>
        
        <!-- Hidden field for product details -->
        <input type="hidden" name="product-message" id="product-message">
    </div>
</div>
<?php 
    // Check if it's the page where you want the script to run
    // if (is_product()) { // Adjust condition to target specific pages, like the product page
        ?>
        <script>
        jQuery(document).ready(function($) {
            $('.open-quote-popup').click(function(e) {
                e.preventDefault();

                let productId = $(this).data('product-id');
                let productSku = $(this).data('product-sku');
                let productName = $(this).data('product-name');
                let productLink = $(this).data('product-link');
                let productQty  = jQuery(".quantity .qty").val();

                // // Construct the message you want to display
                // let message = 'Product Name: ' + productName + '\n';
                // message += 'Product ID: ' + productId + '\n';
                // message += 'Product Link: ' + productLink + '\n';
                // message += 'Quantity: ' + productQty;

                // Set the product message in the hidden field
 
                // $('#product-message').val(message);
                $('#product_id').val(productId);
                $('#product_sku').val(productSku);
                $('#product-name').val(productName);
                $('#product-qty').val(productQty);
                $('#product_link').val(productLink);
                // $('#my-message').val(message);


       

                // Show the popup
                $('#quote-popup, #popup-overlay').fadeIn();
            });

            // Close popup when clicking "X" or outside the popup
            $('#close-quote-popup, #popup-overlay').click(function() {
                $('#quote-popup, #popup-overlay').fadeOut();
            });
     
        function checkQuantity() {
        var maxQty = jQuery('#available_qty').val();
        var qtyInput = jQuery(".quantity .qty"); // Get the quantity input field
        var addToCartBtn = jQuery(".single_add_to_cart_button"); // Add to Cart button
        var quoteBtn = jQuery("#request-quote-section"); // Custom quote button

        // Ensure quote button exists, or create it dynamically
        // if (!quoteBtn.length) {
        //     jQuery(".cart").append('<a href="javascript:void(0);" id="custom-quote-button" class="button custom-button">Request a Quote</a>');
        //     quoteBtn = jQuery(".request-quote-section");
        // }

        // Hide quote button by default
        quoteBtn.addClass('hide_qt');
        quoteBtn.removeClass('show_qt');

        // Function to check and update button visibility
        function updateButtons() {
            var enteredQty = parseInt(qtyInput.val());

            // Ensure the entered quantity is a valid number
            // if (isNaN(enteredQty)) {
            //     return;
            // }

            if (enteredQty === "" || isNaN(enteredQty)) {
                enteredQty = 0; // Set default to 0 if invalid input
            }


            // Check if quantity is greater than the max limit
            if (enteredQty > maxQty ||  (maxQty  == 0  &&  enteredQty == 0 )) {
                addToCartBtn.hide(); // Hide Add to Cart button
               

                quoteBtn.addClass('show_qt');
               quoteBtn.removeClass('hide_qt');
            } else {
                addToCartBtn.show(); // Show Add to Cart button
                quoteBtn.addClass('hide_qt');
                quoteBtn.removeClass('show_qt');
            }
        }

        // Monitor for changes in quantity field
        qtyInput.on("input", updateButtons); // For manual typing
        qtyInput.on("change", updateButtons); // For blur event (when typing stops)

        // Monitor button clicks (+/-) for quantity adjustment
        jQuery(".quantity .plus, .quantity .minus").on("click", function() {
            setTimeout(updateButtons, 200); // Delay to ensure the value is updated before checking
        });

        // Initialize the check on page load
        updateButtons();
    }

    // Run the function after page load
    checkQuantity();
});

        </script>
        <?php
    // }
}
add_action('wp_footer', 'enqueue_custom_popup_script');





function replace_shop_loop_add_to_cart_button() {
    global $product;

    if (is_product_requires_quote($product->get_id())) {
        // Remove the "Add to Cart" button only for this product
        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9999);

    //     // Show "Request a Quote" button
    //     echo '<div class="custom-quote-button">
    //     <a href="javascript:void(0);" class="custom-button open-quote-popup" 
    //     data-product-id="'.$product->get_id().'" 
    //     data-product-name="'.get_the_title($product->get_id()).'"
    //     data-product-link="'.get_permalink($product->get_id()).'"
    //     data-product-qty="1" >
    //     Request a Quote
    //  </a>
    //     </div>';
        if ($product && $product->get_stock_status() !== 'outofstock') {
        echo '<a href="'.get_permalink($product->get_id()).'" 
        aria-describedby="woocommerce_loop_add_to_cart_link_describedby_'.$product->get_id().'" 
        class="button product_type_simple" data-product_id="'.$product->get_id().'"   data-product-sku="'.$product->get_sku().'" 
        aria-label="'.get_the_title($product->get_id()).'" 
        rel="nofollow" data-success_message="">Read more</a>';
        }
    }
}

// Hook it into WooCommerce shop loop
// add_action('woocommerce_after_shop_loop_item', 'replace_shop_loop_add_to_cart_button', 10);




function is_product_requires_quote($product_id) {
    $product = wc_get_product($product_id);
    if (!$product->is_type('simple')) {
        return false; 
    }
    $existing_components = get_post_meta($product_id, '_components_data', true);

    if (!$existing_components) {
        return false; 
    }
    $components = array_column($existing_components, 'component');
    $dataArray = get_latest_csv_data();
    $filteredData = array_filter($dataArray, fn($item) => in_array($item['Components'], $components));

    $result = array_combine(
        array_column($filteredData, 'Components'),
        array_map(fn($item) => [
            'Available Now' => get_qty_by_component_forcsv($item['Components']),
            'On Water (less than 6 weeks)' => get_qty_by_component_forcsv_2($item['Components']),
            'In Production (6-14 weeks)' => $item['In Production (6-14 weeks)']
        ], $filteredData)
    );

    $availableNowValues = array_column($result, 'Available Now');

    if (in_array(0, $availableNowValues)) {
        return true; 
    }
    return false;
}


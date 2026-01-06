<?php 

// Create a 'business' custom role if it doesn't exist -->

function create_business_role() {

    if ( !get_role( 'business' ) ) {

        add_role(

            'business', // role name

            'Business', // Display name

            array(

                'read' => true,  // Allows the user to read content

                'edit_posts' => false, // Disallow editing posts (adjust based on your needs)

                'edit_pages' => false, // Disallow editing pages

                'delete_posts' => false, // Disallow deleting posts

                'publish_posts' => false, // Disallow publishing posts

                'manage_woocommerce' => true, // Allow management of WooCommerce (optional)

                // Add any other capabilities as needed

            )

        );

    }

}

add_action( 'init', 'create_business_role' );

function custom_woocommerce_registration_fields() {

    ?>

    <p class="form-row form-row-first">

        <label for="first_name"><?php _e( 'First Name', 'woocommerce' ); ?> <span class="required">*</span></label>

        <input type="text" class="input-text" name="first_name" id="first_name" required />

    </p>



    <p class="form-row form-row-last">

        <label for="last_name"><?php _e( 'Last Name', 'woocommerce' ); ?> <span class="required">*</span></label>

        <input type="text" class="input-text" name="last_name" id="last_name" required />

    </p>
    
    <?php

}

add_action( 'woocommerce_register_form_start', 'custom_woocommerce_registration_fields' );


add_action( 'woocommerce_register_form', 'custom_woocommerce_registration_fields_m' );
function custom_woocommerce_registration_fields_m() {   
?>
<p class="form-row form-row-wide">
        <label for="company_name"><?php _e( 'Company Name', 'woocommerce' ); ?> <span class="required">*</span></label>
        <input type="text" class="input-text" name="company_name" id="company_name" required />
    </p>

    <p class="form-row form-row-wide">
        <label for="phone_number"><?php _e( 'Phone Number', 'woocommerce' ); ?></label>
        <input type="text" class="input-text" name="phone_number" id="phone_number"  />
    </p>
<?php 
    
}

function custom_woocommerce_save_registration_fields( $user_id ) {
    if ( isset( $_POST['first_name'] ) ) {
        update_user_meta( $user_id, 'first_name', sanitize_text_field( $_POST['first_name'] ) );
    }

    if ( isset( $_POST['last_name'] ) ) {
        update_user_meta( $user_id, 'last_name', sanitize_text_field( $_POST['last_name'] ) );
    }

    if ( isset( $_POST['company_name'] ) ) {
        update_user_meta( $user_id, 'billing_company', sanitize_text_field( $_POST['company_name'] ) );
    }

    if ( isset( $_POST['phone_number'] ) ) {
        update_user_meta( $user_id, 'billing_phone', sanitize_text_field( $_POST['phone_number'] ) );
    }
}

add_action( 'woocommerce_created_customer', 'custom_woocommerce_save_registration_fields' );




// 4. Display custom fields in the My Account page
function custom_display_account_fields() {
    $user_id = get_current_user_id();
    $company_name = get_user_meta( $user_id, 'company_name', true );
    $phone_number = get_user_meta( $user_id, 'phone_number', true );
    ?>

    <p><strong><?php _e( 'Company Name', 'woocommerce' ); ?>:</strong> <?php echo esc_html( $company_name ); ?></p>
    <p><strong><?php _e( 'Phone Number', 'woocommerce' ); ?>:</strong> <?php echo esc_html( $phone_number ); ?></p>

    <?php
}
// add_action( 'woocommerce_account_dashboard', 'custom_display_account_fields' );

// Remove Add to Cart button from the Shop/Archive pages for non-logged-in users
add_action('init', 'conditionally_remove_add_to_cart_from_shop');
function conditionally_remove_add_to_cart_from_shop() {
    if (!is_user_logged_in()) {
        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);
    }
}

// Remove Add to Cart button from the Single Product Page for non-logged-in users
add_action('woocommerce_single_product_summary', 'conditionally_remove_add_to_cart_from_single', 1);
function conditionally_remove_add_to_cart_from_single() {
    if (!is_user_logged_in()) {
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
    }
}

// Remove Add to Cart button from the Cart Page for non-logged-in users
add_action('woocommerce_cart_actions', 'conditionally_remove_add_to_cart_from_cart');
function conditionally_remove_add_to_cart_from_cart() {
    if (!is_user_logged_in()) {
        remove_action('woocommerce_cart_actions', 'woocommerce_update_cart_action', 10); // Remove Update Cart button
        remove_action('woocommerce_cart_actions', 'woocommerce_proceed_to_checkout', 20); // Remove Proceed to Checkout button
    }
}


add_shortcode('login_to_see_price', 'replace_add_to_cart_single_product', 30);

function replace_add_to_cart_single_product() {
    if (!is_user_logged_in()) {
        echo '<button class="toggle-login-btn">Login to See Price</button>';
        echo '<div id="login-form" style="display: none; margin-top: 10px;">
            <form method="post" action="' . esc_url(wp_login_url(get_permalink())) . '">
                <label for="username">Username</label>
                <input type="text" id="username" name="log" required>
                <label for="password">Password</label>
                <input type="password" id="password" name="pwd" required>
                <button type="submit">Login</button>
            </form>
        </div><style>#login-form {
            background: #f9f9f9;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-width: 300px;
        }
        
        #login-form label {
            display: block;
            margin-bottom: 5px;
        }
        
        #login-form input {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        
        #login-form button {
            background-color: #0071a1;
            color: #fff;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        #login-form button:hover {
            background-color: #005f8d;
        }
        </style><script>jQuery(document).ready(function($) {
            $(\'.toggle-login-btn\').on(\'click\', function(e) {
                e.preventDefault();
                $(\'#login-form\').slideToggle(); // Show or hide the login form
            });
        });
        </script>';
    }
    

}



function custom_move_product_meta_before_add_to_cart() {
    // Remove product meta from its default position
    remove_action( 'woocommerce_single_product_summary', 'woocommerce_product_meta', 40 );

    // Add product meta before the add to cart button
    add_action( 'woocommerce_single_product_summary', 'woocommerce_product_meta', 25 );
}
add_action( 'template_redirect', 'custom_move_product_meta_before_add_to_cart' );




function display_product_pdf() {
    global $post;

        $pdf_url = get_field( 'specification' ,$post->ID); // Replace 'product_pdf' with the actual ACF field name

        // Check if the PDF URL is set
        if ( ! empty( $pdf_url ) ) {
            return '<div class="specification_div"><img src="/wp-content/uploads/2024/12/pdf_svgrepo.com_.png"><a href="' . esc_url( $pdf_url) . '" target="_blank" class="product-pdf-link">Specification</a></div>';
        }
    

    return ''; // Return an empty string if no PDF is found
}
add_shortcode( 'product_pdf', 'display_product_pdf' );


// add_action( 'woocommerce_cart_item_name', 'add_wishlist_button_to_cart_item', 20, 2 );

function add_wishlist_button_to_cart_item( $product_name, $cart_item ) {
    // Get the product ID
    $product_id = $cart_item['product_id'];
    
    // Generate the wishlist button shortcode for the current product
    $wishlist_button = do_shortcode( '[yith_wcwl_add_to_wishlist product_id="' . $product_id . '"]' );
    
    // Return the product name with the wishlist button
    return $product_name . $wishlist_button;
}

// Add the "Add All to Wishlist" button below the cart items
add_action( 'woocommerce_cart_actions', 'add_all_to_wishlist_button' );

function add_all_to_wishlist_button() {
    echo '<button type="button" id="add-all-to-wishlist" class="button">Add All to Wishlist</button>';

}

function add_wishlist_ajax_script() {

   
    ?> <div id="wishlist-popup" class="popup-container">
    <div class="popup-content">
	<button id="close-popup" class="close-popup-btn"><i class="fa fa-times" aria-hidden="true"></i></button>
        <h3 class="popup-title">Enter Wishlist Group Name</h3>
        <input type="text" id="user-name" class="popup-input" placeholder="Enter your name" />
        <button id="submit-name" class="popup-button" disabled>Submit</button>
    </div>
</div>
    <script type="text/javascript">


document.getElementById("user-name").addEventListener("input", function() {
        var nameInput = document.getElementById("user-name").value;
        var submitButton = document.getElementById("submit-name");

        // Enable the button if the input is not empty
        if (nameInput.trim() !== "") {
            submitButton.disabled = false;
        } else {
            submitButton.disabled = true;
        }
    });
        jQuery(document).ready(function($){

            $('#add-all-to-wishlist').on('click', function(e) {
            e.preventDefault();

            // Show the popup to enter name
            $('#wishlist-popup').fadeIn();
        });


        $('#submit-name').prop('disabled', true); // Enable the button
        $('#user-name').on('input', function() {
        var userName = $(this).val().trim(); // Get the value and remove any leading/trailing whitespace

        // If the input is not empty, enable the button; otherwise, disable it
        if (userName.length > 0) {
            $('#submit-name').prop('disabled', false); // Enable the button
        } else {
            $('#submit-name').prop('disabled', true); // Disable the button
        }
    });
     // When the button is clicked
            $('#submit-name').on('click', function(e) {
                
                var userName = $('#user-name').val().trim(); 
                if (userName.length === 0) {
                    e.preventDefault(); 
                    alert('Please enter your name to proceed.');
                    $('#error-message').text('Name is required').show();                 } else { 
                var userName = $('#user-name').val(); 
                e.preventDefault();
                $.ajax({
                    url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', // WordPress AJAX URL
                    method: 'POST',
                    data: {
                        action: 'add_all_cart_items_to_wishlist', // The AJAX action hook
                        security: '<?php echo wp_create_nonce( 'wishlist_nonce' ); ?>', // Nonce for security
                        user_name: userName // Pass the entered name
                    },
                    success: function(response) {
                        if(response.success) {
                            alert('All items added to wishlist!');
                            window.location.href = '<?php echo site_url();?>/wishlist/'; 
                        } else {
                            alert('There was an error adding items to the wishlist.');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error: ' + error);
                    }
                }); } 
            });
       
        });
    </script>
    <?php
}
add_action( 'wp_footer', 'add_wishlist_ajax_script' ,999);





add_action( 'wp_ajax_add_all_cart_items_to_wishlist', 'add_all_cart_items_to_wishlist' );
add_action( 'wp_ajax_nopriv_add_all_cart_items_to_wishlist', 'add_all_cart_items_to_wishlist' );

function add_all_cart_items_to_wishlist() {
    // Verify nonce for security
    if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( $_POST['security'], 'wishlist_nonce' ) ) {
        wp_send_json_error( 'Security check failed' );
    }


    $user_name = isset($_POST['user_name']) ? sanitize_text_field($_POST['user_name']) : '';

    // Ensure the user is logged in
    $user_id = get_current_user_id();
    if ( $user_id == 0 ) {
        wp_send_json_error( 'User is not logged in' );
    }

    // Get cart items
    $cart_items = WC()->cart->get_cart();

    if ( empty( $cart_items ) ) {
        wp_send_json_error( 'Cart is empty' );
    }
    global $wpdb;
    $wishlist_table = $wpdb->prefix . 'yith_wcwl_lists';
    $cart_json_objects = [];
    foreach ( $cart_items as $cart_item ) {
        $product_id = $cart_item['product_id'];
        $product = wc_get_product($product_id);
        $quantity = $cart_item['quantity'];
        $name = $product->get_name();
        $price = $product->get_price();
        $url = get_permalink($product_id);

        // Create the JSON object for this cart item
        $cart_json_objects[] = [
            'product_id' => $product_id,
            'quantity' => $quantity,
         
        ];
    }
    $cart_json = json_encode($cart_json_objects);

    $custom_wishlist_table = $wpdb->prefix . 'yith_custom_table';
    $existing_group = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $custom_wishlist_table WHERE group_name = %s", 
        $user_name
    ));


    if ($existing_group > 0) {
        $suffix = 1;
        $new_group_name = $user_name . '-' . $suffix;
    
        // Loop to find an available name (e.g., "test-1", "test-2", etc.)
        while ($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $custom_wishlist_table WHERE group_name = %s", 
            $new_group_name
        )) > 0) {
            $suffix++;
            $new_group_name = $user_name . '-' . $suffix;
        }
    
        // Set the new unique group name
        $user_name = $new_group_name;
    }
    
    $wpdb->insert(
        $custom_wishlist_table,
        array(
            'user_id'         => $user_id,
            'group_name'      => $user_name,  // Use the entered name as the group name
            'product_id_json'  => $cart_json,  // Store the JSON data for cart items
           
        )
    );


    $wishlist_id = $wpdb->get_var( $wpdb->prepare(
        "SELECT ID FROM {$wishlist_table} WHERE user_id = %d AND is_default = 1",
        $user_id
    ));


    if ( !$wishlist_id ) {
        $wishlist_token = wp_generate_password( 32, false ); // Generate a token for the wishlist

        // Insert a new wishlist for the user
        $wpdb->insert(
            $wishlist_table,
            array(
                'user_id' => $user_id,
                'session_id ' => null,
                'wishlist_slug' => '', // Dynamic slug based on user ID
                'wishlist_name' => '', // Default wishlist name
                'wishlist_token' => $wishlist_token,
                'wishlist_privacy' =>0, // Set privacy to private by default
                'is_default' => 1,
                'dateadded' => current_time('mysql'),
                'expiration' => NULL, // Expiration if needed
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
        );

        // Get the new wishlist ID
        $wishlist_id = $wpdb->insert_id;
    }

    // Process each cart item and add it to the wishlist
    // $current_time = current_time( 'mysql' );

    foreach ( $cart_items as $cart_item ) {
        $prod_id = $cart_item['product_id'];
        $quantity = $cart_item['quantity'];

        // Check if the product is already in the wishlist for the user
        $existing_item = $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->prefix}yith_wcwl WHERE prod_id = %d AND user_id = %d AND wishlist_id = %d",
            $prod_id, $user_id, $wishlist_id
        ));
        $tb_name = $wpdb->prefix . 'yith_wcwl';

        if ($existing_item) {

            $wpdb->delete(
                $tb_name,
                [
                    'prod_id' => $product_id,
                    'user_id' => $user_id,
                ],
                [
                    '%d',
                    '%d',
                ]
            );
            // Add the product to the wishlist table
            // $wpdb->insert(
            //     "{$wpdb->prefix}yith_wcwl",
            //     array(
            //         'prod_id'         => $prod_id,
            //         'quantity'        => $quantity,
            //         'user_id'         => $user_id,
            //         'wishlist_id'     => $wishlist_id, // Use the correct wishlist ID
            //         'position'        => 0, // Default position, can be adjusted
            //         'original_price'  => get_post_meta($prod_id, '_regular_price', true),
            //         'original_currency' => get_woocommerce_currency(),
            //         'dateadded'       => $current_time,
            //         'on_sale'         => get_post_meta($prod_id, '_sale_price', true) ? 1 : 0,
            //     ),
            //     array( '%d', '%d', '%d', '%d', '%d', '%f', '%s', '%s', '%d' )
            // );
        }
    }
    WC()->cart->empty_cart();
    wp_send_json_success( 'All items added to wishlist' );
}





// Disable login using usernames and allow only email
function custom_wc_email_only_login( $user, $username, $password ) {
    // Check if the input is an email
    if ( !is_email( $username ) ) {
        return new WP_Error( 'invalid_username', __( '<strong>Error:</strong> You must use your email address to log in.', 'woocommerce' ) );
    }

    // Try to find the user by email
    $user = get_user_by( 'email', $username );
    if ( !$user ) {
        return new WP_Error( 'invalid_email', __( '<strong>Error:</strong> Invalid email address.', 'woocommerce' ) );
    }

    // Verify the password
    if ( !wp_check_password( $password, $user->user_pass, $user->ID ) ) {
        return new WP_Error( 'incorrect_password', __( '<strong>Error:</strong> Incorrect password.', 'woocommerce' ) );
    }

    return $user;
}
add_filter( 'authenticate', 'custom_wc_email_only_login', 20, 3 );

// Change the label for "Username or email" to "Email Address" on the login form
function custom_wc_login_email_label() {
    ?>
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            const usernameLabel = document.querySelector('label[for="username"]');
            const usernameInput = document.querySelector('#username');
            
            if (usernameLabel) {
                usernameLabel.textContent = 'Email Address';
            }
            if (usernameInput) {
                usernameInput.placeholder = 'Email Address';
            }
        });
    </script>
    <?php
}
add_action( 'wp_footer', 'custom_wc_login_email_label' );



add_action('wp_ajax_fetch_wishlist_items_by_group', 'fetch_wishlist_items_by_group');
add_action('wp_ajax_nopriv_fetch_wishlist_items_by_group', 'fetch_wishlist_items_by_group');

function fetch_wishlist_items_by_group() {
    // Verify nonce for security
    if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( $_POST['security'], 'wishlist_nonce' ) ) {
        wp_send_json_error( 'Security check failed' );
    }

    // Get the selected group name
    $group_name = isset($_POST['group_name']) ? sanitize_text_field($_POST['group_name']) : '';
if(empty($group_name))
{
    wp_send_json_success('all'); exit;
}
    // Get current user
    $user_id = get_current_user_id();
    if ($user_id == 0) {
        wp_send_json_error('You must be logged in to view your wishlist.');
    }

    global $wpdb;
    
    // Fetch items from the YITH wishlist
    $wishlist_table = $wpdb->prefix . 'yith_wcwl_lists';
    $wishlist_items = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$wishlist_table} WHERE user_id = %d", 
            $user_id
        )
    );

    // Fetch items from your custom table (grouped by group_name)
    $custom_table = $wpdb->prefix . 'yith_custom_table';
    $custom_items = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$custom_table} WHERE user_id = %d AND group_name = %s", 
            $user_id,
            $group_name
        )
    );

    // Combine the results from both tables
    $combined_items = array_merge($wishlist_items, $custom_items);

    // Filter by group if a group is selected
    if (!empty($group_name)) {
        $filtered_items = array_filter($combined_items, function($item) use ($group_name) {
            return $item->group_name === $group_name;
        });
    } else {
        $filtered_items = $combined_items;
    }

    // Prepare the output (display the product information)
    if (!empty($filtered_items)) {

        $output = '';
        foreach ($filtered_items as $item) {
            // Get product info using product ID stored in the table
            $product_json = json_decode($item->product_id_json,true);

            foreach ($product_json as $item_id) 
            {
     
            // $product = wc_get_product($item_id['product_id']);
     
            // if ($product) {
            //     $output .= '<div class="wishlist-item">';
            //     $output .= '<a href="' . get_permalink($product->get_id()) . '">';
            //     $output .= $product->get_image() . '<br>';
            //     $output .= $product->get_title() . '<br>';
            //     $output .= 'Price: ' . $product->get_price_html();
            //     $output .= '</a>';
            //     $output .= '</div>';
            // }

// Assuming $item_id is an array containing the product ID.
$product = wc_get_product($item_id['product_id']); // Get the product object

if ($product) {
    // Start the row for the wishlist item
    $output .= '<tr id="yith-wcwl-row-' . esc_attr($product->get_id()) . '" data-row-id="' . esc_attr($product->get_id()) . '">';

    // Product checkbox column (if you want to show it)
    $output .= '<td class="product-checkbox">
                    <input type="checkbox" value="yes" name="items[' . esc_attr($product->get_id()) . '][cb]"/>
                </td>';

    // Product remove column (if you want to show it)
    $output .= '<td class="product-remove">
                    <div>
                        <a href="" class="remove remove_from_wishlist" title="' . esc_html(__('Remove this product', 'yith-woocommerce-wishlist')) . '">&times;</a>
                    </div>
                </td>';

$output .= '<td class="product-thumbnail">
                <a href="' . esc_url(get_permalink($product->get_id())) . '">
                    ' . get_the_post_thumbnail($product->get_id(), 'thumbnail') . '
                </a>
            </td>';
    // Product name column
    $output .= '<td class="product-name">
                    <a href="' . esc_url(get_permalink($product->get_id())) . '">
                        ' . wp_kses_post($product->get_title()) . '
                    </a>
                </td>';

    // Product price column
    $output .= '<td class="product-price">
                 
                </td>';

    // Product stock status column
    $stock_status = $product->is_in_stock() ? 'In Stock' : 'Out of Stock';
    $output .= '<td class="product-stock-status">
                    <span>' . esc_html($stock_status) . '</span>
                </td>';

    // Product add to cart column (only if purchasable and in stock)
    $output .= '<td class="product-add-to-cart">';
    if ($product->is_purchasable() && $product->is_in_stock()) {
        $output .= woocommerce_template_loop_add_to_cart(array('quantity' => 1));
    }
    $output .= '</td>';

    // End the row
    $output .= '</tr>';
}

        }
        }

        wp_send_json_success($output); // Send the output of filtered items
    } else {
        wp_send_json_error('No items found for this group.');
    }
}



// Register the AJAX actions
add_action('wp_ajax_remove_from_wishlist2', 'remove_from_wishlist2');
add_action('wp_ajax_nopriv_remove_from_wishlist2', 'remove_from_wishlist2');

function remove_from_wishlist2() {
    global $wpdb;

    // Get row ID, product ID, and nonce from the AJAX request
    if (!isset($_POST['row_id']) || !isset($_POST['product_id']) ) {
        wp_send_json_error(array('message' => 'Invalid request.'));
    }

    $row_id = intval($_POST['row_id']);
    $product_id_to_remove = intval($_POST['product_id']);
    $user_id = get_current_user_id(); // Assuming user is logged in

    // Get the product ID JSON from the database using the row ID
    $table_name = $wpdb->prefix . 'yith_custom_table'; // Replace with your actual table name
    $wishlist = $wpdb->get_var($wpdb->prepare(
        "SELECT product_id_json FROM $table_name WHERE user_id = %d AND id = %d", // Assuming you have an ID column
        $user_id, $row_id
    ));

    if (!$wishlist) {
        wp_send_json_error(array('message' => 'Wishlist entry not found.'));
    }

    // Decode the JSON string to get the products
    $wishlist_data = json_decode($wishlist, true);

    // Find the product to remove
    $updated_wishlist = array_filter($wishlist_data, function ($item) use ($product_id_to_remove) {
        return $item['product_id'] != $product_id_to_remove;
    });

    // If the wishlist is empty, delete the row from the database
    if (empty($updated_wishlist)) {
        $wpdb->delete($table_name, ['id' => $row_id], ['%d']);
    } else {
        // Update the wishlist with the new list
        $updated_json = json_encode(array_values($updated_wishlist));
        $wpdb->update(
            $table_name,
            ['product_id_json' => $updated_json],
            ['id' => $row_id], // Update the row based on the row ID
            ['%s'],
            ['%d']
        );
    }

    wp_send_json_success(array('message' => 'Product removed from wishlist.'));
}





// 
function get_min_max_height() {
    global $wpdb;

    // Get the minimum and maximum height values from the product meta
    $min_height = $wpdb->get_var("
        SELECT MIN(meta_value)
        FROM {$wpdb->postmeta}
        WHERE meta_key = 'height' AND meta_value != '' AND meta_value != '0'
    ");

    $max_height = $wpdb->get_var("
        SELECT MAX(meta_value)
        FROM {$wpdb->postmeta}
        WHERE meta_key = 'height' AND meta_value != '' AND meta_value != '0'
    ");

    return array('min' => $min_height, 'max' => $max_height);
}


function height_slider_shortcode() {
    // Get min and max height values dynamically from the database
    $height_range = get_min_max_height();
    $min_height = $height_range['min'];
    $max_height = $height_range['max'];

    // Return the HTML for the Height slider
    ob_start();
    ?>

    <div class="height-slider-container">
        <label for="height-range">Height (cm): <span id="height-value"><?php echo $min_height; ?></span></label>
        <input type="range" id="height-range" min="<?php echo $min_height; ?>" max="<?php echo $max_height; ?>" step="1" value="<?php echo $min_height; ?>" />

        <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Update the height value text when the slider changes
                $('#height-range').on('input', function() {
                    var height = $(this).val();
                    $('#height-value').text(height + ' lbs');
                    
                    // Get current URL and update the query string with the new height slider value
                    var newUrl = new URL(window.location.href);
                    newUrl.searchParams.set('slider__height', height); // Pass slider height value
                    window.history.pushState({}, '', newUrl); // Update the URL without reloading

                    // Optional: Trigger AJAX to load filtered products based on slider value
                    filterProductsByHeight(height);
                });

                // Function to trigger AJAX request based on the height slider
                function filterProductsByHeight(height) {
                    $.ajax({
                        url: '<?php echo admin_url("admin-ajax.php"); ?>',
                        method: 'GET',
                        data: {
                            action: 'filter_products_by_height',
                            height: height
                        },
                        success: function(response) {
                            $('#filtered-products').html(response);
                        }
                    });
                }
            });
        </script>
    </div>

    <div id="filtered-products">
        <!-- Products will be dynamically loaded here based on height filter -->
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('height_slider', 'height_slider_shortcode');


function filter_products_by_height() {
    if (isset($_GET['height'])) {
        $height = sanitize_text_field($_GET['height']);

        // Query products based on the selected height
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_height', // Custom field for height
                    'value' => $height,
                    'compare' => '>=',
                    'type' => 'NUMERIC'
                )
            )
        );

        $query = new WP_Query($args);
        if ($query->have_posts()) :
            while ($query->have_posts()) : $query->the_post();
                // Display product title, image, etc.
                wc_get_template_part('content', 'product');
            endwhile;
        else :
            echo 'No products found for the selected height.';
        endif;

        die(); // End AJAX function
    }
}
add_action('wp_ajax_filter_products_by_height', 'filter_products_by_height');
add_action('wp_ajax_nopriv_filter_products_by_height', 'filter_products_by_height');



function add_all_to_cart() {
    // Ensure the user is logged in (optional)
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;
    if (!$group_id) {
        wp_send_json_error(array('message' => 'Invalid group ID.'));
        return;
    }

    // Query the database to fetch the product details for this group ID
    global $wpdb;
    $table_name = $wpdb->prefix . 'yith_custom_table'; // Replace with your table name
    $results = $wpdb->get_results(
        $wpdb->prepare("SELECT * FROM {$table_name} WHERE ID = %d", $group_id)
    );

    // Check if products are found
    if (empty($results)) {
        wp_send_json_error(array('message' => 'No products found for this group.'));
    } else {
        // Loop through the results and add each product to the cart
        foreach ($results as $row) {
            // Decode the JSON product data (assuming product_id_json contains the JSON array)
            $products = json_decode($row->product_id_json, true); // Decode JSON to array
            $table_namedd = $wpdb->prefix . 'yith_wcwl'; 
            // Check if the decoded JSON is an array
            if (is_array($products)) {
                foreach ($products as $product) {
                    $product_id = isset($product['product_id']) ? $product['product_id'] : 0;
                    $quantity = isset($product['quantity']) ? $product['quantity'] : 1;
    
                    // Ensure product ID is valid
                    if ($product_id > 0) {
                        // Add each product to the WooCommerce cart
                        WC()->cart->add_to_cart($product_id, $quantity);
                        $query2 = $wpdb->prepare(
                            "DELETE FROM $table_namedd WHERE prod_id = %d && user_id = %d", 
                            $product_id,$user_id
                        );
                        $wpdb->query($query2);

                    }
                }
            }
        }

        $table_name_dd = $wpdb->prefix . 'yith_custom_table'; // Replace with your actual table name if needed

        // Prepare the DELETE query
        $query = $wpdb->prepare(
            "DELETE FROM $table_name_dd WHERE id = %d", 
            $group_id
        );
    
        // Execute the query
        $wpdb->query($query);
    // Respond with success or error message
    wp_send_json_success(array('message' => 'All products added to the cart.'));
}
}
add_action('wp_ajax_add_all_to_cart', 'add_all_to_cart');
add_action('wp_ajax_nopriv_add_all_to_cart', 'add_all_to_cart');







// Remvoe all to cart 


function remove_all_to_cart() {
    // Ensure the user is logged in (optional)
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;
    if (!$group_id) {
        wp_send_json_error(array('message' => 'Invalid group ID.'));
        return;
    }
    global $wpdb;

    $table_name_dd = $wpdb->prefix . 'yith_custom_table'; // Replace with your actual table name if needed
     $query = $wpdb->prepare(
            "DELETE FROM $table_name_dd WHERE id = %d", 
            $group_id
        );
    $wpdb->query($query);
    wp_send_json_success(array('message' => 'All products removed to the wishlist.'));

}
add_action('wp_ajax_remove_all_to_cart', 'remove_all_to_cart');
add_action('wp_ajax_nopriv_remove_all_to_cart', 'remove_all_to_cart');


// new  Code 
// Function to Get Min and Max Meta Values
function get_min_max_product_meta($meta_key) {
    global $wpdb;

    $results = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT MIN(CAST(meta_value AS UNSIGNED)) AS min_value, 
                    MAX(CAST(meta_value AS UNSIGNED)) AS max_value
             FROM {$wpdb->postmeta} 
             WHERE meta_key = %s", 
            $meta_key
        )
    );

    return $results ? ['min' => $results->min_value, 'max' => $results->max_value] : ['min' => 0, 'max' => 100];
}

// Shortcode for Height and Width Filters
add_shortcode('dynamic_height_weight_filter', function () {
    $height_range = get_min_max_product_meta('_height');
    $weight_range = get_min_max_product_meta('_width');

    ob_start(); ?>
    <!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <div id="dynamic-sliders">
        <div class="range-slide">
            <label><h4 class="filter-title">Height</h4> <span id="dynamic-height-value"></span></label>

            <div id="dynamic-height-slider" 
                data-min="<?php echo esc_attr($height_range['min']); ?>" 
                data-max="<?php echo esc_attr($height_range['max']); ?>">
            </div>
        </div>
        <div class="range-slide">
            <label><h4 class="filter-title">Width</h4> <span id="dynamic-height-value"><span id="dynamic-width-value"></span></label>
            <div id="dynamic-width-slider" 
                data-min="<?php echo esc_attr($weight_range['min']); ?>" 
                data-max="<?php echo esc_attr($weight_range['max']); ?>">
            </div>
        </div>
    </div>

    <script>
        jQuery(function ($) {
            // Height Slider
            $("#dynamic-height-slider").slider({
                range: true,
                min: parseInt($("#dynamic-height-slider").data("min")),
                max: parseInt($("#dynamic-height-slider").data("max")),
                values: [$("#dynamic-height-slider").data("min"), $("#dynamic-height-slider").data("max")],
                slide: function (event, ui) {
                    $("#dynamic-height-value").text(ui.values[0] + " - " + ui.values[1] + " cm");
                },
                change: function () {
                    applyFilter();
                }
            });

            // Width Slider
            $("#dynamic-width-slider").slider({
                range: true,
                min: parseInt($("#dynamic-width-slider").data("min")),
                max: parseInt($("#dynamic-width-slider").data("max")),
                values: [$("#dynamic-width-slider").data("min"), $("#dynamic-width-slider").data("max")],
                slide: function (event, ui) {
                    $("#dynamic-width-value").text(ui.values[0] + " - " + ui.values[1] + "cm");
                },
                change: function () {
                    applyFilter();
                }
            });

            // Apply Filter Function
            function applyFilter() {
                let height = $("#dynamic-height-slider").slider("values");
                let width = $("#dynamic-width-slider").slider("values");

                $.ajax({
                    url: "<?php echo admin_url('admin-ajax.php'); ?>",
                    type: "POST",
                    data: {
                        action: "filter_products",
                        min_height: height[0],
                        max_height: height[1],
                        min_width: width[0],
                        max_width: width[1]
                    },
                    beforeSend: function () {
                        // Show loader or overlay here
                    },
                    success: function (response) {
                        if (response.success) {
                            $(".products").html(response.data.html);
                        } else {
                            $(".products").html('<p>No products found.</p>');
                        }
                    },
                    error: function () {
                        console.log("An error occurred.");
                    }
                });
            }
        });
    </script>
    <?php return ob_get_clean();
});

// AJAX Handler for Filtering Products
add_action('wp_ajax_filter_products', 'filter_products_ajax');
add_action('wp_ajax_nopriv_filter_products', 'filter_products_ajax');

function filter_products_ajax() {
    $meta_query = [];

    if (isset($_POST['min_height'], $_POST['max_height'])) {
        $meta_query[] = [
            'key' => '_height',
            'value' => [sanitize_text_field($_POST['min_height']), sanitize_text_field($_POST['max_height'])],
            'compare' => 'BETWEEN',
            'type' => 'NUMERIC',
        ];
    }

    if (isset($_POST['min_width'], $_POST['max_width'])) {
        $meta_query[] = [
            'key' => '_width',
            'value' => [sanitize_text_field($_POST['min_width']), sanitize_text_field($_POST['max_width'])],
            'compare' => 'BETWEEN',
            'type' => 'NUMERIC',
        ];
    }

    $args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'meta_query' => $meta_query,
    ];

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            wc_get_template_part('content', 'product');
        }
    } else {
        // echo '<p>No products found.</p>';
    }

    wp_reset_postdata();

    $output = ob_get_clean();

    wp_send_json_success(['html' => $output]);
}




// Hook to display custom actions for shipping quotes
function add_custom_action_column_to_shipping_quotes($columns) {
    // Add a custom column to the quotes table, after the quote name
    $columns['custom_action'] = 'Custom Action';
    return $columns;
}
add_filter('manage_woocommerce_shipping_quote_posts_columns', 'add_custom_action_column_to_shipping_quotes');

// Display custom action in the new column
function custom_action_column_content($column, $post_id) {
    if ($column == 'custom_action') {
        // Add your custom action or button (e.g., a link to perform an action)
        echo '<a href="' . esc_url(admin_url('admin.php?page=woocommerce-contact-for-shipping-quote&action=your_custom_action&id=' . $post_id)) . '" class="button">Custom Action</a>';
    }
}
add_action('manage_woocommerce_shipping_quote_posts_custom_column', 'custom_action_column_content', 10, 2);

// Handle the custom action
function handle_custom_action_for_shipping_quotes() {
    // Check for the custom action and handle accordingly
    if (isset($_GET['action']) && $_GET['action'] == 'your_custom_action' && isset($_GET['id'])) {
        $quote_id = $_GET['id'];
        
        // Do something with the quote ID (e.g., update, delete, etc.)
        // You can fetch the quote details using $quote_id and perform custom actions
        
        wp_redirect(admin_url('admin.php?page=woocommerce-contact-for-shipping-quote')); // Redirect after action
        exit;
    }
}
add_action('admin_init', 'handle_custom_action_for_shipping_quotes');



function add_inline_ajax_script() {
    // if (isset($_GET['page']) && $_GET['page'] === 'woocommerce-contact-for-shipping-quote') {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($){
                // Handle multiple forms using the class 'custom_shipping_form'
                $('.submit_shipping_form').click(function(e){
               
                    e.preventDefault();

                    // Get the closest form to the clicked button
                    var $form = $(this).closest('form');

                    // Get form values
                    var customer_id = $form.find('input[name="customer_id"]').val();
                    var shipping_name = $form.find('input[name="shipping_name"]').val();
                    var transit_time = $form.find('select[name="transit_time"]').val();
console.log(transit_time);
                    // Send AJAX request
                    $.ajax({
                        url: '<?php echo admin_url('admin-ajax.php'); ?>',
                        type: 'POST',
                        data: {
                            action: 'process_shipping_form', // The action hook
                            customer_id: customer_id,
                            shipping_name: shipping_name,
                            transit_time: transit_time
                        },
                        success: function(response) {
                            // Display response in the respective form's response div
                            $form.next('.ajax-response').html('<p>' + response + '</p>');

                            // Show a success message and reload the page after a short delay
                            setTimeout(function() {
                                alert(' saved successfully!');
                                window.location.reload();  // Reload the page after successful save
                            }, 1500);  // 1.5 seconds delay before reload
                        },
                        error: function() {
                            $form.next('.ajax-response').html('<p>An error occurred while processing the form.</p>');
                        }
                    });
                });
            });
        </script>
        <?php
    // }
}
add_action('admin_footer', 'add_inline_ajax_script');


// Handle the AJAX request for each form submission
function process_shipping_form_ajax() {
    // Check if the necessary parameters are set
    if (isset($_POST['customer_id']) && isset($_POST['shipping_name']) && isset($_POST['transit_time'])) {
        // Get the values
        $customer_id = sanitize_text_field($_POST['customer_id']);
        $shipping_name = sanitize_text_field($_POST['shipping_name']);
        $transit_time = sanitize_text_field($_POST['transit_time']);

      global $wpdb;
        $table_name = $wpdb->prefix . 'woocommerce_shipping_quotes'; // Assuming this is the correct table name

        $result = $wpdb->update(
            $table_name,
            array(
                'shipping_name' => $shipping_name,  // New shipping_name value
                'transit_time' => $transit_time,    // New transit_time value
            ),
            array('id' => $customer_id),  // Where condition (update record with matching id)
            array(
                '%s',  // shipping_name is a string
                '%s',  // transit_time is a string
            ),
            array('%d')  // id is an integer
        );
    
        // Check for errors or success
        if ($result !== false) {
            echo 'Record updated successfully!'; die();
        } else {
            echo 'There was an error updating the record: ' . $wpdb->last_error;die();
        }
    } else {
        echo 'Error: Missing required fields.';die();
    }

    wp_die(); // Always call wp_die() in AJAX callback
}
// add_action('wp_ajax_process_shipping_form', 'process_shipping_form_ajax'); // For logged-in users
// add_action('wp_ajax_nopriv_process_shipping_form', 'process_shipping_form_ajax'); // For non-logged-in users (if needed)

function get_shipping_name_by_customer_id($customer_id) {
    global $wpdb;
    $customer_id = intval($customer_id);
    $table_name = $wpdb->prefix . 'woocommerce_shipping_quotes';
    $query = $wpdb->prepare(
        "SELECT shipping_name FROM $table_name WHERE id = %d",
        $customer_id
    );
    $result = $wpdb->get_var($query);
    return $result ? $result : null;
}



function get_transit_time_by_customer_id($customer_id) {
    global $wpdb;

    // Sanitize the customer_id input to ensure it's an integer
    $customer_id = intval($customer_id);

    // Define your custom table name here
    $table_name = $wpdb->prefix . 'woocommerce_shipping_quotes'; // Replace with your actual table name

    // Prepare the query to search for the transit time based on customer ID
    $query = $wpdb->prepare(
        "SELECT transit_time FROM $table_name WHERE id = %d",
        $customer_id
    );

    // Execute the query and get the result
    $result = $wpdb->get_var($query);

    // Return the transit time or null if no data is found
    return $result ? $result : null;
}



function display_oversize_label() {
    // Ensure we're on a single product page
    if ( ! is_product() ) {
        return '';
    }

    $shipping_class = get_the_terms( get_the_ID(), 'product_shipping_class' );

    // Check if the product has the "Oversize" shipping class
    if ( $shipping_class ) {
        foreach ( $shipping_class as $class ) {
            if ( strtolower( $class->name ) === 'oversize' ) { // Match the "Oversize" shipping class
                return '<span class="product-label oversized">Oversized</span>';
            }
        }
    }

    return ''; // Return nothing if no "Oversize" shipping class found
}
add_shortcode( 'oversize_label', 'display_oversize_label' );




add_action('wp_head', function () {
?>
 

<!-- CSS for Styling -->


<!-- JavaScript to Enable/Disable the Button -->
<script>

    
</script>
 <?php
} ,999);


// Register the AJAX action for logged-in users
add_action('wp_ajax_yith_wcwl_load_mobile', 'custom_yith_wcwl_load_mobile');

// Register the AJAX action for non-logged-in users
add_action('wp_ajax_nopriv_yith_wcwl_load_mobile', 'custom_yith_wcwl_load_mobile');

function custom_yith_wcwl_load_mobile() {
    // Ensure this functionality is always enabled
    $response = [
        'status' => 'success',
        'load_mobile' => true,
        'message' => 'Mobile functionality is enabled.',
    ];

    // Send the JSON response
    wp_send_json($response);
}



add_action('woocommerce_process_product_meta', function ($post_id) {
    // Get the product object
    $product = wc_get_product($post_id);

    if (!$product) {
        return;
    }

    // Define the attribute slug and value to check
    $attribute_slug = 'can-ship-fedex'; // Attribute slug
    $attribute_value_to_check = 'no'; // Value to check

    // Get the product's attributes
    $attributes = $product->get_attributes();

    // Check if the specific attribute exists
    if (isset($attributes['pa_' . $attribute_slug])) {
        $attribute = $attributes['pa_' . $attribute_slug];

        // Check if the attribute value matches the required value
        if (in_array($attribute_value_to_check, $attribute->get_options(), true)) {
            // Get the 'oversizes' shipping class by slug
            $shipping_class = get_term_by('slug', 'oversizes', 'product_shipping_class');
            if ($shipping_class) {
                // Assign the shipping class to the product
                $product->set_shipping_class_id($shipping_class->term_id);
                $product->save();

                // Log success
                error_log("Shipping class 'oversizes' assigned to product ID {$post_id}");
            } else {
                // Log error if the shipping class is not found
                error_log("Error: Shipping class 'oversizes' not found.");
            }
        } else {
            // Log if the attribute value does not match
            error_log("Attribute value does not match. Product ID: {$post_id}");
        }
    } else {
        // Log if the attribute does not exist
        error_log("Attribute 'pa_{$attribute_slug}' not found. Product ID: {$post_id}");
    }
});


function get_shipping_class_id_by_slug( $slug ) {
    // Get all shipping classes
    $shipping_classes = WC()->shipping->get_shipping_classes();

    // Find the matching shipping class ID by slug
    foreach ( $shipping_classes as $shipping_class ) {
        if ( $shipping_class->slug === $slug ) {
            return $shipping_class->term_id;
        }
    }

    return false; // Return false if no matching class is found
}

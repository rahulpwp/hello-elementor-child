<?php
/*
 * This is the child theme for Hello Elementor theme, generated with Generate Child Theme plugin by catchthemes.
 *
 * (Please see https://developer.wordpress.org/themes/advanced-topics/child-themes/#how-to-create-a-child-theme)
 */
add_action( 'wp_enqueue_scripts', 'hello_elementor_child_enqueue_styles' );
function hello_elementor_child_enqueue_styles() {
    wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );
    wp_enqueue_style( 'child-style',
        get_stylesheet_directory_uri() . '/style.css',
        array('parent-style')
    );
    wp_enqueue_style('font-awesome-css', '//cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css', array(), '1.0.0', 'all');
    wp_enqueue_style('slick-css', '//cdn.jsdelivr.net/npm/slick-carousel/slick/slick.css', array(), '1.0.0', 'all');
    wp_enqueue_style('slick-theme-css', '//cdn.jsdelivr.net/npm/slick-carousel/slick/slick-theme.css', array(), '1.0.0', 'all');
    wp_enqueue_script('slick-js', '//cdn.jsdelivr.net/npm/slick-carousel/slick/slick.min.js', array('jquery'), '1.0.0', true);
    wp_enqueue_style( 'custom-css', get_stylesheet_directory_uri() . '/assets/css/custom.css', array(), rand(), 'all' );
    wp_enqueue_script(
        'custom-js', // Handle for the script
        get_stylesheet_directory_uri() . '/assets/js/custom.js', // Path to the custom.js file in the child theme
        array(), // Dependencies (empty array if no dependencies)
        rand(), // Version (null will avoid versioning)
        true // Load in footer (true for better performance)
    );
    
}
// Register Custom Post Type: Projects
function register_our_projects_post_type() {
    $labels = array(
        'name'                  => _x('Projects', 'Post Type General Name', 'textdomain'),
        'singular_name'         => _x('Our Project', 'Post Type Singular Name', 'textdomain'),
        'menu_name'             => __('Projects', 'textdomain'),
        'name_admin_bar'        => __('Our Project', 'textdomain'),
        'archives'              => __('Project Archives', 'textdomain'),
        'attributes'            => __('Project Attributes', 'textdomain'),
        'parent_item_colon'     => __('Parent Project:', 'textdomain'),
        'all_items'             => __('All Projects', 'textdomain'),
        'add_new_item'          => __('Add New Project', 'textdomain'),
        'add_new'               => __('Add New', 'textdomain'),
        'new_item'              => __('New Project', 'textdomain'),
        'edit_item'             => __('Edit Project', 'textdomain'),
        'update_item'           => __('Update Project', 'textdomain'),
        'view_item'             => __('View Project', 'textdomain'),
        'view_items'            => __('View Projects', 'textdomain'),
        'search_items'          => __('Search Projects', 'textdomain'),
        'not_found'             => __('Not Found', 'textdomain'),
        'not_found_in_trash'    => __('Not Found in Trash', 'textdomain'),
        'featured_image'        => __('Featured Image', 'textdomain'),
        'set_featured_image'    => __('Set featured image', 'textdomain'),
        'remove_featured_image' => __('Remove featured image', 'textdomain'),
        'use_featured_image'    => __('Use as featured image', 'textdomain'),
        'insert_into_item'      => __('Insert into project', 'textdomain'),
        'uploaded_to_this_item' => __('Uploaded to this project', 'textdomain'),
        'items_list'            => __('Projects list', 'textdomain'),
        'items_list_navigation' => __('Projects list navigation', 'textdomain'),
        'filter_items_list'     => __('Filter projects list', 'textdomain'),
    );
    $args = array(
        'label'                 => __('Our Project', 'textdomain'),
        'description'           => __('Custom post type for projects', 'textdomain'),
        'labels'                => $labels,
        'supports'              => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'),
        'taxonomies'            => array('category', 'post_tag'),
        'hierarchical'          => false,
        'public'                => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'menu_position'         => 5,
        'menu_icon'             => 'dashicons-portfolio', // Icon for the menu
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => true,
        'can_export'            => true,
        'has_archive'           => true, // Enables archive pages
        'exclude_from_search'   => false,
        'publicly_queryable'    => true,
        'capability_type'       => 'post',
        'show_in_rest'          => true, // For Gutenberg support
    );
    register_post_type('our_projects', $args);
}
add_action('init', 'register_our_projects_post_type');

include 'inc/inc.php';
include 'inc/b2b_registration.php';
include 'inc/tier_pricing.php';
include 'inc/shipping-components.php';
include 'inc/price_html_hook.php';
include 'inc/seller_cloude.php';
include 'inc/seller_cloude_option.php';
include 'inc/sellercloude_product_integration.php';
add_filter('wpcf7_autop_or_not', '__return_false');
add_action('wp_footer', 'add_plus_minus_buttons_sitewide');
function add_plus_minus_buttons_sitewide() {
    ?>
    <script>
        jQuery(function($) {
            $('div.quantity').each(function() {
                if (!$(this).find('.minus, .plus').length) {
                    $(this).prepend('<button type="button" class="minus">-</button>');
                    $(this).append('<button type="button" class="plus">+</button>');
                }
            });

            // Handle minus button
            $(document).on('click', '.minus', function() {
                var $qty = $(this).siblings('input.qty');
                var currentValue = parseFloat($qty.val());
                if (!isNaN(currentValue) && currentValue > 1) {
                    $qty.val(currentValue - 1).change();
                }
            });

            // Handle plus button
            $(document).on('click', '.plus', function() {
                var $qty = $(this).siblings('input.qty');
                var currentValue = parseFloat($qty.val());
                if (!isNaN(currentValue)) {
                    $qty.val(currentValue + 1).change();
                }
            });
        });
    </script>
    <style>
        .quantity {
            display: flex;
            align-items: center;
        }
        .quantity .minus,
        .quantity .plus {
            background-color: #f7f7f7;
            border: 1px solid #ddd;
            padding: 5px 10px;
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
        }
        .quantity input.qty {
            text-align: center;
            margin: 0 5px;
            width: 50px;
        }
    </style>
    <?php
}
// Register AJAX handlers
add_action('wp_ajax_process_shipping_form', 'process_shipping_form_ajax');
add_action('wp_ajax_nopriv_process_shipping_form', 'process_shipping_form_ajax');

function add_shipping_form_scripts() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        const originalValues = new Map();
        const savedForms = new Set();
        $('.custom_info').each(function() {
            const $form = $(this);
            const formId = $form.attr('id');
            
            if (!savedForms.has(formId)) {
                // For unsaved forms, enable fields and show Save button
                $form.find('input[name="shipping_name"]').prop('readonly', false);
                $form.find('select[name="transit_time"]').prop('disabled', false);
                $form.find('.submit-shipping-form').show();
                $form.find('.edit-shipping-form').hide();
                $form.find('.cancel-edit').hide();
            } else {
                // For saved forms, disable fields and show Edit button
                $form.find('input[name="shipping_name"]').prop('readonly', true);
                $form.find('select[name="transit_time"]').prop('disabled', true);
                $form.find('.submit-shipping-form').hide();
                $form.find('.edit-shipping-form').show();
                $form.find('.cancel-edit').hide();
            }
        });
        
        // Edit button handler
        $('.edit-shipping-form').on('click', function() {
            const $form = $(this).closest('form');
            const formId = $form.attr('id');
           
            originalValues.set(formId, {
                shipping_name: $form.find('input[name="shipping_name"]').val(),
                transit_time: $form.find('select[name="transit_time"]').val()
            });
            
            $form.find('input[name="shipping_name"]').prop('readonly', false);
            $form.find('select[name="transit_time"]').prop('disabled', false);
           
            $(this).hide();
            $form.find('.submit-shipping-form, .cancel-edit').show();
        });
        
        // Cancel button handler
        $('.cancel-edit').on('click', function() {
            const $form = $(this).closest('form');
            const formId = $form.attr('id');
            const originalData = originalValues.get(formId);
            
            if (originalData) {
                // Restore original values
                $form.find('input[name="shipping_name"]').val(originalData.shipping_name);
                $form.find('select[name="transit_time"]').val(originalData.transit_time);
            }
            $form.find('input[name="shipping_name"]').prop('readonly', true);
            $form.find('select[name="transit_time"]').prop('disabled', true);
            $form.find('.edit-shipping-form').show();
            $form.find('.submit-shipping-form, .cancel-edit').hide();
            $form.find('.ajax-response').empty();
        });
        
        // Submit button handler
        $('.submit-shipping-form').on('click', function(e) {
            e.preventDefault();
            const $form = $(this).closest('form');
            const $response = $form.find('.ajax-response');
            const $submitButton = $(this);
            const formId = $form.attr('id');
            
            // Show loading state
            $submitButton.prop('disabled', true).text('Saving...');
            
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'process_shipping_form',
                    customer_id: $form.find('input[name="customer_id"]').val(),
                    shipping_name: $form.find('input[name="shipping_name"]').val(),
                    transit_time: $form.find('select[name="transit_time"]').val()
                },
                success: function(response) {
                    if (response.success) {
                        $response
                            .removeClass('error')
                            .addClass('success')
                            .html(`<p>${response.message}</p>`);
                            
                        // Disable form fields
                        $form.find('input[name="shipping_name"]').prop('readonly', true);
                        $form.find('select[name="transit_time"]').prop('disabled', true);
                        
                        // Toggle buttons
                        $form.find('.edit-shipping-form').show();
                        $form.find('.submit-shipping-form, .cancel-edit').hide();
                        
                        // Mark form as saved
                        savedForms.add(formId);
                        
                        // Clear stored values
                        originalValues.delete(formId);
                        
                    } else {
                        $response
                            .removeClass('success')
                            .addClass('error')
                            .html(`<p>Error: ${response.message}</p>`);
                    }
                },
                error: function() {
                    $response
                        .removeClass('success')
                        .addClass('error')
                        .html('<p>An error occurred while processing the request.</p>');
                },
                complete: function() {
                    $submitButton.prop('disabled', false).text('Save');
                }
            });
        });
    });
    </script>
    <?php
}
add_action('admin_footer', 'add_shipping_form_scripts');
function add_custom_admin_styles()
{
    echo '<style>
        /* Container for the form */
    

        /* Styling for the labels */
        .custom_info label {
            font-size: 13px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
            display: block;
        }

        /* Styling for the input fields */
        .custom_info input[type="text"], 
        .custom_info select {
            width: 60%;
            padding: 8px 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 13px;
            color: #333;
            background-color: #fff;
        }

        /* Disabled state styling */
.custom_info input[type="text"][readonly],
.custom_info select[disabled] {
    background-color: #f5f5f5;
    border-color: #ddd;
    cursor: not-allowed;
    opacity: 0.7;
}

        /* Focus state for input fields */
        .custom_info input[type="text"]:focus, 
        .custom_info select:focus {
            border-color: #5b9bd5;
            outline: none;
            background-color: #fff;
        }

        /* Styling for the button */
        .custom_info .submit_shipping_form {
         
            border: none;
            text-decoration: none;
           
        }

        /* Styling for  option */
        .custom_info select option:first-child {
            color: #999;
        }

        /* Adjustments for line breaks */
        .custom_info br {
            margin-bottom: 10px;
        }

       .wccsq-quotes .cart {
    vertical-align: middle !important;
    text-align: center !important;
}
}
    </style>';
}
add_action('admin_head', 'add_custom_admin_styles');




function sync_sellercloud_orders() {
    $api_url = get_option('seller_cloud_api_url');
    $username = get_option('seller_cloud_username');
    $password = get_option('seller_cloud_password');
    $company_id = get_option('seller_cloud_company_id');

    if (!$api_url || !$username || !$password || !$company_id) {
        wp_send_json('Error: Missing API credentials.');
    }

    $response = wp_remote_post("$api_url/token", [
        'body' => json_encode(['username' => $username, 'password' => $password]),
        'headers' => ['Content-Type' => 'application/json'],
    ]);

    if (is_wp_error($response)) {
        wp_send_json('Error connecting to API.');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (!isset($body['access_token'])) {
        wp_send_json('Invalid API response.');
    }

    $token = $body['access_token'];

    // Fetch orders from WooCommerce and sync
    $orders = wc_get_orders(['limit' => 5]); // Get last 5 orders for testing

    foreach ($orders as $order) {
        $order_data = [
            'order_id' => $order->get_id(),
            'billing' => $order->get_billing(),
            'shipping' => $order->get_shipping(),
            'total' => $order->get_total(),
        ];

        $sync_response = wp_remote_post("$api_url/orders?companyId=$company_id", [
            'body' => json_encode($order_data),
            'headers' => [
                'Authorization' => "Bearer $token",
                'Content-Type' => 'application/json',
            ],
        ]);

        if (is_wp_error($sync_response)) {
            wp_send_json('Error syncing orders.');
        }
    }

    wp_send_json('Orders synced successfully!');
}
add_action('wp_ajax_sync_sellercloud_orders', 'sync_sellercloud_orders');

add_action( 'woocommerce_before_shop_loop', function() {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'table-lamps',
            ),
            array(
                'taxonomy' => 'pa_availability',
                'field'    => 'slug',
                'terms'    => 'quick-ship',
            ),
        ),
        'meta_query'     => array(), // ignore product_visibility
    );
    
    $products = get_posts($args);
        // echo '<pre>';
        // print_r($products);
        //     echo '</pre>';
    // echo '<pre>';
    // foreach($products as $product){
    //     echo 'ID: ' . $product->ID . ' - Title: ' . $product->post_title . "\n";
    // }
    // echo '</pre>';
});



update_post_meta(3302, '_product_attributes', array(
    'pa_availability' => array(
       'name' => 'pa_availability',
       'value' => '',
       'position' => 0,
       'is_visible' => 1,
       'is_variation' => 0,
       'is_taxonomy' => 1,
    ),
    'pa_collection' => array(
       'name' => 'pa_collection',
       'value' => '',
       'position' => 1,
       'is_visible' => 1,
       'is_variation' => 0,
       'is_taxonomy' => 1,
    ),
 ));



 add_action( 'init', 'unregister_product_brand_taxonomy', 20 );
function unregister_product_brand_taxonomy() {
    unregister_taxonomy( 'product_brand' );
}
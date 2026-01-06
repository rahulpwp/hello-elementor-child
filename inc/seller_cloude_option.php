<?php 
function sellercloud_settings_menu() {
    add_menu_page(
        'SellerCloud Settings', // Page Title
        'SellerCloud',          // Menu Title
        'manage_options',       // Capability
        'sellercloud-settings', // Menu Slug
        'sellercloud_settings_page', // Callback Function
        'dashicons-admin-generic' // Icon
    );
}
add_action('admin_menu', 'sellercloud_settings_menu');

function sellercloud_settings_page() {
    ?>
    <div class="wrap">
        <h2>SellerCloud API Settings</h2>
        <form method="post" action="">
            <?php settings_fields('sellercloud_settings_group'); ?>
            <?php do_settings_sections('sellercloud-settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th>API URL:</th>
                    <td><input type="text" name="sellercloud_api_url" value="<?php echo esc_attr(get_option('sellercloud_api_url')); ?>" required /></td>
                </tr>
                <tr>
                    <th>Username:</th>
                    <td><input type="text" name="sellercloud_username" value="<?php echo esc_attr(get_option('sellercloud_username')); ?>" required /></td>
                </tr>
                <tr>
                    <th>Password:</th>
                    <td><input type="password" name="sellercloud_password" value="<?php echo esc_attr(get_option('sellercloud_password')); ?>" required /></td>
                </tr>
                <tr>
                    <th>Company ID:</th>
                    <td><input type="text" name="sellercloud_company_id" value="<?php echo esc_attr(get_option('sellercloud_company_id')); ?>" required /></td>
                </tr>
            </table>

            <?php submit_button('Save'); ?>
        </form>
        <!-- <button type="button" id="sellercloud-sync" class="button button-secondary">Sync SellerCloude</button> -->
        <div class="sync-response" id="sync-response"></div>
        <div class="loader" style="display:none; margin-top: 10px; font-weight: bold;">Processing...</div>
        <?php
        // Show success/error messages after submission
        if (isset($_POST['sellercloud_api_url'])) {
            sellercloud_save_settings();
        }
        ?>
    </div>
    <?php
}

function sellercloud_save_settings() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Sanitize & Save API Credentials
    update_option('sellercloud_api_url', sanitize_text_field($_POST['sellercloud_api_url']));
    update_option('sellercloud_username', sanitize_text_field($_POST['sellercloud_username']));
    update_option('sellercloud_password', sanitize_text_field($_POST['sellercloud_password']));
    update_option('sellercloud_company_id', sanitize_text_field($_POST['sellercloud_company_id']));
     // Validate API Token
    $api_url  = get_option('sellercloud_api_url');
    $username = get_option('sellercloud_username');
    $password = get_option('sellercloud_password');
    $token_response = sellercloud_get_token($api_url, $username, $password);
    if ($token_response['status'] === 'success') {
        echo '<div class="updated"><p>✅ API Connected Successfully! Token: ' . esc_html($token_response['token']) . '</p></div>';
    } else {
        echo '<div class="error"><p>❌ API Connection Failed! ' . esc_html($token_response['message']) . '</p></div>';
    }
}

function sellercloud_get_token($api_url, $username, $password) {
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
    CURLOPT_URL => $api_url.'/rest/api/token',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 0,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode([
                "Username" => $username,
                "Password" => $password
            ]),
    CURLOPT_HTTPHEADER => array(
        'Content-Type: application/json'
    ),
    ));
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($http_code == 200) {
            $data = json_decode($response, true);
            if (isset($data['access_token'])) {
                return ['status' => 'success', 'token' => $data['access_token']];
            }
        }

}
add_action('admin_footer', 'sellercloud_ajax_script');
function sellercloud_ajax_script() {
    ?>
    <script type="text/javascript">
          var aj = '<?php echo admin_url('admin-ajax.php');?>';
          jQuery(document).ready(function ($) {
    let offset = 0;
    let totalOrders = 0;

    function processOrders() {
        jQuery(".loader").show();

        jQuery.post(aj, { 
            action: "sync_orders_to_sellercloud",
            offset: offset 
        }, function (response) {
            if (response.success) {
                totalOrders = response.data.total;
                offset = response.data.processed;

                let remaining = totalOrders - offset;
                jQuery(".loader").html(`Processing: ${offset} / ${totalOrders} orders. Remaining: ${remaining}`);

                if (!response.data.done) {
                    setTimeout(processOrders, 2000); // Wait 2 sec before next batch
                } else {
                    jQuery(".loader").html("✅ All orders synced!").fadeOut(2000);
                }
            }
        });
    }
    $("#sellercloud-sync").click(function () {
            offset = 0;
            processOrders();
        });
    });
 jQuery(document).ready(function($) {
    $(".sync_order_status").on("click", function() {
        var orderId = $(this).data("id"); // Get order ID from span
        var wooorderId = $(this).data("orderid"); // Get order ID from span
        $.ajax({
            url: aj, // WordPress AJAX URL
            type: "POST",
            data: {
                action: "sync_sellercloud_order",
                order_id: orderId,
                wooorder_id: wooorderId
            },
            beforeSend: function() {
                // alert("Syncing Order ID: " + orderId);
            },
            success: function(response) {
                // alert("Response: " + response);
                location.reload();

            },
            error: function(xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    });
});

jQuery(document).ready(function(jQuery) {
    jQuery(".wp-list-table tr").on("click", function(e) {
        e.stopPropagation(); // Prevent WooCommerce row click behavior
    });
    jQuery(".wp-list-table tr .wc-action-button, .wp-list-table tr .sync_order_status").on("click", function(e) {
        e.stopPropagation(); // Stop row click but allow button click
    });
});
</script>
    <?php
}

// Register AJAX action for logged-in and guest users
add_action('wp_ajax_sync_orders_to_sellercloud', 'sync_orders_to_sellercloud');
add_action('wp_ajax_nopriv_sync_orders_to_sellercloud', 'sync_orders_to_sellercloud');
function sync_orders_to_sellercloud() {
    global $wpdb;
    $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
    $limit = 4; 
    $total_orders = $wpdb->get_var("
        SELECT COUNT(*) FROM $wpdb->postmeta 
        WHERE meta_key = '_sellercloud_order_id' 
        AND meta_value != ''
    ");
    $orders_query = $wpdb->get_results("
        SELECT post_id FROM $wpdb->postmeta 
        WHERE meta_key = '_sellercloud_order_id' 
        AND meta_value != ''
        LIMIT $limit OFFSET $offset
    ");

    if (empty($orders_query)) {
        wp_send_json_success([
            'done' => true, 
            'total' => $total_orders, 
            'processed' => $offset
        ]);
    }

    $bearer_token = generate_sellercloud_token(); 
    $responses = [];
    foreach ($orders_query as $order_meta) {
        $order_id = $order_meta->post_id;
        $order = wc_get_order($order_id);
        if (!$order) continue; 

        $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
        $customer = [
            "FirstName"   => $order->get_billing_first_name(),
            "LastName"    => $order->get_billing_last_name(),
            "MiddleName"  => "",
            "ZipCode"     => $order->get_billing_postcode(),
            "City"        => $order->get_billing_city(),
            "Country"     => "US",
            "Business"    => "",
            "AddressLine1"=> $order->get_billing_address_1(),
            "AddressLine2"=> $order->get_billing_address_2(),
            "Fax"         => "",
            "State"       => $order->get_billing_state(),
            "Phone"       => $order->get_billing_phone()
        ];
        
        $api_url_  = get_option('sellercloud_api_url');
        $api_url = $api_url_."/rest/api/Orders/{$sellercloud_order_id}";
        $data = json_encode([
            "CompanyId"       => 287,
            "CustomerId"      => 2915169,
            "OrderSource"     => 0,
            "OrderSubType"    => 0,
            "SalesRep1"       => 0,
            "CurrencyCode"    => $order->get_currency(),
            "BillingAddress"  => $customer,
            "ShippingAddress" => $customer,
        ]);

        // cURL Request
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_POSTFIELDS     => $data,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $bearer_token
            ],
        ]);

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($http_code == 200) {
            $responses[] = "✅ Order #{$order_id} synced successfully. SellerCloud Order ID: " . $sellercloud_order_id;
        } else {
            $responses[] = "❌ Order #{$order_id} failed. Response: {$response}. SellerCloud Order ID: " . $sellercloud_order_id;
        }
    }
    wp_send_json_success([
        'done'      => false,
        'offset'    => $offset + $limit,
        'total'     => $total_orders,
        'processed' => $offset + count($orders_query),
        'message'   => $responses
    ]);
}

// add_action('wp_ajax_sync_sellercloud_order', 'sync_sellercloud_order_callback');

// function sync_sellercloud_order_callback() {
//     if (!isset($_POST['order_id'])) {
//         wp_send_json_error("Missing order ID");
//     }

//     $order_id = intval($_POST['order_id']); // Get order ID securely

//     $wooorder_id = intval($_POST['wooorder_id']);


//     $curl = curl_init();
    
//     curl_setopt_array($curl, array(
//       CURLOPT_URL => 'https://af.api.sellercloud.com/rest/api/Orders/'.$order_id,
//       CURLOPT_RETURNTRANSFER => true,
//       CURLOPT_ENCODING => '',
//       CURLOPT_MAXREDIRS => 10,
//       CURLOPT_TIMEOUT => 0,
//       CURLOPT_FOLLOWLOCATION => true,
//       CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//       CURLOPT_CUSTOMREQUEST => 'GET',
//       CURLOPT_HTTPHEADER => array(
//         'Authorization: Bearer '.generate_sellercloud_token()
//       ),
//     ));
    
//     $response = curl_exec($curl);
    
//     curl_close($curl);
//    $json_array =  json_decode($response);
//    $order_status  =   $json_array['Statuses']['OrderStatus'];

// // conver rene 200-  pending pending 
//    $status_mapping = [
//     'pending'    => 1,    // Shopping Cart
//     'processing' => 2,    // Processing
//     'on-hold'    => 200,  // On Hold
//     'completed'  => 3,    // Completed
//     'cancelled'  => -1,   // Cancelled
//     'refunded'   => 100,  // Problem Order
//     'failed'     => 999,  // Void
// ];
    
// give me code for update order Order in woomerce based ON  That give code her  can Pass Order id womer

//  update stat order update save wooorder_id 
// exit;
//     wp_send_json_success($response); // Return response to AJAX
// }

add_action('wp_ajax_sync_sellercloud_order', 'sync_sellercloud_order_callback');
function sync_sellercloud_order_callback() {
    if (!isset($_POST['order_id']) || !isset($_POST['wooorder_id'])) {
        wp_send_json_error("Missing required parameters");
    }
    $order_id = intval($_POST['order_id']); // SellerCloud Order ID
    $woo_order_id = intval($_POST['wooorder_id']); // WooCommerce Order ID
    $api_url_  = get_option('sellercloud_api_url');
    // Call SellerCloud API to get order status
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL =>   $api_url_.'/rest/api/Orders/' . $order_id,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => array(
            'Authorization: Bearer ' . generate_sellercloud_token(),
            'Content-Type: application/json'
        ),
    ));

    $response = curl_exec($curl);
    curl_close($curl);
    $json_array = json_decode($response, true);
    if (!$json_array || !isset($json_array['Statuses']['OrderStatus'])) {
        wp_send_json_error("Invalid response from SellerCloud API");
    }
    $sellercloud_status = $json_array['Statuses']['OrderStatus'];
    $status_mapping = [
        1   => 'pending',      // Shopping Cart
        2   => 'processing',   // Processing
        200 => 'on-hold',      // On Hold
        3   => 'completed',    // Completed
        -1  => 'cancelled',    // Cancelled
        100 => 'refunded',     // Problem Order
        999 => 'failed',       // Void
    ];
    if (!isset($status_mapping[$sellercloud_status])) {
        wp_send_json_error("Unknown status code: " . $sellercloud_status);
    }
    $new_woo_status = $status_mapping[$sellercloud_status];
    $order = wc_get_order($woo_order_id);
    if (!$order) {
        wp_send_json_error("WooCommerce order not found");
    }
    $order->update_status($new_woo_status, 'Updated from SellerCloud API', true);
    update_post_meta($woo_order_id, '_sellercloud_order_id', $order_id);
    wp_send_json_success([
        'woo_order_id' => $woo_order_id,
        'updated_status' => $new_woo_status,
        'sellercloud_order_id' => $order_id
    ]);
}


function sellercloude_notes_for_dimention($order_id) {
    $total_weight = 0;
    $total_quantity = 0;
    $order = wc_get_order($order_id);
    if ($order) {
        $shipping_total = $order->get_shipping_total(); // Get the shipping total
        $shipping_methods = $order->get_shipping_methods(); // Get shipping method(s)
        $shipping_names = [];
        foreach ($shipping_methods as $shipping_method) {
            $shipping_names[] = $shipping_method->get_name(); // Get the shipping method name
        }
        $shipping_name = implode(', ', $shipping_names); // Combine names if multiple
    }
    $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    $order_items = $order->get_items();
    $items_data = [];
    foreach ($order->get_items() as $item_id => $item) {
        if (!$item instanceof WC_Order_Item_Product) {
            continue; 
        }
        $product_id = $item->get_product_id(); // Get product ID
        $product = $item->get_product(); // Get product object
        $product_id = $product->get_sku();
        $product_name =$product->get_sku();
        $quantity = $item->get_quantity();
        $price = $item->get_subtotal();
        $line_tax_total = $item->get_total_tax(); // Get tax for the line item
        $discount_value = $item->get_subtotal() - $item->get_total(); // Calculate discount
        $items_data[] = [
            "ProductID" => $product_id,
            "ProductName" => $product_id,
            "SitePrice" => floatval($price),
            "DiscountValue" => floatval($discount_value), // Discount applied,
            "DiscountType" =>  ($discount_value > 0) ? 1 : 0, 
            "Qty" => intval($quantity),
            "LineTaxTotal" => floatval($line_tax_total),
            "FinalValueFee" => 0,
            "ReferenceID" => "",
            "Notes" => "Updated from WooCommerce"
        ];
    }
    $components_data = array_map(function($order_item) {
    $meta_data = $order_item->get_meta_data();
    $line_quantity = $order_item->get_quantity(); // Get the quantity of the main product
    $shipping_methods = $shipping_name;
    $shipping_total = $shipping_total;
    foreach ($meta_data as $meta) {
            if ($meta->key === 'components') {
                $component['quantity'] = $order_quantity; // Add order quantity
                foreach ($components as &$component) {
                    $component['quantity'] = $line_quantity;
                }
                return $meta->value;
            }
        }
        return [];
    }, $order_items);
    
    $flattened_components = array_filter(array_merge(...$components_data));
    $output = array_map(function($component) use ($order_items) {
        $quantity = $component['item_qty'] *  $component['qty']  ?? 0;
        $case_pack = $component['case_pack'] ?? 1;
        $weight_per_line_item = $component['weight_per_line_item'] ?? 0;
        $dim_per_line_item = $component['dim_per_line_item'] ?? 0;
        return [
            'component' => $component['component'],
            'item_qty' => $component['item_qty'],
            'quantity' => $quantity ,
            'total_cartons' => ceil($quantity / $case_pack),
            'total_weight' => ceil($quantity / $case_pack) * $weight_per_line_item,
            'total_dm_weight' => ceil($quantity / $case_pack) * $dim_per_line_item,
            'qty' =>  $component['qty'],
        ];
    }, $flattened_components);
    if(isset($flattened_components)  && !empty($flattened_components))
    {
    $combined = array_reduce($output, function($carry, $item) {
        $key = $item['component'];
        if (isset($carry[$key])) {
            $carry[$key]['quantity'] += $item['quantity'];
            $carry[$key]['total_cartons'] += $item['total_cartons'];
            $carry[$key]['total_weight'] += $item['total_weight'];
            $carry[$key]['total_dm_weight'] += $item['total_dm_weight'];
        } else {
            $carry[$key] = $item;
        }
        return $carry;
    }, []);

    $total_cartons = array_sum(array_column($combined, 'total_cartons'));
    $total_weight = array_sum(array_column($combined, 'total_weight'));
    $total_dimensional_weight = array_sum(array_column($combined, 'total_dm_weight'));
    // $custom_html .= '  
    // ';
    // $custom_html .= ' Shipping Details:
    // ';
    // $custom_html .= ' 
    // Shipping Method  : '.$shipping_name.'
    //     ';
    // $custom_html .= ' 
    // Shipping Total  : '.$shipping_total.'
    //     ';
    // $custom_html .= ' 
    // Total Cartoon : '.$total_cartons.'
    // ';
    // $custom_html .= '
    // Total Weight : '. $total_weight.'
    // ';
    // $custom_html .=  '
    // Total Dimensional Weight : '. $total_dimensional_weight.'
    // ';
    $token =  generate_sellercloud_token();
    $custom_html_each = '';

    foreach($order->get_items() as $item_id => $item ) {
            $item_meta = $item->get_meta_data();
            $components = $item->get_meta( 'components', true );
            if ( !empty( $components ) ) {
                foreach ( $components as $component ) {
                        $custom_html_each .= ' 
                        Component  : '. $component['component'].' 
                        Case Pack  : '. $component['case_pack'].'
                        Quantity  : '.$component['item_qty'].'
                        Price  : '.$component['price'] .'';
                        
                        $orderDetails = getOrderDetails($sellercloud_order_id, $token);
                         if (!empty($orderDetails['OrderItems'])) {
                            $itemUpdates = [];
                              foreach ($orderDetails['OrderItems'] as $item) {
                                // echo "<pre>"; print_r($item);exit;

                                $site_price = custom_product_price($item['SitePrice'], $item['ProductIDOriginal']);
                             
                                $itemUpdates[] = [
                                      "OrderItemID" => $item['ID'],
                                      "ProductID" =>$item['ProductIDOriginal'],
                                      "ProductName" => $item['DisplayName'],
                                      "SitePrice" =>$site_price,
                                      "DiscountValue" => $item['DiscountValue'],
                                      "DiscountType" => $item['DiscountType'],
                                      "Qty" =>$component['item_qty'],
                                      "Notes" => $custom_html_each
                                  ];
                              }
                       
                              $updateResult = updateOrderItemNotes($sellercloud_order_id, $token, $itemUpdates);
                            }
                            else {
                                echo "No items found for this order.";
                            }
                        }
    
                    }
    }
  }



    $api_url_  = get_option('sellercloud_api_url');
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $api_url.'/rest/api/Orders/'.$sellercloud_order_id.'/Notes',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
        "Message":"'.$custom_html.'",
        "Category": 0,
        "IsPinned": true
        }',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . generate_sellercloud_token(),
        ),
        ));
        $response = curl_exec($curl);
        curl_close($curl);
        echo $response;
}

// permform this function
function getOrderDetails($orderId, $token) {
    $curl = curl_init();
    $api_url_  = get_option('sellercloud_api_url');
    $url = $api_url_."/rest/api/Orders/$orderId";
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer $token"
        ),
    ));
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    return json_decode($response, true);
}

function updateOrderItemNotes($orderId, $token, $itemUpdates) {
    $token =     $token =  generate_sellercloud_token();
    $api_url_  = get_option('sellercloud_api_url');

    $curl = curl_init();
    $url =   $api_url_."/rest/api/Orders/$orderId/items";
    $payload = json_encode($itemUpdates);
    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => array(
            "Content-Type: application/json",
            "Authorization: Bearer $token"
        ),
    ));
    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    return [
        'status_code' => $httpCode,
        'response' => json_decode($response, true)
    ];
}
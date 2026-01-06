<?php 
// on place order add new order seller cloude 
add_action('woocommerce_thankyou', 'send_order_to_sellercloud', 10, 1);
function send_order_to_sellercloud($order_id) {
    $order = wc_get_order($order_id);
    $existing_sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    if(!$existing_sellercloud_order_id)
    {
        $sellercloud_order_id = create_order_in_sellercloud($order_id);
        if ($sellercloud_order_id) {
            update_post_meta($order_id, '_sellercloud_order_id', $sellercloud_order_id);
            createOrderNote($sellercloud_order_id, $order_id);
            update_sellercloud_order_status($sellercloud_order_id, 'processing');
            update_sellercloud_payment($order_id);
        }
    }
}
function create_order_in_sellercloud($order_id)
 {
        $order = wc_get_order($order_id);
        $shipping_name = '';
        foreach ($order->get_shipping_methods() as $shipping_item) {
        $shipping_name = $shipping_item->get_name();
        }
        $shipping_total = $order->get_shipping_total(); // Get the shipping total
        $api_url_  = get_option('sellercloud_api_url');
        $api_url = $api_url_."/rest/api/Orders";
        $api_token = generate_sellercloud_token(); 
        $order = wc_get_order($order_id);
        $customer_id =2915169;
        $customer_email = $order->get_billing_email();
        $customer_firstname = $order->get_billing_first_name();
        $customer_lastname = $order->get_billing_last_name();
        $billing_address = $order->get_billing_address_1();
        $billing_city = $order->get_billing_city();
        $billing_state = $order->get_billing_state();
        $billing_zip = $order->get_billing_postcode();
        $billing_country = $order->get_billing_country();
        $billing_phone = $order->get_billing_phone();
        $shipping_firstname = $order->get_shipping_first_name();
        $shipping_lastname = $order->get_shipping_last_name();
        $shipping_address = $order->get_shipping_address_1();
        $shipping_city = $order->get_shipping_city();
        $shipping_state = $order->get_shipping_state();
        $shipping_zip = $order->get_shipping_postcode();
        $shipping_country = $order->get_shipping_country();
        $order_items = $order->get_items();

        $components_data = array_map(function($order_item) {
        $meta_data = $order_item->get_meta_data();
        $line_quantity = $order_item->get_quantity(); 
        foreach ($meta_data as $meta) {
                    if ($meta->key === 'components') {
                        $component['quantity'] = $order_quantity;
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
            $custom_html .= '  
            ';
            $custom_html .= ' Shipping Details:
            ';
            $custom_html .= ' 
            Shipping Method  : '.$shipping_name.'
                ';
            $custom_html .= ' 
            Shipping Total  : '.$shipping_total.'
                ';
            $custom_html .= ' 
            Total Cartoon : '.$total_cartons.'
            ';
            $custom_html .= '
            Total Weight : '. $total_weight.'
            ';
            $custom_html .=  '
            Total Dimensional Weight : '. $total_dimensional_weight.'
            ';
        }

       $products = [];
       foreach ($order->get_items() as $item_id => $item) {
            $product = $item->get_product();
            $line_tax_total = $item->get_total_tax(); 
            $discount_value = $item->get_subtotal() - $item->get_total(); 

            $product_id = $product->get_sku();
            $site_price = custom_product_price(0, $product_id);
             $products[] = [
                'ProductID' => $product->get_sku(),
                'ReferenceID' => $item_id,
                'ProductName' => $product->get_sku(),
                'SitePrice' => $site_price,
                "DiscountValue" => floatval($discount_value), 
                "DiscountType" =>  ($discount_value > 0) ? 1 : 0, 
                'Qty' => $item->get_quantity(),
                "LineTaxTotal" => floatval($line_tax_total),
                'FinalValueFee' => 0,
                'ShipFromWareHouseID' => 0,
                'PricePerCase' => 0,
                'TotalCases' => 0,
                'QtyPerCase' => 0,
            ];
        }
        // Construct the API payload
        $payload = [
            "ID" => 0,
            "CustomerDetails" => [
                "ID" => $customer_id,
                "Email" => $order->get_billing_email(),
                "FirstName" => $customer_firstname,
                "LastName" => $customer_lastname,
                "Business" => "",
                "IsWholesale" => true,
                "IgnoreCreditLimit" => true,
            ],
         "OrderDetails" => [
             "CompanyID" => 287,
             "MarketingSource" => 0,
             "SalesRepresentative" => 0,
             "CurrencyCode" => "USD",
             "CurrencyRateFromUSD" => 1,
             "CurrencyRateToUSD" => 1,
             "TaxExempt" => false,
             "IsQuoteOrder" => false,
             "IsSampleOrder" => false,
             "GiftOrder" => false,
             "Channel" => 0,
             "OrderSourceOrderID" => "",
             "DisableInventoryCount" => false,
             "OrderDate" => $order->get_date_created()->date('c'),
             "EbaySellingManagerSalesRecordNumber" => "",
         ],
         "GiftDetails" => [
             "UseGiftWrap" => false,
             "GiftMessage" => "",
             "GiftWrap" => 0,
             "GiftWrapType" => "",
         ],
         "Products" => $products,
         "ShippingAddress" => [
             "Business" => "",
             "FirstName" => $shipping_firstname,
             "LastName" => $shipping_lastname,
             "Country" => $shipping_country,
             "City" => $shipping_city,
             "State" => $shipping_state,
             "ZipCode" => $shipping_zip,
             "Address" => $shipping_address,
             "Address2" => "",
             "Phone" => "",
             "Fax" => "",
             "btnShowRealAddressVisible" => true,
             "RealShippingAddress" => "",
         ],
         "BillingAddress" => [
             "Business" => "",
             "FirstName" => $customer_firstname,
             "LastName" => $customer_lastname,
             "Country" => $billing_country,
             "City" => $billing_city,
             "State" => $billing_state,
             "ZipCode" => $billing_zip,
             "Address" => $billing_address,
             "Address2" => "",
             "Phone" => $billing_phone,
             "Fax" => "",
             "btnShowRealAddressVisible" => true,
             "RealShippingAddress" => "",
         ],
        //  "ShippingMethodDetails" => [
        //      "Carrier" => "",
        //      "ShippingMethod" => $shipping_service_name,
        //      "Weight" => ["Pounds" => 0, "Ounces" => 0],
        //      "Dimension" => ["Width" => 1, "Height" => 1, "Length" => 1],
        //      "HandlingFee" => 0,
        //      "ShippingFee" =>$shipping_total,
        //      "InsuranceFee" => 0,
        //      "LockShippingMethod" => true,
        //      "RushOrder" => false,
        //      "RequirePinToShip" => false,
        //      "OtherCarrier" => "",
        //      "OtherMethod" => "",
        //      "PromiseDate" => date('c'),
        //  ],
        //  "Notes" => $custom_html_each
        //  "Notes" => "test"
     ];
     // Initialize cURL request
      $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer '.generate_sellercloud_token(),
            ],
        ]);
     $response = curl_exec($curl);
     $update_sellercloud_payment = update_sellercloud_payment($order_id);
     $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
     curl_close($curl);
     if ($http_code !== 200) {
         error_log("SellerCloud API error: " . $response);
         return false;
     }
     return json_decode($response, true);
}

// regenerate sellecoude Token 
function generate_sellercloud_token() {
    $api_url  = get_option('sellercloud_api_url');
    $username = get_option('sellercloud_username');
    $password = get_option('sellercloud_password');
    $payload = json_encode([
        "Username" => $username,
        "Password" => $password
    ]);
    $args = [
        'method'    => 'POST',
        'body'      => $payload,
        'headers'   => [
            'Content-Type' => 'application/json'
        ],
        'timeout'   => 60
    ];
    $response = wp_remote_request($api_url.'/rest/api/token', $args);
    $response_body = json_decode(wp_remote_retrieve_body($response), true);
    if (isset($response_body['access_token'])) {
        return $response_body['access_token']; 
    } else {
        error_log("Failed to generate SellerCloud token: " . print_r($response_body, true));
        return false;
    }
}

// // every update   is update data in sellec cloude 
// add_action('woocommerce_process_shop_order_meta', function ($order_id) {
//     $order = wc_get_order($order_id);
//     $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
//     $data = [
//         "CompanyId"      => 287,
//         "CustomerId"     => 2915169,
//         "OrderSource"    => 0,
//         "OrderSubType"   => 0,
//         "SalesRep1"      => 0,
//         "CurrencyCode"   => 0,
//         "BillingAddress" => [
//             "FirstName"     => $order->get_billing_first_name(),
//             "LastName"      => $order->get_billing_last_name(),
//             "ZipCode"       => $order->get_billing_postcode(),
//             "City"          => $order->get_billing_city(),
//             "Country"       => $order->get_billing_country(),
//             "State"         => $order->get_billing_state(),
//             "Phone"         => $order->get_billing_phone(),
//             "AddressLine1"  => $order->get_billing_address_1(),
//             "AddressLine2"  => $order->get_billing_address_2()
//         ],
//         "ShippingAddress" => [
//             "FirstName"     => $order->get_shipping_first_name(),
//             "LastName"      => $order->get_shipping_last_name(),
//             "ZipCode"       => $order->get_shipping_postcode(),
//             "City"          => $order->get_shipping_city(),
//             "Country"       => $order->get_shipping_country(),
//             "State"         => $order->get_shipping_state(),
//             "Phone"         => $order->get_billing_phone(),
//             "AddressLine1"  => $order->get_shipping_address_1(),
//             "AddressLine2"  => $order->get_shipping_address_2()
//         ],
//         "OrderStatus" => $order->get_status() // Include order status
//     ];
//     // Convert data to JSON
//     $json_data = json_encode($data);
//     $api_url_  = get_option('sellercloud_api_url');
//     $url =  $api_url_."/rest/api/Orders/" . $sellercloud_order_id;
//     $response = wp_remote_request($url, [
//         'method'    => 'PUT',
//         'body'      => $json_data,
//         'headers'   => [
//             'Content-Type'  => 'application/json',
//             'Authorization' => 'Bearer '.generate_sellercloud_token()
//         ],
//         'timeout'   => 10
//     ]);
//     $sellercloude_notes_for_dimention  = sellercloude_notes_for_dimention($order_id);

//     // echo "<pre>"; print_r($response);exit;
//     if (is_wp_error($response)) {
//         error_log("SellerCloud Update Error: " . $response->get_error_message());
//     } else {
//         error_log("SellerCloud Update Response: " . wp_remote_retrieve_body($response));
//     }
// }, 10, 3);

// seprate function for  update item details in seller cloude 
function updateOrderItems($orderId, $items) {
    $api_url_  = get_option('sellercloud_api_url');
    $apiUrl = $api_url_."/rest/api/Orders/{$orderId}/items";
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($items, JSON_UNESCAPED_SLASHES),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer '.generate_sellercloud_token()
        ),
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    return $response;
}

// this ce added for sync but now is skipped 
add_action('woocommerce_checkout_order_processed', 'sync_order_to_sellercloud', 10, 1);
function sync_order_to_sellercloud($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }
    $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    if (empty($sellercloud_order_id)) {
        return; 
    }
    $items_data = [];
    foreach ($order->get_items() as $item_id => $item) {
        if (!$item instanceof WC_Order_Item_Product) {
            continue; 
        }
        $product_id = $product->get_sku();
        $product_name =$product->get_sku();
        $quantity = $item->get_quantity();
        $price = $item->get_subtotal();
        $line_tax_total = $item->get_total_tax(); // Get tax for the line item
        $discount_value = $item->get_subtotal() - $item->get_total(); // Calculate discount
        $site_price = custom_product_price(0, $product_id);

        $items_data[] = [
            "ProductID" => $product_id,
            "ProductName" => $product_id,
            "SitePrice" => floatval($site_price),
            "DiscountValue" => floatval($discount_value), // Discount applied,
            "DiscountType" =>  ($discount_value > 0) ? 1 : 0, 
            "Qty" => intval($quantity),
            "LineTaxTotal" => floatval($line_tax_total),
            "FinalValueFee" => 0,
            "ReferenceID" => "",
            "Notes" => "Updated from WooCommerce"
        ];
    }
    if (!empty($items_data)) {
        updateOrderItems($sellercloud_order_id, $items_data);
    }
    }
    add_action('woocommerce_admin_order_data_after_billing_address', function($order) {
        $sellercloud_id = get_post_meta($order->get_id(), '_sellercloud_order_id', true);
        if (!empty($sellercloud_id)) {
            echo '<p><strong>SellerCloud ORDER ID:</strong> ' . esc_html($sellercloud_id) . '</p>';
        }
    });
    add_action('woocommerce_order_status_trash', 'delete_sellercloud_order_on_trash', 10, 1);
    function delete_sellercloud_order_on_trash($order_id) { 
    if (get_post_type($order_id) !== 'shop_order') {
        error_log("Order $order_id is not a WooCommerce order.");
        return;
    }
    $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    if (empty($sellercloud_order_id)) {
        error_log("No SellerCloud Order ID found for order $order_id.");
        return;
    }
    $api_url_  = get_option('sellercloud_api_url');
    $api_url =  $api_url_."/rest/api/Orders/{$sellercloud_order_id}";
    $api_token = generate_sellercloud_token();
    if (!$api_token) {
        error_log("Failed to generate SellerCloud token.");
        return;
    }
    error_log("Deleting SellerCloud order: $sellercloud_order_id via API: $api_url");
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer $api_token",
            "Content-Type: application/json"
        ),
    ));
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($http_code == 200) {
        error_log("SellerCloud Order $sellercloud_order_id deleted successfully.");
    } else {
        error_log("Failed to delete SellerCloud Order $sellercloud_order_id. HTTP Code: $http_code. Response: $response");
    }
}
// add seller cloud order column in amdin  
add_filter('manage_woocommerce_page_wc-orders_columns','set_custom_edit_post_columns', 99, 1);
add_action('manage_woocommerce_page_wc-orders_custom_column', 'one_acc_woo_order_status_column', 99, 2);
function set_custom_edit_post_columns($columns) {
    $columns['seller_cloude_id'] = __('SellerCloud ORDER ID', 'wommerce');
    return $columns;
}
function one_acc_woo_order_status_column($column, $post_id) {
if($column == 'seller_cloude_id')
{
$json_decode = json_decode($post_id, true);
$order_id = $json_decode['id'];
$sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
if(isset($sellercloud_order_id)  && !empty($sellercloud_order_id))
{
echo '<span style="color: #ffff;
border-radius: 29px;
padding: 10px 20px;
background: #00b4f9;">'.$sellercloud_order_id.'</span> &nbsp;&nbsp;&nbsp;<span  class="sync_order_status" data-orderid="'.$order_id.'" data-id="'.$sellercloud_order_id.'" style="color: #1d2327;
border-radius: 29px;
padding: 10px 20px;
background: #c6e1c6;">Order Sync</span>';
}
else
{
echo '-';
}
}
}

// add_action('save_post_shop_order', function ($post_id, $post, $update) {
//     $order = wc_get_order($post_id);
//     if (!$order) return;
//     $sellercloude_notes_for_dimention = sellercloude_notes_for_dimention($post_id);
// }, 10, 3);

// Seprate function create Order Note 
function createOrderNote($orderId, $order_id) {
    $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    $order = wc_get_order($order_id);
    $shipping_name = '';
    foreach ($order->get_shipping_methods() as $shipping_item) {
     $shipping_name = $shipping_item->get_name();
    }
    $shipping_total = $order->get_shipping_total(); // Get the shipping total
    $order_items = $order->get_items();
    $components_data = array_map(function($order_item) {
    $meta_data = $order_item->get_meta_data();
    $line_quantity = $order_item->get_quantity(); 
    $shipping_name = '';
    foreach ($meta_data as $meta) {
            if ($meta->key === 'components') {
                $component['quantity'] = $order_quantity;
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
    $custom_html .= '  
    ';
    $custom_html .= ' Shipping Details:
    ';
    $custom_html .= ' 
    Shipping Method  : '.$shipping_name.'
        ';
    $custom_html .= ' 
    Shipping Total  : '.$shipping_total.'
        ';
    $custom_html .= ' 
    Total Cartoon : '.$total_cartons.'
    ';
    $custom_html .= '
    Total Weight : '. $total_weight.'
    ';
    $custom_html .=  '
    Total Dimensional Weight : '. $total_dimensional_weight.'
    ';
    }
    $apiUrl = "https://af.api.sellercloud.com/rest/api/Orders/$orderId/Notes";
    $postData = json_encode([
        "Message" => $custom_html,
        "Category" => 0,
        "IsPinned" => true
    ]);
    $accessToken = generate_sellercloud_token();
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ),
    ));
    $response = curl_exec($curl);
    if (curl_errno($curl)) {
        return 'Curl error: ' . curl_error($curl);
    }
    curl_close($curl);
    return $response;
    }
    add_action('woocommerce_order_status_changed', function ($order_id, $old_status, $new_status) {
    $order = wc_get_order($order_id);
    $sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    if (!$sellercloud_order_id) {
        return; 
    }
    if ($old_status === $new_status) {
        return;
    }
    
    $data = [
        "CompanyId"      => 287,
        "CustomerId"     => 2915169,
        "OrderSource"    => 0,
        "OrderSubType"   => 0,
        "SalesRep1"      => 0,
        "CurrencyCode"   => 0,
        "BillingAddress" => [
            "FirstName"     => $order->get_billing_first_name(),
            "LastName"      => $order->get_billing_last_name(),
            "ZipCode"       => $order->get_billing_postcode(),
            "City"          => $order->get_billing_city(),
            "Country"       => $order->get_billing_country(),
            "State"         => $order->get_billing_state(),
            "Phone"         => $order->get_billing_phone(),
            "AddressLine1"  => $order->get_billing_address_1(),
            "AddressLine2"  => $order->get_billing_address_2()
        ],
        "ShippingAddress" => [
            "FirstName"     => $order->get_shipping_first_name(),
            "LastName"      => $order->get_shipping_last_name(),
            "ZipCode"       => $order->get_shipping_postcode(),
            "City"          => $order->get_shipping_city(),
            "Country"       => $order->get_shipping_country(),
            "State"         => $order->get_shipping_state(),
            "Phone"         => $order->get_billing_phone(),
            "AddressLine1"  => $order->get_shipping_address_1(),
            "AddressLine2"  => $order->get_shipping_address_2()
        ],
        "OrderStatus" => $new_status
    ];
    $json_data = json_encode($data);
    $api_url = get_option('sellercloud_api_url');
    $url = $api_url . "/rest/api/Orders/" . $sellercloud_order_id;
    update_sellercloud_payment($sellercloud_order_id);
    update_sellercloud_order_status($sellercloud_order_id, $new_status);
 
    
    $response = wp_remote_request($url, [
        'method'    => 'PUT',
        'body'      => $json_data,
        'headers'   => [
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . generate_sellercloud_token()
        ],
        'timeout'   => 10
    ]);
    $sellercloude_notes_for_dimention  = sellercloude_notes_for_dimention($order_id);
    $sellercloude_notes_for_dimention1 = update_sellercloud_payment($order_id);
    if (is_wp_error($response)) {
        error_log("SellerCloud Update Error: " . $response->get_error_message());
    } else {
        error_log("SellerCloud Update Response: " . wp_remote_retrieve_body($response));
    }

    }, 10, 3);

function update_sellercloud_order_status($sellercloud_order_id, $woocommerce_status) {
        $status_mapping = [
            'pending'    => 1,   
            'processing' => 2, 
            'completed'  => 3,
            'on-hold'    => 200,
          
            'cancelled'  => -1,
            'refunded'   => 100,
            'failed'     => 999
        ];
        $sellercloud_status = $status_mapping[$woocommerce_status];

        // echo "<prE> selleclodue staus beroe ".$sellercloud_status;
        $auth_token = generate_sellercloud_token(); 
        if (!$auth_token) {
            error_log("Failed to retrieve SellerCloud token.");
            return false;
        }
        // API URL
        $api_url = "https://af.api.sellercloud.com/rest/api/Orders/StatusCode";
        $post_data = json_encode([
            "Orders" => [$sellercloud_order_id], 
            "Status" => $sellercloud_status
        ]);
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $post_data, 
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $auth_token
            ),
        ));
        // Execute cURL request
        $sellercloud_response = curl_exec($ch);
        sleep(3);

        return $sellercloud_response;

    }

function update_sellercloud_payment($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) {
        error_log("WooCommerce Order ID $order_id not found.");
        return 'Order not found';
    }
    $total_amount = $order->get_total(); // Get order total
    $wc_status = $order->get_status();   // Get WooCommerce order status
    $payment_method = $order->get_payment_method_title(); // Get Payment Method Name
    $auth_token = generate_sellercloud_token(); 
    $existing_sellercloud_order_id = get_post_meta($order_id, '_sellercloud_order_id', true);
    if(!$existing_sellercloud_order_id)
    {
        return  false;
    }
    if($wc_status == 'completed' ||  $wc_status == 'processing')
    {
    $tt = time().$wc_status;
    $api_url = "https://af.api.sellercloud.com/rest/api/Orders/$existing_sellercloud_order_id/ReceiveManualPayment";
    $data = [
        "Amount" =>$total_amount,
        "Notes" => "WooCommerce Auto Sync",
        "PaymentMethod" => 2,
        "ReferenceNumber" =>$tt 
    ];
    $json_data = json_encode($data);
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $json_data,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $auth_token
        ),
    ]);
    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    if($http_code == 200)
    {
     updateShippingDetails($existing_sellercloud_order_id, $order_id);
    }
    return $response;
    }
    }

// Function to update shipping details
function updateShippingDetails($existing_sellercloud_order_id, $order_id) {
    $api_url = "https://af.api.sellercloud.com/rest/api/Orders/$existing_sellercloud_order_id/Shipping/Details";
    $auth_token = generate_sellercloud_token(); 
    $order = wc_get_order($order_id);
    $delivery_date = get_post_meta($order_id, '_delivery_date', true);
    $shipping_name = '';
    foreach ($order->get_shipping_methods() as $shipping_item) {
    $shipping_name = $shipping_item->get_name();
    }
    $shipping_total = $order->get_shipping_total(); // Get the shipping total
    $data = [
        "CustomerShippingFee" =>$shipping_total,
        "CustomerShippingDiscount" => 0,
        "CustomerHandlingFee" => 0,
        "Carrier" => "FedEx",
        "Service" => "Other",
        "OtherService" => $shipping_name,
        // "PromiseDate" => $delivery_date."T05:29:25.700Z"
    ];
    $json_data = json_encode($data);
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $json_data,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $auth_token
        ],
    ]);
    $response1 = curl_exec($curl);

    // echo "<pre>"; print_r($response1);exit;
    curl_close($curl);
    return $response;
}
<?php 
// Sellercloude Propduct Migration 

function fetch_sellercloud_catalog($page, $pageSize) {
    $curl = curl_init();
    $api_url_  = get_option('sellercloud_api_url');
    $api_url = $api_url_."/rest/api/Catalog?pageNumber=".$page."&pageSize=".$pageSize."";
    $api_token = generate_sellercloud_token(); 
    curl_setopt_array($curl, [
        CURLOPT_URL            =>  $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER     => [
            "Authorization: Bearer $api_token",
            "Content-Type: application/json"
 
        ],
    ]);
    $response = curl_exec($curl);
    curl_close($curl);
    return json_decode( $response, true );
}

function sync_products_from_sellercloud( $page = 1, $pageSize = 25 ) {
    global $wpdb;
    $data = fetch_sellercloud_catalog($page, $pageSize);
    if ( empty( $data['Items'] ) || ! is_array( $data['Items'] ) ) {
        return 0; // no items processed
    }
    $count = 0;
    foreach ( $data['Items'] as $item ) {
        $sku = sanitize_text_field( $item['ID'] );
        if ( empty( $sku ) ) {
            continue;
        }
        $product_id = wc_get_product_id_by_sku( $sku );
        if ( ! $product_id ) {
            continue; 
        }
        $name          = sanitize_text_field( $item['ProductName'] ?? '' );
        $short_desc    = sanitize_textarea_field( $item['ShortDescription'] ?? '' );
        $long_desc     = sanitize_textarea_field( $item['LongDescription'] ?? '' );
        $regular_price = isset( $item['SalePrice'] ) ? floatval( $item['SalePrice'] ) : '';
        $count++;
    }
    return $count; 
}

add_action( 'wp_ajax_sync_sellercloud_products', 'ajax_sync_sellercloud_products' );
function ajax_sync_sellercloud_products() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( 'You do not have permission to perform this action', 403 );
    }
    global $wpdb;
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $pageSize = isset($_POST['pageSize']) ? intval($_POST['pageSize']) : 25;
    $data = fetch_sellercloud_catalog( $page, $pageSize );
    if ( empty( $data['Items'] ) || ! is_array( $data['Items'] ) ) {
        wp_send_json_error( 'No data found on this page.' );
    }
    $processed_count = 0;
    $prepare_product_data = [];
    foreach ( $data['Items'] as $item ) {
        $sku = sanitize_text_field( $item['ID'] );
        $data1 = get_sellercloud_product_details($sku);
        $prepare_product_data1  = prepare_product_data($data1);
        array_push($prepare_product_data, $prepare_product_data1);
        $product_id = wc_get_product_id_by_sku( $sku );
        $processed_count++;
        }
        $final = [];
        foreach ($prepare_product_data as $product) {


        // if (!isset($product['manaag_components'])) {
        //     continue;
        // }
        $comp = $product['manaag_components'];
        $reg_product = $product['manaag_components'];
        $product_id_check  = wc_get_product_id_by_sku($comp['SKU']);
        if($product_id_check)
        {

            // if($product['product_base_info'])
            // {
            //     $price = $reg_product['price'];
            //     $qty  = $reg_product['Qty'];
            //     $case_weight  = $reg_product['weight_per_cartoon'];
            //     $length  = $reg_product['carton_l'];
            //     $width  = $reg_product['carton_l'];
            //     $height  = $reg_product['carton_l'];
            //     $case_pack  = $reg_product['case_pack'];

    
            //     $product = wc_get_product($product_id);

            //     // Update price
            //     $product->set_regular_price($price);
            //     $product->set_price($price); // set current price
            
            //     // Update stock quantity
            //     $product->set_manage_stock(true);
            //     $product->set_stock_quantity($qty);
            
            //     // Update weight & dimensions
            //     $product->set_weight($weight);
            //     $product->set_length($length);
            //     $product->set_width($width);
            //     $product->set_height($height);
            
            //     // Save changes
            //     $product->save();  
            // }


            $entry = [
            "Components" => $comp['SKU'] ?? '',
            "Can we ship?" => "YES",
            "Available Now" => $comp['qty'] ?? 0,
            "On Water (less than 6 weeks)" => "0",
            "In Production (6-14 weeks)" => "0",
            "Case Pack" => $comp['case_pack'] ?? 0,
            "Weight per Carton (LB)" => $comp['weight_per_cartoon'] ?? 0,
            "Carton L (in)" => $comp['carton_l'] ?? 0,
            "Carton W (in)" => $comp['carton_w'] ?? 0,
            "Carton H (in)" => $comp['carton_h'] ?? 0,
            "Dimensional Weight" => $comp['dimensional_weight'] ?? 0,
            "Price" => $comp['price'] ?? 0,
            ];
        array_push($final, $entry);
        }
    }  
    
    $total_count = $data['TotalResults'] ?? 0; // total items in API
    $last_page = ceil( $total_count / $pageSize ); 

    if($page === $last_page)
    {
        // echo "<pre> is here "; print_R($final);

    }
    wp_send_json_success( [
        'processed' => $processed_count,
        'page' => $page,
        'pageSize' => $pageSize,
        'totalCount' => $total_count,
    ]);
}

function get_sellercloud_product_details($sku) {
    $api_url_  = get_option('sellercloud_api_url');
    $api_url = $api_url_."/rest/api/Inventory/Details?productID=". urlencode($sku);
    $api_token = generate_sellercloud_token(); 
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => array(
            'Authorization: Bearer '.$api_token,
        ),
    ));
    $response1 = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    if ($err) {
        error_log("Curl error on SKU $sku: $err");
        return null;
    }

    $data1 = json_decode($response1, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON decode error on SKU $sku");
        return null;
    }
    return $data1;
}
function prepare_product_data($data) {
    $pricing = $data['Pricing'] ?? [];
    $inventory = $data['Inventory'] ?? [];
    $case_dimensions = $data['Metrics']['CaseDimensions'] ?? [];
    $case_weight = $data['Metrics']['CaseWeight'] ?? 0;
    $SKU = $data['General']['ProductName']??'';
    $retail_price = isset($pricing['RetailPrice']) ? floatval($pricing['RetailPrice']) : 0;
    $qty_per_case = isset($inventory['QtyPerCase']) ? intval($inventory['QtyPerCase']) : 1;
    $aggregate_qty = isset($inventory['AggregateQty']) ? intval($inventory['AggregateQty']) : 0;
    $length = isset($case_dimensions['Length']) ? round($case_dimensions['Length']) : 0;
    $width = isset($case_dimensions['Width']) ? round($case_dimensions['Width']) : 0;
    $height = isset($case_dimensions['Height']) ? round($case_dimensions['Height']) : 0;
    $dimensional_weight = 0;
    if ($length > 0 && $width > 0 && $height > 0) {
        $dimensional_weight = round(($length * $width * $height) / 139);
    }
    $manaag_components = [
        'SKU' => $SKU,
        'price' => $retail_price,
        'case_pack' => $qty_per_case,
        'qty' => $aggregate_qty,
        'weight_per_cartoon' => $case_weight,
        'carton_l' => $length,
        'carton_w' => $width,
        'carton_h' => $height,
        'dimensional_weight' => $dimensional_weight,
    ];

    $product_base_info = [
        'SKU' => $data['General']['ProductName'] ?? '',
        'Qty' => $aggregate_qty,
        'price' => $retail_price,
        'weight_per_cartoon' => $case_weight,
        'carton_l' => $length,
        'carton_w' => $width,
        'carton_h' => $height,
        'case_pack' => $qty_per_case,  // save in attributes
    ];

    return [
        'ID' => $SKU,
        'manaag_components' => $manaag_components,
        'product_base_info' => $product_base_info,
    ];
}


function componets_data($data)
{
    return $data;
}


?>
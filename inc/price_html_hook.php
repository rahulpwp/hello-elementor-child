
<?php 
// Change the regular price dynamically everywhere in WooCommerce
add_filter('woocommerce_product_get_regular_price', 'change_product_regular_price', 10, 2);
add_filter('woocommerce_product_get_price', 'change_product_regular_price', 10, 2);
function change_product_regular_price($price, $product) {
global $wpdb;
$table_name = $wpdb->prefix . 'csv_data';
$last_active_record = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC");
$gfg_array = json_decode($last_active_record->json, true);
$product_id = $product->get_id();
$components_data = get_post_meta($product_id, '_components_data', true);
if(!isset($components_data) || empty($components_data))
{
    $product->set_stock_status('outofstock');
    $product->save();
    
    return $price; die();
}
$new_price = 0;
     foreach ($components_data as $component_id => $component)
     {
        $id = array_search($component['component'], array_column($gfg_array, 'Components')); 
        $new_price +=$gfg_array[$id]['Price'];
      
     }
     
$modified_price = $new_price;
return $modified_price; 
}

add_filter( 'woocommerce_add_cart_item_data', 'add_dynamic_components_to_cart_csv', 10, 3 );
function add_dynamic_components_to_cart_csv( $cart_item_data, $product_id, $variation_id ) {
    global $wpdb;
    $components = array();
    $product_components = get_post_meta( $product_id, '_components_data', true ); 
    if ( empty( $product_components ) ) {
        return $cart_item_data;
    }

    $table_name = $wpdb->prefix . 'csv_data';
    $last_active_record = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC");
    $gfg_array = json_decode($last_active_record->json, true);
    $cart_quantity = 0;
    foreach (WC()->cart->get_cart() as $cart_item) {
        if ($cart_item['product_id'] == $product_id) {
            $cart_quantity += $cart_item['quantity'];
        }
    }
    $cart_quantity = $cart_quantity > 0 ? $cart_quantity : 1;
    $cart_item_data['components'] = array_map(function($component) use ($gfg_array,$cart_quantity) {
        $id = array_search($component['component'], array_column($gfg_array, 'Components'));
        if ($id !== false) {
            $t = $cart_quantity * $component['qty'];
            $remainder = ($t % $gfg_array[$id]['Case Pack']); 
                if ($remainder != 0) { 
                    $resultArray[] = $component['component'];
                }
            return array(
                'component' => $component['component'],
                'item_qty' => $cart_quantity,
                'qty' => intval($component['qty']),
                'quantity'=> intval($cart_quantity * $component['qty']),
                'price'=> $gfg_array[$id]['Price'],
                'case_pack'=> $gfg_array[$id]['Case Pack'],
                'weight_per_line_item'=> $gfg_array[$id]['Weight per Carton (LB)'],
                'dim_per_line_item'=> $gfg_array[$id]['Dimensional Weight'],
                // 'total_cartons' => ceil(($cart_quantity * $component['qty']) /  $gfg_array[$id]['Case Pack']),
                // 'total_weight' => ceil(($cart_quantity * $component['qty']) / $gfg_array[$id]['Case Pack']) * $gfg_array[$id]['Weight per Carton (LB)'],
                // 'total_dm_weight' => ceil(($cart_quantity * $component['qty'])  / $gfg_array[$id]['Case Pack'] ) *  $gfg_array[$id]['Dimensional Weight'],
                'can_weship'   => $gfg_array[$id]['Can we ship?'],
                'valid_components' => $resultArray, // Store valid components in the array

            );
        }
        return null; 
    }, $product_components);

// Remove null entries (if any components didn't match)
$cart_item_data['components'] = array_filter($cart_item_data['components']);
return $cart_item_data;
}
add_action( 'woocommerce_checkout_create_order_line_item', 'save_dynamic_components_in_order_meta', 10, 4 );
function save_dynamic_components_in_order_meta( $item, $cart_item_key, $values, $order ) {
    if ( isset( $values['components'] ) ) {
        $item->add_meta_data( 'components', $values['components'] );
    }
}
// Hide components from customer order meta display
add_filter( 'woocommerce_get_order_item_meta', 'hide_components_from_customer', 10, 3 );
function hide_components_from_customer( $meta, $item_id, $order ) {
    if ( ! current_user_can( 'administrator' ) ) {
        if ( isset( $meta['components'] ) ) {
            unset( $meta['components'] );
        }
    }
    return $meta;      
}
add_filter( 'woocommerce_email_order_meta_fields', 'remove_components_from_email', 10, 3 );
function remove_components_from_email( $fields, $sent_to_admin, $order ) {
    if ( ! $sent_to_admin ) {
        unset( $fields['components'] );
    }
    return $fields;
}
add_action( 'woocommerce_before_order_itemmeta', 'display_all_order_item_meta_in_admin', 10, 3 );
function display_all_order_item_meta_in_admin( $item_id, $item, $order ) {
    $item_meta = $item->get_meta_data();
    $components = $item->get_meta( 'components', true );
    if ( !empty( $components ) ) {
        echo '<style> .order-item-components .widefat {
            width: max-content;
            box-shadow: none;
        }
        td span.highlighted {
            text-align: center;
            padding: 10px;
            color: #fff;
            background: #2271b1;
            border-radius: 10px;
        }
        </style><div class="order-item-components">';
        echo '<h4>' . __( 'Components', 'woocommerce' ) . '</h4>';
        echo '<table class="widefat" cellspacing="0">
        <thead>
            <tr>
                <th>' . __( 'Components', 'woocommerce' ) . '</th>
                <th>' . __( 'Case Pack', 'woocommerce' ) . '</th>
                <th>' . __( ' Quantity', 'woocommerce' ) . '</th>
      
                <th>' . __( 'Price', 'woocommerce' ) . '</th>

             
            </tr>
        </thead>
        <tbody>';
    foreach ( $components as $component ) {
        $class = (isset($component['valid_components']) && is_array($component['valid_components']) && count($component['valid_components']) > 0) ? 'highlighted' : '';
    
        echo '<tr>
                <td>' . esc_html( $component['component'] ) . '</td>
              
                <td>' . esc_html( $component['case_pack'] ) . '</td>
                <td><span  class="'.$class.'" >' . esc_html( ($component['qty'] *  $item['quantity'] )) . '</span></td>
                <td>' .wc_price($component['price']) . '</td>

              
              </tr>';
    }

    echo '</tbody></table>';

        echo '</div>';
    }
}
function count_component_purchases($component_name) {
    $total_purchases = 0;

    $args = array(
        'limit'  => -1,          
    );
    $orders = wc_get_orders($args);
    foreach ($orders as $order) {
        foreach ($order->get_items() as $item) {
            $components = $item->get_meta('components');
            if (!empty($components)) {
                foreach ($components as $component) {
                    if ($component['component'] === $component_name) {
                        $total_purchases += intval($component['Case Pack']);
                    }
                }
            }
        }
    }

    return $total_purchases;
}

add_action( 'woocommerce_thankyou', 'insert_order_metadata_into_custom_table', 10, 1 );
function insert_order_metadata_into_custom_table( $order_id ) {
    $order = wc_get_order( $order_id );
    global $wpdb;
    $table_name = $wpdb->prefix . 'component_purchase';
    $existing_order = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE order_id = %d",
        $order_id
    ));
    if ( $existing_order >= 1 ) {
        return; die();

    }
    $table_namecsv = $wpdb->prefix . 'csv_data';

    foreach ( $order->get_items() as $item_id => $item ) {
            $product_id = $item->get_product_id();

        $components = $item->get_meta('components'); 
        $ordered_qty  =  $item->get_quantity();

        if ( ! empty( $components ) && is_array( $components ) ) {
            $i =0;
            $item_qunatiy =  $item->get_quantity();
            foreach ( $components as $component ) {
                $component['item_qty'] = $ordered_qty; 

                $order_data = array(
                    'order_id'      => $order_id,
                    'component'     => $component['component'], 
                    'purchase_qty'  => $item_qunatiy,
                    'datetime'      => current_time('mysql'),
                );
                $wpdb->insert( $table_name, $order_data );
                  $item_qunatiy =  $item->get_quantity();
                  $currunt_qty = get_qty_by_component($component['component'],$item_qunatiy,$product_id);

                  if (!empty($components) && is_array($components)) {
                    foreach ($components as &$component) {
                        $component['item_qty'] = $ordered_qty;
                    }
        
         
                    $item->update_meta_data('components', $components);
                    $item->save();
                   
                }
            }
         
        }
    }

}
function get_purchase_count($comp) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'component_purchase';
     $result = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT SUM(purchase_qty) FROM $table_name WHERE component = %s",
            $comp
        )
    );
    return $result ? $result : 0;
}





function custom_product_price($price, $sku) {
   
    $product_id = wc_get_product_id_by_sku($sku);

    global $wpdb;
    $table_name = $wpdb->prefix . 'csv_data';
    $last_active_record = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC");
    $gfg_array = json_decode($last_active_record->json, true);
    $product_id = $product_id;
    $components_data = get_post_meta($product_id, '_components_data', true);
   
    $new_price = 0;
         foreach ($components_data as $component_id => $component)
         {
            $id = array_search($component['component'], array_column($gfg_array, 'Components')); 
            $new_price +=$gfg_array[$id]['Price'];
          
         }
         
    $modified_price = $new_price;
    return $modified_price; 

}

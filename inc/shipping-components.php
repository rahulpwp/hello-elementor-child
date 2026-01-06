<?php 
// shipping componets Options 
add_action('admin_menu', 'add_global_section_menu');
function add_global_section_menu() {
    add_menu_page(
        'Global Rules',  // Page Title
        'Global Rules',  // Menu Title
        'manage_options',  // Capability required to access the page
        'shipping-rules',  // Slug for the sub-menu
        'shipping_rules_page',
        'dashicons-admin-settings',  // Icon for the menu item
        20  // Position in the menu
    );

    // Add Shipping Rules sub-menu under Global Section
    add_menu_page(
        'Inventory',          // Page title
        'Manage Components',          // Menu title
        'manage_options',     // Capability required
        'csv-upload',         // Menu slug
        'csv_upload_page',    // Callback function to render the page content
        'dashicons-upload',   // Menu icon
        20                    // Menu position
    );

    add_submenu_page(
        'shipping-rules', // Parent slug
        'Shipping day rules', // Page title
        'Shipping day rules', // Submenu title
        'manage_options', // Capability
        'shipping-day-rules', // Submenu slug
        'view_shipping_rules_callback' // Function to display the page
    );
    add_submenu_page(
        'csv-upload', // Parent menu slug (MUST MATCH main menu slug)
        'Component CSV Import', // Page title
        'Item Number with Components', // Submenu title
        'manage_options', // Capability required
        'component-csv-import', // Menu slug
        'custom_import_button' // Callback function
    );
}
function global_section_page() {
    echo '<h1>' . esc_html__('Global Section', 'your-text-domain') . '</h1>';
    echo '<p>' . esc_html__('This is the Global Section settings page.', 'your-text-domain') . '</p>';
}

// Callback function to display the content for the Shipping Rules page
function shipping_rules_page() {
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Shipping Rules', 'your-text-domain'); ?></h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('shipping_rules_group');
            do_settings_sections('shipping_rules_page');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}
add_action('admin_init', 'register_shipping_rules_settings');
function register_shipping_rules_settings() {
    // Register a new setting group and fields for Shipping Rules
    register_setting('shipping_rules_group', 'shipping_rules_options');
    add_settings_section(
        'shipping_rules_section', 
        esc_html__('Shipping Rules Settings', 'your-text-domain'), 
        'shipping_rules_section_callback', 
        'shipping_rules_page'
    );

    add_settings_field(
        'shipping_rule_weight', 
        esc_html__('Actual total shipment weight less than (LBS)', 'your-text-domain'), 
        'shipping_rule_weight_field_callback', 
        'shipping_rules_page', 
        'shipping_rules_section'
    );
    add_settings_field(
        'shipping_rule_dimensional_weight', 
        esc_html__('Total dimensional weight less than', 'your-text-domain'), 
        'shipping_rule_dimensional_weight_field_callback', 
        'shipping_rules_page', 
        'shipping_rules_section'
    );
    add_settings_field(
        'shipping_rule_cartons', 
        esc_html__('Less than cartons', 'your-text-domain'), 
        'shipping_rule_cartons_field_callback', 
        'shipping_rules_page', 
        'shipping_rules_section'
    );

    add_settings_field(
        'shipping_rule_markup', 
        esc_html__('Shipping markup in percentage %', 'your-text-domain'), 
        'shipping_rule_shipping_rule_markup_field_callback', 
        'shipping_rules_page', 
        'shipping_rules_section'
    );
}


function csv_upload_page() {
    ?>
    <div class="wrap">
        <h1>Upload CSV</h1>
        <form id="csv-upload-form" enctype="multipart/form-data">
            <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
            <button type="submit" class="button button-primary">Upload CSV</button>
        </form>
        <div id="csv-upload-status"></div>
        <?php echo display_csv_data_table();?>
    </div>

    <script>

    jQuery(document).ready(function ($) {
    $('#csv-upload-form').on('submit', function (e) {
        e.preventDefault(); // Prevent the default form submission

        var formData = new FormData(this);
        formData.append('action', 'process_csv_upload');

        $.ajax({
            url: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>', // AJAX URL
            type: 'POST',
            data: formData,
            action: 'process_csv',
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.success) {
                    alert(response.data.message); // Display success message
                    location.reload(); // Reload the page
                } else {
                    alert(response.data.message); // Display error message
                }
            },
            error: function (xhr, status, error) {
                $('#csv-upload-status').html('<p style="color: red;">Error: ' + error + '</p>');
            }
        });
    });
});


</script>
<?php }
add_action('wp_ajax_process_csv_upload', 'process_csv_upload'); 
add_action('wp_ajax_nopriv_process_csv_upload', 'process_csv_upload'); // For non-logged-in users
function process_csv_upload() {
    
    global $wpdb;
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        wp_die('<p style="color: red;">File upload failed. Please try again.</p>');
    }
    $file_ext = pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION);
    if (strtolower($file_ext) !== 'csv') {
        wp_send_json_error(['message' => 'Invalid file format. Please upload a valid CSV file.']); die();
    }
    $file = $_FILES['csv_file']['tmp_name'];
    $csv_data = array_map('str_getcsv', file($file));
    $headers = array_shift($csv_data); 
    $uploaded_data = [];
    foreach ($csv_data as $row) {
        $uploaded_data[] = array_combine($headers, $row);
    }
    $table_name = $wpdb->prefix . 'csv_data';
    $component_map = [];
    $custom_qty = "{$wpdb->prefix}custom_qty";
    $wpdb->query("TRUNCATE TABLE $custom_qty");
    $merged_array_instock = [];
    $merged_array_outstock = [];
    $meta_key = '_components_data';
    foreach ($uploaded_data as $new_item) {
        $component = $new_item['Components'];
        $qty = $new_item['Available Now'];
        $on_water = $new_item['On Water (less than 6 weeks)'];
        $in_production  = $new_item['In Production (6-14 weeks)'];
        $up = insert_qty($qty,$component,$on_water,$in_production);
        if($qty >= 1) {
                $search_value = $component;
                $meta_key = $meta_key;
                $search_value = esc_sql($search_value);
                $query = "
                SELECT post_id
                FROM {$wpdb->postmeta}
                WHERE meta_key = '{$meta_key}'
                AND meta_value LIKE '%{$search_value}%'
                ";
                $results = $wpdb->get_results($query, ARRAY_A);

                if (!empty($results)) 
                {   $all_users = array_column($results, 'post_id');
                    $merged_array_instock = array_merge($merged_array_instock, $all_users);
                    $merged_array_instock = array_values(array_unique($merged_array_instock));
                }

        }
        else if( ($qty == 0 || $qty == '' ) &&  ($on_water == 0 || $on_water == '')){
            $meta_key = '_components_data';
            $search_value = esc_sql($component);
            $query = "
            SELECT post_id
            FROM {$wpdb->postmeta}
            WHERE meta_key = '{$meta_key}'
            AND meta_value LIKE '%{$search_value}%'
            ";
            $results = $wpdb->get_results($query, ARRAY_A);
            if (!empty($results)) {
                $all_users = array_column($results, 'post_id');
                $merged_array_outstock = array_merge($merged_array_outstock, $all_users);
                $merged_array_outstock = array_values(array_unique($merged_array_outstock));                    
            }
        }
        $component_map[$component] = $new_item;
       
    } /* end of for each loop */

    $filter_instock = array_diff($merged_array_instock, $merged_array_outstock);
    if (!empty($filter_instock)) {
            $placeholders = implode(',', array_fill(0, count($filter_instock), '%d'));

                $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$wpdb->prefix}postmeta 
                        SET meta_value = 'instock' 
                        WHERE meta_key = '_stock_status' 
                        AND post_id IN ($placeholders)", 
                        ...$filter_instock
                    )
                );

    }
    if (!empty($merged_array_outstock)) {
        $placeholders = implode(',', array_fill(0, count($merged_array_outstock), '%d'));
        $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$wpdb->prefix}postmeta 
                        SET meta_value = 'outofstock' 
                        WHERE meta_key = '_stock_status' 
                        AND post_id IN ($placeholders)", 
                        ...$merged_array_outstock
                    )
                );
            }

    $updated_json = json_encode(array_values($component_map));
    if($updated_json  === '[false]') {
        wp_send_json_error(['message' => 'No updates found. The uploaded CSV matches the existing data.']); die();
    
    }
    $wpdb->query("UPDATE $table_name SET status = 'inactive' WHERE status = 'active'");
    $insert_result = $wpdb->insert($table_name, [
        'json' => $updated_json,
        'status' => 'active',
        'created_date' => current_time('mysql'),
    ]);
    if ($insert_result === false) {
        wp_send_json_error(['message' => 'Failed to insert the new record into the database.']);
    } else {
        wp_send_json_success(['message' => 'CSV uploaded and data updated successfully.']);
    }

}
function display_csv_data_table() {
    global $wpdb;
    $current_user = wp_get_current_user();
    $table_name = $wpdb->prefix . 'csv_data';

    // Pagination setup
    $items_per_page = 20;
    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $offset = ($paged - 1) * $items_per_page;

    // Get total items count for pagination
    $total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'active'");

    // Fetch current page items
    $json_result = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC LIMIT 1");

    ?>
    <style> 
    #csv-data-table thead th {
        color: #fff;
        background: #2289cd;
        position: sticky;
        top: 32px;
    }
    button.remove_in_all {
        cursor: pointer;
        background: none;
        border: none;
    }

    .pagination-style {
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        padding: 10px 0;
        font-family: sans-serif;
    }

    .pagination-style a,
    .pagination-style span {
        padding: 6px 10px;
        border: 1px solid #ccc;
        color: #333;
        text-decoration: none;
        border-radius: 4px;
        font-size: 14px;
        background: #f9f9f9;
        transition: all 0.2s ease;
    }

    .pagination-style a:hover {
        background: #007cba;
        color: #fff;
        border-color: #007cba;
    }

    .pagination-style .current-page {
        background: #007cba;
        color: #fff;
        border-color: #007cba;
        font-weight: bold;
        cursor: default;
    }

    .pagination-style .dots {
        pointer-events: none;
        color: #888;
        border: none;
        background: transparent;
        padding: 0 5px;
    }

    .pagination-style a.current {
        background: #007cba;
        color: #fff;
        border-color: #007cba;
        font-weight: bold;
        cursor: default;
    }

    #search-results-container {
        display: none;
        margin-top: 20px;
    }

    #search-results-container table {
        width: 100%;
    }

    </style>

    <div class="wrap">
        <h1>Component Data</h1>
        <div id="csv-download-status"></div>

        <input type="text" id="csv-search" placeholder="Search by Component, Price, Availability..." style="margin-bottom: 5px; padding: 5px; width: 400px;">
        
        <!-- Container for search results -->
        <div id="search-results-container">
            <h3>Search Results:</h3>
            <table id="search-results-table" class="widefat striped"></table>
        </div>

        <div id="pagination-container">
            <button id="csv-download-btn" class="button button-primary" style="float:right">Download Sample CSV</button>
            <button id="export-csv-button" class="button button-primary" style="float:right; margin-right:10px;">Export as CSV</button>

            <table id="csv-data-table" class="widefat striped" style="margin-top:0px; width: 100%;">
                <thead>
                    <tr>
                        <th>Component</th>
                        <th>Can we ship?</th>
                        <th>Available Now</th>
                        <th>On Water</th>
                        <th>In Production</th>
                        <th>Case Pack</th>
                        <th>Weight/Carton</th>
                        <th>Carton L</th>
                        <th>Carton W</th>
                        <th>Carton H</th>
                        <th>Dimensional Weight</th>
                        <th>Price</th>
                        <?php if ($current_user->user_email == 'solutiondev999@gmail.com') : ?>
                        <th>Active Products</th>
                        <th>Action</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($json_result) {
                        $data = json_decode($json_result->json, true);

                        if (is_array($data)) {
                            $paged_data = array_slice($data, $offset, $items_per_page);
                            foreach ($paged_data as $item) {
                                $component = $item['Components'] ?? '';
                                $formatted_price = wc_price($item['Price'] ?? 0);
                                $qty = intval($item['Available Now']);
                                $available_now = get_qty_by_component_forcsv($component);
                                $on_water = get_qty_by_component_forcsv_2($component);
                                $in_production = $item['In Production (6-14 weeks)'] ?? '';

                                if ($current_user->user_email === 'solutiondev999@gmail.com') {
                                    $search_value = esc_sql($component);
                                    $meta_key = '_components_data';
                                    $query = "
                                        SELECT post_id
                                        FROM {$wpdb->postmeta}
                                        WHERE meta_key = '{$meta_key}'
                                        AND meta_value LIKE '%{$search_value}%'
                                    ";
                                    $result_ids = $wpdb->get_col($query);
                                    $merged_array_outstock = implode(',', array_unique($result_ids));
                                }
                                ?>
                                <tr>
                                    <td><?php echo esc_html($component); ?></td>
                                    <td><?php echo esc_html($item['Can we ship?'] ?? ''); ?></td>
                                    <td><?php echo esc_html($available_now); ?></td>
                                    <td><?php echo esc_html($on_water); ?></td>
                                    <td><?php echo esc_html($in_production); ?></td>
                                    <td><?php echo esc_html($item['Case Pack'] ?? ''); ?></td>
                                    <td><?php echo esc_html($item['Weight per Carton (LB)'] ?? ''); ?></td>
                                    <td><?php echo esc_html($item['Carton L (in)'] ?? ''); ?></td>
                                    <td><?php echo esc_html($item['Carton W (in)'] ?? ''); ?></td>
                                    <td><?php echo esc_html($item['Carton H (in)'] ?? ''); ?></td>
                                    <td><?php echo esc_html($item['Dimensional Weight'] ?? ''); ?></td>
                                    <td><?php echo $formatted_price; ?></td>
                                    <?php if ($current_user->user_email === 'solutiondev999@gmail.com') : ?>
                                        <td><?php echo esc_html($merged_array_outstock); ?></td>
                                        <td class="remove_button">
                                            <?php if(isset($merged_array_outstock) && !empty($merged_array_outstock)) : ?>
                                                <button class="remove_in_all" data-componets="<?php echo esc_attr($component); ?>" data-item-id="<?php echo esc_attr($merged_array_outstock); ?>">
                                                    <img src="https://startex.us9.cdn-alpha.com/wp-content/uploads/2025/05/trash-1.webp" width="20px">
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                                <?php
                            }
                        } else {
                            echo '<tr><td colspan="14">Invalid data format.</td></tr>';
                        }
                    } else {
                        echo '<tr><td colspan="14">No active data found.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="tablenav bottom" id="pagination-links">
            <div class="tablenav-pages pagination-style" style="float: none; text-align:center !important">
                <?php
                if (isset($data) && is_array($data)) {
                    $total_pages = ceil(count($data) / $items_per_page);
                    $page_url = admin_url('admin.php?page=csv-upload');
                    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

                    if ($total_pages > 1) {
                        if ($paged > 1) {
                            $prev_page = $paged - 1;
                            echo '<a class="prev" href="' . esc_url(add_query_arg('paged', $prev_page, $page_url)) . '">&laquo; Prev</a> ';
                        }

                        for ($i = 1; $i <= $total_pages; $i++) {
                            if ($i == 1 || $i == $total_pages || abs($paged - $i) <= 2) {
                                $current = $paged == $i ? ' class="current"' : '';
                                echo '<a' . $current . ' href="' . esc_url(add_query_arg('paged', $i, $page_url)) . '">' . $i . '</a> ';
                            } elseif ($i == 2 && $paged > 4 || $i == $total_pages - 1 && $paged < $total_pages - 3) {
                                echo '... ';
                            }
                        }

                        if ($paged < $total_pages) {
                            $next_page = $paged + 1;
                            echo '<a class="next" href="' . esc_url(add_query_arg('paged', $next_page, $page_url)) . '">Next &raquo;</a>';
                        }
                    }
                }
                ?>
            </div>
        </div>

    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('csv-search');
        const resultsContainer = document.getElementById('search-results-container');
        const resultsTable = document.getElementById('search-results-table');
        const paginationContainer = document.getElementById('pagination-container');
        const paginationLinks = document.getElementById('pagination-links');

        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();

            if (query === '') {
                resultsContainer.style.display = 'none';
                paginationContainer.style.display = 'block';
                paginationLinks.style.display = 'block';
                return;
            }

            paginationContainer.style.display = 'none';
            paginationLinks.style.display = 'none';
            resultsContainer.style.display = 'block';

            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_all_csv_data_search'
                },
                success: function (response) {
                    if (response.success) {
                        const allData = response.data.items;
                        const currentUserEmail = response.data.user_email;

                        const filteredData = allData.filter(item => {
                            const component = item.component ? item.component.toLowerCase() : '';
                            const canShip = item.can_ship ? item.can_ship.toLowerCase() : '';
                            const availableNow = item.available_now ? item.available_now.toString().toLowerCase() : '';
                            const onWater = item.on_water ? item.on_water.toString().toLowerCase() : '';
                            const inProduction = item.in_production ? item.in_production.toLowerCase() : '';
                            const casePack = item.case_pack ? item.case_pack.toLowerCase() : '';
                            const weight = item.weight ? item.weight.toLowerCase() : '';
                            const cartonL = item.carton_l ? item.carton_l.toLowerCase() : '';
                            const cartonW = item.carton_w ? item.carton_w.toLowerCase() : '';
                            const cartonH = item.carton_h ? item.carton_h.toLowerCase() : '';
                            const dimWeight = item.dim_weight ? item.dim_weight.toLowerCase() : '';
                            const price = item.price ? item.price.toString().toLowerCase() : '';
                            const activeProducts = item.active_products ? item.active_products.toLowerCase() : '';

                            return component.includes(query) || canShip.includes(query) || 
                                   availableNow.includes(query) || onWater.includes(query) || 
                                   inProduction.includes(query) || casePack.includes(query) || 
                                   weight.includes(query) || cartonL.includes(query) || 
                                   cartonW.includes(query) || cartonH.includes(query) || 
                                   dimWeight.includes(query) || price.includes(query) || 
                                   activeProducts.includes(query);
                        });

                        resultsTable.innerHTML = '';

                        if (filteredData.length === 0) {
                            resultsTable.innerHTML = '<tr><td colspan="14">No results found for "' + query + '"</td></tr>';
                            return;
                        }

                        let headerHTML = '<thead><tr><th>Component</th><th>Can we ship?</th><th>Available Now</th><th>On Water</th><th>In Production</th><th>Case Pack</th><th>Weight/Carton</th><th>Carton L</th><th>Carton W</th><th>Carton H</th><th>Dimensional Weight</th><th>Price</th>';
                        if (currentUserEmail === 'solutiondev999@gmail.com') {
                            headerHTML += '<th>Active Products</th><th>Action</th>';
                        }
                        headerHTML += '</tr></thead>';
                        resultsTable.innerHTML = headerHTML;

                        let bodyHTML = '<tbody>';
                        filteredData.forEach(item => {
                            bodyHTML += '<tr>';
                            bodyHTML += '<td>' + (item.component || '') + '</td>';
                            bodyHTML += '<td>' + (item.can_ship || '') + '</td>';
                            bodyHTML += '<td>' + (item.available_now || '') + '</td>';
                            bodyHTML += '<td>' + (item.on_water || '') + '</td>';
                            bodyHTML += '<td>' + (item.in_production || '') + '</td>';
                            bodyHTML += '<td>' + (item.case_pack || '') + '</td>';
                            bodyHTML += '<td>' + (item.weight || '') + '</td>';
                            bodyHTML += '<td>' + (item.carton_l || '') + '</td>';
                            bodyHTML += '<td>' + (item.carton_w || '') + '</td>';
                            bodyHTML += '<td>' + (item.carton_h || '') + '</td>';
                            bodyHTML += '<td>' + (item.dim_weight || '') + '</td>';
                            bodyHTML += '<td>' + (item.price || '') + '</td>';
                            
                            if (currentUserEmail === 'solutiondev999@gmail.com') {
                                bodyHTML += '<td>' + (item.active_products || '') + '</td>';
                                if (item.active_products && item.active_products.length > 0) {
                                    bodyHTML += '<td class="remove_button"><button class="remove_in_all" data-componets="' + item.component + '" data-item-id="' + item.active_products + '"><img src="https://startex.us9.cdn-alpha.com/wp-content/uploads/2025/05/trash-1.webp" width="20px"></button></td>';
                                } else {
                                    bodyHTML += '<td></td>';
                                }
                            }
                            
                            bodyHTML += '</tr>';
                        });
                        bodyHTML += '</tbody>';
                        resultsTable.innerHTML += bodyHTML;
                    } else {
                        resultsTable.innerHTML = '<tr><td>Error loading search data</td></tr>';
                    }
                },
                error: function () {
                    resultsTable.innerHTML = '<tr><td>Error loading search data</td></tr>';
                }
            });
        });
    });

    jQuery(document).ready(function($) {
        $(document).on('click', '.remove_in_all', function() {
            var componentName = $(this).data('componets');
            var productIds = $(this).data('item-id');
            
            if (!componentName || productIds === undefined) {
                alert('Missing component or product IDs!');
                return;
            }

            if (confirm("Are you sure you want to remove this component from all products?")) {
                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'each_remove_component_entry',
                        product_ids: productIds,
                        component_name: componentName
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Component removed from products:\n' + response.data.results.map(function(r) {
                                return 'Product ' + r.product_id + ' index ' + r.removed_index;
                            }).join('\n'));
                            location.reload();
                        } else {
                            alert('Removal failed: ' + response.data.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('AJAX error: ' + error);
                    }
                });
            }
        });

        $('#csv-download-btn').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this).prop('disabled', true).text('Processing...');
            $.post(ajaxurl, { action: 'download_csv_file' }, function(response) {
                if (response.success) {
                    $('<a>')
                        .attr('href', response.data.url)
                        .attr('download', response.data.filename)
                        .appendTo('body')[0].click();
                } else {
                    alert('Download failed.');
                }
                $btn.prop('disabled', false).text('Download Sample CSV');
            });
        });

        $('#export-csv-button').click(function() {
            $.post(ajaxurl, { action: 'export_json_to_csv' }, function(response) {
                if (response.success) {
                    $('<a>')
                        .attr('href', response.data.csv_url)
                        .attr('download', 'exported_data.csv')
                        .appendTo('body')[0].click();
                } else {
                    alert('No active records found.');
                }
            });
        });
    });
    </script>
    <?php
}

// Add this AJAX handler
add_action('wp_ajax_get_all_csv_data_search', 'get_all_csv_data_search_callback');
add_action('wp_ajax_nopriv_get_all_csv_data_search', 'get_all_csv_data_search_callback');

function get_all_csv_data_search_callback() {
    global $wpdb;
    $current_user = wp_get_current_user();
    $table_name = $wpdb->prefix . 'csv_data';

    $json_result = $wpdb->get_row("SELECT json FROM $table_name WHERE status = 'active' ORDER BY created_date DESC LIMIT 1");
    $items = [];

    if ($json_result) {
        $data = json_decode($json_result->json, true);

        if (is_array($data)) {
            foreach ($data as $item) {
                $component = $item['Components'] ?? '';
                $price = $item['Price'] ?? 0;
                $available_now = get_qty_by_component_forcsv($component);
                $on_water = get_qty_by_component_forcsv_2($component);
                $in_production = $item['In Production (6-14 weeks)'] ?? '';
                $active_products = '';

                if ($current_user->user_email === 'solutiondev999@gmail.com') {
                    $search_value = esc_sql($component);
                    $meta_key = '_components_data';
                    $query = "
                        SELECT post_id
                        FROM {$wpdb->postmeta}
                        WHERE meta_key = '{$meta_key}'
                        AND meta_value LIKE '%{$search_value}%'
                    ";
                    $result_ids = $wpdb->get_col($query);
                    $active_products = implode(',', array_unique($result_ids));
                }

                $items[] = [
                    'component' => $component,
                    'can_ship' => $item['Can we ship?'] ?? '',
                    'available_now' => $available_now,
                    'on_water' => $on_water,
                    'in_production' => $in_production,
                    'case_pack' => $item['Case Pack'] ?? '',
                    'weight' => $item['Weight per Carton (LB)'] ?? '',
                    'carton_l' => $item['Carton L (in)'] ?? '',
                    'carton_w' => $item['Carton W (in)'] ?? '',
                    'carton_h' => $item['Carton H (in)'] ?? '',
                    'dim_weight' => $item['Dimensional Weight'] ?? '',
                    'price' => $price,
                    'active_products' => $active_products
                ];
            }
        }
    }

    wp_send_json_success([
        'items' => $items,
        'user_email' => $current_user->user_email
    ]);
}
function handle_csv_download() {
            $file_path = ABSPATH . 'wp-content/uploads/sample.csv';
            if (file_exists($file_path)) {
                wp_send_json_success(array(
                    'url' => content_url('uploads/sample.csv'),
                    'filename' => 'sample.csv'
                ));
            } else {
                wp_send_json_error();
            }
        }
add_action('wp_ajax_download_csv_file', 'handle_csv_download');
function export_json_to_csv() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'csv_data'; 
    $status = 'active';
    $last_active_record = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT json FROM $table_name WHERE status = %s ORDER BY created_date DESC LIMIT 1",
            $status
        )
    );

    if ($last_active_record) {
        $json_data = json_decode($last_active_record->json, true);

        if ($json_data) {
            $csv_file = tempnam(sys_get_temp_dir(), 'export_') . '.csv';
            $csv_handle = fopen($csv_file, 'w');
        

            $header = [
                'Components', 
                'Can we ship?',
                'Available Now',   
                'On Water (less than 6 weeks)',                  
                'In Production (6-14 weeks)',       
                'Case Pack', 
                'Weight per Carton (LB)', 
                'Carton L (in)', 
                'Carton W (in)', 
                'Carton H (in)', 
                'Dimensional Weight',
                'Price'
            ];
            fputcsv($csv_handle, $header);
            $rows = array_map(function($row) {
                // $purchased_qty = get_purchase_count($row['Components']);
                $p_q = get_qty_by_component_forcsv($row['Components']);
                $purchased_qty  = intval($row['Available Now']) - intval($p_q);
                if(!empty($row['Components']))
                 {
                return [
                    $row['Components'],
                    $row['Can we ship?'],
                    get_qty_by_component_forcsv_1($row['Components']),
                    get_qty_by_component_forcsv_2($row['Components']),
                    $row['In Production (6-14 weeks)'],
                    $row['Case Pack'],
                    $row['Weight per Carton (LB)'],
                    $row['Carton L (in)'],
                    $row['Carton W (in)'],
                    $row['Carton H (in)'],
                    $row['Dimensional Weight'],
                    $row['Price']
                ];
            }
            }, $json_data);
            array_walk($rows, function($csv_row) use ($csv_handle) {
                if(is_array($csv_row))
                {
                fputcsv($csv_handle, $csv_row);
                }
            });

            fclose($csv_handle);
            $csv_url = 'data:text/csv;base64,' . base64_encode(file_get_contents($csv_file));
            unlink($csv_file); 
            wp_send_json_success(['csv_url' => $csv_url]);
        } else {
            wp_send_json_error('Invalid JSON data.');
        }
    } else {
        wp_send_json_error('No active records found.');
    }
}
add_action('wp_ajax_export_json_to_csv', 'export_json_to_csv');
add_action('wp_ajax_nopriv_export_json_to_csv', 'export_json_to_csv');
add_action('admin_enqueue_scripts', 'enqueue_csv_upload_scripts');
function enqueue_csv_upload_scripts() {
    wp_enqueue_script('jquery');
}
function create_csv_data_table_in_theme() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'csv_data';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        json LONGTEXT NOT NULL,
        status VARCHAR(10) DEFAULT 'inactive',
        created_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('after_setup_theme', 'create_csv_data_table_in_theme');
function shipping_rules_section_callback() {
    echo '<p>' . esc_html__('Configure your shipping rules here.', 'your-text-domain') . '</p>';
}
function shipping_rule_weight_field_callback() {
    $options = get_option('shipping_rules_options');
    echo '<input type="number" name="shipping_rules_options[shipping_rule_weight]" value="' . esc_attr($options['shipping_rule_weight'] ?? '') . '" placeholder="Enter weight in LBS" />';
}
function shipping_rule_dimensional_weight_field_callback() {
    $options = get_option('shipping_rules_options');
    echo '<input type="number" name="shipping_rules_options[shipping_rule_dimensional_weight]" value="' . esc_attr($options['shipping_rule_dimensional_weight'] ?? '') . '" placeholder="Enter dimensional weight" />';
}
function shipping_rule_cartons_field_callback() {
    $options = get_option('shipping_rules_options');
    echo '<input type="number" name="shipping_rules_options[shipping_rule_cartons]" value="' . esc_attr($options['shipping_rule_cartons'] ?? '') . '" placeholder="Enter number of cartons" />';
}
function shipping_rule_shipping_rule_markup_field_callback() {
    $options = get_option('shipping_rules_options');
    echo '<input type="number" name="shipping_rules_options[shipping_rule_markup]" value="' . esc_attr($options['shipping_rule_markup'] ?? '') . '" placeholder="Enter Shipping Markup in %" />';
}

add_filter( 'woocommerce_product_data_tabs', 'add_custom_components_tab', 10, 1 );
function add_custom_components_tab( $tabs ) {
    $tabs['components_tab'] = array(
        'label'    => __( 'Components', 'your-text-domain' ),
        'target'   => 'components_product_data',
        'class'    => array(),
        'priority' => 21, 
    );
    return $tabs;
}

add_action( 'woocommerce_product_data_panels', 'add_custom_components_tab_content' );
function add_custom_components_tab_content() { ?>
            <style>
            .components-container {
                margin: 20px 0;
            }
            .components-table {
                width: 80%;
                border-collapse: collapse;
                margin-top: 10px;
                font-family: Arial, sans-serif;
            }
            .components-table th,
            .components-table td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
            }
            .components-table th {
                background-color: #f4f4f4;
                font-weight: bold;
            }
            .components-table input {
                width: calc(100% - 20px);
                padding: 8px;
                border: 1px solid #ccc;
                border-radius: 4px;
                font-size: 14px;
            }
            .components-table .remove-row {
                background-color: #f44336;
                color: white;
                border: none;
                padding: 5px 10px;
                border-radius: 4px;
                cursor: pointer;
            }
            .components-table .remove-row:hover {
                background-color: #d32f2f;
            }
            .add-row-container {
                text-align: right;
                margin-top: 10px;
            }
            .add-row-container .add-row {
                background-color: #007cba;
                color: white;
                border: none;
                padding: 10px 15px;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
            }
            .add-row-container .add-row:hover {
                background-color: #005a9e;
            }
        </style>
            <div id="components_product_data" class="panel woocommerce_options_panel">
                <div class="options_group">
                    <h2><?php _e( 'Product Components', 'woocommerce' ); ?></h2>
                    <table id="components-table" class="components-table">
                        <thead>
                            <tr>
                                <th><?php _e( 'Components', 'your-text-domain' ); ?></th>
                                <th><?php _e( 'Qty', 'your-text-domain' ); ?></th>
                                <th><?php _e( 'Actions', 'your-text-domain' ); ?></th> 
                            </tr>
                        </thead>
                        <tbody>
                        
                        </tbody>
                    </table>
                    <button type="button" class=" add-row"><?php _e( 'Add Component', 'woocommerce' ); ?></button>
                </div>
            </div>
            <style>
                
                .components-table th, .components-table td {
                        border: 1px solid #ddd;
                        padding: 8px;
                        text-align: left;
                    }
                .components-table th {
                        background-color: #f9f9f9;
                    }
                .components-table input {
                    font-size : 10px;
                width: 100% !important;
                
                }
                .components-table th {
                font-size: 10px;
                }
                .components-table td {
                    font-size: 10px;
                    
                    }
                .components-table {
                margin: 0 auto;
                width: 96%;
                border-collapse: collapse;
                margin-top: 10px;
                }

                /* General table styling for #components-table */
                #components-table {
                    width: 96%;
                    border-collapse: collapse;
                    margin-top: 20px;
                    margin-bottom: 20px;
                    table-layout: auto; /* Ensure the table doesn't stretch too wide */
                    overflow-x: auto;  /* Enable horizontal scroll if needed */
                    display: block;    /* Make table block-level so scrolling works */
                }

                /* Style for table headers */
                #components-table th, #components-table td {
                    padding: 15px;
                    text-align: left;
                    border: 1px solid #ddd;
                    word-wrap: break-word;  /* Ensure text wraps properly */
                    white-space: normal;    /* Allow text to break into multiple lines */
                }

                /* Header styling */
                #components-table th {
                    background-color: #f4f4f4;
                    font-weight: bold;
                }

                /* Table row styling on hover */
                #components-table tr:hover {
                    background-color: #f1f1f1;
                }

                    /* Optional: Add responsiveness for smaller screens */
                    @media (max-width: 768px) {
                        #components-table th, #components-table td {
                            font-size: 12px;
                            padding: 8px;
                        }
                    }

                    /* Add horizontal scroll for smaller screen sizes */
                    @media (max-width: 768px) {
                        #components-table {
                            overflow-x: scroll;
                        }
                    }

                </style>

    <script>
    var pid = '0';
        jQuery(document).ready(function ($) {
            $('.add-row').on('click', function () {
                const index = $('#components-table tbody tr').length;
                const newRow = `
                    <tr>
                        <td><input type="text" name="components[` + index + `][component]" placeholder="Component"></td>
                        <td><input type="text" name="components[` + index + `][qty]" placeholder="Quantity"></td>
                      
                        <td><span class=" remove-row remove_component_button" data-item-id="`+ pid+`" data-index="` + index + `">Remove</span></td>
                    </tr>
                `;

                $('#components-table tbody').append(newRow);
            });


    jQuery(document).on('click', '.remove_component_button', function () {
    var productId = jQuery(this).data('item-id');
    var index = jQuery(this).data('index');
    if(productId == 0 )
    {
        var row = jQuery(this).closest('tr'); // Find the closest table row
            row.remove(); // Remove the row from the table
    }
    else
    {
                    if (confirm("Are you sure you want to remove this component?")) {
                        jQuery.ajax({
                            url: '<?php echo admin_url('admin-ajax.php'); ?>',
                            type: 'POST',
                            data: {
                                action: 'remove_component_entry',
                                product_id: productId,
                                index: index
                            },
                            success: function (response) {
                                if (response.success) {
                                    alert(response.data.message);
                                    $(this).closest('tr').remove();
                                    location.reload(); // Reload the page to reflect changes
                                } else {
                                    alert(response.data.message);
                                }
                            },
                            error: function () {
                                alert("An error occurred. Please try again.");
                            }
                        });
                    }
    }
});

        });
    </script>
    <?php
}

add_action( 'woocommerce_process_product_meta', 'save_custom_components_data' );
function save_custom_components_data( $post_id ) {
    if ( isset( $_POST['components'] ) && is_array( $_POST['components'] ) ) {
        update_post_meta( $post_id, '_components_data', $_POST['components'] );
    }
}
add_action( 'woocommerce_product_data_panels', 'load_saved_components_data' );
add_action( 'woocommerce_product_data_panels', 'load_saved_components_data' );
function load_saved_components_data() {
    global $post;
    $components = get_post_meta( $post->ID, '_components_data', true );
    if ( ! empty( $components ) && is_array( $components ) ) {
        ?>
        <script>
            jQuery(document).ready(function ($) {
            var pids = '<?php echo  $post->ID; ?>';
            const components = <?php echo wp_json_encode( $components ); ?>;
            $.each(components, function (index, component) {
                let qty = (typeof component.qty !== 'undefined') ? component.qty : 0;

             const newRow = `
                <tr>
                    <td><input type="text" name="components[` + index + `][component]" value="` + component.component + `" placeholder="Component"></td>
                    <td><input type="text" name="components[` + index + `][qty]" value="` + qty + `" placeholder="Quantity"></td>
                    <td><span type="button" class=" remove-row remove_component_button" data-item-id="`+pids+`" data-index="` + index + `">Remove</span></td>
                </tr>
            `;
           $('#components-table tbody').append(newRow);
    });
            });
        </script>
        <?php
    }
}

add_action('wp_ajax_remove_component_entry', 'ajax_remove_component_entry');
add_action('wp_ajax_nopriv_remove_component_entry', 'ajax_remove_component_entry');

function ajax_remove_component_entry() {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $remove_index = isset($_POST['index']) ? intval($_POST['index']) : -1;
    if ($product_id > 0 && $remove_index >= 0) {
        $result = remove_component_entry($product_id, $remove_index);
        if ($result) {
            wp_send_json_success(['message' => 'Entry removed successfully.']);
        } else {
            wp_send_json_error(['message' => 'Failed to remove entry.']);
        }
    } else {
        wp_send_json_error(['message' => 'Invalid product ID or index.']);
    }
    wp_die(); 
}

function remove_component_entry($product_id, $remove_index) {
    $components_data = get_post_meta($product_id, '_components_data', true);
    if (!empty($components_data)) {
        $components_data = maybe_unserialize($components_data);
        if (isset($components_data[$remove_index])) {
            unset($components_data[$remove_index]);
            $components_data = array_values($components_data);
            update_post_meta($product_id, '_components_data', $components_data);

            return true;
        }
    }

    return false; 
}

// Shipping Markup function
add_action( 'woocommerce_package_rates', 'set_total_weight_for_cart', 999, 2 );
function set_total_weight_for_cart( $rates, $package ) {
    $total_weight = 0;
    $resultArray = [];
    $filteredContents = array_filter($package['contents'], function ($item) {
        return !empty($item['components']);
    });
    $newComponentsQuantity = !empty($filteredContents)
        ? array_column($filteredContents, 'quantity', 'components')
        : [];
   $newComponents = array_column($package['contents'], 'components');

if(isset($newComponents)  && !empty($newComponentsQuantity))
{
$output = array_map(function($items, $quantity) {
    return array_map(function($item) use ($quantity) {
        $t = $quantity * $item['qty'];
        $remainder = $t % $item['case_pack']; // Calculate remainder
   
            if ($remainder != 0) { 
                $resultArray[] = $item['component'];
            }
        return [
            'component' => $item['component'],
            'item_qty' => $quantity,
            'quantity' => $quantity * $item['qty'],
            'qty' => $item['qty'],
            'case_pack' => $item['case_pack'],
            'weight_per_line_item' => $item['weight_per_line_item'],
            'dim_per_line_item' => $item['dim_per_line_item'],
            'total_cartons' => ceil($t / $item['case_pack']),
            'total_weight' => ceil($t / $item['case_pack']) * $item['weight_per_line_item'],
            'total_dm_weight' => ceil($t / $item['case_pack']) * $item['dim_per_line_item'],
            'can_weship' => $item['can_weship'],
            'valid_components' => $resultArray, // Store valid components in the array
        ];
    }, $items);
}, $newComponents, $newComponentsQuantity);

    $flattened = array_merge(...array_map('array_values', $output));
    $grouped = [];
    foreach ($flattened as $item) {
        if (!isset($grouped[$item['component']])) {
            $grouped[$item['component']] = $item;
        } else {
            // Merge the matching component, summing quantities and updating totals
            $grouped[$item['component']]['quantity'] += $item['quantity'];
            $qty =  $grouped[$item['component']]['quantity'] + $item['quantity'];
            if( $grouped[$item['component']]['quantity'] > 0 )
            {
            $grouped[$item['component']]['total_cartons'] =  ceil($grouped[$item['component']]['quantity'] /  $item['case_pack'] );
            $grouped[$item['component']]['total_weight'] = ceil($grouped[$item['component']]['quantity']  / $item['case_pack']) * $item['weight_per_line_item'];
            
            
            $grouped[$item['component']]['total_dm_weight']=  ceil($grouped[$item['component']]['quantity']  / $item['case_pack']) * $item['dim_per_line_item'];

            $t =  $qty;
            $remainder = $t % $item['case_pack']; // Calculate remainder
       
                if ($remainder != 0) { 
                    $resultArray[] = $item['component'];
                }
            $grouped[$item['component']]['valid_components'] = $resultArray;
            }


          
        }
    }

    $result = array_values($grouped);
    $total_weight = array_sum(array_column($result, 'total_weight'));
    $quantity_total = array_sum($newComponentsQuantity);
    $cart_item_count =$quantity_total;
    if (isset($package['contents'])) {
        $individual_item_weight = $total_weight / $cart_item_count;
    
        array_walk($package['contents'], function(&$cart_item) use ($individual_item_weight) {
            $cart_item['data']->set_weight($individual_item_weight); // Set each item's weight
        });
    }
    
}

$total_cartons = array_sum(array_column($result, 'total_cartons'));
$total_weight = array_sum(array_column($result, 'total_weight'));
$total_dm_weight = array_sum(array_column($result, 'total_dm_weight'));
$components_array = [
    'total_cartons' => $total_cartons,
    'total_weight' => $total_weight,
    'total_dm_weight' => $total_dm_weight,
];
return $rates;
}


function getModuloIfNotOne($t, $casePack,$component) {
    if ($casePack == 0) return;

    if ($t % $casePack === 0) {
        $resultArray[] = $component;
    }

}

// Import && Export Items  Componets
function custom_export_components_data() {
    if (ob_get_length()) {
        ob_end_clean();
    }

    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="components_data_export.csv"');

    $output = fopen('php://output', 'w');

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
    );
    $products = get_posts($args);

    $max_components = 0;
    $all_components_data = [];

    // Find max number of components
    foreach ($products as $product) {
        $components_data = get_post_meta($product->ID, '_components_data', true);
        if ($components_data) {
            $components = maybe_unserialize($components_data);
            $max_components = max($max_components, count($components));
            $all_components_data[$product->ID] = $components;
        }
    }

    // Dynamically generate headers
    $headers = ['SKU'];
    for ($i = 1; $i <= $max_components; $i++) {
        $headers[] = "Component $i";
        $headers[] = "Qty $i";
    }
    fputcsv($output, $headers);

    // Output data for each product
    foreach ($products as $product) {
        $sku = get_post_meta($product->ID, '_sku', true);
        $components = isset($all_components_data[$product->ID]) ? $all_components_data[$product->ID] : [];
        
        $row = [$sku];

        for ($i = 0; $i < $max_components; $i++) {
            $component = isset($components[$i]['component']) ? $components[$i]['component'] : '';
            $qty = isset($components[$i]['qty']) ? $components[$i]['qty'] : '';

            $row[] = $component;
            $row[] = $qty;
        }

        fputcsv($output, $row);
    }

    fclose($output);
    exit();
}

add_action('admin_post_export_components_data', 'custom_export_components_data', 999);
function custom_add_export_import_buttons() {
    global $typenow;
    if ($typenow === 'product') {
        ?>
      
         <script>
         document.getElementById('import_components_data_button').addEventListener('click', function() {
            document.getElementById('import_modal').style.display = 'block';
        });

        document.getElementById('close_import_modal').addEventListener('click', function() {
            document.getElementById('import_modal').style.display = 'none';
        });
        </script>
        <?php
    }
}
add_action('restrict_manage_posts', 'custom_add_export_import_buttons');

// Add the import button and form to the WordPress admin
function custom_import_button1() {
    ?>
    <div class="wrap">
        <h1>Components CSV Import</h1>
        <form id="csv-upload-form" method="post" enctype="multipart/form-data">
            <input type="file" name="import_file" id="import_file" />
            <button type="submit" class="button button-primary" id="upload_csv">Upload CSV</button>
        </form>
        <div id="import-status"></div>
     </div>

    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#csv-upload-form').submit(function(e) {
                e.preventDefault();
                var formData = new FormData(this);
                formData.append('action', 'custom_import_action');
                $('#import-status').html('<p>Processing your file...</p>');

                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                  
                    },
                    error: function(xhr, status, error) {
                        $('#import-status').html('<p>Error: ' + error + '</p>');
                    }
                });
            });
        });
    </script>
    <?php
}
function custom_import_button() {
  ?>  
  <div class="wrap">
    <h1>Components CSV Import</h1>
    <form id="csv-upload-form" method="post" enctype="multipart/form-data">
        <input type="file" name="import_file" id="import_file" accept=".csv" />
        <button type="submit" class="button button-primary" id="upload_csv">Upload CSV</button>
    </form>
    <div id="import-status"></div>
    <div id="csv-preview-modal" class="csv-modal" style="display:none">
    <div class="csv-modal-content">
        <!-- <span class="csv-modal-close">&times;</span> -->
        <h2 class="csv-modal-title">CSV Preview</h2>
        <div id="csv-preview-content" class="csv-preview-table"></div>
        <div class="csv-modal-buttons">
            <button id="confirm-upload" class="csv-button csv-confirm">Confirm Upload</button>
            <button id="cancel-upload" class="csv-button csv-cancel">Cancel</button>
        </div>
    </div>
</div>

</div>
<a href="<?php echo admin_url('admin-post.php?action=export_components_data'); ?>" class="button button-primary " style="float:right;" >Export Components Data</a>
<?php  echo get_products_with_components(); ?>
<style>
    /* Unique Modal Styling */
.csv-modal {
    display: none;
    /* position: fixed; */
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    /* background-color: rgba(0, 0, 0, 0.8); */
    justify-content: center;
    align-items:flex-start;
    display: flex;
}

.csv-modal-content {
    background-color: #fff;
    padding: 25px;
    width: 60%;
    max-height: 80vh;
    overflow-y: auto;
    border-radius: 10px;
    box-shadow: 0px 0px 15px rgba(0, 0, 0, 0.3);
    text-align: center;
    position: relative;
}

.csv-modal-title {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 15px;
}

.csv-modal-close {
    position: absolute;
    top: 10px;
    right: 15px;
    font-size: 24px;
    cursor: pointer;
    color: #ff0000;
    font-weight: bold;
}

.csv-modal-close:hover {
    color: #b30000;
}

/* Table Styling */
.csv-preview-table {
    max-height: 300px;
    overflow-y: auto;
    margin-bottom: 20px;
}

.csv-preview-table table {
    width: 100%;
    border-collapse: collapse;
}

.csv-preview-table th, 
.csv-preview-table td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}

.csv-preview-table th {
    background-color: #f4f4f4;
}

/* Buttons */
.csv-modal-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
}

.csv-button {
    padding: 10px 20px;
    font-size: 16px;
    border: none;
    cursor: pointer;
    border-radius: 5px;
}

.csv-confirm {
    background-color: #28a745;
    color: white;
}

.csv-confirm:hover {
    background-color: #218838;
}

.csv-cancel {
    background-color: #dc3545;
    color: white;
}

.csv-cancel:hover {
    background-color: #c82333;
}
</style>
<script>
jQuery(document).ready(function($) {
    var fileData = null; 

    $('#upload_csv').click(function(e) {
        e.preventDefault();

        var fileInput = $('#import_file')[0].files[0];

        if (!fileInput) {
            alert("Please select a CSV file before uploading.");
            return;
        }

        var fileName = fileInput.name;
        var fileExtension = fileName.split('.').pop().toLowerCase();
        if (fileExtension !== 'csv') {
            alert("Invalid file type. Please upload a CSV file.");
            $('#import_file').val(""); // Reset file input
            return;
        }

        var reader = new FileReader();
        reader.onload = function(e) {
            var csvData = e.target.result.trim();
            var rows = csvData.split("\n").map(row => row.trim()).filter(row => row); // Remove empty lines

            if (rows.length < 2) {
                alert("Invalid CSV format or empty data.");
                return;
            }

            var tableHtml = "<table><thead><tr>";

            // Headers
            var headers = rows[0].split(",").map(h => h.trim());
            headers.forEach(function(header) {
                tableHtml += "<th>" + (header || "Column") + "</th>";
            });
            tableHtml += "</tr></thead><tbody>";
            var maxRows = Math.min(rows.length, 10000); 
            for (var i = 1; i < maxRows; i++) {
                var cells = rows[i].split(",").map(c => c.trim());

                if (cells.every(cell => cell === "")) continue;

                while (cells.length < headers.length) {
                    cells.push("N/A"); 
                }

                tableHtml += "<tr>";
                cells.forEach(function(cell) {
                    tableHtml += "<td>" + (cell || "N/A") + "</td>"; 
                });
                tableHtml += "</tr>";
            }
            tableHtml += "</tbody></table>";

            $('#csv-preview-content').html(tableHtml); 
            $('#csv-preview-modal').fadeIn(); 
            fileData = new FormData($('#csv-upload-form')[0]);
        };

        reader.readAsText(fileInput);
    });

    // Close modal
    $('.csv-modal-close, #cancel-upload').click(function() {
        $('#csv-preview-modal').fadeOut();
    });

    // Confirm Upload
    $('#confirm-upload').click(function() {
        if (!fileData) {
            alert("No file selected.");
            return;
        }

        fileData.append('action', 'custom_import_action');

        $('#import-status').html('<p>Uploading your file...</p>');
        $('#csv-preview-modal').fadeOut();

        $.ajax({
            url: ajaxurl, // WordPress admin-ajax.php
            type: 'POST',
            data: fileData,
            contentType: false,
            processData: false,
            success: function(response) {

             var messageHtml = "<p style='color: green;'>" + response.data.message + "</p>";

if (response.data.missing_skus.length > 0) {
      messageHtml += "<p style='color: red;'><strong>Missing SKUs:</strong><br>" + 
        response.data.missing_skus.map(sku => "<span> #" + sku + " . Please add this  SKU to any product to avoid errors.</span>").join("<br>") +
        "</p>";
}

// Display updated SKUs in green
if (response.data.updated_skus.length > 0) {
    messageHtml += "<p style='color: green;'><strong>Updated SKUs:</strong><br>" + 
        response.data.updated_skus.map(sku => "<span>#" + sku + "  Component quanity updated successfully </span>").join("<br>") + 
        "</p>";
}
$('#import-status').html(messageHtml);

            },
            error: function(xhr, status, error) {
                $('#import-status').html('<p>Error: ' + error + '</p>');
            }
        });
    });
});

</script>
<?php 

}
function update_components_no_loops($existing_components, $new_components) {
    $result = [];

    foreach ($new_components as $component_data) {
        $result[] = [
            'component' => $component_data['component'],
            'qty'       => (string) $component_data['qty'], // Ensure quantity is saved as a string
        ];
    }

    return $result;
}


function custom_import_action_handler() { 

    if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== 0) {
        wp_send_json_error(['message' => 'Error uploading file.']);
    }

    $file = $_FILES['import_file']['tmp_name'];

    if (($handle = fopen($file, 'r')) === false) {
        wp_send_json_error(['message' => 'Failed to open file.']);
    }

    fgetcsv($handle); // Skip header row
    $csv_data = [];

    while (($row = fgetcsv($handle)) !== false) {
        $csv_data[] = array_map('sanitize_text_field', $row);
    }
    fclose($handle);

    if (empty($csv_data)) {
        wp_send_json_error(['message' => 'CSV is empty or incorrectly formatted.']);
    }

    $skus = array_column($csv_data, 0); // Extract all SKUs
    $product_ids = array_map('wc_get_product_id_by_sku', $skus); // Get Product IDs

    $missing_skus = [];
    $updated_skus = [];
    array_walk($csv_data, function($row) use ($product_ids, $skus, &$missing_skus, &$updated_skus) {
        $sku = $row[0];
        $index = array_search($sku, $skus);
        $product_id = $product_ids[$index];

        if (!$product_id) {
            $missing_skus[] = $sku; // Collect missing SKUs
            return;
        }

        $new_components = array_values(array_filter(array_map(function($i) use ($row) {
            return (!empty($row[$i]) && !empty($row[$i + 1])) ? [
                'component' => $row[$i],
                'qty'       => $row[$i + 1],
            ] : null;
        }, range(1, 20, 2))));

        if (!empty($new_components)) {
            $existing_components = get_post_meta($product_id, '_components_data', true);
            $existing_components = maybe_unserialize($existing_components);

            $updated_components = update_components_no_loops($existing_components, $new_components);

            if ($updated_components !== $existing_components) {
                update_post_meta($product_id, '_components_data', $updated_components);
                $updated_skus[] = $sku; // Collect updated SKUs
            }
        }
    });

    // Now return the response after ALL SKUs are processed
    wp_send_json_success([
        'message'       => 'Import completed!',
        'updated_skus'  => $updated_skus,
        'missing_skus'  => $missing_skus
    ]);
}
// Helper function to update components data
function update_components($existing_components, $new_components) {
    $existing_components = array_filter($existing_components, function($existing_component) use ($new_components) {
        return in_array($existing_component['component'], $new_components);
    });
    foreach ($new_components as $component) {
        if (!in_array($component, array_column($existing_components, 'component'))) {
            $existing_components[] = ['component' => $component];
        }
    }
    return $existing_components;
}


add_action('wp_ajax_custom_import_action', 'custom_import_action_handler');
// shipping markup handling functions
function add_fedex_shipping_markup( $rates, $package ) {
    $options = get_option('shipping_rules_options');
    $shipping_rule_markup = isset($options['shipping_rule_markup']) ? $options['shipping_rule_markup'] : 0;
    $markup = $shipping_rule_markup / 100;
    $rates = array_map(function($rate) use ($markup) {
        if ( 'flexible_shipping_fedex' === $rate->method_id ) {
            $rate->cost = $rate->cost + ( $rate->cost * $markup );
            // $rate->label .= ' (40% markup)';
        }
        return $rate;
    }, $rates);

    return $rates;
}
add_filter( 'woocommerce_package_rates', 'add_fedex_shipping_markup', 10, 2 );
add_action( 'woocommerce_admin_order_totals_after_shipping', 'add_custom_html_after_shipping_fee', 10, 1 );
function add_custom_html_after_shipping_fee( $order_id ) {
 cust_order($order_id);
}
function cust_order( $order_id ) {
    $total_weight = 0;
    $total_quantity = 0;
    $order = wc_get_order($order_id);
    $order_items = $order->get_items();
    $components_data = array_map(function($order_item) {
        $meta_data = $order_item->get_meta_data();
        $line_quantity = $order_item->get_quantity(); // Get the quantity of the main product
        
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
    $custom_html  ='<div class="gif"  style="
    float: left;
    font-weight: bold;
    text-align: left;" >';
    $custom_html .=  'Total Cartoon : '.$total_cartons.'</br>';
    $custom_html .=   'Total Weight : '. $total_weight.'</br>';
    $custom_html .=   'Total Dimensional Weight : '. $total_dimensional_weight.'</br>';
    $custom_html .='</div>';
    }
    echo $custom_html;
}

function insert_qty($qty,$component,$on_water,$in_production) {
    global $wpdb;
    $table_name = $wpdb->prefix."custom_qty";
    $insert_result = $wpdb->insert(
      $table_name,
        [
            'qty'          => $qty,
            'component'    => $component,
            'on_water'     => $on_water,
            'in_production' => $in_production, // Fixed key name
            'date_created' => current_time('mysql'),
        ],
        ['%d', '%s', '%d', '%d', '%s']  
    );


    if ($insert_result) {
       return true;
    } else {
      return false;
    } 
}
function update_or_insert_on_water($qty, $component) {

    global $wpdb;
    $existing_qty = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT on_water FROM {$wpdb->prefix}custom_qty WHERE component = %s",
            $component
        )
    );
    $qty = intval($qty);
    if ($existing_qty !== null) {
        $update_result = $wpdb->update(
            "{$wpdb->prefix}custom_qty",
            [
                'on_water' => $qty,  
                'date_created' => current_time('mysql'),  
            ],
            ['component' => $component],  
            ['%d', '%s'],  
            ['%s']  
        );
        if ($update_result !== false) {
          return true;
        } else {
          return false;
        }
    } 
}
function update_or_insert_qty($qty, $component) {

    global $wpdb;
    $existing_qty = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT qty FROM {$wpdb->prefix}custom_qty WHERE component = %s",
            $component
        )
    );

    if ($existing_qty !== null) {
        $update_result = $wpdb->update(
            "{$wpdb->prefix}custom_qty",
            [
                'qty' => $qty,  
                'date_created' => current_time('mysql'),  
            ],
            ['component' => $component],  
            ['%d', '%s'],  
            ['%s']  
        );

        if ($update_result !== false) {
          return true;
        } else {
          return false;
        }
    } else {

        $insert_result = $wpdb->insert(
            "{$wpdb->prefix}custom_qty",
            [
                'qty' => $qty,
                'on_water' => 0,
                'in_production'=>0,
                'component' => $component,
                'date_created' => current_time('mysql'),
            ],
            ['%d', '%s', '%s']  
        );

        if ($insert_result) {
           return true;
        } else {
          return false;
        }
    }
}
function get_qty_by_component_forcsv_2($component) {
    global $wpdb;
  
        $qty1 = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT on_water  FROM {$wpdb->prefix}custom_qty WHERE component = %s",
                $component
            )
        );
       
        return  intval($qty1->on_water);
    
    
}

function get_qty_min($component) {
    global $wpdb;
    $result = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT qty, on_water FROM {$wpdb->prefix}custom_qty WHERE component = %s",
            $component
        )
    );
    $qty = isset($result->qty) ? intval($result->qty) : PHP_INT_MAX;
    $on_water = isset($result->on_water) ? intval($result->on_water) : PHP_INT_MAX;
    return min($qty, $on_water);
}
function get_qty_by_component_forcsv_1($component) {
    global $wpdb;
    $qty = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT qty  FROM {$wpdb->prefix}custom_qty WHERE component = %s",
            $component
        )
    );
  $q= intval($qty->qty);
  if($q <= 0)
    {
        $qty1 = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT on_water  FROM {$wpdb->prefix}custom_qty WHERE component = %s",
                $component
            )
        );
       
        return  intval($qty1->on_water);
    }
    else
    {
        return  intval($qty->qty);
    }   
}
function get_qty_by_component_forcsv($component) {
    global $wpdb;
    $qty = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT qty  FROM {$wpdb->prefix}custom_qty WHERE component = %s",
            $component
        )
    );
    return  intval($qty->qty);
}

function get_qty_by_component($component,$cur_qty,$product_id) {
    global $wpdb;
    $qty = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT qty  FROM {$wpdb->prefix}custom_qty WHERE component = %s",
            $component
        )
    );

    $on_water = false;
    $q = intval($qty->qty);
    if( $q == 0 )
    {
        $on_waterqty = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT on_water FROM {$wpdb->prefix}custom_qty WHERE component = %s",
                $component
            )
        );  
        $new_qty1 = $on_waterqty->on_water - $cur_qty;
        if($new_qty1 < 0 )
        {
            $new_qty1 = 0; 
        }
        if($on_waterqty->on_water  == 0 &&  $new_qty1  == 0 )
        { 
            $on_water = false;
        }
        else
        {
            $on_water = true;
        }

    }
    if($on_water == true)
    {
        $new_qty = $on_waterqty->on_water - $cur_qty;
            if($new_qty < 0 )
            {
                $new_qty = 0; 
            }
          
            if( $q <= 0  &&  $new_qty <= 0 )
            {
                // echo "3";
                update_or_insert_on_water(0,$component);

                if($on_waterqty->on_water == 0  &&  $q == 0 )
                {
                set_product_out_of_stock($product_id);
                search_meta_custom_and_update_outof_stock('_components_data', $component);

                }
            }
            else
            { 
                update_or_insert_on_water($new_qty,$component);
            }
        }
    else
    {
        $new_qty =  $q - $cur_qty;
        if($new_qty < 0  )
        {
            $new_qty = 0; 
        }
        
        if($new_qty == 0 )
        {
        update_or_insert_qty(0,$component);
        $on_waterqty = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT on_water FROM {$wpdb->prefix}custom_qty WHERE component = %s",
                $component
            )
        );  

        if($on_waterqty->on_water == 0 )
        {
        set_product_out_of_stock($product_id);
        search_meta_custom_and_update_outof_stock('_components_data', $component);
        }
        }
        else
        {
        update_or_insert_qty($new_qty,$component);
        }
     }
     
    return true;
}


function set_product_backorder($product_id) {
    $product = wc_get_product($product_id);
    if ($product) {
        $product->set_backorders('yes'); // Allow backorders
        $product->set_stock_status('instock'); // Ensure p
        $product->save();
        return true;
    } else {
       return false;
           }
}
function set_product_out_of_stock($product_id) {
    $product = wc_get_product($product_id);
    if ($product) {
        $product->set_stock_status('outofstock');
        $product->save();
        $product->set_stock_quantity(0);
        $product->save();
        return true;
    } else {
       return false;
           }
}
function search_meta_custom_and_update_outof_stock($meta_key, $search_value) {

    global $wpdb;
    $product_id = 0;
    $meta_key = sanitize_key($meta_key);
    $search_value = esc_sql($search_value);
     $query = "
        SELECT post_id
        FROM {$wpdb->postmeta}
        WHERE meta_key = '{$meta_key}'
          AND meta_value LIKE '%{$search_value}%'
    ";
    $results = $wpdb->get_results($query, ARRAY_A);

    if (!empty($results)) {

        foreach ($results as $result) {

            $post_id_is = $result['post_id'];
            update_post_meta( (int) $post_id_is, '_stock_status', 'outofstock' );
        }
        return $results;
    }

    return 'n';
}


function search_meta_custom_and_update_backorder($meta_key, $search_value) {

    global $wpdb;
    $product_id = 0;
    $meta_key = sanitize_key($meta_key);
    $search_value = esc_sql($search_value);
     $query = "
        SELECT post_id
        FROM {$wpdb->postmeta}
        WHERE meta_key = '{$meta_key}'
          AND meta_value LIKE '%{$search_value}%'
    ";
    $results = $wpdb->get_results($query, ARRAY_A);

    if (!empty($results)) {

        foreach ($results as $result) {

            $post_id_is = $result['post_id'];
            update_post_meta($post_id_is, '_backorders', 'yes'); 
            update_post_meta($post_id_is, '_stock_status', 'onbackorder');
        }
        return $results;
    }

    return 'n';
}

function search_meta_custom_and_update_stock($meta_key, $search_value, $merged_array) {
    global $wpdb;
    $meta_key = sanitize_key($meta_key);
    $search_value = esc_sql($search_value);
    $query = "
        SELECT post_id
        FROM {$wpdb->postmeta}
        WHERE meta_key = '{$meta_key}'
          AND meta_value LIKE '%{$search_value}%'
    ";
    $results = $wpdb->get_results($query, ARRAY_A);

    if (!empty($results)) {
        array_walk($results, function($result) {
            $post_id = $result['post_id'];
            if (!empty($merged_array)) {            
                        if ($merged_array && !in_array($post_id,$merged_array)){
                            // echo 'out stock found ';
                        }else{

                                $product = wc_get_product($post_id);
                                if ($product) {
                                    $product->set_stock_status('instock');
                                    $product->set_stock_quantity(0);
                                    $product->save();
                                }
                        }
                }else{
                                $product = wc_get_product($post_id);
                                if ($product) {
                                    $product->set_stock_status('instock');
                                    $product->set_stock_quantity(0);
                                    $product->save();
                                }
                }


            if(empty($merged_array)){

            }
        });
    }
}
add_filter('woocommerce_add_to_cart_validation', 'validate_shared_components_custom_function', 10, 3);
function validate_shared_components_custom_function($passed, $product_id, $quantity) {
    $cart = WC()->cart->get_cart();

    // Retrieve the product's _components_data meta
    $components_data = get_post_meta($product_id, '_components_data', true);
    $components = array_map(function($component_entry) {
        return isset($component_entry['component']) ? $component_entry['component'] : null;
    }, $components_data);

    // Track total quantities for each component across all cart items
    $total_component_quantities = [];

    foreach ($cart as $cart_item) {
        $cart_product_id = $cart_item['product_id'];
        $cart_quantity = $cart_item['quantity'];

        // Retrieve components for the cart item
        $cart_components_data = get_post_meta($cart_product_id, '_components_data', true);
        if (is_array($cart_components_data)) {
            foreach ($cart_components_data as $component_entry) {
                if (isset($component_entry['component'])) {
                    $component = $component_entry['component'];
                    if (!isset($total_component_quantities[$component])) {
                        $total_component_quantities[$component] = 0;
                    }
                    $total_component_quantities[$component] += $cart_quantity;
                }
            }
        }
    }

    // Add the current quantity being added to the cart for the current product's components
    foreach ($components as $component) {
        if (!isset($total_component_quantities[$component])) {
            $total_component_quantities[$component] = 0;
        }
        $total_component_quantities[$component] += $quantity;
        $available_qty = get_qty_by_component_forcsv_1($component);
        if ($total_component_quantities[$component] > $available_qty) {
            wc_add_notice(
              __('Insufficient stock'.$component, 'your-text-domain'),
                'error'
            );
            return false;
        }
    }

    return $passed;
}

add_action('woocommerce_after_cart_item_quantity_update', 'validate_product_components_after_cart_update', 10, 3);
function validate_product_components_after_cart_update($cart_item_key, $new_quantity, $old_quantity) {
    $cart = WC()->cart->get_cart();
    if (isset($cart[$cart_item_key]['product_id'])) {
        $product_id = $cart[$cart_item_key]['product_id'];
        $components_data = get_post_meta($product_id, '_components_data', true);
        $total_component_quantities = [];

        foreach ($cart as $item_key => $cart_item) {
            $cart_product_id = $cart_item['product_id'];
            $cart_quantity = $cart_item['quantity'];
            $item_components_data = get_post_meta($cart_product_id, '_components_data', true);
            if (is_array($item_components_data)) {
                foreach ($item_components_data as $component_entry) {
                    if (isset($component_entry['component'])) {
                        $component = $component_entry['component'];
                        if (!isset($total_component_quantities[$component])) {
                            $total_component_quantities[$component] = 0;
                        }
                        $total_component_quantities[$component] += $cart_quantity;
                    }
                }
            }
        }
        foreach ($components_data as $component_entry) {
            if (isset($component_entry['component'])) {
                $component = $component_entry['component'];
                $available_qty = get_qty_by_component_forcsv_1($component);
                if ($total_component_quantities[$component] > $available_qty) {
                    wc_add_notice(
                        sprintf(
                            __('Insufficient stocks', 'your-text-domain'),
                            $component,
                            $available_qty,
                            $total_component_quantities[$component]
                        ),
                        'error'
                    );
                    WC()->cart->set_quantity($cart_item_key, $old_quantity);
                    return;
                }
            }
        }
    }
}

add_action('woocommerce_order_status_cancelled', 'handle_order_cancellation', 10, 1);
function handle_order_cancellation($order_id) {

    $order = wc_get_order($order_id);
    foreach ($order->get_items() as $item_id => $item) 
    {
        $product = $item->get_product();
        $product_id = $product->get_id();
        $quantity = $item->get_quantity();
        $components_data = get_post_meta($product->get_id(), '_components_data', true);
        if (!is_array($components_data) || empty($components_data)) {
                wc_add_notice(__('The product components are missing or invalid.', 'your-text-domain'), 'error');
                return; 
            }
    $components = array_map(function ($component_entry) {
    
        return isset($component_entry['component']) ? $component_entry['component'] : null;
    }, $components_data);

    // Iterate through the components and call your custom function
    foreach ($components as $component) {
        if ($component) {
           
            $c_qty = get_qty_by_component_forcsv($component);
            $final_qty  = $c_qty + $quantity;
            update_or_insert_qty($final_qty,$component);

          search_meta_custom_and_update_stock('_components_data', $component, $emptyarray = []);
    }
    }
}
}

// function get_products_with_components() {
//     $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
//     $per_page = 20; // Items per page

//     $args = [
//         'post_type'      => 'product',
//         'posts_per_page' => $per_page,
//         'paged'          => $paged,
//         'orderby'        => 'ID',
//         'order'          => 'ASC',
//         'meta_query'     => [
//             [
//                 'key'     => '_components_data',
//                 'compare' => 'EXISTS',
//             ],
//         ],
//     ];

//     $query = new WP_Query($args);

//     if (!$query->have_posts()) {
//         return "<p>No products with components found.</p>";
//     }

//     $max_components = 0;
//     $product_data = [];

//     foreach ($query->posts as $product) {
//         $product_id = $product->ID;
//         $sku = get_post_meta($product_id, '_sku', true);
//         $components = maybe_unserialize(get_post_meta($product_id, '_components_data', true));
//         $comp_data = [];

//         if (!empty($components) && is_array($components)) {
//             foreach ($components as $component) {
//                 $comp_data[] = [
//                     'name' => isset($component['component']) ? esc_html($component['component']) : 'Unknown',
//                     'qty'  => isset($component['qty']) ? esc_html($component['qty']) : 'N/A',
//                 ];
//             }
//         }

//         $max_components = max($max_components, count($comp_data));
//         $product_data[] = [
//             'id'         => $product_id,
//             'sku'        => $sku,
//             'components' => $comp_data,
//         ];
//     }

//     ob_start();

//     echo '<style>#cdata thead th { color: #fff; background: #2289cd; position: sticky; top: 32px; }.rmcmop img {width: 16px;} button.rmcmop {
//         border: none !important;
//         background: none !important;
//     } td.remove_button span {
//         display: grid;
//     }
//     .pagination-style1,
// .pagination-style1 ul {
//     text-align:center;
//     flex-wrap: wrap;
//     list-style: none;
//     padding: 0;
//     gap: 6px;
//     font-family: sans-serif;
// }

// .pagination-style1 a,
// .pagination-style1 span,
// .pagination-style1 li a,
// .pagination-style1 li span {
//     padding: 6px 10px;
//     border: 1px solid #ccc;
//     color: #333;
//     text-decoration: none;
//     border-radius: 4px;
//     font-size: 14px;
//     background: #f9f9f9;
//     transition: all 0.2s ease;
// }

// .pagination-style1 a:hover,
// .pagination-style1 li a:hover {
//     background: #007cba;
//     color: #fff;
//     border-color: #007cba;
// }

// .pagination-style1 .current,
// .pagination-style1 li .current {
//     background: #007cba;
//     color: #fff;
//     border-color: #007cba;
//     font-weight: bold;
//     cursor: default;
// }

//     </style>';
//     echo '<input type="text" id="csv-search1" placeholder="Search..." style="margin-bottom: 5px; padding: 5px; width: 300px;">';
//     echo '<table id="cdata" class="widefat striped" style="margin-top:0px; width: 100%;">';
//     echo '<thead><tr><th>Product ID</th><th>Item Group</th>';

//     for ($i = 1; $i <= $max_components; $i++) {
//         echo "<th>Component $i</th><th>Qty</th>";
//     }

//     echo '</tr></thead><tbody>';

//     foreach ($product_data as $product) {
//         $edit_link = get_edit_post_link($product['id']);
//         echo "<tr>
//                 <td><a href=\"{$edit_link}\" target=\"_blank\">#{$product['id']}</a></td>
//                 <td>{$product['sku']}</td>";
//         for ($i = 0; $i < $max_components; $i++) {
//             $comp_name = $product['components'][$i]['name'] ?? '';
//             $comp_qty  = $product['components'][$i]['qty'] ?? '';
//             if($comp_name != '')
//             {

            
//             echo '<td class="remove_button"><span>'.$comp_name.'</span><span> <button class="rmcmop" data-item-id="'.$product['id'].'" data-index="'.$i.'"><img src="https://startex.us9.cdn-alpha.com/wp-content/uploads/2025/05/trash-1.webp"></button></span></td><td>'.$comp_qty.'</td>';
//             }
//         }
//         echo '</tr>';
//     }

//     echo '</tbody></table>';

//     // Pagination
//     $big = 999999999; 
//     echo '<div style="margin-top: 10px;" class="pagination-style1">' .
//         paginate_links([
//             'base'      => add_query_arg('paged', '%#%'),
//             'format'    => '',
//             'current'   => $paged,
//             'total'     => $query->max_num_pages,
//             'prev_text' => __('« Prev'),
//             'next_text' => __('Next »'),
//         ]) .
//     '</div>';
//     $nonce = 'dfdf';

//     echo '<div style="margin-bottom:1em;">';
//     // echo '<button id="sync-sellercloud-btn" class="button button-primary" >';
//     // echo 'Sync SellerCloud Products';
//     // echo '</button>';
//     echo ' <span id="sync-sellercloud-status" style="margin-left:10px;"></span>';
//     echo '</div>';
    
//     // inline script
//     // Search Script
//     echo <<<HTML
// <script type="text/javascript">
// document.addEventListener('DOMContentLoaded', function () {
//     const searchInput = document.getElementById('csv-search1');
//     const rows = document.querySelectorAll('#cdata tbody tr');

//     searchInput.addEventListener('input', function () {
//         const query = searchInput.value.toLowerCase();
//         rows.forEach(row => {
//             const match = Array.from(row.cells).some(cell =>
//                 cell.textContent.toLowerCase().includes(query)
//             );
//             row.style.display = match ? '' : 'none';
//         });
//     });
// });

// jQuery(document).ready(function ($) {
// jQuery(document).on('click', '.rmcmop', function () {
//     var productId = jQuery(this).data('item-id');
//     var index = jQuery(this).data('index');
//     if(productId == 0 )
//     {
//         var row = jQuery(this).closest('tr'); // Find the closest table row
//             row.remove(); // Remove the row from the table
//     }
//     else
//     {
   
//                     if (confirm("Are you sure you want to remove this component?")) {
//                         jQuery.ajax({
//                             url: ajaxurl,
//                             type: 'POST',
//                             data: {
//                                 action: 'remove_component_entry',
//                                 product_id: productId,
//                                 index: index
//                             },
//                             success: function (response) {
//                                 if (response.success) {
//                                     alert(response.data.message);
//                                     $(this).closest('tr').remove();
//                                     location.reload(); // Reload the page to reflect changes
//                                 } else {
//                                     alert(response.data.message);
//                                 }
//                             },
//                             error: function () {
//                                 alert("An error occurred. Please try again.");
//                             }
//                         });
//                     }
//     }
// }); 

// jQuery(function($) {
//     let currentPage = 1;
//     const pageSize = 25;
//     let totalCount = 0;
//     let totalPages = 0;

//     $('#sync-sellercloud-btn').on('click', function(e) {
//         e.preventDefault();
//         $(this).prop('disabled', true);
//         $('#sync-sellercloud-status').text('Starting sync....');

//         function syncPage(page) {
//             $.post(ajaxurl, {
//                 action: 'sync_sellercloud_products',
//                 page: page,
//                 pageSize: pageSize,
//             })
//             .done(function(response) {
//                 if (response.success) {
//                     const data = response.data;
//                     totalCount = data.totalCount;
//                     totalPages = Math.ceil(totalCount / pageSize);

                 

//                     const recordsProcessed = data.page * pageSize;
//                     jQuery('#sync-sellercloud-status').html("Synced page "+page+" of "+totalPages+" Processed " + recordsProcessed +" Products");
//                     if (recordsProcessed % 929 === 0) {
//                         console.log(`>>> Reached ${recordsProcessed} records processed.`);
//                     }

//                     if (page < totalPages) {
//                         syncPage(page + 1); // continue syncing next page
//                     } else {
//                         $('#sync-sellercloud-status').text('✅ Sync complete!');
//                         $('#sync-sellercloud-btn').prop('disabled', false);
//                     }
//                 } else {
//                     $('#sync-sellercloud-status').text('❌ Error: ' + (response.data || 'unknown error'));
//                     $('#sync-sellercloud-btn').prop('disabled', false);
//                 }
//             })
//             .fail(function() {
//                 $('#sync-sellercloud-status').text('❌ AJAX request failed.');
//                 $('#sync-sellercloud-btn').prop('disabled', false);
//             });
//         }

//         syncPage(currentPage); // Start with page 1
//     });
// });


// });
// </script>


// HTML;

//     return ob_get_clean();
// }
function get_products_with_components() {
    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = 20; // Items per page

    $args = [
        'post_type'      => 'product',
        'posts_per_page' => $per_page,
        'paged'          => $paged,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'     => '_components_data',
                'compare' => 'EXISTS',
            ],
        ],
    ];

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return "<p>No products with components found.</p>";
    }

    $max_components = 0;
    $product_data = [];

    foreach ($query->posts as $product) {
        $product_id = $product->ID;
        $sku = get_post_meta($product_id, '_sku', true);
        $components = maybe_unserialize(get_post_meta($product_id, '_components_data', true));
        $comp_data = [];

        if (!empty($components) && is_array($components)) {
            foreach ($components as $component) {
                $comp_data[] = [
                    'name' => isset($component['component']) ? esc_html($component['component']) : 'Unknown',
                    'qty'  => isset($component['qty']) ? esc_html($component['qty']) : 'N/A',
                ];
            }
        }

        $max_components = max($max_components, count($comp_data));
        $product_data[] = [
            'id'         => $product_id,
            'sku'        => $sku,
            'components' => $comp_data,
        ];
    }

    ob_start();

    echo '<style>#cdata thead th { color: #fff; background: #2289cd; position: sticky; top: 32px; }.rmcmop img {width: 16px;} button.rmcmop {
        border: none !important;
        background: none !important;
    } td.remove_button span {
        display: grid;
    }
    .pagination-style1,
.pagination-style1 ul {
    text-align:center;
    flex-wrap: wrap;
    list-style: none;
    padding: 0;
    gap: 6px;
    font-family: sans-serif;
}

.pagination-style1 a,
.pagination-style1 span,
.pagination-style1 li a,
.pagination-style1 li span {
    padding: 6px 10px;
    border: 1px solid #ccc;
    color: #333;
    text-decoration: none;
    border-radius: 4px;
    font-size: 14px;
    background: #f9f9f9;
    transition: all 0.2s ease;
}

.pagination-style1 a:hover,
.pagination-style1 li a:hover {
    background: #007cba;
    color: #fff;
    border-color: #007cba;
}

.pagination-style1 .current,
.pagination-style1 li .current {
    background: #007cba;
    color: #fff;
    border-color: #007cba;
    font-weight: bold;
    cursor: default;
}

#search-results-container {
    display: none;
    margin-top: 20px;
}

#search-results-container table {
    width: 100%;
}

    </style>';
    
    echo '<input type="text" id="csv-search1" placeholder="Search by Product ID, Item Group, or Component Name..." style="margin-bottom: 5px; padding: 5px; width: 400px;">';
    
    // Container for search results
    echo '<div id="search-results-container">';
    echo '<h3>Search Results:</h3>';
    echo '<table id="search-results-table" class="widefat striped"></table>';
    echo '</div>';
    
    echo '<div id="pagination-container">';
    echo '<table id="cdata" class="widefat striped" style="margin-top:0px; width: 100%;">';
    echo '<thead><tr><th>Product ID</th><th>Item Group</th>';

    for ($i = 1; $i <= $max_components; $i++) {
        echo "<th>Component $i</th><th>Qty</th>";
    }

    echo '</tr></thead><tbody>';

    foreach ($product_data as $product) {
        $edit_link = get_edit_post_link($product['id']);
        echo "<tr data-product-id=\"{$product['id']}\" data-sku=\"{$product['sku']}\">";
        echo "<td><a href=\"{$edit_link}\" target=\"_blank\">#{$product['id']}</a></td>";
        echo "<td>{$product['sku']}</td>";
        for ($i = 0; $i < $max_components; $i++) {
            $comp_name = $product['components'][$i]['name'] ?? '';
            $comp_qty  = $product['components'][$i]['qty'] ?? '';
            if($comp_name != '')
            {
                echo '<td class="remove_button"><span>'.$comp_name.'</span><span> <button class="rmcmop" data-item-id="'.$product['id'].'" data-index="'.$i.'"><img src="https://startex.us9.cdn-alpha.com/wp-content/uploads/2025/05/trash-1.webp"></button></span></td><td>'.$comp_qty.'</td>';
            }
        }
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    // Pagination
    echo '<div style="margin-top: 10px;" class="pagination-style1" id="pagination-links">' .
        paginate_links([
            'base'      => add_query_arg('paged', '%#%'),
            'format'    => '',
            'current'   => $paged,
            'total'     => $query->max_num_pages,
            'prev_text' => __('« Prev'),
            'next_text' => __('Next »'),
        ]) .
    '</div>';

    echo '<div style="margin-bottom:1em;">';
    echo ' <span id="sync-sellercloud-status" style="margin-left:10px;"></span>';
    echo '</div>';
    
    // inline script
    echo <<<HTML
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('csv-search1');
    const resultsContainer = document.getElementById('search-results-container');
    const resultsTable = document.getElementById('search-results-table');
    const paginationContainer = document.getElementById('pagination-container');
    const paginationLinks = document.getElementById('pagination-links');

    searchInput.addEventListener('input', function () {
        const query = searchInput.value.toLowerCase().trim();
        
        if (query === '') {
            // Show normal pagination view
            resultsContainer.style.display = 'none';
            paginationContainer.style.display = 'block';
            paginationLinks.style.display = 'block';
            return;
        }

        // Hide pagination and show search results
        paginationContainer.style.display = 'none';
        paginationLinks.style.display = 'none';
        resultsContainer.style.display = 'block';

        // Fetch all products from all pages
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_all_products_search'
            },
            success: function (response) {
                if (response.success) {
                    const allProducts = response.data.products;
                    const maxComponents = response.data.max_components;
                    
                    // Filter products based on search query
                    const filteredProducts = allProducts.filter(product => {
                        const id = product.id ? product.id.toString().toLowerCase() : '';
                        const sku = product.sku ? product.sku.toLowerCase() : '';
                        const compText = product.components_text ? product.components_text.toLowerCase() : '';
                        
                        return id.includes(query) || sku.includes(query) || compText.includes(query);
                    });

                    // Clear previous results
                    resultsTable.innerHTML = '';

                    if (filteredProducts.length === 0) {
                        resultsTable.innerHTML = '<tr><td colspan="' + (2 + maxComponents * 2) + '">No results found for "' + query + '"</td></tr>';
                        return;
                    }

                    // Build table header
                    let headerHTML = '<thead><tr><th>Product ID</th><th>Item Group</th>';
                    for (let i = 1; i <= maxComponents; i++) {
                        headerHTML += '<th>Component ' + i + '</th><th>Qty</th>';
                    }
                    headerHTML += '</tr></thead>';
                    resultsTable.innerHTML = headerHTML;

                    // Build table body with filtered results
                    let bodyHTML = '<tbody>';
                    filteredProducts.forEach(product => {
                        bodyHTML += '<tr>';
                        bodyHTML += '<td><a href="' + product.edit_link + '" target="_blank">#' + product.id + '</a></td>';
                        bodyHTML += '<td>' + product.sku + '</td>';
                        
                        for (let i = 0; i < maxComponents; i++) {
                            if (product.components[i]) {
                                bodyHTML += '<td class="remove_button"><span>' + product.components[i].name + '</span><span> <button class="rmcmop" data-item-id="' + product.id + '" data-index="' + i + '"><img src="https://startex.us9.cdn-alpha.com/wp-content/uploads/2025/05/trash-1.webp"></button></span></td>';
                                bodyHTML += '<td>' + product.components[i].qty + '</td>';
                            } else {
                                bodyHTML += '<td></td><td></td>';
                            }
                        }
                        bodyHTML += '</tr>';
                    });
                    bodyHTML += '</tbody>';
                    resultsTable.innerHTML += bodyHTML;
                } else {
                    resultsTable.innerHTML = '<tr><td>Error loading search data</td></tr>';
                }
            },
            error: function () {
                resultsTable.innerHTML = '<tr><td>Error loading search data</td></tr>';
            }
        });
    });
});

jQuery(document).ready(function ($) {
    jQuery(document).on('click', '.rmcmop', function () {
        var productId = jQuery(this).data('item-id');
        var index = jQuery(this).data('index');
        
        if(productId == 0) {
            var row = jQuery(this).closest('tr'); 
            row.remove(); 
        } else {
            if (confirm("Are you sure you want to remove this component?")) {
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'remove_component_entry',
                        product_id: productId,
                        index: index
                    },
                    success: function (response) {
                        if (response.success) {
                            alert(response.data.message);
                            jQuery(this).closest('tr').remove();
                            location.reload(); 
                        } else {
                            alert(response.data.message);
                        }
                    },
                    error: function () {
                        alert("An error occurred. Please try again.");
                    }
                });
            }
        }
    }); 
});
</script>

HTML;

    return ob_get_clean();
}

// Add this AJAX handler in your functions.php or plugin file
add_action('wp_ajax_get_all_products_search', 'get_all_products_search_callback');
add_action('wp_ajax_nopriv_get_all_products_search', 'get_all_products_search_callback');

function get_all_products_search_callback() {
    $args = [
        'post_type'      => 'product',
        'posts_per_page' => -1, // Get all products
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => [
            [
                'key'     => '_components_data',
                'compare' => 'EXISTS',
            ],
        ],
    ];

    $query = new WP_Query($args);
    $products = [];
    $max_components = 0;

    if ($query->have_posts()) {
        foreach ($query->posts as $product) {
            $product_id = $product->ID;
            $sku = get_post_meta($product_id, '_sku', true);
            $components = maybe_unserialize(get_post_meta($product_id, '_components_data', true));
            $comp_data = [];
            $comp_text = '';
            
            if (!empty($components) && is_array($components)) {
                foreach ($components as $component) {
                    $comp_name = isset($component['component']) ? esc_html($component['component']) : 'Unknown';
                    $comp_qty = isset($component['qty']) ? esc_html($component['qty']) : 'N/A';
                    
                    $comp_data[] = [
                        'name' => $comp_name,
                        'qty' => $comp_qty
                    ];
                    
                    $comp_text .= $comp_name . ' ' . $comp_qty . ' ';
                }
            }

            $max_components = max($max_components, count($comp_data));

            $products[] = [
                'id'               => $product_id,
                'sku'              => $sku,
                'components'       => $comp_data,
                'components_text'  => $comp_text,
                'edit_link'        => get_edit_post_link($product_id)
            ];
        }
    }

    wp_send_json_success([
        'products' => $products,
        'max_components' => $max_components
    ]);
}

function view_shipping_rules_callback() {
 // Fetch saved data
 $holiday_dates = get_option('holiday_dates', []);
 ?>
<div class="shipping-rules-container">
    <h2>Delivery Date Shipping Rules</h2>
    
    <form method="post" action="">
    <?php wp_nonce_field('shipping_rules_nonce', 'shipping_rules_nonce'); ?>
    <?php $bussiness_Day = get_option('bussiness_Day');
      
      ?>
    <div class="weekend"> <h3>Enter Bussiness Day:</h3>
    <label>
            <input type="text" name="bussiness_Day" value=" <?php echo $bussiness_Day ?>">
        </label><br>
    </div>
        
      <div class="weekend"> <h3>Select Weekend Rule:</h3>
        <?php $weekend_rule = get_option('weekend_rule');?>
        <label>
            <input type="radio" name="weekend_rule" value="sat_sun" <?php checked($weekend_rule, 'sat_sun'); ?>> Saturday & Sunday
        </label><br>
        <label>
            <input type="radio" name="weekend_rule" value="sun_only" <?php checked($weekend_rule, 'sun_only'); ?>> Sunday Only
        </label><br>
        <label>
            <input type="radio" name="weekend_rule" value="none" <?php checked($weekend_rule, 'none'); ?>> No Weekend Rule
        </label>
        </div>
        </br>
        <div class="weekend"> <h3> Select Holiday:</h3>
        <button type="button" id="add-holiday" class="shipping-rules-btn shipping-rules-add">+ Add Date</button>
        <div id="holiday-container" class="shipping-rules-dates">
            <?php if (!empty($holiday_dates)) : ?>
                <?php foreach ($holiday_dates as $key => $date) : ?>
                    <div class="shipping-rules-row">
                        <input type="date" name="holiday_dates[]" value="<?php echo esc_attr($date); ?>" required>
                        <button type="button" class="shipping-rules-btn shipping-rules-remove">Remove</button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <br><br>
        <input type="submit" name="save_holiday_rules" value="Save Holidays" class="shipping-rules-btn shipping-rules-submit">
    </form>
</div>


 <script>
  document.addEventListener("DOMContentLoaded", function () {
    let container = document.getElementById("holiday-container");
    let addButton = document.getElementById("add-holiday");
    function addHolidayRow(value = '') {
        let newRow = document.createElement("div");
        newRow.classList.add("shipping-rules-row");
        newRow.innerHTML = `
            <input type="date" name="holiday_dates[]" value="${value}" required>
            <button type="button" class="shipping-rules-btn shipping-rules-remove">Remove</button>
        `;

        container.appendChild(newRow);
        newRow.querySelector(".shipping-rules-remove").addEventListener("click", function () {
            newRow.remove();
        });

        let dateInput = newRow.querySelector(".shipping-rules-date");
        dateInput.showPicker();
    }
    addButton.addEventListener("click", function () {
        addHolidayRow();
    });
    document.querySelectorAll(".shipping-rules-remove").forEach(button => {
        button.addEventListener("click", function () {
            this.parentElement.remove();
        });
    });
});

 </script>

 <style>
    #wpfooter {
    position: inherit;

    }
     .holiday-row {
         display: flex;
         align-items: center;
         gap: 10px;
         margin-bottom: 10px;
     }
     .holiday-row input {
         padding: 5px;
     }
     .remove-holiday {
         background-color: red;
         color: white;
         border: none;
         padding: 5px 10px;
         cursor: pointer;
     }
     #add-holiday {
         background-color: green;
         color: white;
         border: none;
         padding: 5px 15px;
         cursor: pointer;
     }

     /* Main Container */
.shipping-rules-container {
    max-width: 300px;
    padding: 20px;
    font-family: Arial, sans-serif;
}

/* Title */
.shipping-rules-container h1 {
    font-size: 24px;
    font-weight: bold;
    color: #333;
    margin-bottom: 20px;
}

/* Holiday Date Section */
.shipping-rules-dates {
    margin-top: 10px;
    padding: 10px;
    border-radius: 8px;
    background: #f9f9f9;
    border: 1px solid #ddd;
}

/* Individual Date Row */
.shipping-rules-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
    padding: 8px;
    /* background: #fff; */
    /* border-radius: 6px; */
    /* box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.1); */
}

/* Date Input */
.shipping-rules-row input[type="date"] {
    flex: 1;
    padding: 8px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 6px;
    outline: none;
}

/* Buttons */
.shipping-rules-btn {
    border: none;
    padding: 8px 12px;
    cursor: pointer;
    border-radius: 6px;
    font-size: 14px;
    font-weight: bold;
}

/* Add Holiday Button */
.shipping-rules-add {
    background: #28a745;
    color: white;
    margin-top: 10px;
    transition: 0.3s;
}
.shipping-rules-add:hover {
    background: #218838;
}

/* Remove Holiday Button */
.shipping-rules-remove {
    background: #dc3545;
    color: white;
    transition: 0.3s;
}
.shipping-rules-remove:hover {
    background: #c82333;
}

/* Weekend Rule Section */
.shipping-rules-container h3 {
    font-size: 18px;
    margin-top: 20px;
}

/* Weekend Rule Radios */
.shipping-rules-container input[type="radio"] {
    margin-right: 5px;
}

/* Submit Button */
.shipping-rules-submit {
    background: #007bff;
    color: white;
    padding: 10px 16px;
    border-radius: 6px;
    font-size: 16px;
    margin-top: 15px;
    transition: 0.3s;
}
.shipping-rules-submit:hover {
    background: #0056b3;
}

 </style>
 <?php
}
function save_shipping_rules_data() {
    if (isset($_POST['save_holiday_rules']) && check_admin_referer('shipping_rules_nonce', 'shipping_rules_nonce')) {
        if (isset($_POST['holiday_dates']) && is_array($_POST['holiday_dates'])) {
            update_option('holiday_dates', array_filter($_POST['holiday_dates'])); // Remove empty values
        } else {
            delete_option('holiday_dates');
        }
    }

      // Save Weekend Rule
      if (isset($_POST['weekend_rule'])) {
        update_option('weekend_rule', sanitize_text_field($_POST['weekend_rule']));
       
    } 

    if (isset($_POST['bussiness_Day'])) {
        update_option('bussiness_Day', sanitize_text_field($_POST['bussiness_Day']));
    } 
}
add_action('admin_init', 'save_shipping_rules_data');
    add_filter('woocommerce_shipping_fedex_rate_request', function ($request) {
    $dispatch_date = date('Y-m-d', strtotime('+2 days'));
    $request['RequestedShipment']['ShipTimestamp'] = $dispatch_date . 'T10:00:00-05:00';
    $log_file = ABSPATH .'imlog.txt'; // Path to imlog.txt
    $log_data = "[" . date('Y-m-d H:i:s') . "] FedEx Request: " . print_r($request, true) . "\n";
    file_put_contents($log_file, $log_data, FILE_APPEND); // Append log data
    return $request;
}, 10, 2);

//  Front end 
function get_disabled_delivery_dates() {
    $holidays = get_option('holiday_dates', []);
    $weekend_rule = get_option('weekend_rule', 'none');
    $disabled_dates = [];
    if (!empty($holidays)) {
        foreach ($holidays as $holiday) {
            $disabled_dates[] = date('Y-m-d', strtotime($holiday));
        }
    }
    // Add weekends based on rules
    if ($weekend_rule == 'sat_sun') {
        $weekend_days = ['Saturday', 'Sunday'];
    } elseif($weekend_rule == 'sun_only') {
        $weekend_days = ['Sunday'];
    } else {
        $weekend_days = [];
    }
    $current_date = strtotime('today');
    for ($i = 0; $i < 365; $i++) { 
        $check_date = date('Y-m-d', strtotime("+$i days", $current_date));
        $day_name = date('l', strtotime($check_date));

        if (in_array($day_name, $weekend_days)) {
            $disabled_dates[] = $check_date;
        }
    }
    return $disabled_dates;
}

add_action('woocommerce_checkout_process', function() {
    if (empty($_POST['delivery_date'])) {
        wc_add_notice(__('Please select a Preferred Shipping Date.'), 'error');
    }

    if (empty($_POST['delivery_date_to_date'])) {
        wc_add_notice(__('Please select a Preferred Shipping Date To .'), 'error');
    }
});

add_action('woocommerce_after_order_notes', 'add_delivery_date_picker');

function add_delivery_date_picker($checkout) {
    $disabled_dates = get_disabled_delivery_dates(); // Fetch custom disabled dates
    $disabled_dates_json = json_encode($disabled_dates);
    $bussiness_Day = get_option('bussiness_Day');
    ?>
    <p class="form-row form-row-wide delivery_date_section ">
        <label for="delivery_date" style="color:white">Preferred Shipping From Date : <span class="required" aria-hidden="true">*</span></label>
        <input type="text" id="delivery_date" name="delivery_date" class="input-text" placeholder="Select Preferred Shipping Date" required >
    </p>

    <p class="form-row form-row-wide delivery_date_section ">
        <label for="delivery_date_to_date" style="color:white">Preferred Shipping To Date : <span class="required" aria-hidden="true">*</span></label>
        <input type="text" id="delivery_date_to_date" name="delivery_date_to_date" class="input-text" placeholder="Select Preferred Shipping To Date" required >
    </p>
    <!-- Include jQuery & jQuery UI -->
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script>
        jQuery(document).ready(function ($) {
            let disabledDates = <?php echo $disabled_dates_json; ?>;
            let today = new Date();
            today.setHours(0, 0, 0, 0);
            let minSelectableDate = new Date(today);
            disabledDates.push($.datepicker.formatDate('yy-mm-dd', today));
            function getNextBusinessDay(date, daysToAdd) {
                let newDate = new Date(date);
                let addedDays = 0;

                while (addedDays < daysToAdd) {
                    newDate.setDate(newDate.getDate() + 1);
                    let dayOfWeek = newDate.getDay();
                    let formattedDate = $.datepicker.formatDate('yy-mm-dd', newDate);

                    if (dayOfWeek !== 0 && dayOfWeek !== 6 && !disabledDates.includes(formattedDate)) {
                        addedDays++;
                    }
                }
                return newDate;
            }
            var bussiness_Day  = '<?php echo intval($bussiness_Day + 1);?>';
            console.log(bussiness_Day);
            minSelectableDate = getNextBusinessDay(today, bussiness_Day);

            function disableDates(date) {
                let formattedDate = $.datepicker.formatDate('yy-mm-dd', date);
                let day = date.getDay();
                // Disable weekends, past dates, and blocked dates
                // || day === 0 || day === 6 
                if (date <= today || disabledDates.includes(formattedDate)) {
                    return [false];
                }
                return [true];
            }

            // $("#delivery_date").datepicker({
            //     dateFormat: "yy-mm-dd",
            //     minDate: minSelectableDate,  
            //     maxDate: "+60D", 
            //     numberOfMonths: 2,
            //     beforeShowDay: disableDates
            // });

            // $("#delivery_date_to_date").datepicker({
            //     dateFormat: "yy-mm-dd",
            //     minDate: minSelectableDate,  
            //     maxDate: "+60D", 
            //     numberOfMonths: 2,
            //     beforeShowDay: disableDates
            // });




     jQuery("#delivery_date").datepicker({
        dateFormat: "yy-mm-dd",
        minDate: minSelectableDate,
        maxDate: "+60D",
        numberOfMonths: 2,
        beforeShowDay: disableDates,
        onSelect: function(selectedDate) {
            let fromDate = new Date(selectedDate);
            fromDate.setDate(fromDate.getDate() + 1); // Ensure "To Date" is at least 1 day after "From Date"

            jQuery("#delivery_date_to_date").datepicker("option", "minDate", fromDate);
        }
    });

    jQuery("#delivery_date_to_date").datepicker({
        dateFormat: "yy-mm-dd",
        minDate: minSelectableDate,
        maxDate: "+60D",
        numberOfMonths: 2,
        beforeShowDay: disableDates,
        onSelect: function(selectedDate) {
            let fromDate = jQuery("#delivery_date").datepicker("getDate");
            let toDate = new Date(selectedDate);

            if (fromDate && toDate <= fromDate) {
                alert("The 'To Date' must be at least one day after the 'From Date'.");
                jQuery(this).val(''); // Clear the invalid selection
            }
        }
    });






        });
    </script>
    <?php
}
add_action('woocommerce_checkout_update_order_meta', 'save_delivery_date_to_order_meta');

function save_delivery_date_to_order_meta($order_id) {
    if (!empty($_POST['delivery_date'])) {
        update_post_meta($order_id, '_preferred_delivery_date', sanitize_text_field($_POST['delivery_date']));
    }


    if (!empty($_POST['delivery_date_to_date'])) {
        update_post_meta($order_id, '_preferred_delivery_date_to', sanitize_text_field($_POST['delivery_date_to_date']));
    }
}
add_action('woocommerce_admin_order_data_after_billing_address', 'display_delivery_date_in_admin_order', 10, 1);

function display_delivery_date_in_admin_order($order) {
    $delivery_date = get_post_meta($order->get_id(), '_preferred_delivery_date', true);
    if (!empty($delivery_date)) 
    {
        echo '<p><strong>Preferred Shipping From Date:</strong> ' . esc_html($delivery_date) . '</p>';
    }


    $delivery_date_to = get_post_meta($order->get_id(), '_preferred_delivery_date_to', true);
    if (!empty($delivery_date_to)) 
    {
        echo '<p><strong>Preferred Shipping  To Date:</strong> ' . esc_html($delivery_date_to) . '</p>';
    }
}
add_action('woocommerce_email_after_shipping_address', 'add_delivery_date_after_shipping_address', 20, 2);

function add_delivery_date_after_shipping_address($order, $sent_to_admin) {
    $delivery_date = get_post_meta($order->get_id(), '_delivery_date', true);

    if (!empty($delivery_date)) {
        echo '<h3 style="margin-top: 10px;">Preferred Shipping Date From </h3>';
        echo '<p><strong>' . esc_html($delivery_date) . '</strong></p>';
    }

    $delivery_date_to = get_post_meta($order->get_id(), '_delivery_date_to', true);

    if (!empty($delivery_date_to)) {
        echo '<h3 style="margin-top: 10px;">Preferred Shipping Date To </h3>';
        echo '<p><strong>' . esc_html($delivery_date_to) . '</strong></p>';
    }
}
// Ensure Fixed Quantity in Cart
function custom_set_fixed_qty($args, $product) {
    $case_pack = $product->get_attribute('Case Pack');
    $fixed_qty =  $case_pack;
    if (empty($fixed_qty))  $fixed_qty = 2; // Default to 2 if not set

    $args['step'] = $fixed_qty;
    $args['min_value'] = $fixed_qty;
    $args['input_attrs']['data-fixed-qty'] = $fixed_qty;

    return $args;
}
add_filter('woocommerce_quantity_input_args', 'custom_set_fixed_qty', 10, 2);
function custom_fixed_qty_ajax_script() {
    ?>
    <script>
  jQuery(document).ready(function ($) {
    $(document).on("click", ".quantity .plus, .quantity .minus", function (e) {
        e.preventDefault();
        
        let $qty = $(this).closest(".quantity").find(".qty");
        let currentVal = parseInt($qty.val()) || 1;
        let step = parseInt($qty.attr("step")) || 1; // Default step is 2
        let min = parseInt($qty.attr("min"))|| step; // Default min value is step

        if ($(this).hasClass("plus")) {
            $qty.val(currentVal + (step )  ).trigger("change");
        } else {
            let newQty = Math.max(min, currentVal - (step) );
            $qty.val(newQty).trigger("change");
        }
       });

        $(".single-product .qty").on("change", function () {
            let minQty = parseInt(qtyInput.attr("min"));
            $(this).prop("readonly", true); // Disable manual input
            $(document.body).trigger("update_checkout");
        });
    });
    </script>
    <?php
}
add_action('wp_footer', 'custom_fixed_qty_ajax_script');
add_filter('woocommerce_loop_add_to_cart_args', function($args, $product) {
    if ($product->is_type('simple')) {
        $case_pack = $product->get_attribute('Case Pack');
        if (!empty($case_pack) && is_numeric($case_pack)) {
            $args['quantity'] = intval($case_pack);
        }
    }
    return $args;
}, 10, 2);
add_action('woocommerce_checkout_update_order_meta', function($order_id) {
    if (isset($_POST['preferred_delivery_date'])) {
        update_post_meta($order_id, '_preferred_delivery_date', sanitize_text_field($_POST['preferred_delivery_date']));
    }

    if (isset($_POST['_preferred_delivery_date_to'])) {
        update_post_meta($order_id, '_preferred_delivery_date_to', sanitize_text_field($_POST['_preferred_delivery_date_to']));
    }
});
add_action('woocommerce_email_customer_details', function($order, $sent_to_admin, $plain_text, $email) {
    if ($email->id !== 'customer_processing_order' && $email->id !== 'new_order') {
        return;
    }
    $delivery_date = get_post_meta($order->get_id(), '_preferred_delivery_date', true);
    if (!empty($delivery_date)) {
        echo '<h2 style="font-size:16px; color:#333; margin-bottom:10px;">Preferred Shipping  Date From:</h2>';
        echo '<p style="font-size:14px; color:#555; background:#f9f9f9; padding:10px; border-radius:5px;">📅 ' . esc_html($delivery_date) . '</p>';
    }

    $delivery_date_to = get_post_meta($order->get_id(), '_preferred_delivery_date_to', true);
    if (!empty($delivery_date_to)) {
        echo '<h2 style="font-size:16px; color:#333; margin-bottom:10px;">Preferred Shipping  Date To:</h2>';
        echo '<p style="font-size:14px; color:#555; background:#f9f9f9; padding:10px; border-radius:5px;">📅 ' . esc_html($delivery_date_to) . '</p>';
    }
}, 20, 4);
add_action('woocommerce_order_details_after_order_table', function($order) {
    $delivery_date = get_post_meta($order->get_id(), '_preferred_delivery_date', true);

    if (!empty($delivery_date)) {
        echo '<h2 style="font-size:16px; color:#333; margin-top:20px;">Preferred Shipping Date From:</h2>';
        echo '<p style="font-size:14px; color:#555; background:#f9f9f9; padding:10px; border-radius:5px;">📅 ' . esc_html($delivery_date) . '</p>';
    }


    $delivery_date_to = get_post_meta($order->get_id(), '_preferred_delivery_date_to', true);

    if (!empty($delivery_date_to)) {
        echo '<h2 style="font-size:16px; color:#333; margin-top:20px;">Preferred Shipping Date To :</h2>';
        echo '<p style="font-size:14px; color:#555; background:#f9f9f9; padding:10px; border-radius:5px;">📅 ' . esc_html($delivery_date_to) . '</p>';
    }
});

// Add media uploader to WooCommerce category edit page
function custom_category_media_uploader($term) {
    $term_id = $term->term_id;
    $image_url = get_term_meta($term_id, 'category_image', true);
    ?>
    <tr class="form-field">
        <th scope="row"><label for="category_image"><?php _e('Category Image', 'woocommerce'); ?></label></th>
        <td>
            <div id="category-image-wrapper">
                <?php if ($image_url) : ?>
                    <img id="category-preview" src="<?php echo esc_url($image_url); ?>" alt="Category Image" style="max-width:100px; height:auto;" />
                <?php else : ?>
                    <img id="category-preview" src="" alt="" style="display:none; max-width:100px; height:auto;" />
                <?php endif; ?>
            </div>
            <input type="hidden" name="category_image" id="category_image" value="<?php echo esc_attr($image_url); ?>" />
            <button type="button" class="button category-upload-button"><?php _e('Upload Image', 'woocommerce'); ?></button>
            <button type="button" class="button category-remove-button" style="<?php echo !$image_url ? 'display:none;' : ''; ?>">
                <?php _e('Remove Image', 'woocommerce'); ?>
            </button>
        </td>
    </tr>
    <?php
}
add_action('product_cat_edit_form_fields', 'custom_category_media_uploader', 10, 2);

        // Save category image
        function save_category_image($term_id) {
            if (isset($_POST['category_image'])) {
                update_term_meta($term_id, 'category_image', esc_url_raw($_POST['category_image']));
            }
        }
        add_action('edited_product_cat', 'save_category_image', 10, 2);
        function enqueue_category_media_uploader_script() {
            if ('edit-tags.php' === basename($_SERVER['PHP_SELF']) && isset($_GET['taxonomy']) && $_GET['taxonomy'] === 'product_cat') {
                wp_enqueue_media();
                ?>
                <script>
            document.addEventListener("DOMContentLoaded", function () {
            let uploadButton = document.querySelector(".category-upload-button");
            let removeButton = document.querySelector(".category-remove-button");
            let imageInput = document.getElementById("category_image");
            let imagePreview = document.getElementById("category-preview");
            
            if (uploadButton) {
                uploadButton.addEventListener("click", function (e) {
                    e.preventDefault();
                    let mediaUploader = wp.media({
                        title: "Choose Image",
                        button: { text: "Select Image" },
                        multiple: false
                    });

                    mediaUploader.on("select", function () {
                        let attachment = mediaUploader.state().get("selection").first().toJSON();
                        imageInput.value = attachment.url;
                        imagePreview.src = attachment.url;
                        imagePreview.style.display = "block";
                        removeButton.style.display = "inline-block";
                    });

                    mediaUploader.open();
                });
            }

            if (removeButton) {
                removeButton.addEventListener("click", function (e) {
                    e.preventDefault();
                    imageInput.value = "";
                    imagePreview.src = "";
                    imagePreview.style.display = "none";
                    removeButton.style.display = "none";
                });
            }
        });
        </script>
                <?php
            }
        }
        add_action('admin_footer', 'enqueue_category_media_uploader_script');

        add_filter('woocommerce_get_notices', function ($notices) {
            if (!empty($notices['success'])) {
                foreach ($notices['success'] as $key => $notice) {
                    if (strpos($notice, 'Customer matched zone') !== false) {
                        unset($notices['success'][$key]);
                    }
                }
            }
            return $notices;
        }, 10, 1);


function export_quotes_to_csv() {
    global $wpdb;
    
    // Clear any output buffering
    if (ob_get_length()) { ob_clean(); }
    while (ob_get_level()) { ob_end_clean(); }
    
    // Fetch shipping quotes
    $quotes = $wpdb->get_results("
        SELECT sq.*, qt.json AS quote_data
        FROM wp_woocommerce_shipping_quotes sq
        LEFT JOIN wp_quote_table qt ON sq.id = qt.quote_id
    ");
    if (!$quotes) { wp_die("No quotes found."); }
    
    // Determine maximum number of cart items using array_reduce
    $max_items = array_reduce($quotes, function($carry, $quote) {
        $cart_items = maybe_unserialize($quote->cart_contents);
        return max($carry, is_array($cart_items) ? count($cart_items) : 0);
    }, 0);
    
    // Base headers array
    $base_headers = [
        'Quote ID', 'Order Id', 'Customer Name', 'Email', 'Phone', 'Address', 'Shipping Name', 
        'Transit Time', 'Quote Amount', 'Total Cartons', 'Total Weight', 'Total Dim Weight', 'Status', 'Created at'
    ];
    
    // Dynamic headers using array_map on range
    $dynamic_headers = array_merge(...array_map(function($i) {
        return ["Item Title $i", "Item SKU $i"];
    }, range(1, $max_items)));
    
    $headers = array_merge($base_headers, $dynamic_headers);
    
    // Build CSV rows using array_map
    $rows = array_map(function($quote) use ($max_items) {
        // Process address
        $address = maybe_unserialize($quote->address);
        $full_address = implode(', ', [
            $address['country'] ?? '',
            $address['state'] ?? '',
            $address['city'] ?? '',
            $address['postcode'] ?? ''
        ]);
        
        // Process cart items using array_map
        $cart_items = maybe_unserialize($quote->cart_contents);
        $item_titles = is_array($cart_items)
            ? array_map(function($item) { return $item['name'] ?? ''; }, $cart_items)
            : [];
        $item_skus = is_array($cart_items)
            ? array_map(function($item) { 
                return get_post_meta($item['product_id'], '_sku', true);
            }, $cart_items)
            : [];
        
        // Pad arrays to ensure a consistent column count
        $item_titles = array_pad($item_titles, $max_items, '');
        $item_skus  = array_pad($item_skus, $max_items, '');
         // Interleave item titles and SKUs using array_map on range
        $dynamic_columns = array_merge(...array_map(function($i) use ($item_titles, $item_skus) {
            return [$item_titles[$i], $item_skus[$i]];
        }, range(0, $max_items - 1)));
        
        // Decode JSON field for totals
        $quote_data_raw = maybe_unserialize($quote->quote_data);
        $quote_data = json_decode($quote_data_raw, true);
        $total_cartons  = $quote_data['total_cartons'] ?? '';
        $total_weight   = $quote_data['total_weight'] ?? '';
        $total_dm_weight = $quote_data['total_dm_weight'] ?? '';
        // Determine order_id
        $order_id = (isset($quote->order_id) && $quote->order_id > 0 && !empty($quote->order_id))
                    ? $quote->order_id : '';
        
        // Build the base row data
        $base_row = [
            $quote->id,
            $order_id,
            $quote->customer_name,
            $quote->customer_email,
            $quote->customer_phone,
            $full_address,
            $quote->shipping_name,
            $quote->transit_time,
            $quote->quote_amount,
            $total_cartons,
            $total_weight,
            $total_dm_weight,
            $quote->status,
            $quote->created_gmt
        ];
        
        return array_merge($base_row, $dynamic_columns);
    }, $quotes);
    
    // Combine header row and data rows
    $csv_data = array_merge([$headers], $rows);
    
    // Output CSV using array_walk (no explicit loops)
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="quotes_export.csv"');
    $output = fopen('php://output', 'w');
    array_walk($csv_data, function($row) use ($output) {
        fputcsv($output, $row);
    });
    fclose($output);
    exit;
}

// Add admin menu action
add_action('admin_menu', function() {
    add_submenu_page(
        'woocommerce',
        'Export Quotes',
        'Export Quotes',
        'manage_woocommerce',
        'export-quotes',
        function() {
            echo '<div class="wrap"><h1>Export Quotes</h1>';
            echo '<a href="' . admin_url('admin-post.php?action=export_quotes_to_csv') . '" class="button button-primary">Download CSV</a>';
            echo '</div>';
        }
    );
});

// Handle export request
add_action('admin_post_export_quotes_to_csv', 'export_quotes_to_csv');




// 

function sellercloud_settings_init() {
    // Register a new setting
    register_setting('general', 'sellercloud_username');
    register_setting('general', 'sellercloud_password');

    // Add a new section in the General settings page
    add_settings_section(
        'sellercloud_section',
        'SellerCloud API Settings',
        '__return_false',
        'general'
    );

    // Add username field
    add_settings_field(
        'sellercloud_username',
        'SellerCloud Username',
        'sellercloud_username_callback',
        'general',
        'sellercloud_section'
    );

    // Add password field
    add_settings_field(
        'sellercloud_password',
        'SellerCloud Password',
        'sellercloud_password_callback',
        'general',
        'sellercloud_section'
    );
}
add_action('admin_init', 'sellercloud_settings_init');

// Callback for username field
function sellercloud_username_callback() {
    $username = get_option('sellercloud_username', '');
    echo "<input type='text' name='sellercloud_username' value='" . esc_attr($username) . "' class='regular-text'>";
}

// Callback for password field
function sellercloud_password_callback() {
    $password = get_option('sellercloud_password', '');
    echo "<input type='password' name='sellercloud_password' value='" . esc_attr($password) . "' class='regular-text'>";
}


// function get_component_index($product_id, $component_name) {
//     $components_data = get_post_meta($product_id, '_components_data', true);

//     // Safely unserialize
//     $components_data = maybe_unserialize($components_data);

//     // Ensure it's an array
//     if (!is_array($components_data)) {
//         return false;
//     }

//     // Search for exact match of component name
//     foreach ($components_data as $index => $component) {
//         if (
//             isset($component['component']) &&
//             trim($component['component']) === trim($component_name)
//         ) {
//             return $index; // exact match found
//         }
//     }

//     return false; // not found
// }



add_action('wp_ajax_each_remove_component_entry', 'ajax_each_remove_component_entry');
add_action('wp_ajax_nopriv_each_remove_component_entry', 'ajax_each_remove_component_entry');

function ajax_each_remove_component_entry() {
    $product_ids = isset($_POST['product_ids']) ? explode(',', sanitize_text_field($_POST['product_ids'])) : [];
    $component_name = isset($_POST['component_name']) ? sanitize_text_field($_POST['component_name']) : '';

    if (empty($product_ids) || empty($component_name)) {
        wp_send_json_error(['message' => 'Invalid product IDs or component name.']);
    }

    $results = [];

    // Process each product in order
    foreach ($product_ids as $product_id) {
        $product_id = intval($product_id);
        if ($product_id > 0) {
            $removed_index = remove_first_component_entry_by_name($product_id, $component_name);
            if ($removed_index !== null) {
                $results[] = [
                    'product_id' => $product_id,
                    'removed_index' => $removed_index
                ];
            }
        }
    }

    if (!empty($results)) {
        wp_send_json_success([
            'message' => 'Component removed from some products.',
            'results' => $results
        ]);
    } else {
        wp_send_json_error(['message' => 'Component not found in any product.']);
    }

    wp_die();
}

function remove_first_component_entry_by_name($product_id, $component_name) {
    $components_data = get_post_meta($product_id, '_components_data', true);
    $components_data = maybe_unserialize($components_data);

    if (!is_array($components_data)) {
        return null; 
    }

    $updated_data = [];
    $removed_index = null;
    $removed = false;

    foreach ($components_data as $index => $entry) {
        if (!$removed && isset($entry['component']) && trim($entry['component']) === trim($component_name)) {
            $removed_index = $index;
            $removed = true;
            continue; // skip removing this entry
        }
        $updated_data[] = $entry;
    }

    if ($removed) {
        update_post_meta($product_id, '_components_data', $updated_data);
        return $removed_index;
    }

    return null;
}



// this one is 
add_action( 'admin_footer-edit.php', 'sc_inject_sync_button_js' );
function sc_inject_sync_button_js() {
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'edit-product' ) {
        return;
    }
 
}


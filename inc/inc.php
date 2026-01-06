
<?php

/*
 * Your code goes below
 */

function register_brand_taxonomy() {
    // Register the 'brand' taxonomy
    register_taxonomy(
        'brand',
        'product',
        array(
            'hierarchical' => true,
            'label' => 'Brands',
            'query_var' => true,
            'rewrite' => array('slug' => 'brands'),
            'show_ad
            _column' => true,
            'show_ui' => true,
            'show_in_rest' => true, // For Gutenberg support
        )
    );
}
add_action('init', 'register_brand_taxonomy');

function brand_programs_shortcode() {
    $default_image_url = Site_url().'/wp-content/uploads/woocommerce-placeholder.png'; 

    // Get all the top-level brand terms (not product categories)
    $brands = get_terms(array(
        'taxonomy'   => 'brand', // Replace with your custom taxonomy name
        'hide_empty' => false,   // Include terms even if they have no products
        'parent'     => 0
           // Only top-level brands
    ));
    ob_start(); // Start output buffering
    ?>

<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nexa Text';

            background-color: #f8f9fa;
        }

        

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h2 {
            font-size: 24px;
            font-weight: bold;
        }

        .tabs {
            display: flex;
            gap: 15px;
        }

        .tab-button {
            padding: 8px 16px;
            border-radius: 20px;
            border: none;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-button.active {
            background-color: #00b3e3;
            color: white;
        }

        .tab-button:not(.active) {
            background-color: #f5f5f5;
            color: #333;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .slider-container {
            position: relative;
            
        }

        .brand-cards {
            display: flex;
            gap: 20px;
            padding: 10px 0 40px 0;
            position: relative;
            /*overflow-x: auto;
            scroll-behavior: smooth;
            margin: 0 -10px;*/
        }
        


.brand-cards::-webkit-scrollbar-track
{
	
	border-radius: 4px;
	
}

.brand-cards::-webkit-scrollbar
{
	height: 4px;
	background-color: #BEBEBE;
    border-radius: 4px;
}

.brand-cards::-webkit-scrollbar-thumb
{
	border-radius: 10px;
	-webkit-box-shadow: inset 0 0 6px rgba(0,0,0,.3);
	background-color: #000;
}

        .brand-card {
            /*min-width: 420px;
            flex: 0 0 420px;*/
            position: relative;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .brand-card:hover {
            transform: translateY(-5px);
        }

        

        .brand-card img {
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            aspect-ratio: 1/1;            
        }

        .brand-info {
            margin-top: 10px;
            padding: 10px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }

        .brand-name{margin-right: 5px;}
        .brand-name a,
        .brand-count {
            font-family: 'Nexa Text';
            color: #000;
            font-weight: 700;
            font-size: 20px;
        }
        

        .slider-button {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: white;
            border: 1px solid #ddd;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            z-index: 1;
        }

        .prev-button {
            left: 0;
        }

        .next-button {
            right: 0;
        }

        .slider-button:hover {
            background-color: #f5f5f5;
        }

        .slider-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
    <div class="container-brandprogram">
        <div class="header">
            <h2>Our Brand Programs</h2>
            <div class="tabs">
                <?php
                $active_tab = 'choice'; // Default active tab
                foreach ($brands as $index => $brand) :
                    // Set the active class for the first tab
                    $active_class = $index === 0 ? 'active' : '';
                ?>
                    <button class="tab-button <?php echo $active_class; ?>" data-tab="<?php echo $brand->slug; ?>"><?php echo $brand->name; ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        // Loop through brands and display each tab content
        $i=1;
        foreach ($brands as $brand) :
            $subbrands = get_terms(array(
                'taxonomy'   => 'brand', // Again, use your custom taxonomy name
                'hide_empty' => true,
                'parent'     => $brand->term_id, // Get sub-brands for this parent brand
            ));
            if($i==1)
            {
                $active_classs=" active";
            }else
            {
                $active_classs=" ";

            }
        ?>
            <div class="tab-content <?php echo $active_tab .' '.$active_classs; ?>" id="<?php echo $brand->slug; ?>">
                <div class="slider-container">
                    <div class="brand-cards">
                        <?php


                        foreach ($subbrands as $subbrand) :
                            // Fetch the image URL from custom field
                            $image_url = get_term_meta($subbrand->term_id, 'brand_image', true);

                            // If no image is found, use the default image
                            if (empty($image_url)) {
                                $image_url = $default_image_url;
                            }


                            $product_count = count(get_posts(array(
                                'post_type'   => 'product', // WooCommerce product post type
                                'posts_per_page' => -1,     // Get all products
                                'tax_query'   => array(
                                    array(
                                        'taxonomy' => 'brand', // Replace with your custom taxonomy if needed
                                        'field'    => 'term_id',
                                        'terms'    => $subbrand->term_id,
                                        'operator' => 'IN'
                                    )
                                ),
                            )));
                        ?>
                            <div class="brand-card">
                            <a href="<?php echo esc_url(get_term_link($subbrand)); ?>">  <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($subbrand->name); ?>"></a>
                            
                                <div class="brand-info">
                                <div class="brand-name"><a href="<?php echo esc_url(get_term_link($subbrand)); ?>"> <?php echo esc_html($subbrand->name); ?></a></div>
                                    <div class="brand-count">(<?php echo $product_count ?>)</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php $i++; endforeach; ?>
    </div>

    <script>

        jQuery(document).ready(function () {
          let isDragging = false;
          let startX, scrollLeft;

          jQuery('.brand-cards')
            .on('mousedown', function (e) {
              isDragging = true;
              startX = e.pageX - jQuery(this).offset().left;
              scrollLeft = jQuery(this).scrollLeft();
              jQuery(this).css('cursor', 'grabbing');
            })
            .on('mousemove', function (e) {
              if (!isDragging) return;
              e.preventDefault();
              const x = e.pageX - jQuery(this).offset().left;
              const walk = (x - startX) * 2; // Adjust scroll speed
              jQuery(this).scrollLeft(scrollLeft - walk);
            })
            .on('mouseup mouseleave', function () {
              isDragging = false;
              jQuery(this).css('cursor', 'grab');
            });
        });


        
        // Tab functionality
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all buttons and contents
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));

                // Add active class to clicked button and corresponding content
                button.classList.add('active');
                document.getElementById(button.dataset.tab).classList.add('active');
            });
        });

    </script>
    <?php
    return ob_get_clean(); // Return the buffered content
}

add_shortcode('brand_programs', 'brand_programs_shortcode');
// Add custom image field when adding a new 'brand' term
function add_brand_image_field() {
    ?>
    <div class="form-field term-group">
        <label for="brand_image"><?php _e('Brand Image', 'text-domain'); ?></label>
        <input type="text" name="brand_image" id="brand_image" value="" />
        <button type="button" class="button" id="upload_brand_image_button"><?php _e('Upload Image', 'text-domain'); ?></button>
    </div>
    <?php
}

add_action('brand_add_form_fields', 'add_brand_image_field');

// Save the image field value when the brand term is created
function save_brand_image_field($term_id) {
    if (isset($_POST['brand_image'])) {
        update_term_meta($term_id, 'brand_image', sanitize_text_field($_POST['brand_image']));
    }
}
add_action('created_brand', 'save_brand_image_field');
add_action('edited_brand', 'save_brand_image_field', 10, 1);

// Add custom image field to the edit form for 'brand' term
function edit_brand_image_field($term) {
    $image_url = get_term_meta($term->term_id, 'brand_image', true);
    ?>
    <tr class="form-field term-group">
        <th scope="row"><label for="brand_image"><?php _e('Brand Image', 'text-domain'); ?></label></th>
        <td>
            <?php 
            // if(isset($image_url) && !empty($image_url))
            // {
            //      echo '<div class="brand-image" style="margin:20px" ><img id="that_image" src="' . esc_url($image_url) . '" alt="' . esc_attr($term->name) . '" width="300" height="300" /></div>'; // Display the image
            // }
            ?>
            <input type="hidden" name="brand_image" id="brand_image" value="<?php echo esc_attr($image_url); ?>" />

            <?php if ($image_url) {
            echo '<div class="brand-image" style="margin:20px" ><img id="that_image" src="' . esc_url($image_url) . '" alt="' . esc_attr($term->name) . '" width="300" height="300" /></div>'; // Display the image
        } ?>
            <button type="button" class="button" id="upload_brand_image_button"><?php _e('Upload Image', 'text-domain'); ?></button>
        </td>
    </tr>
    <?php
}
add_action('brand_edit_form_fields', 'edit_brand_image_field');

// Save the updated image URL when editing the brand term
function save_updated_brand_image_field($term_id) {
    if (isset($_POST['brand_image'])) {
        update_term_meta($term_id, 'brand_image', sanitize_text_field($_POST['brand_image']));
    }
}
// add_action('edited_brand', 'save_updated_brand_image_field');
function enqueue_custom_admin_scripts() {
    // Enqueue WordPress's built-in media uploader script
    wp_enqueue_media();
    
    // Your custom script to handle media uploader without jQuery
    ?>
    <script type="text/javascript">

// document.addEventListener("DOMContentLoaded", function () {
//     var mediaUploader;
    
//     var uploadButton = document.getElementById("upload_brand_image_button");
//     var removeButton = document.createElement("button");
//     var brandImageInput = document.getElementById("brand_image");
//     var previewContainer = document.getElementById("brand-image-preview");

//     // Create remove button
//     removeButton.textContent = "Remove Image";
//     removeButton.type = "button";
//     removeButton.className = "button";
//     removeButton.style.display = "none";
    
//     uploadButton.insertAdjacentElement("afterend", removeButton);

//     // Check if image exists and show preview
//     if (brandImageInput.value) {
//         var img = document.createElement("img");
//         img.src = brandImageInput.value;
//         img.style.maxWidth = "300px";
//         previewContainer.appendChild(img);
//         removeButton.style.display = "inline-block";
//     }

//     // Open media uploader
//     uploadButton.addEventListener("click", function (e) {
//         e.preventDefault();

//         if (mediaUploader) {
//             mediaUploader.open();
//             return;
//         }

//         mediaUploader = wp.media({
//             title: "Choose an Image",
//             button: { text: "Choose Image" },
//             multiple: false
//         });

//         mediaUploader.on("select", function () {
//             var attachment = mediaUploader.state().get("selection").first().toJSON();
//             brandImageInput.value = attachment.url;

//             previewContainer.innerHTML = "";
//             var img = document.createElement("img");
//             img.src = attachment.url;
//             img.style.maxWidth = "300px";
//             previewContainer.appendChild(img);

//             removeButton.style.display = "inline-block";
//         });

//         mediaUploader.open();
//     });

//     // Remove image
//     removeButton.addEventListener("click", function () {
//         brandImageInput.value = "";
//         previewContainer.innerHTML = "";
//         removeButton.style.display = "none";
//     });
// });

//         document.addEventListener('DOMContentLoaded', function() {
//             var mediaUploader;
            
//             // Get the button and the hidden input field for image URL
//             var uploadButton = document.getElementById('upload_brand_image_button');
//             var brandImageInput = document.getElementById('brand_image');
            
//             if (uploadButton) {
//                 uploadButton.addEventListener('click', function(e) {
//                     e.preventDefault();
                    
//                     // If the media uploader already exists, open it
//                     if (mediaUploader) {
//                         mediaUploader.open();
//                         return;
//                     }
                    
//                     // Create a new media frame
//                     mediaUploader = wp.media.frames.file_frame = wp.media({
//                         title: 'Choose an Image',
//                         button: {
//                             text: 'Choose Image'
//                         },
//                         multiple: false
//                     });
                    
//                     // When the user selects an image, set the image URL in the input field
//                     mediaUploader.on('select', function() {
//                         var attachment = mediaUploader.state().get('selection').first().toJSON();
//                         brandImageInput.value = attachment.url;

//                         var image = document.getElementById('that_image');

// if (image) {
//     // Change the image source dynamically
//     image.src = attachment.url;

// }
                        
//                     });
                    
//                     // Open the media frame
//                     mediaUploader.open();
//                 });
//             }
//         });
    </script>
    <?php
}
add_action('admin_enqueue_scripts', 'enqueue_custom_admin_scripts');
// Display the brand image on the front-end (product pages or wherever needed)
function display_brand_image() {
    $term = get_queried_object(); // Get the current taxonomy term (Brand)
    if ($term && 'brand' === $term->taxonomy) {
        $image_url = get_term_meta($term->term_id, 'brand_image', true); // Get the image URL
        if ($image_url) {
            echo '<div class="brand-image" style="margin:20px"><img src="' . esc_url($image_url) . '" alt="' . esc_attr($term->name) . '" /></div>'; // Display the image
        }
    }
}
add_action('woocommerce_archive_description', 'display_brand_image', 10); // Adjust where to display the image (this is for brand archive pages)

function sub_brand_programs_shortcode($atts) {
    $default_image_url = 'https://startex.us9.cdn-alpha.com/wp-content/uploads/woocommerce-placeholder.png'; 

    // Get the attributes for the parent brand (slug) and limit the number of sub-brands
    $atts = shortcode_atts(
        array(
            'parent' => '', // Parent brand slug
            //'limit'  => 4,  // Limit the number of sub-brands to show
        ),
        $atts,
        'brand_programs'
    );

    // Get the parent term (brand) by slug
    $parent_term = get_term_by('slug', $atts['parent'], 'brand'); // Replace 'brand' with your taxonomy name
    if (!$parent_term) {
        return 'Brand not found'; // If the parent term doesn't exist
    }
    // Get the sub-brands (child terms) of the parent brand
    $subbrands = get_terms(array(
        'taxonomy'   => 'brand', // Replace with your custom taxonomy name
        'hide_empty' => false,   // Include terms even if they have no products
        'parent'     => $parent_term->term_id, // Get sub-brands for the specified parent brand
        //'number'     => $atts['limit'], // Limit the number of sub-brands
    ));

    if (empty($subbrands)) {
        return 'No sub-brands found for this brand';
    }
    ob_start(); // Start output buffering
    ?>
    <div class="brand-programs">
        <div class="slider-container">
            <div class="brand-cards brand-card-grid">
                <?php foreach ($subbrands as $subbrand) :
                    // Fetch the image URL from custom field
                    $image_url = get_term_meta($subbrand->term_id, 'brand_image', true);

                    // If no image is found, use the default image
                    if (empty($image_url)) {
                        $image_url = $default_image_url;
                    }

                    // Get product count for this sub-brand
                    $product_count = count(get_posts(array(
                        'post_type'   => 'product', // WooCommerce product post type
                        'posts_per_page' => -1,     // Get all products
                        'tax_query'   => array(
                            array(
                                'taxonomy' => 'brand', // Replace with your custom taxonomy
                                'field'    => 'term_id',
                                'terms'    => $subbrand->term_id,
                                'operator' => 'IN'
                            )
                        ),
                    )));
                    ?>
                    <div class="brand-card">
                        <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($subbrand->name); ?>">
                        <div class="brand-info">
                            <div class="brand-name">
                                <a href="<?php echo esc_url(get_term_link($subbrand)); ?>"><?php echo esc_html($subbrand->name); ?></a>
                            </div>
                            <div class="brand-count">(<?php echo $product_count ?>)</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <style>
        .brand-cards {
            display: flex;
            gap: 20px;
/*            overflow-x: auto;*/
            padding: 10px 0 20px 0;
            position: relative;
/*            scroll-behavior: smooth;
            margin: 0 -10px;*/
        }

        .brand-card {
           /* min-width: 420px;
            flex: 0 0 420px;*/
            position: relative;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .brand-card:hover {
            transform: translateY(-5px);
        }

        .brand-card img {
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            aspect-ratio: 1/1;
        }

        .brand-info {
            margin-top: 10px;
            padding: 10px;
            display: flex;
            align-items: center;
        }

        .brand-name {
            font-size: 20px;
            font-weight: 700;
        }

        .brand-count {
            font-size: 16px;
            color: #666;
        }
    </style>

    <script>
        // Optional: Add custom slider functionality here if needed
    </script>

    <?php
    return ob_get_clean(); // Return the buffered content
}

add_shortcode('sub_brands', 'sub_brand_programs_shortcode');
function update_attribute_visibility() {
    // Array of attribute names
    $attributes_to_update = array('pa_availability','pa_collection','pa_lamping-filter','pa_power-outlets-filter','pa_usb-a-filter','pa_usb-c-filter','pa_wireless-charging','pa_installation','pa_power-charging');
    // Get all products
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1,
    );

    $products = get_posts($args);

    foreach ($products as $product) {
        $product_id = $product->ID;

        // Get the product attributes
        $attributes = get_post_meta($product_id, '_product_attributes', true);

        // Loop through the attributes to check and update visibility
        foreach ($attributes_to_update as $attribute) {
            // Check if the attribute exists
            if (isset($attributes[$attribute])) {
                // Set the attribute visibility to false (hide it)
                $attributes[$attribute]['is_visible'] = '0'; // Set to 0 to hide

                // Update the product's attributes meta
                update_post_meta($product_id, '_product_attributes', $attributes);
            }
        }
    }
}
add_action('init', 'update_attribute_visibility');

function all_brand_programs_shortcode() {
    $default_image_url = '/wp-content/uploads/woocommerce-placeholder.png'; 

    // Get all the top-level brand terms (not product categories)
    $brands = get_terms(array(
        'taxonomy'   => 'brand', // Replace with your custom taxonomy name
        'hide_empty' => false,   // Include terms even if they have no products
        'parent'     => 0
           // Only top-level brands
    ));
    ob_start(); // Start output buffering
    ?>

<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nexa Text';

            background-color: #f8f9fa;
        }

        

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h2 {
            font-size: 24px;
            font-weight: bold;
        }

        .tabs {
            display: flex;
            gap: 15px;
        }

        .tab-button {
            padding: 8px 16px;
            border-radius: 20px;
            border: none;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-button.active {
            background-color: #00b3e3;
            color: white;
        }

        .tab-button:not(.active) {
            background-color: #f5f5f5;
            color: #333;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .slider-container {
            position: relative;
            
        }

        .brand-cards {
            display: flex;
            gap: 20px;
            padding: 10px 0 40px 0;
            position: relative;
            /*overflow-x: auto;
            scroll-behavior: smooth;
            margin: 0 -10px;*/
        }
        


.brand-cards::-webkit-scrollbar-track
{
	
	border-radius: 4px;
	
}

.brand-cards::-webkit-scrollbar
{
	height: 4px;
	background-color: #BEBEBE;
    border-radius: 4px;
}

.brand-cards::-webkit-scrollbar-thumb
{
	border-radius: 10px;
	-webkit-box-shadow: inset 0 0 6px rgba(0,0,0,.3);
	background-color: #000;
}

        .brand-card {
            /*min-width: 420px;
            flex: 0 0 420px;*/
            position: relative;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .brand-card:hover {
            transform: translateY(-5px);
        }

        .brand-card img {
            aspect-ratio: 1/1;
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .brand-info {
            margin-top: 10px;
            padding: 10px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }

        .brand-name{margin-right: 5px;}
        .brand-name a,
        .brand-count {
            font-family: 'Nexa Text';
            color: #000;
            font-weight: 700;
            font-size: 20px;
        }
        

        .slider-button {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: white;
            border: 1px solid #ddd;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            z-index: 1;
        }

        .prev-button {
            left: 0;
        }

        .next-button {
            right: 0;
        }

        .slider-button:hover {
            background-color: #f5f5f5;
        }

        .slider-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
    <div class="container-brandprogram">
        <div class="header">
            <h2>Our Brand Programs</h2>
            <div class="tabs">
                <?php

                $active_tab = 'ALL'; // Default active tab
                echo '  <button class="tab-button active" data-tab="ALL">All Brands</button>';
                foreach ($brands as $index => $brand) :
                    $active_class = $index === 0 ? '' : '';
                ?>
                    <button class="tab-button <?php echo $active_class; ?>" data-tab="<?php echo $brand->slug; ?>"><?php echo $brand->name; ?></button>
                <?php endforeach; ?>
            </div>
        </div>


        

        <?php
        // Loop through brands and display each tab content
        $i=1;

    
            $subbrandss = get_terms(array(
                'taxonomy'   => 'brand', // Again, use your custom taxonomy name
                'hide_empty' => true,
               'except' => array(0)
              
            ));
          
        ?>
        <div class="tab-content ALL   active" id="ALL">
                <div class="slider-container">
                    <div class="brand-cards">
                        <?php


                        foreach ($subbrandss as $subbrandss) :


                            if ($subbrandss->parent != 0) {

                            // Fetch the image URL from custom field
                            $image_url = get_term_meta($subbrandss->term_id, 'brand_image', true);

                            // If no image is found, use the default image
                            if (empty($image_url)) {
                                $image_url = $default_image_url;
                            }


                            $product_count = count(get_posts(array(
                                'post_type'   => 'product', // WooCommerce product post type
                                'posts_per_page' => -1,     // Get all products
                                'tax_query'   => array(
                                    array(
                                        'taxonomy' => 'brand', // Replace with your custom taxonomy if needed
                                        'field'    => 'term_id',
                                        'terms'    => $subbrandss->term_id,
                                        'operator' => 'IN'
                                    )
                                ),
                            )));
                        ?>
                            <div class="brand-card">
                            <a href="<?php echo esc_url(get_term_link($subbrandss)); ?>">  <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($subbrandss->name); ?>"></a>
                            
                                <div class="brand-info">
                                <div class="brand-name"><a href="<?php echo esc_url(get_term_link($subbrandss)); ?>"> <?php echo esc_html($subbrandss->name); ?></a></div>
                                    <div class="brand-count">(<?php echo $product_count ?>)</div>
                                </div>
                            </div>
                        
                        <?php } endforeach; ?>
                    </div>
                </div>
     </div>


  <?php 



        foreach ($brands as $brand) :
            $subbrands = get_terms(array(
                'taxonomy'   => 'brand', // Again, use your custom taxonomy name
                'hide_empty' => true,
                'parent'     => $brand->term_id, // Get sub-brands for this parent brand
            ));
            if($i==1)
            {
                $active_classs=" ";
            }else
            {
                $active_classs="  ";

            }
        ?>
    


            <div class="tab-content " id="<?php echo $brand->slug; ?>">
                <div class="slider-container">
                    <div class="brand-cards">
                        <?php


                        foreach ($subbrands as $subbrand) :
                            // Fetch the image URL from custom field
                            $image_url = get_term_meta($subbrand->term_id, 'brand_image', true);

                            // If no image is found, use the default image
                            if (empty($image_url)) {
                                $image_url = $default_image_url;
                            }


                            $product_count = count(get_posts(array(
                                'post_type'   => 'product', // WooCommerce product post type
                                'posts_per_page' => -1,     // Get all products
                                'tax_query'   => array(
                                    array(
                                        'taxonomy' => 'brand', // Replace with your custom taxonomy if needed
                                        'field'    => 'term_id',
                                        'terms'    => $subbrand->term_id,
                                        'operator' => 'IN'
                                    )
                                ),
                            )));
                        ?>
                            <div class="brand-card">
                            <a href="<?php echo esc_url(get_term_link($subbrand)); ?>">  <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($subbrand->name); ?>"></a>
                            
                                <div class="brand-info">
                                <div class="brand-name"><a href="<?php echo esc_url(get_term_link($subbrand)); ?>"> <?php echo esc_html($subbrand->name); ?></a></div>
                                    <div class="brand-count">(<?php echo $product_count ?>)</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php $i++; endforeach; ?>
    </div>

    <script>
    jQuery(document).ready(function () {
          let isDragging = false;
          let startX, scrollLeft;

          jQuery('.brand-cards')
            .on('mousedown', function (e) {
              isDragging = true;
              startX = e.pageX - jQuery(this).offset().left;
              scrollLeft = jQuery(this).scrollLeft();
              jQuery(this).css('cursor', 'grabbing');
            })
            .on('mousemove', function (e) {
              if (!isDragging) return;
              e.preventDefault();
              const x = e.pageX - jQuery(this).offset().left;
              const walk = (x - startX) * 2; // Adjust scroll speed
              jQuery(this).scrollLeft(scrollLeft - walk);
            })
            .on('mouseup mouseleave', function () {
              isDragging = false;
              jQuery(this).css('cursor', 'grab');
            });
        });


        
        // Tab functionality
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all buttons and contents
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));

                // Add active class to clicked button and corresponding content
                button.classList.add('active');
                document.getElementById(button.dataset.tab).classList.add('active');
            });
        });
         </script>
    <?php
    return ob_get_clean(); // Return the buffered content
}

add_shortcode('all_brand_programs', 'all_brand_programs_shortcode');

// dimention weigfht code 
function add_custom_shipping_fields() {
    global $post;
     echo '<div class="options_group">';
    woocommerce_wp_text_input(
        array(
            'id'          => '_dimensional_weight',
            'label'       => __('Dimensional Weight', 'woocommerce'),
            'description' => __('Enter the dimensional weight of the product.', 'woocommerce'),
            'desc_tip'    => true,
            'type'        => 'number',
            'custom_attributes' => array(
                'step' => '0.01',
                'min' => '0'
            )
        )
    );

   

    echo '</div>';
}
// add_action('woocommerce_product_options_shipping', 'add_custom_shipping_fields');

function save_custom_shipping_fields($post_id) {
    // Save Dimensional Weight
    if (isset($_POST['_dimensional_weight'])) {
        update_post_meta($post_id, '_dimensional_weight', sanitize_text_field($_POST['_dimensional_weight']));
    }

    // Save Length + Girth
    if (isset($_POST['_length_girth'])) {
        update_post_meta($post_id, '_length_girth', sanitize_text_field($_POST['_length_girth']));
    }
}
// add_action('woocommerce_process_product_meta', 'save_custom_shipping_fields');


function display_components_table1($post_id,$qty) {
    // Get post meta
    $components_data = get_post_meta($post_id, '_components_data', true);

    // Check if data exists and is unserializable
    if (!empty($components_data)) {
        $components = maybe_unserialize($components_data);

        if (is_array($components)) {
            // echo '<table border="1">';
            echo '<tr><th colspan="2">Component</th><th colspan="2">Quantity</th></tr>';

            foreach ($components as $index => $component) {
                if (isset($component['component'])) {
                    $cqty_count = ($component['qty'] * $qty );
                    echo '<tr>';
                    // echo '<td>' . ($index + 1) . '</td>';
                    echo '<td colspan="2">' . esc_html($component['component']) . '</td>';
                    echo '<td colspan="2">' . esc_html( $cqty_count). '</td>';
              
                    echo '</tr>';
                }
            }

            // echo '</table>';
        } else {
            echo 'Invalid data format.';
        }
    } else {
        echo 'No components found.';
    }
}




// add_action('woocommerce_after_cart_table', function() {
//     echo '<pre>';
//  print_r(WC()->cart->get_cart());
    
//     echo '</pre>';
// });






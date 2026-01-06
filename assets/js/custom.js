jQuery(document).ready(function () {
     if(jQuery(window).width() < 992)
        {

            jQuery('.t-menu .elementor-widget-heading').click( function() {
                jQuery(this).toggleClass("active");
                jQuery(this).siblings().slideToggle();  
            });

            // jQuery('.filter-toggle-button').on('click', function() {
            //     jQuery('.filter-contain').toggleClass('active');
            // });

        } else {
        }

});

// jQuery(document).ready(function($) {
//     $('.elementor-menu-toggle').on('click', function() {
//         $(this).toggleClass("elementor-active");    
//     });
// });

jQuery(document).ready(function($) {
    // setTimeout(function() {
    //     $(document).on('click', '.elementor-menu-toggle', function() {
    //         $(this).toggleClass("elementor-active");    
    //     });
    // }, 100);

});



jQuery(document).ready(function($) {

    // Show the popup when clicking on #add-all-to-wishlist
    $('#add-all-to-wishlist').on('click', function(e) {
        e.preventDefault();
        $('#wishlist-popup').fadeIn();
    });

    // Close the popup when clicking on #close-popup
    $('#close-popup').on('click', function(e) {
        e.preventDefault();
        $('#wishlist-popup').fadeOut();
    });
});




// jQuery(document).ready(function($) {
//     // Define the quantity input element and price-related elements
//     const quantityInput = $('input[name="quantity"]')[0]; // Use jQuery to get the input element
//     const quantityPriceTable = document.getElementById('quantity-price-table');
//     const priceCell = document.querySelector('.product .price'); // Assuming the default price is displayed here
    
//     // Function to highlight the correct row based on the quantity and adjust the price
//     function highlightMatchingRow(quantity) {
//         const rows = quantityPriceTable.querySelectorAll('tbody tr');
//         let matchedRow = null;
//         let newPrice = null;
  
//         // Reset all previous highlights
//         rows.forEach(row => row.classList.remove('highlight'));
  
//         // Loop through each row to find the matching quantity range
//         rows.forEach(row => {
//             const rowQuantity = parseInt(row.getAttribute('data-quantity'), 10);
//             if (quantity >= rowQuantity) {
//                 matchedRow = row; // Store the matched row
//                 newPrice = row.querySelector('.price-cell').textContent; // Fetch the price for the matched row
//             }
//         });
  
//         // Highlight the last matched row (closest match, no higher quantity)
//         if (matchedRow) {
//             matchedRow.classList.add('highlight');
//             // Update the default product price
//             if (priceCell) {
//                 priceCell.innerHTML = newPrice;
//             }
//         }
//     }
  
//     // Event listener for clicks on .quantity-up and .quantity-down buttons
//     $(document).on('click', '.quantity-up', function() {
//       const currentValue = parseInt(quantityInput.value, 10) || 0;
//       quantityInput.value = currentValue + 1; // Increment quantity
//       highlightMatchingRow(quantityInput.value); // Update price based on the new quantity
//     });
  
//     $(document).on('click', '.quantity-down', function() {
//       const currentValue = parseInt(quantityInput.value, 10) || 0;
//       if (currentValue > 1) { // Prevent going below 1
//         quantityInput.value = currentValue - 1; // Decrement quantity
//         highlightMatchingRow(quantityInput.value); // Update price based on the new quantity
//       }
//     });
  
//     // Listen for changes in quantity input manually
//     $(quantityInput).on('input', function() {
//         const quantity = parseInt(quantityInput.value, 10) || 0; // Default to 0 if invalid
//         highlightMatchingRow(quantity); // Update price based on the input quantity
//     });
  
//     // Initially highlight based on the default quantity (if needed)
//     const firstQuantity = parseInt(quantityPriceTable.querySelector('tbody tr:first-child').getAttribute('data-quantity'), 10);
//     if (quantityInput) {
//         quantityInput.value = firstQuantity; // Set the input field to the first quantity
//     }
//     highlightMatchingRow(firstQuantity);
  
//     // Add event listeners to each quantity row to update the input field when clicked
//     const rows = quantityPriceTable.querySelectorAll('tbody tr');
//     rows.forEach(row => {
//         row.addEventListener('click', function() {
//             const clickedQuantity = parseInt(row.getAttribute('data-quantity'), 10);
//             if (quantityInput) {
//                 quantityInput.value = clickedQuantity; // Set the input field to the clicked quantity
//             }
//             highlightMatchingRow(clickedQuantity); // Update the price based on the clicked quantity
//         });
//     });
//   });
  
jQuery(document).ready(function($){
  $('.filter-toggle-btn').on('click', function(){
    var $panel = $('#filterPanel');

    if($panel.hasClass('open')){
      // close with fade+slide
      $panel.animate({opacity:0}, 200, function(){
        $panel.slideUp(200).removeClass('open');
      });
      $(this).text('Show Filters');
    } else {
      // open with slide+fade
      $panel.slideDown(200, function(){
        $panel.animate({opacity:1}, 200).addClass('open');
      });
      $(this).text('Hide Filters');
    }
  });
});



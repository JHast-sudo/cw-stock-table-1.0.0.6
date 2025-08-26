jQuery(document).ready(function($) {
    'use strict';
    
    console.log('CWST: Free Gifts Frontend loaded - NO PRELOADING VERSION');
    
    // Simple button activation function
    function activateButtons() {
        $('.cwst-choose-different-btn.cwst-btn-hidden').removeClass('cwst-btn-hidden');
        console.log('CWST: Gift buttons activated');
    }
    
    // Activate buttons immediately and with delays
    activateButtons();
    setTimeout(activateButtons, 100);
    setTimeout(activateButtons, 500);
    setTimeout(activateButtons, 1000);
    
    // Also on window load
    $(window).on('load', activateButtons);
    
    // Watch for cart additions
    $('body').on('adding_to_cart', function(event, $button, data) {
        console.log('CWST: Cart addition detected, checking for selected gifts...');
        
        // Get current gift selections
        const $hiddenInput = $('input[name="cwst_selected_gifts"]');
        const selectedGifts = $hiddenInput.length ? $hiddenInput.val() : '';
        
        console.log('CWST: Selected gifts from hidden input:', selectedGifts);
        
        if (selectedGifts && selectedGifts !== '[]' && selectedGifts !== '') {
            // Add gifts to cart data
            data.cwst_selected_gifts = selectedGifts;
            
            // Also store in session via AJAX
            $.ajax({
                url: cwst_ajax.ajax_url,
                type: 'POST',
                async: false,
                data: {
                    action: 'cwst_store_pending_gifts',
                    selected_gifts: selectedGifts,
                    nonce: cwst_ajax.nonce
                },
                success: function(response) {
                    console.log('CWST: Gifts stored in session:', response);
                }
            });
            
            // Backup in window object
            window.cwstLastSelectedGifts = selectedGifts;
            
            console.log('CWST: Gifts added to cart data and session');
        }
    });
    
    // Gift selection functions
    window.cwstShowGiftModal = function(productId, buttonElement) {
        console.log('CWST: Opening gift modal for product:', productId);
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
    };

    window.cwstOpenGiftModal = function() {
        console.log('CWST: Opening gift modal');
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
    };

    window.cwstCloseGiftModal = function() {
        console.log('CWST: Closing gift modal');
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    };

    window.cwstSelectGift = function(productId) {
        console.log('CWST: Selecting gift product:', productId);
        
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        if (!giftContainer) return;
        
        const selectionLimit = giftContainer.getAttribute('data-selection-limit') || '1';
        const maxGifts = parseInt(giftContainer.getAttribute('data-max-gifts')) || 1;
        const isMultipleSelection = selectionLimit !== '1';
        
        const hiddenInput = document.querySelector('input[name="cwst_selected_gifts"]');
        let currentGifts = [];
        
        if (hiddenInput && hiddenInput.value) {
            try {
                currentGifts = JSON.parse(hiddenInput.value);
            } catch (e) {
                currentGifts = [];
            }
        }
        
        if (isMultipleSelection) {
            const giftIndex = currentGifts.indexOf(productId);
            if (giftIndex > -1) {
                currentGifts.splice(giftIndex, 1);
            } else if (currentGifts.length < maxGifts) {
                currentGifts.push(productId);
            }
        } else {
            currentGifts = [productId];
        }
        
        // Update hidden input
        if (hiddenInput) {
            hiddenInput.value = JSON.stringify(currentGifts);
        }
        
        // Update display
        if (isMultipleSelection) {
            cwstUpdateMultipleGiftDisplay(currentGifts);
        } else {
            cwstUpdateSingleGiftDisplay(productId);
            cwstCloseGiftModal();
        }
        
        console.log('CWST: Updated selected gifts:', currentGifts);
    };
    
    window.cwstUpdateSingleGiftDisplay = function(productId) {
        console.log('CWST: Updating single gift display for product:', productId);
        
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        if (!giftContainer) return;
        
        // Find the selected gift data
        const giftOption = document.querySelector(`[data-product-id="${productId}"]`);
        if (!giftOption) return;
        
        const giftTitle = giftOption.querySelector('.cwst-gift-title')?.textContent || 'Selected Gift';
        const giftImage = giftOption.querySelector('.cwst-gift-image')?.src || '';
        
        // Update the main display
        const displayContent = `
            <div class="cwst-selected-gift-item">
                ${giftImage ? `<img src="${giftImage}" alt="${giftTitle}" class="cwst-selected-gift-image">` : ''}
                <span class="cwst-selected-gift-title">${giftTitle}</span>
            </div>
        `;
        
        giftContainer.querySelector('.cwst-gift-content').innerHTML = displayContent;
        
        // Show change button
        const changeButton = giftContainer.querySelector('.cwst-choose-different-btn');
        if (changeButton) {
            changeButton.classList.remove('cwst-btn-hidden');
            changeButton.style.opacity = '1';
            changeButton.style.pointerEvents = 'auto';
        }
    };
    
    window.cwstUpdateMultipleGiftDisplay = function(selectedGifts) {
        console.log('CWST: Updating multiple gift display for gifts:', selectedGifts);
        
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        if (!giftContainer) return;
        
        const giftContent = giftContainer.querySelector('.cwst-gift-content');
        if (!giftContent) return;
        
        if (selectedGifts.length === 0) {
            giftContent.innerHTML = '<p>No gifts selected yet. Click below to choose your gifts!</p>';
            return;
        }
        
        let displayContent = '<div class="cwst-selected-gifts-list">';
        
        selectedGifts.forEach(productId => {
            const giftOption = document.querySelector(`[data-product-id="${productId}"]`);
            if (giftOption) {
                const giftTitle = giftOption.querySelector('.cwst-gift-title')?.textContent || 'Selected Gift';
                const giftImage = giftOption.querySelector('.cwst-gift-image')?.src || '';
                
                displayContent += `
                    <div class="cwst-selected-gift-item">
                        ${giftImage ? `<img src="${giftImage}" alt="${giftTitle}" class="cwst-selected-gift-image">` : ''}
                        <span class="cwst-selected-gift-title">${giftTitle}</span>
                    </div>
                `;
            }
        });
        
        displayContent += '</div>';
        giftContent.innerHTML = displayContent;
        
        // Show change button
        const changeButton = giftContainer.querySelector('.cwst-choose-different-btn');
        if (changeButton) {
            changeButton.classList.remove('cwst-btn-hidden');
            changeButton.style.opacity = '1';
            changeButton.style.pointerEvents = 'auto';
        }
    };
    
    window.cwstConfirmMultipleSelection = function() {
        console.log('CWST: Confirming multiple gift selection');
        
        const hiddenInput = document.querySelector('input[name="cwst_selected_gifts"]');
        const selectedGifts = hiddenInput ? JSON.parse(hiddenInput.value || '[]') : [];
        
        if (selectedGifts.length > 0) {
            cwstUpdateMultipleGiftDisplay(selectedGifts);
            cwstCloseGiftModal();
        } else {
            alert('Please select at least one gift before confirming.');
        }
    };
});

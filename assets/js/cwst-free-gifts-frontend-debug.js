jQuery(document).ready(function($) {
    'use strict';
    
    console.log('🚀 CWST: DEBUG VERSION LOADED');
    console.log('🚀 CWST: jQuery version:', $.fn.jquery);
    console.log('🚀 CWST: cwst_ajax available:', typeof window.cwst_ajax);
    
    // Debug button activation function
    function activateButtons() {
        console.log('🔧 CWST: Attempting button activation...');
        
        const hiddenButtons = $('.cwst-choose-different-btn.cwst-btn-hidden');
        console.log('🔧 CWST: Found hidden buttons:', hiddenButtons.length);
        
        hiddenButtons.each(function(index, button) {
            console.log('🔧 CWST: Activating button', index, button);
            $(button).removeClass('cwst-btn-hidden');
            $(button).css({
                'opacity': '1',
                'pointer-events': 'auto',
                'background-color': '#007cba'
            });
        });
        
        const activeButtons = $('.cwst-choose-different-btn:not(.cwst-btn-hidden)');
        console.log('✅ CWST: Active buttons after activation:', activeButtons.length);
    }
    
    // Immediate activation
    console.log('🚀 CWST: Immediate activation');
    activateButtons();
    
    // Delayed activations with logging
    setTimeout(function() {
        console.log('🚀 CWST: 100ms activation');
        activateButtons();
    }, 100);
    
    setTimeout(function() {
        console.log('🚀 CWST: 500ms activation');
        activateButtons();
    }, 500);
    
    setTimeout(function() {
        console.log('🚀 CWST: 1000ms activation');
        activateButtons();
    }, 1000);
    
    // Window load activation
    $(window).on('load', function() {
        console.log('🚀 CWST: Window load activation');
        activateButtons();
    });
    
    // Debug modal functions
    window.cwstShowGiftModal = function(productId, buttonElement) {
        console.log('🎯 CWST: cwstShowGiftModal called');
        console.log('🎯 CWST: Product ID:', productId);
        console.log('🎯 CWST: Button element:', buttonElement);
        
        const modal = document.getElementById('cwst-gift-modal');
        console.log('🎯 CWST: Modal element found:', !!modal);
        
        if (modal) {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
            console.log('✅ CWST: Modal opened successfully');
        } else {
            console.error('❌ CWST: Modal element not found!');
        }
    };

    window.cwstOpenGiftModal = function() {
        console.log('🎯 CWST: cwstOpenGiftModal called');
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
            console.log('✅ CWST: Modal opened via cwstOpenGiftModal');
        }
    };

    window.cwstCloseGiftModal = function() {
        console.log('🎯 CWST: cwstCloseGiftModal called');
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
            console.log('✅ CWST: Modal closed');
        }
    };

    window.cwstSelectGift = function(productId) {
        console.log('🎁 CWST: cwstSelectGift called with product:', productId);
        
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        console.log('🎁 CWST: Gift container found:', !!giftContainer);
        
        if (!giftContainer) {
            console.error('❌ CWST: Gift container not found!');
            return;
        }
        
        const selectionLimit = giftContainer.getAttribute('data-selection-limit') || '1';
        const maxGifts = parseInt(giftContainer.getAttribute('data-max-gifts')) || 1;
        const isMultipleSelection = selectionLimit !== '1';
        
        console.log('🎁 CWST: Selection limit:', selectionLimit);
        console.log('🎁 CWST: Max gifts:', maxGifts);
        console.log('🎁 CWST: Multiple selection:', isMultipleSelection);
        
        const hiddenInput = document.querySelector('input[name="cwst_selected_gifts"]');
        console.log('🎁 CWST: Hidden input found:', !!hiddenInput);
        
        let currentGifts = [];
        
        if (hiddenInput && hiddenInput.value) {
            try {
                currentGifts = JSON.parse(hiddenInput.value);
                console.log('🎁 CWST: Current gifts parsed:', currentGifts);
            } catch (e) {
                console.error('❌ CWST: Error parsing current gifts:', e);
                currentGifts = [];
            }
        }
        
        if (isMultipleSelection) {
            const giftIndex = currentGifts.indexOf(productId);
            if (giftIndex > -1) {
                currentGifts.splice(giftIndex, 1);
                console.log('🎁 CWST: Removed gift from selection');
            } else if (currentGifts.length < maxGifts) {
                currentGifts.push(productId);
                console.log('🎁 CWST: Added gift to selection');
            } else {
                console.warn('⚠️ CWST: Maximum gifts reached');
            }
        } else {
            currentGifts = [productId];
            console.log('🎁 CWST: Single gift selected');
        }
        
        // Update hidden input
        if (hiddenInput) {
            hiddenInput.value = JSON.stringify(currentGifts);
            console.log('✅ CWST: Hidden input updated:', hiddenInput.value);
        }
        
        // Update display
        if (isMultipleSelection) {
            cwstUpdateMultipleGiftDisplay(currentGifts);
        } else {
            cwstUpdateSingleGiftDisplay(productId);
            cwstCloseGiftModal();
        }
    };
    
    // Debug cart integration
    $('body').on('adding_to_cart', function(event, $button, data) {
        console.log('🛒 CWST: Cart addition detected!');
        console.log('🛒 CWST: Event:', event);
        console.log('🛒 CWST: Button:', $button);
        console.log('🛒 CWST: Data before:', data);
        
        // Get current gift selections
        const $hiddenInput = $('input[name="cwst_selected_gifts"]');
        console.log('🛒 CWST: Hidden input found:', $hiddenInput.length);
        
        const selectedGifts = $hiddenInput.length ? $hiddenInput.val() : '';
        console.log('🛒 CWST: Selected gifts from input:', selectedGifts);
        
        if (selectedGifts && selectedGifts !== '[]' && selectedGifts !== '') {
            // Add gifts to cart data
            data.cwst_selected_gifts = selectedGifts;
            console.log('✅ CWST: Added gifts to cart data');
            
            // Store in session via AJAX
            if (window.cwst_ajax && window.cwst_ajax.ajax_url) {
                console.log('🛒 CWST: Storing gifts in session via AJAX');
                $.ajax({
                    url: window.cwst_ajax.ajax_url,
                    type: 'POST',
                    async: false,
                    data: {
                        action: 'cwst_store_pending_gifts',
                        selected_gifts: selectedGifts,
                        nonce: window.cwst_ajax.nonce
                    },
                    success: function(response) {
                        console.log('✅ CWST: AJAX success:', response);
                    },
                    error: function(xhr, status, error) {
                        console.error('❌ CWST: AJAX error:', error);
                    }
                });
            } else {
                console.error('❌ CWST: cwst_ajax not available for session storage');
            }
            
            // Backup in window object
            window.cwstLastSelectedGifts = selectedGifts;
            console.log('✅ CWST: Backup stored in window object');
            
        } else {
            console.warn('⚠️ CWST: No gifts selected for cart addition');
        }
        
        console.log('🛒 CWST: Final cart data:', data);
    });
    
    // Other functions with debug logging
    window.cwstUpdateSingleGiftDisplay = function(productId) {
        console.log('🖼️ CWST: Updating single gift display for:', productId);
        // Implementation here...
    };
    
    window.cwstUpdateMultipleGiftDisplay = function(selectedGifts) {
        console.log('🖼️ CWST: Updating multiple gift display for:', selectedGifts);
        // Implementation here...
    };
    
    window.cwstConfirmMultipleSelection = function() {
        console.log('✔️ CWST: Confirming multiple gift selection');
        // Implementation here...
    };
    
    // Final debug log
    setTimeout(function() {
        console.log('🔍 CWST: Final status check');
        console.log('🔍 CWST: Total buttons:', $('.cwst-choose-different-btn').length);
        console.log('🔍 CWST: Hidden buttons:', $('.cwst-choose-different-btn.cwst-btn-hidden').length);
        console.log('🔍 CWST: Active buttons:', $('.cwst-choose-different-btn:not(.cwst-btn-hidden)').length);
        console.log('🔍 CWST: Modal element:', !!document.getElementById('cwst-gift-modal'));
        console.log('🔍 CWST: Hidden input:', !!document.querySelector('input[name="cwst_selected_gifts"]'));
    }, 2000);
});

/* ═══════════════════════════════════════════════════════════════════════════
   CWST FREE GIFTS - FRONTEND JAVASCRIPT
   ═══════════════════════════════════════════════════════════════════════════ */

jQuery(document).ready(function($) {
    console.log('CWST Gifts Frontend - Script loaded');
    
    // UX Improvement: Show buttons when JavaScript is ready
    function showReadyButtons() {
        $('.cwst-choose-different-btn.cwst-btn-hidden').removeClass('cwst-btn-hidden');
        console.log('CWST: Gift buttons are now ready for interaction');
    }
    
    // Initial button activation
    showReadyButtons();
    
    // Also watch for any dynamically added buttons
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length > 0) {
                showReadyButtons();
            }
        });
    });
    
    // Start observing
    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    }
    
    // SOLUTION: Prevent form resubmit warnings by handling page navigation
    if (window.performance && window.performance.navigation.type === 1) {
        // Page was refreshed - clear any POST data from browser history
        window.history.replaceState({}, document.title, window.location.pathname + window.location.search);
    }
    
    // SOLUTION: Handle browser back button to prevent resubmit warnings
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            // Page was restored from bfcache (back/forward cache)
            window.location.reload();
        }
    });
    
    // ═══════════════════════════════════════════════════════════════════════════
    // BEAUTIFUL GIFTS FUNCTIONALITY
    // ═══════════════════════════════════════════════════════════════════════════
    
    // Global functions for beautiful gift display
    window.cwstShowGiftModal = function(productId) {
        console.log('CWST: Opening gift modal for product:', productId);
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden'; // Prevent background scroll
            
            // Get selection configuration
            const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
            const selectionLimit = giftContainer ? giftContainer.getAttribute('data-selection-limit') || '1' : '1';
            const maxGifts = parseInt(giftContainer ? giftContainer.getAttribute('data-max-gifts') || 1 : 1);
            const isMultipleSelection = selectionLimit !== '1';
            
            // Initialize selection state from hidden input, but reset to defaults if card shows defaults
            const hiddenInput = document.querySelector('.cwst-selected-gifts');
            let currentGifts = [];
            
            // Check if card is showing default selections by looking at the currently displayed gifts
            const displayedGifts = [];
            const giftItems = document.querySelectorAll('.cwst-gift-item[data-product-id]');
            giftItems.forEach(item => {
                const productId = parseInt(item.getAttribute('data-product-id'));
                if (productId) displayedGifts.push(productId);
            });
            
            // If we have displayed gifts, use those as the current selection (this syncs with card)
            if (displayedGifts.length > 0) {
                currentGifts = displayedGifts;
                // Update hidden input to match what's actually displayed
                if (hiddenInput) {
                    hiddenInput.value = JSON.stringify(currentGifts);
                }
            } else {
                // Fallback to hidden input value if no display found
                currentGifts = hiddenInput ? JSON.parse(hiddenInput.value || '[]') : [];
            }
            
            // Auto-fill with random products for multiple selection if starting empty
            if (isMultipleSelection && currentGifts.length === 0) {
                const availableGifts = [];
                document.querySelectorAll('.cwst-gift-option').forEach(option => {
                    const optionProductId = parseInt(option.getAttribute('data-product-id'));
                    availableGifts.push(optionProductId);
                });
                
                // Shuffle array for random selection
                for (let i = availableGifts.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [availableGifts[i], availableGifts[j]] = [availableGifts[j], availableGifts[i]];
                }
                
                // Auto-select random products up to limit
                const maxSelections = selectionLimit === 'all' ? availableGifts.length : maxGifts;
                for (let i = 0; i < Math.min(maxSelections, availableGifts.length); i++) {
                    currentGifts.push(availableGifts[i]);
                }
                
                // Update hidden input with auto-selection
                if (hiddenInput) {
                    hiddenInput.value = JSON.stringify(currentGifts);
                }
                
                // Update main display with auto-selected gifts
                if (currentGifts.length > 0) {
                    cwstUpdateMultipleGiftDisplay(currentGifts);
                }
            }
            
            // Update modal selection state
            document.querySelectorAll('.cwst-gift-option').forEach(option => {
                const optionProductId = parseInt(option.getAttribute('data-product-id'));
                const checkbox = option.querySelector('.cwst-selection-checkbox');
                const selectBtn = option.querySelector('.cwst-select-gift-btn');
                
                if (currentGifts.includes(optionProductId)) {
                    option.classList.add('selected');
                    if (checkbox) checkbox.classList.add('selected');
                    if (selectBtn) selectBtn.textContent = '✕';
                } else {
                    option.classList.remove('selected');
                    if (checkbox) checkbox.classList.remove('selected');
                    if (selectBtn) selectBtn.textContent = isMultipleSelection ? 'Select' : 'Select This Gift';
                }
            });
            
            // Update modal title with current selection count
            const modalTitle = document.querySelector('.cwst-modal-header h3');
            if (modalTitle && maxGifts > 1) {
                modalTitle.textContent = `Select up to ${maxGifts} Gifts (${currentGifts.length} selected)`;
            }
        }
    };

    window.cwstCloseGiftModal = function() {
        console.log('CWST: Closing gift modal');
        const modal = document.getElementById('cwst-gift-modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = ''; // Restore scroll
        }
    };

    window.cwstSelectGift = function(productId) {
        console.log('CWST: Selecting gift product:', productId);
        
        // Get the main gift container
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        if (!giftContainer) return;
        
        // Get selection limit from container data
        const selectionLimit = giftContainer.getAttribute('data-selection-limit') || '1';
        const maxGifts = parseInt(giftContainer.getAttribute('data-max-gifts')) || 1;
        const isMultipleSelection = selectionLimit !== '1' && selectionLimit !== 'all';
        
        console.log('CWST: Selection limit:', selectionLimit, 'Max gifts:', maxGifts, 'Is multiple:', isMultipleSelection);
        
        // Get current selected gifts
        const hiddenInput = document.querySelector('.cwst-selected-gifts');
        const currentGifts = hiddenInput ? JSON.parse(hiddenInput.value || '[]') : [];
        
        if (isMultipleSelection) {
            // Handle multiple selection logic
            const giftOption = document.querySelector(`.cwst-gift-option[data-product-id="${productId}"]`);
            if (!giftOption) return;
            
            // Toggle selection
            const isCurrentlySelected = giftOption.classList.contains('selected');
            const checkbox = giftOption.querySelector('.cwst-selection-checkbox');
            const selectBtn = giftOption.querySelector('.cwst-select-gift-btn');
            
            if (isCurrentlySelected) {
                // Deselect
                giftOption.classList.remove('selected');
                if (checkbox) checkbox.classList.remove('selected');
                if (selectBtn) selectBtn.textContent = 'Select';
                const index = currentGifts.indexOf(parseInt(productId));
                if (index > -1) currentGifts.splice(index, 1);
            } else {
                // Select (if under limit)
                if (currentGifts.length < maxGifts) {
                    giftOption.classList.add('selected');
                    if (checkbox) checkbox.classList.add('selected');
                    if (selectBtn) selectBtn.textContent = '✕';
                    currentGifts.push(parseInt(productId));
                } else {
                    alert(`You can only select ${maxGifts} gifts total. Please unselect a gift first.`);
                    return;
                }
            }
            
            // Update hidden input
            if (hiddenInput) {
                hiddenInput.value = JSON.stringify(currentGifts);
            }
            
            // Update modal selection count display
            const selectedCount = currentGifts.length;
            const modalTitle = document.querySelector('.cwst-modal-header h3');
            if (modalTitle) {
                modalTitle.textContent = `Select up to ${maxGifts} Gifts (${selectedCount} selected)`;
            }
            
            // Update the main display immediately with current selection
            if (selectedCount > 0) {
                cwstUpdateMultipleGiftDisplay(currentGifts);
            } else {
                // Show placeholder when no selection
                cwstShowMultipleGiftPlaceholder(maxGifts);
            }
            
        } else {
            // Single selection logic (existing behavior)
            cwstUpdatePrimaryGiftDisplay(productId);
            window.cwstCloseGiftModal();
            
            // Update hidden input with single selection
            if (hiddenInput) {
                hiddenInput.value = JSON.stringify([parseInt(productId)]);
            }
        }
    };

    function cwstUpdatePrimaryGiftDisplay(productId) {
        // Find the gift option in the modal
        const giftOption = document.querySelector(`[data-product-id="${productId}"]`);
        if (!giftOption) return;
        
        const primaryDisplay = document.getElementById('cwst-primary-gift-display');
        if (!primaryDisplay) return;
        
        // Get the gift details from the modal option
        const image = giftOption.querySelector('img');
        const title = giftOption.querySelector('h5');
        const price = giftOption.querySelector('.cwst-crossed-price');
        
        if (image && title) {
            // Update the primary display thumbnail
            const primaryThumbnail = primaryDisplay.querySelector('.cwst-gift-thumbnail img');
            if (primaryThumbnail) {
                primaryThumbnail.src = image.src;
                primaryThumbnail.alt = image.alt;
            }
            
            // Update the primary display title
            const primaryTitle = primaryDisplay.querySelector('.cwst-gift-product-name');
            if (primaryTitle) {
                primaryTitle.textContent = title.textContent;
            }
            
            // Update the primary display price
            const primaryPrice = primaryDisplay.querySelector('.cwst-original-price');
            if (primaryPrice && price) {
                primaryPrice.innerHTML = price.innerHTML;
            }
        }
    }

    function cwstUpdateMultipleGiftDisplay(selectedGiftIds) {
        console.log('CWST: Updating multiple gift display with:', selectedGiftIds);
        
        const primaryDisplay = document.getElementById('cwst-primary-gift-display');
        if (!primaryDisplay) return;
        
        // Build new HTML for multiple gifts display
        let multipleGiftsHtml = '<div class="cwst-multiple-gifts-container">';
        
        selectedGiftIds.forEach(function(productId) {
            const giftOption = document.querySelector(`.cwst-gift-option[data-product-id="${productId}"]`);
            if (!giftOption) return;
            
            const image = giftOption.querySelector('img');
            const title = giftOption.querySelector('h5');
            
            if (image && title) {
                multipleGiftsHtml += `
                    <div class="cwst-gift-thumbnail cwst-multiple-gift-item" data-product-id="${productId}">
                        <img src="${image.src}" alt="${image.alt}" style="width: 80px; height: 120px; object-fit: cover; border-radius: 4px;">
                        <div class="cwst-free-bubble">
                            <span class="cwst-free-icon">🎁</span>
                            <span class="cwst-free-text">FREE</span>
                        </div>
                    </div>
                `;
            }
        });
        
        multipleGiftsHtml += '</div>';
        
        // Update the primary display
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        const maxGifts = giftContainer ? parseInt(giftContainer.getAttribute('data-max-gifts')) || selectedGiftIds.length : selectedGiftIds.length;
        
        primaryDisplay.innerHTML = `
            ${multipleGiftsHtml}
            <div class="cwst-gift-details">
                <h4 class="cwst-gift-product-name">${selectedGiftIds.length} Free Gifts Selected</h4>
                <button type="button" class="cwst-choose-different-btn" onclick="cwstShowGiftModal(${giftContainer ? giftContainer.getAttribute('data-product-id') || 0 : 0})">
                    Change Gifts
                </button>
            </div>
        `;
    }

    function cwstShowMultipleGiftPlaceholder(maxGifts) {
        const primaryDisplay = document.getElementById('cwst-primary-gift-display');
        if (!primaryDisplay) return;
        
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        const productId = giftContainer ? giftContainer.getAttribute('data-product-id') || 0 : 0;
        
        primaryDisplay.innerHTML = `
            <div class="cwst-multiple-gifts-placeholder">
                <div class="cwst-placeholder-text">
                    <h4 class="cwst-gift-product-name">Select up to ${maxGifts} Free Gifts</h4>
                    <button type="button" class="cwst-choose-different-btn" onclick="cwstShowGiftModal(${productId})">
                        Change Gifts
                    </button>
                </div>
            </div>
        `;
    }

    // Confirm multiple selection button handler
    window.cwstConfirmMultipleSelection = function() {
        const giftContainer = document.querySelector('.cwst-beautiful-gift-display');
        if (!giftContainer) return;
        
        const selectedGifts = document.querySelectorAll('.cwst-gift-option.selected');
        const maxGifts = parseInt(giftContainer.getAttribute('data-max-gifts')) || 1;
        
        if (selectedGifts.length === 0) {
            alert('Please select at least one gift.');
            return;
        }
        
        if (selectedGifts.length > maxGifts) {
            alert(`Please select no more than ${maxGifts} gift${maxGifts > 1 ? 's' : ''}.`);
            return;
        }
        
        // Get selected product IDs
        const selectedIds = Array.from(selectedGifts).map(option => 
            parseInt(option.getAttribute('data-product-id'))
        );
        
        // Get main product ID for session storage
        const mainProductId = giftContainer.getAttribute('data-product-id') || 
                             document.querySelector('.product').getAttribute('data-product_id') ||
                             window.cwstProductId || 82; // fallback
        
        console.log('CWST: Storing gift selection via AJAX - Product:', mainProductId, 'Gifts:', selectedIds);
        
        // Store selection in session via AJAX
        $.post(cwstGiftsFrontend.ajaxurl, {
            action: 'cwst_add_gift_to_cart',
            main_product_id: mainProductId,
            selected_gifts: selectedIds,
            nonce: cwstGiftsFrontend.nonce
        })
        .done(function(response) {
            console.log('CWST: Gift selection stored successfully:', response);
            
            // Update display and close modal
            cwstUpdateMultipleGiftDisplay(selectedIds);
            
            // Update hidden input
            const hiddenInput = document.querySelector('.cwst-selected-gifts');
            if (hiddenInput) {
                hiddenInput.value = JSON.stringify(selectedIds);
            }
            
            window.cwstCloseGiftModal();
            
            // Show success message
            alert('Gift selection saved! Now add the main product to cart.');
        })
        .fail(function(xhr, status, error) {
            console.error('CWST: Failed to store gift selection:', error);
            alert('Failed to save gift selection. Please try again.');
        });
    };

    // Handle modal clicks (click outside to close)
    $(document).on('click', '#cwst-gift-modal', function(e) {
        if (e.target === this) {
            window.cwstCloseGiftModal();
        }
    });

    // Handle escape key to close modal
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            window.cwstCloseGiftModal();
        }
    });

    // Handle add to cart integration for beautiful gifts
    $(document.body).on('adding_to_cart', function(event, button, data) {
        console.log('CWST: Product being added to cart, checking for gifts');
        // Get selected gifts
        const giftDisplay = $('.cwst-beautiful-gift-display');
        if (giftDisplay.length > 0) {
            const selectedGifts = giftDisplay.find('.cwst-selected-gifts').val();
            if (selectedGifts) {
                console.log('CWST: Adding gift data to cart request:', selectedGifts);
                // Add gift data to the cart request
                data.cwst_selected_gifts = selectedGifts;
            }
        }
    });
    
    // Show success message when gift is added with main product
    $(document.body).on('added_to_cart', function(event, fragments, cart_hash, button) {
        console.log('CWST: Product added to cart successfully');
        const giftDisplay = $('.cwst-beautiful-gift-display');
        if (giftDisplay.length > 0) {
            // Show a nice success animation
            giftDisplay.addClass('cwst-gift-added-animation');
            setTimeout(function() {
                giftDisplay.removeClass('cwst-gift-added-animation');
            }, 2000);
        }
        
        // SOLUTION: Redirect to prevent form resubmit warning
        // Use a small delay to ensure cart updates are processed
        setTimeout(function() {
            // Method 1: Use replaceState to clear POST data from browser history
            if (window.history && window.history.replaceState) {
                const currentUrl = window.location.href.split('#')[0]; // Remove anchors
                window.history.replaceState({}, document.title, currentUrl);
                console.log('CWST: Cleared POST state from browser history');
            }
            
            // Method 2: Set cache control for the current page
            if (document.createElement) {
                const meta = document.createElement('meta');
                meta.httpEquiv = 'Cache-Control';
                meta.content = 'no-cache, no-store, must-revalidate';
                document.head.appendChild(meta);
            }
            
            // Method 3: Alternative - redirect to cart page (uncomment if needed)
            // if (typeof wc_add_to_cart_params !== 'undefined' && wc_add_to_cart_params.cart_url) {
            //     window.location.href = wc_add_to_cart_params.cart_url;
            // }
        }, 100);
    });
    
    // ═══════════════════════════════════════════════════════════════════════════
    // MODAL INTERACTION HANDLERS
    // ═══════════════════════════════════════════════════════════════════════════

    // Handle gift selection in modal
    $(document).on('click', '.cwst-modal-gift-option', function(e) {
        e.preventDefault();
        
        // Remove previous selections
        $('.cwst-modal-gift-option').removeClass('selected');
        
        // Select this option
        $(this).addClass('selected');
        
        // Enable confirm button if it exists
        $('.cwst-modal-confirm').prop('disabled', false);
    });

    // Handle modal clicks (click outside to close)
    $(document).on('click', '#cwst-gift-modal', function(e) {
        if (e.target === this) {
            cwstCloseGiftModal();
        }
    });

    // Handle escape key to close modal
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            cwstCloseGiftModal();
        }
    });

    // Handle modal close button
    $(document).on('click', '.cwst-modal-close', function(e) {
        e.preventDefault();
        cwstCloseGiftModal();
    });

    // Handle modal confirm button (if exists)
    $(document).on('click', '.cwst-modal-confirm', function(e) {
        e.preventDefault();
        
        var $selected = $('.cwst-modal-gift-option.selected');
        if ($selected.length === 0) {
            alert(cwstGiftsFrontend.strings && cwstGiftsFrontend.strings.select_gift || 'Please select a gift first');
            return;
        }
        
        var productId = $selected.data('product-id');
        var ruleId = $selected.data('rule-id');
        
        addGiftToCart(productId, ruleId, $(this));
    });
    
    // Handle button loading states for choose different buttons
    $(document).on('click', '.cwst-choose-different-btn', function(e) {
        var button = $(this);
        button.addClass('loading');
        console.log('CWST: Added loading state to button via event listener');
        
        // Remove loading state after a short delay (modal should appear)
        setTimeout(function() {
            button.removeClass('loading');
            console.log('CWST: Removed loading state from button');
        }, 500);
    });
});

// Add success animation styles dynamically
(function() {
    const style = document.createElement('style');
    style.textContent = `
        .cwst-gift-added-animation {
            animation: giftAddedPulse 0.6s ease-in-out;
        }
        
        @keyframes giftAddedPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2); }
            100% { transform: scale(1); }
        }
        
        .cwst-gift-added-animation::after {
            content: '✓ Gift Added to Cart!';
            position: absolute;
            top: 10px;
            right: 20px;
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3);
            animation: slideInOut 2s ease-in-out;
            z-index: 1000;
        }
        
        @keyframes slideInOut {
            0% { opacity: 0; transform: translateX(20px); }
            20% { opacity: 1; transform: translateX(0); }
            80% { opacity: 1; transform: translateX(0); }
            100% { opacity: 0; transform: translateX(20px); }
        }
    `;
    document.head.appendChild(style);
})();

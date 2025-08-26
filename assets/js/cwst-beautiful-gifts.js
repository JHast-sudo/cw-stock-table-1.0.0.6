/**
 * CWST Beautiful Gifts Frontend JavaScript
 * Handles modal interactions and gift selection
 */

// Global functions for beautiful gift display
function cwstShowGiftModal(productId) {
    const modal = document.getElementById('cwst-gift-modal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden'; // Prevent background scroll
    }
}

function cwstCloseGiftModal() {
    const modal = document.getElementById('cwst-gift-modal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = ''; // Restore scroll
    }
}

function cwstSelectGift(productId) {
    // Update the primary display with selected gift
    cwstUpdatePrimaryGiftDisplay(productId);
    
    // Close modal
    cwstCloseGiftModal();
    
    // Update hidden input with selected gift
    const hiddenInput = document.querySelector('.cwst-selected-gifts');
    if (hiddenInput) {
        const currentGifts = JSON.parse(hiddenInput.value || '[]');
        // For now, single selection - replace the array
        hiddenInput.value = JSON.stringify([productId]);
    }
}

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

// Handle modal clicks (click outside to close)
document.addEventListener('click', function(e) {
    const modal = document.getElementById('cwst-gift-modal');
    if (modal && e.target === modal) {
        cwstCloseGiftModal();
    }
});

// Handle escape key to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cwstCloseGiftModal();
    }
});

// Handle add to cart integration
jQuery(document).ready(function($) {
    // Hook into WooCommerce add to cart
    $(document.body).on('adding_to_cart', function(event, button, data) {
        // Get selected gifts
        const giftDisplay = $('.cwst-beautiful-gift-display');
        if (giftDisplay.length > 0) {
            const selectedGifts = giftDisplay.find('.cwst-selected-gifts').val();
            if (selectedGifts) {
                // Add gift data to the cart request
                data.cwst_selected_gifts = selectedGifts;
            }
        }
    });
    
    // Show success message when gift is added with main product
    $(document.body).on('added_to_cart', function(event, fragments, cart_hash, button) {
        const giftDisplay = $('.cwst-beautiful-gift-display');
        if (giftDisplay.length > 0) {
            // Show a nice success animation
            giftDisplay.addClass('cwst-gift-added-animation');
            setTimeout(function() {
                giftDisplay.removeClass('cwst-gift-added-animation');
            }, 2000);
        }
    });
});

// Add success animation styles dynamically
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
    }
    
    @keyframes slideInOut {
        0% { opacity: 0; transform: translateX(20px); }
        20% { opacity: 1; transform: translateX(0); }
        80% { opacity: 1; transform: translateX(0); }
        100% { opacity: 0; transform: translateX(20px); }
    }
`;
document.head.appendChild(style);

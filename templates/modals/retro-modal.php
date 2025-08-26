<?php
/**
 * Retro Gaming Modal Template
 * 
 * @param string $product_name
 * @param string $product_image_url
 * @param string $activation_code
 * @param string $customer_email
 */

if (!defined('ABSPATH')) {
    exit;
}

// Extract product_id from data array
$product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap');

.cwst-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 999999;
    padding: 20px;
}

.cwst-retro-modal {
    font-family: 'Press Start 2P', cursive;
    background: linear-gradient(145deg, #000428 0%, #004e92 100%);
    border: 4px solid #00d4ff;
    border-radius: 0;
    max-width: 700px;
    width: 700px;
    height: 480px;
    position: relative;
    display: flex;
    box-shadow: 
        0 0 30px #00d4ff,
        inset 0 0 30px rgba(0, 212, 255, 0.1);
}

.cwst-retro-modal .left-panel {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    flex: 0 0 280px;
    padding: 25px 15px;
    border-right: 4px solid #00d4ff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
}

.cwst-retro-modal .left-panel::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: repeating-linear-gradient(
        0deg,
        transparent,
        transparent 2px,
        rgba(0, 212, 255, 0.1) 2px,
        rgba(0, 212, 255, 0.1) 4px
    );
    pointer-events: none;
}

.cwst-retro-modal .product-container {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 3px 0 8px 0;
}

.cwst-retro-modal .product-image {
    width: 100%;
    max-width: 210px;
    height: 350px;
    border: 2px solid #ff6b6b;
    position: relative;
    overflow: hidden;
    image-rendering: pixelated;
    box-shadow: 
        0 25px 50px rgba(0, 0, 0, 0.6),
        0 15px 30px rgba(0, 0, 0, 0.4),
        0 8px 16px rgba(0, 0, 0, 0.3),
        inset 0 2px 4px rgba(0, 212, 255, 0.2);
    transform: translateY(-5px);
    transition: all 0.3s ease;
}

.cwst-retro-modal .product-image:hover {
    transform: translateY(-8px);
    box-shadow: 
        0 35px 70px rgba(0, 0, 0, 0.7),
        0 20px 40px rgba(0, 0, 0, 0.5),
        0 12px 24px rgba(0, 0, 0, 0.4),
        inset 0 2px 4px rgba(0, 212, 255, 0.3);
}

.cwst-retro-modal .product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    image-rendering: pixelated;
    filter: contrast(1.2) saturate(1.4);
    position: relative;
    z-index: 0;
}

.cwst-retro-modal .product-image::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: scan 3s infinite;
    pointer-events: none;
    z-index: 2;
}

.cwst-retro-modal .product-image::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    
    pointer-events: none;
    z-index: 1;
}

@keyframes scan {
    0% { left: -100%; }
    50% { left: 100%; }
    100% { left: 100%; }
}

.cwst-retro-modal .insert-coin-btn {
    background: linear-gradient(145deg, #00ff00 0%, #00cc00 100%);
    color: #000;
    border: 2px solid #ffdd59;
    padding: 4px 8px;
    font-family: 'Press Start 2P', cursive;
    font-size: 12px;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 210px;
    max-width: 210px;
    image-rendering: pixelated;
    box-shadow: 0 4px 0 #00aa00;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin: 0 auto;
}

.cwst-retro-modal .insert-coin-btn:hover {
    transform: translateY(2px);
    box-shadow: 0 2px 0 #00aa00;
}

.cwst-retro-modal .cwst-dropdown-arrow {
    font-size: 8px;
    margin-left: 4px;
}

.cwst-retro-modal .cwst-gift-dropdown {
    margin-top: 10px;
    width: 210px; /* Same width as Gift It button */
    height: 170px; /* Default height to show 3-4 items */
    max-height: 220px; /* Maximum height limit */
    overflow-y: auto; /* Enable vertical scrolling */
    overflow-x: hidden; /* Hide horizontal scrolling */
    position: relative;
    z-index: 1000;
    
    /* Center the dropdown relative to the left panel */
    margin-left: auto;
    margin-right: auto;
    
    /* Enhanced scrollbar styling for retro theme */
    scrollbar-width: thin;
    scrollbar-color: #00d4ff #000428;
    
    /* Add subtle background and border for better visibility */
    background: rgba(0, 4, 40, 0.98);
    border: 2px solid #00d4ff;
    border-radius: 4px;
    box-shadow: 
        0 6px 12px rgba(0, 0, 0, 0.7),
        inset 0 2px 4px rgba(0, 212, 255, 0.3),
        0 0 20px rgba(0, 212, 255, 0.4);
    
    /* Ensure proper display when shown */
    min-height: 150px; /* Minimum height to show at least 3 items */
}

/* Custom scrollbar for Webkit browsers (Chrome, Safari, etc.) */
.cwst-retro-modal .cwst-gift-dropdown::-webkit-scrollbar {
    width: 8px;
}

.cwst-retro-modal .cwst-gift-dropdown::-webkit-scrollbar-track {
    background: #000428;
    border-radius: 2px;
    border: 1px solid #004080;
}

.cwst-retro-modal .cwst-gift-dropdown::-webkit-scrollbar-thumb {
    background: linear-gradient(180deg, #00d4ff 0%, #0088cc 100%);
    border-radius: 2px;
    border: 1px solid #00a0dd;
    min-height: 20px;
}

.cwst-retro-modal .cwst-gift-dropdown::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(180deg, #00ffff 0%, #00ccff 100%);
    box-shadow: 0 0 4px rgba(0, 255, 255, 0.5);
}

.cwst-retro-modal .cwst-gift-dropdown::-webkit-scrollbar-corner {
    background: #000428;
}

.cwst-retro-modal .cwst-occasion-btn {
    width: 100%;
    background: #000428;
    color: #00ff00;
    border: 2px solid #00d4ff;
    padding: 8px 12px;
    font-family: 'Press Start 2P', cursive;
    font-size: 9px; /* Increased by 30% from 7px */
    cursor: pointer;
    image-rendering: pixelated;
    margin-bottom: 5px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 2px 0 #006699, 0 0 10px rgba(0, 212, 255, 0.3);
    /* Ensure buttons don't shrink in scrollable container */
    flex-shrink: 0;
}

.cwst-retro-modal .cwst-occasion-btn:hover {
    background: #001133;
    color: #00ffff;
    transform: translateY(1px);
    box-shadow: 0 1px 0 #006699, 0 0 15px rgba(0, 255, 255, 0.5);
}

.cwst-retro-modal .cwst-occasion-btn:active {
    transform: translateY(2px);
    box-shadow: 0 0 0 #006699, 0 0 20px rgba(0, 255, 0, 0.7);
    background: #002244;
    color: #00ff88;
}

/* Make theme icons 100% bigger (double size) */
.cwst-retro-modal .cwst-theme-icon {
    font-size: 200%; /* 100% bigger = double size */
    margin-right: 8px;
    display: inline-block;
    vertical-align: middle;
}

/* Enhanced focus styles for better accessibility */
.cwst-retro-modal .cwst-gift-dropdown:focus {
    outline: 2px solid #00ffff;
    outline-offset: 2px;
}

.cwst-retro-modal .right-panel {
    background: linear-gradient(135deg, #2a5298 0%, #1e3c72 100%);
    flex: 1;
    padding: 30px 25px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #00d4ff;
    position: relative;
}

.cwst-retro-modal .game-won {
    font-family: 'Press Start 2P', cursive;
    font-size: 42px;
    color: #ffff00;
    text-transform: uppercase;
    margin-bottom: 12px;
    text-shadow: 2px 2px 0 #ff6b6b;
    text-align: center;
    animation: blink 1s infinite;
}

@keyframes blink {
    0%, 50% { opacity: 1; }
    51%, 100% { opacity: 0.5; }
}

.cwst-retro-modal .achievement {
    color: #00ff00;
    font-size: 12px;
    margin-bottom: 25px;
    text-align: center;
    animation: glow 2s ease-in-out infinite alternate;
}

@keyframes glow {
    from { text-shadow: 0 0 5px #00ff00; }
    to { text-shadow: 0 0 15px #00ff00, 0 0 20px #00ff00; }
}

.cwst-retro-modal .unlock-box {
    background: #000;
    border: 2px solid #ffff00;
    padding: 10px;
    margin: 30px 0 2px 10;
    position: relative;
}

.cwst-retro-modal .unlock-box::before {
    content: '★ UNLOCK CODE ★';
    position: absolute;
    top: -10px;
    left: 50%;
    transform: translateX(-50%);
    background: #000;
    color: #ffff00;
    padding: 0 10px;
    font-size: 8px;
}

.cwst-retro-modal .code-area {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
}

.cwst-retro-modal .how-to-download {
    color: #ffff00;
    font-size: 12px;
    font-weight: normal;
    text-decoration: underline;
    cursor: pointer;
    margin-top: 11px;
    text-align: center;
    transition: all 0.3s ease;
}

.cwst-retro-modal .how-to-download:hover {
    color: #00ffff;
    text-shadow: 0 0 10px #00ffff;
}

.cwst-retro-modal .unlock-code {
    font-family: 'Press Start 2P', cursive;
    font-size: 10px;
    color: #00ff00;
    background: #001100;
    padding: 5px;
    border: 1px solid #00ff00;
    flex: 1;
    text-align: center;
    letter-spacing: 1px;
    animation: codeGlow 1.5s infinite;
}

@keyframes codeGlow {
    0%, 100% { 
        box-shadow: 0 0 5px #00ff00;
        border-color: #00ff00;
    }
    50% { 
        box-shadow: 0 0 15px #00ff00;
        border-color: #00ffff;
    }
}

.cwst-retro-modal .grab-btn {
    background: #ffff00;
    color: #000;
    border: 2px solid #ffaa00;
    padding: 5px 16px;
    font-family: 'Press Start 2P', cursive;
    font-size: 8px;
    cursor: pointer;
    text-transform: uppercase;
    transition: all 0.1s ease;
    box-shadow: 0 3px 0 #cc8800;
}

.cwst-retro-modal .grab-btn:hover {
    transform: translateY(1px);
    box-shadow: 0 2px 0 #cc8800;
}

.cwst-retro-modal .game-over {
    color: #00d4ff;
    font-size: 10px;
    text-align: center;
    margin-top: 20px;
}

.cwst-retro-modal .email-address {
    color: #00ff00;
    font-family: 'Press Start 2P', cursive;
    font-size: 10px;
    margin-top: 8px;
    text-align: center;
    text-shadow: 0 0 8px #00ff00;
}

.cwst-retro-modal .close-btn {
    position: absolute;
    top: 15px;
    right: 15px;
    background: linear-gradient(135deg, #ff6b6b 0%, #ff3333 100%);
    color: white;
    border: 2px solid #ffdd59;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Press Start 2P', cursive;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 1000;
    box-shadow: 0 4px 0 #cc0000, 0 0 15px rgba(255, 107, 107, 0.5);
    image-rendering: pixelated;
}

.cwst-retro-modal .close-btn:hover {
    transform: translateY(2px) scale(1.1);
    box-shadow: 0 2px 0 #cc0000, 0 0 25px rgba(255, 107, 107, 0.8);
    background: linear-gradient(135deg, #ff8888 0%, #ff5555 100%);
}

@media (max-width: 768px) {
    .cwst-retro-modal {
        flex-direction: column;
        max-width: 400px;
        width: 90vw;
        height: auto;
        min-height: 500px;
    }
    
    .cwst-retro-modal .left-panel {
        border-right: none;
        border-bottom: 4px solid #00d4ff;
        flex: none;
    }
    
    .cwst-retro-modal .right-panel {
        flex: 1;
    }
    
    .cwst-retro-modal .game-won {
        font-size: 24px;
    }
    
    .cwst-retro-modal .product-image {
        height: 280px;
        max-width: 160px;
    }
}
</style>

<div class="cwst-modal-overlay" id="cwst-retro-modal">
    <div class="cwst-retro-modal">
        <button class="close-btn" onclick="cwstCloseModal()">X</button>
        
        <div class="left-panel">
            <div class="product-container">
                <div class="product-image">
                    <img src="<?php echo esc_url($product_image_url); ?>" alt="<?php echo esc_attr($product_name); ?>" />
                </div>
            </div>
        <?php if (!empty($activation_code)): ?>
        <?php if (function_exists('cwst_is_gifting_enabled') && cwst_is_gifting_enabled()): ?>
        <button class="insert-coin-btn cwst-gift-button" onclick="cwstToggleOccasionDropdown()">
            <span style="font-size: 20px;">🎁</span>
            <span>Gift It</span>
            <span class="cwst-dropdown-arrow">▼</span>
        </button>
        
        <!-- Occasion Selection Dropdown -->
        <div class="cwst-gift-dropdown" id="cwst-gift-dropdown" style="display: none;">
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('christmas')">
                <span class="cwst-theme-icon">🎄</span> Christmas Theme
            </button>
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('birthday')">
                <span class="cwst-theme-icon">🎂</span> Birthday Theme
            </button>
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('valentine')">
                <span class="cwst-theme-icon">💖</span> Valentine Theme
            </button>
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('easter')">
                <span class="cwst-theme-icon">🐰</span> Easter Theme
            </button>
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('anniversary')">
                <span class="cwst-theme-icon">💕</span> Anniversary Theme
            </button>
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('graduation')">
                <span class="cwst-theme-icon">🎓</span> Graduation Theme
            </button>
            <button class="cwst-occasion-btn" onclick="cwstSelectOccasion('general')">
                <span class="cwst-theme-icon">🎮</span> General Theme
            </button>
        </div>
        <?php endif; // End gifting check ?>
        <?php endif; ?>
        </div>
        
        <div class="right-panel">
            <h1 class="game-won">Game Won!</h1>
            <p class="achievement">High score! Your key is ready for download.</p>
            
            <?php if (function_exists('cwst_is_modal_keys_enabled') && cwst_is_modal_keys_enabled()): ?>
            <div class="unlock-box">
                <div class="code-area">
                    <div class="unlock-code"><?php echo esc_html($activation_code); ?></div>
                    <button class="grab-btn" onclick="cwstCopyCode('<?php echo esc_js($activation_code); ?>')">Grab</button>
                </div>
                <?php if (!empty($product_id) && $product_id > 0): ?>
                <p class="how-to-download">
                    <a href="javascript:void(0);" onclick="cwstOpenInstructions(<?php echo intval($product_id); ?>)" 
                       style="color: #00ff00; text-decoration: none; border-bottom: 1px dotted #00ff00;">
                        How To Download
                    </a>
                </p>
                <?php else: ?>
                <p class="how-to-download">How To Download</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <p class="game-over">
                Bonus. Key Faxed to Winners Address. Check Inbox & Spam:
            </p>
            <p class="email-address"><?php echo esc_html($customer_email); ?></p>
        </div>
    </div>
</div>

<script>
// WordPress AJAX configuration
window.cwstAjax = {
    ajax_url: '<?php echo admin_url('admin-ajax.php'); ?>',
    nonce: '<?php echo wp_create_nonce('cwst_key_delivery_nonce'); ?>',
    gifting_enabled: <?php echo (function_exists('cwst_is_gifting_enabled') && cwst_is_gifting_enabled()) ? 'true' : 'false'; ?>
};

function cwstCopyCode(code) {
    // Get the button that was clicked - use multiple methods to ensure we get it
    const btn = event ? event.target : document.querySelector('.grab-btn');
    if (!btn) {
        console.error('Could not find button element');
        return;
    }
    
    console.log('Copy button clicked with code:', code);
    
    // Store original values
    const originalText = btn.textContent;
    
    // Immediate visual feedback - force the change
    btn.textContent = 'Got It!';
    btn.style.backgroundColor = '#00ff00';
    btn.style.color = '#000';
    btn.style.transform = 'translateY(1px)';
    btn.style.boxShadow = '0 2px 0 #00aa00';
    
    // Copy to clipboard
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(() => {
            console.log('Successfully copied to clipboard');
            
            // Reset after 2 seconds
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.backgroundColor = '#ffff00';
                btn.style.color = '#000';
                btn.style.transform = '';
                btn.style.boxShadow = '0 3px 0 #cc8800';
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy activation code:', err);
            // Show error feedback
            btn.textContent = 'Error!';
            btn.style.backgroundColor = '#ff0000';
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.backgroundColor = '#ffff00';
            }, 1000);
        });
    } else {
        // Fallback for older browsers
        try {
            const textArea = document.createElement('textarea');
            textArea.value = code;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.backgroundColor = '#ffff00';
                btn.style.color = '#000';
                btn.style.transform = '';
                btn.style.boxShadow = '0 3px 0 #cc8800';
            }, 2000);
        } catch (err) {
            console.error('Fallback copy failed:', err);
            btn.textContent = 'Error!';
            btn.style.backgroundColor = '#ff0000';
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.backgroundColor = '#ffff00';
            }, 1000);
        }
    }
}

function cwstCloseModal() {
    document.getElementById('cwst-retro-modal').remove();
}

// Handle occasion dropdown toggle and gift creation
function cwstToggleOccasionDropdown() {
    // Check if gifting is enabled
    if (!window.cwstAjax.gifting_enabled) {
        console.log('🚫 Gifting functionality is disabled');
        return;
    }
    
    const dropdown = document.getElementById('cwst-gift-dropdown');
    const button = event.target.closest('.cwst-gift-button');
    const arrow = button.querySelector('.cwst-dropdown-arrow');
    
    if (dropdown.style.display === 'none' || !dropdown.style.display) {
        dropdown.style.display = 'block';
        arrow.textContent = '▲';
        
        // Smart positioning to prevent dropdown from going off-screen
        setTimeout(() => {
            const dropdownRect = dropdown.getBoundingClientRect();
            const viewportHeight = window.innerHeight;
            const buttonRect = button.getBoundingClientRect();
            
            // Calculate ideal height for showing 3-4 items (about 150px minimum)
            const idealHeight = 170; // Show about 3.5 items for better UX
            const maxAllowedHeight = 220; // Don't exceed this
            
            // Check if dropdown extends below viewport
            if (dropdownRect.bottom > viewportHeight - 20) {
                // Calculate available space above and below button
                const spaceBelow = viewportHeight - buttonRect.bottom - 20;
                const spaceAbove = buttonRect.top - 20;
                
                // If more space above, position dropdown above button
                if (spaceAbove > spaceBelow && spaceAbove > idealHeight) {
                    dropdown.style.marginTop = -(idealHeight + button.offsetHeight + 10) + 'px';
                    dropdown.style.maxHeight = Math.min(maxAllowedHeight, Math.max(idealHeight, spaceAbove - 10)) + 'px';
                } else {
                    // Keep below but ensure minimum height for usability
                    dropdown.style.marginTop = '10px';
                    const calculatedHeight = Math.max(idealHeight, Math.min(maxAllowedHeight, spaceBelow - 10));
                    dropdown.style.maxHeight = calculatedHeight + 'px';
                }
            } else {
                // Plenty of space below, use ideal height
                dropdown.style.marginTop = '10px';
                dropdown.style.maxHeight = idealHeight + 'px';
            }
            
            // Smooth scroll to top of dropdown when opened
            dropdown.scrollTop = 0;
            
            // Add visual feedback for scroll availability
            const hasScroll = dropdown.scrollHeight > dropdown.clientHeight;
            if (hasScroll) {
                dropdown.style.borderBottomColor = '#00ffff';
                dropdown.style.borderBottomWidth = '2px';
                dropdown.style.borderBottomStyle = 'dashed';
            }
        }, 10); // Small delay to allow DOM to update
        
    } else {
        dropdown.style.display = 'none';
        arrow.textContent = '▼';
        
        // Reset positioning styles
        dropdown.style.marginTop = '10px';
        dropdown.style.maxHeight = '200px';
        dropdown.style.borderBottomColor = '#00d4ff';
        dropdown.style.borderBottomWidth = '1px';
        dropdown.style.borderBottomStyle = 'solid';
    }
}

// Handle occasion selection and generate gift certificate
function cwstSelectOccasion(occasion) {
    // Check if gifting is enabled
    if (!window.cwstAjax.gifting_enabled) {
        console.log('🚫 Gifting functionality is disabled');
        return;
    }
    
    console.log('🎁 Generating gift certificate for:', occasion);
    
    // Get product data from the modal
    const productName = '<?php echo esc_js($product_name); ?>';
    const productImage = '<?php echo esc_js($product_image_url); ?>';
    const activationCode = '<?php echo esc_js($activation_code); ?>';
    const customerEmail = '<?php echo esc_js($customer_email); ?>';
    const productId = <?php echo intval($product_id ?? 0); ?>;
    
    // Hide dropdown
    const dropdown = document.getElementById('cwst-gift-dropdown');
    const button = document.querySelector('.cwst-gift-button');
    const arrow = button.querySelector('.cwst-dropdown-arrow');
    
    dropdown.style.display = 'none';
    arrow.textContent = '▼';
    
    // Show generating state
    const originalText = button.innerHTML;
    button.innerHTML = '<span style="font-size: 16px;">⏳</span> <span>Creating...</span>';
    button.disabled = true;
    
    // Generate gift certificate immediately
    cwstGenerateGiftCertificate(productName, productImage, activationCode, customerEmail, productId, occasion);
    
    // Restore button after generation
    setTimeout(() => {
        button.innerHTML = originalText;
        button.disabled = false;
    }, 3000);
}

// Generate gift certificate with wkhtmltoimage
function cwstGenerateGiftCertificate(productName, productImage, activationCode, customerEmail, productId, occasion) {
    // Check if gifting is enabled
    if (!window.cwstAjax.gifting_enabled) {
        console.log('🚫 Gifting functionality is disabled');
        return;
    }
    
    console.log('🎨 Generating gift certificate with wkhtmltoimage...', {
        productName, productImage, activationCode, customerEmail, productId, occasion
    });
    
    // Check if we have WordPress AJAX capability
    if (typeof cwstAjax === 'undefined' || !cwstAjax.ajax_url) {
        console.error('AJAX configuration missing:', cwstAjax);
        cwstShowError('Configuration Error', 'AJAX system not properly loaded');
        return;
    }
    
    const ajaxUrl = cwstAjax.ajax_url;
    const nonce = cwstAjax.nonce;
    
    // Prepare gift certificate data
    const giftData = {
        action: 'cwst_generate_gift_certificate',
        nonce: nonce,
        product_name: productName,
        product_image: productImage,
        activation_key: activationCode,
        customer_email: customerEmail,
        product_id: productId,
        occasion: occasion,
        format: 'png' // High quality PNG output
    };
    
    console.log('🚀 Sending AJAX request:', giftData);
    
    // Send AJAX request
    fetch(ajaxUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(giftData)
    })
    .then(response => {
        console.log('📡 Response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('🎉 Gift certificate response:', data);
        
        if (data.success) {
            // Automatically download the certificate
            if (data.data.download_url) {
                const link = document.createElement('a');
                link.href = data.data.download_url;
                link.download = data.data.filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                cwstShowSuccess('Certificate Downloaded!', `File: ${data.data.filename}`, occasion);
            } else {
                cwstShowError('Download Error', 'Certificate created but download link missing');
            }
        } else {
            console.error('Gift certificate creation failed:', data.data);
            cwstShowError('Creation Failed', data.data || 'Unknown error occurred');
        }
    })
    .catch(error => {
        console.error('AJAX error:', error);
        cwstShowError('Network Error', 'Please check your connection and try again');
    });
}

// Show success message
function cwstShowSuccess(title, message, occasion) {
    const occasionEmojis = {
        'christmas': '🎄',
        'birthday': '🎂',
        'valentine': '💖',
        'easter': '🐰',
        'anniversary': '💕',
        'graduation': '🎓',
        'general': '🎮'
    };
    
    const emoji = occasionEmojis[occasion] || '🎁';
    
    const modal = document.querySelector('.cwst-retro-modal');
    const successDiv = document.createElement('div');
    successDiv.innerHTML = `
        <div style="
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(145deg, #00ff00, #00aa00);
            color: #000;
            padding: 20px;
            border: 3px solid #ffff00;
            border-radius: 8px;
            text-align: center;
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
            z-index: 10000;
            box-shadow: 0 0 30px #00ff00;
        ">
            <div style="margin-bottom: 10px; font-size: 16px;">${emoji}</div>
            <div>${title}</div>
            <div style="margin-top: 10px; font-size: 8px;">${message}</div>
            <button onclick="this.parentElement.parentElement.remove()" style="
                margin-top: 15px;
                background: #ffff00;
                color: #000;
                border: 2px solid #000;
                padding: 8px 12px;
                font-family: 'Press Start 2P', cursive;
                font-size: 8px;
                cursor: pointer;
            ">OK</button>
        </div>
    `;
    modal.appendChild(successDiv);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (successDiv.parentElement) {
            successDiv.remove();
        }
    }, 5000);
}

// Show error message
function cwstShowError(title, message) {
    const modal = document.querySelector('.cwst-retro-modal');
    const errorDiv = document.createElement('div');
    errorDiv.innerHTML = `
        <div style="
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(145deg, #ff0000, #aa0000);
            color: #fff;
            padding: 20px;
            border: 3px solid #ffff00;
            border-radius: 8px;
            text-align: center;
            font-family: 'Press Start 2P', cursive;
            font-size: 10px;
            z-index: 10000;
            box-shadow: 0 0 30px #ff0000;
        ">
            <div style="margin-bottom: 10px; font-size: 16px;">⚠️</div>
            <div>${title}</div>
            <div style="margin-top: 10px; font-size: 8px;">${message}</div>
            <button onclick="this.parentElement.parentElement.remove()" style="
                margin-top: 15px;
                background: #ffff00;
                color: #000;
                border: 2px solid #000;
                padding: 8px 12px;
                font-family: 'Press Start 2P', cursive;
                font-size: 8px;
                cursor: pointer;
            ">OK</button>
        </div>
    `;
    modal.appendChild(errorDiv);
    
    // Auto-remove after 8 seconds
    setTimeout(() => {
        if (errorDiv.parentElement) {
            errorDiv.remove();
        }
    }, 8000);
}


</script>
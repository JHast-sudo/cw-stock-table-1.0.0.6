<?php
/**
 * Military Tactical Modal Template
 * 
 * @param string $product_name
 * @param string $product_image_url
 * @param string $activation_code
 * @param string $customer_email
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&display=swap');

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

.cwst-military-modal {
    font-family: 'Rajdhani', sans-serif;
    background: linear-gradient(135deg, #2c3e2d 0%, #1a1f1b 100%);
    border: 3px solid #228b22;
    max-width: 700px;
    width: 700px;
    height: 480px;
    position: relative;
    display: flex;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
    clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 20px, 100% 100%, 20px 100%, 0 calc(100% - 20px));
}

.cwst-military-modal .left-panel {
    background: linear-gradient(135deg, #556b55 0%, #3e4a3e 100%);
    flex: 0 0 280px;
    padding: 25px 15px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    border-right: 2px solid #228b22;
    position: relative;
}

.cwst-military-modal .left-panel::before {
    content: 'CLASSIFIED';
    position: absolute;
    top: 12px;
    left: 12px;
    background: #ff0000;
    color: white;
    padding: 4px 12px;
    font-size: 13px;
    font-weight: 700;
    transform: rotate(-5deg);
}

.cwst-military-modal .product-container {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 8px 0 8px 0;
    filter: drop-shadow(0 10px 20px rgba(0, 0, 0, 0.4)) 
            drop-shadow(0 5px 10px rgba(0, 0, 0, 0.3));
}

.cwst-military-modal .product-image {
    width: 100%;
    max-width: 200px;
    height: 340px;
    border: 2px solid #228b22;
    position: relative;
    overflow: hidden;
    clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    transform: translateY(-8px);
    transition: all 0.3s ease;
}

.cwst-military-modal .product-container:hover {
    filter: drop-shadow(0 15px 30px rgba(0, 0, 0, 0.5)) 
            drop-shadow(0 8px 16px rgba(0, 0, 0, 0.4));
}

.cwst-military-modal .product-image:hover {
    transform: translateY(-12px);
}

.cwst-military-modal .product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: sepia(20%) contrast(1.1);
}

.cwst-military-modal .product-image::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: scan 3s infinite;
}

@keyframes scan {
    0% { left: -100%; }
    50% { left: 100%; }
    100% { left: 100%; }
}

.cwst-military-modal .tactical-btn {
    background: linear-gradient(135deg, #228b22 0%, #006400 100%);
    color: white;
    border: 2px solid #32cd32;
    padding: 12px 20px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 900;
    font-size: 18px;
    text-transform: uppercase;
    cursor: pointer;
    position: relative;
    letter-spacing: 1px;
    clip-path: polygon(10px 0, 100% 0, calc(100% - 10px) 100%, 0 100%);
    transition: all 0.3s ease;
    width: 100%;
}

.cwst-military-modal .tactical-btn:hover {
    background: linear-gradient(135deg, #32cd32 0%, #228b22 100%);
    transform: translateY(-2px);
}

.cwst-military-modal .right-panel {
    background: linear-gradient(135deg, #2c362c 0%, #1a201a 100%);
    flex: 1;
    padding: 30px 25px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #32cd32;
    position: relative;
}

.cwst-military-modal .mission-complete {
    font-family: 'Rajdhani', sans-serif;
    font-size: 42px;
    font-weight: 700;
    color: #32cd32;
    text-transform: uppercase;
    margin-bottom: 12px;
    text-shadow: 0 0 15px #32cd32, 0 0 30px #32cd32;
    letter-spacing: 1px;
    text-align: center;
}

.cwst-military-modal .mission-status {
    color: #90ee90;
    font-size: 16px;
    margin-bottom: 25px;
    font-weight: 600;
    text-align: center;
}

.cwst-military-modal .intel-box {
    background: #1a1a1a;
    border: 2px solid #228b22;
    border-left: 5px solid #32cd32;
    padding: 20px;
    margin: 20px 0;
    position: relative;
}

.cwst-military-modal .intel-box::before {
    content: '◉ DATA';
    position: absolute;
    top: -12px;
    left: 15px;
    background: #1a1a1a;
    color: #32cd32;
    padding: 0 10px;
    font-size: 14px;
    font-weight: 700;
}

.cwst-military-modal .code-section {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-top: 10px;
}

.cwst-military-modal .how-to-download {
    color: #90ee90;
    font-size: 12px;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
    margin-top: 12px;
    text-align: center;
    transition: all 0.3s ease;
}

.cwst-military-modal .how-to-download:hover {
    color: #32cd32;
    text-shadow: 0 0 8px #32cd32;
}

.cwst-military-modal .activation-code {
    font-family: 'Courier New', monospace;
    font-size: 18px;
    color: #ffff00;
    background: #000;
    padding: 15px;
    border: 1px solid #32cd32;
    flex: 1;
    text-align: center;
    letter-spacing: 2px;
    font-weight: 700;
    clip-path: polygon(5px 0, 100% 0, calc(100% - 5px) 100%, 0 100%);
}

.cwst-military-modal .extract-btn {
    background: #ff8c00;
    color: #000;
    border: 2px solid #ffa500;
    padding: 15px 20px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    cursor: pointer;
    text-transform: uppercase;
    letter-spacing: 1px;
    clip-path: polygon(5px 0, 100% 0, calc(100% - 5px) 100%, 0 100%);
    transition: all 0.2s ease;
    font-size: 14px;
}

.cwst-military-modal .extract-btn:hover {
    background: #ffa500;
    transform: scale(1.05);
}

.cwst-military-modal .transmission-note {
    color: #90ee90;
    font-size: 16px;
    margin-top: 20px;
    font-weight: 600;
    text-align: center;
}

.cwst-military-modal .email-address {
    color: #32cd32;
    font-family: 'Courier New', monospace;
    font-size: 14px;
    margin-top: 12px;
    font-weight: 700;
    text-align: center;
    text-shadow: 0 0 8px #32cd32;
}

.cwst-military-modal .close-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #dc143c 0%, #8b0000 100%);
    color: white;
    border: 2px solid #d4af37;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    cursor: pointer;
    font-weight: 900;
    font-family: 'Rajdhani', sans-serif;
    transition: all 0.3s ease;
    z-index: 1000;
    box-shadow: 0 0 15px rgba(220, 20, 60, 0.5);
}

.cwst-military-modal .close-btn:hover {
    background: linear-gradient(135deg, #ff1744 0%, #b71c1c 100%);
    transform: scale(1.1);
    box-shadow: 0 0 25px rgba(220, 20, 60, 0.8);
}

@media (max-width: 768px) {
    .cwst-military-modal {
        flex-direction: column;
        max-width: 400px;
        width: 90vw;
        height: auto;
        min-height: 500px;
    }
    
    .cwst-military-modal .left-panel {
        border-right: none;
        border-bottom: 2px solid #228b22;
        flex: none;
    }
    
    .cwst-military-modal .right-panel {
        flex: 1;
    }
    
    .cwst-military-modal .mission-complete {
        font-size: 24px;
    }
    
    .cwst-military-modal .product-image {
        height: 280px;
        max-width: 160px;
    }
}
</style>

<div class="cwst-modal-overlay" id="cwst-military-modal">
    <div class="cwst-military-modal">
        <button class="close-btn" onclick="cwstCloseModal()">&times;</button>
        
        <div class="left-panel">
            <div class="product-container">
                <div class="product-image">
                    <img src="<?php echo esc_url($product_image_url); ?>" alt="<?php echo esc_attr($product_name); ?>" />
                </div>
            </div>
            <?php if (function_exists('cwst_is_gifting_enabled') && cwst_is_gifting_enabled()): ?>
            <button class="tactical-btn">Extract Giftable</button>
            <?php endif; ?>
        </div>
        
        <div class="right-panel">
            <h1 class="mission-complete">Level Complete!</h1>
            <p class="mission-status">Operation successful. Digital asset secured and deployed.</p>
            
            <?php if (function_exists('cwst_is_modal_keys_enabled') && cwst_is_modal_keys_enabled()): ?>
            <div class="intel-box">
                <div class="code-section">
                    <div class="activation-code"><?php echo esc_html($activation_code); ?></div>
                    <button class="extract-btn" onclick="cwstCopyCode('<?php echo esc_js($activation_code); ?>')">Extract</button>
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
            
            <p class="transmission-note">
                Package delivered to designated coordinates. Check Inbox & Spam:
            </p>
            <p class="email-address"><?php echo esc_html($customer_email); ?></p>
        </div>
    </div>
</div>

<script>
function cwstCopyCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        const btn = event.target;
        const originalText = btn.textContent;
        btn.textContent = 'Copied';
        btn.style.background = '#32cd32';
        setTimeout(() => {
            btn.textContent = originalText;
            btn.style.background = '#ff8c00';
        }, 2000);
    });
}

function cwstCloseModal() {
    document.getElementById('cwst-military-modal').remove();
}
</script>

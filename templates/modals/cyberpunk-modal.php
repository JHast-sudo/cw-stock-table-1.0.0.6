<?php
/**
 * Cyberpunk Gaming Modal Template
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
@import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&display=swap');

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

.cwst-cyberpunk-modal {
    font-family: 'Orbitron', monospace;
    background: linear-gradient(135deg, #111111 0%, #222222 100%);
    border: 2px solid #00ffff;
    border-radius: 0;
    box-shadow: 
        0 0 50px #00ffff,
        inset 0 0 50px rgba(0, 255, 255, 0.1);
    max-width: 700px;
    width: 700px;
    height: 480px;
    position: relative;
    display: flex;
    animation: glitchBorder 2s infinite alternate;
}

@keyframes glitchBorder {
    0% { border-color: #00ffff; }
    25% { border-color: #ff00ff; }
    50% { border-color: #ffff00; }
    75% { border-color: #ff00ff; }
    100% { border-color: #00ffff; }
}

.cwst-cyberpunk-modal .left-panel {
    background: linear-gradient(45deg, #1a1a1a 0%, #333333 100%);
    flex: 0 0 280px;
    padding: 25px 15px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    border-right: 1px solid #00ffff;
    position: relative;
}

.cwst-cyberpunk-modal .left-panel::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: repeating-linear-gradient(
        90deg,
        transparent,
        transparent 2px,
        rgba(0, 255, 255, 0.03) 2px,
        rgba(0, 255, 255, 0.03) 4px
    );
}

.cwst-cyberpunk-modal .product-container {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 8px 0 8px 0;
}

.cwst-cyberpunk-modal .product-image {
    width: 100%;
    max-width: 200px;
    height: 340px;
    border: 2px solid #ff00ff;
    position: relative;
    overflow: hidden;
    box-shadow: 
        0 25px 50px rgba(0, 0, 0, 0.6),
        0 15px 30px rgba(0, 0, 0, 0.4),
        0 8px 16px rgba(0, 0, 0, 0.3),
        inset 0 2px 4px rgba(0, 255, 255, 0.2);
    transform: translateY(-5px);
    transition: all 0.3s ease;
}

.cwst-cyberpunk-modal .product-image:hover {
    transform: translateY(-8px);
    box-shadow: 
        0 35px 70px rgba(0, 0, 0, 0.7),
        0 20px 40px rgba(0, 0, 0, 0.5),
        0 12px 24px rgba(0, 0, 0, 0.4),
        inset 0 2px 4px rgba(0, 255, 255, 0.3);
}

.cwst-cyberpunk-modal .product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: contrast(1.2) saturate(1.3);
}

.cwst-cyberpunk-modal .product-image::after {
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

.cwst-cyberpunk-modal .download-btn {
    background: linear-gradient(45deg, #ff00ff 0%, #00ffff 100%);
    color: #000;
    border: none;
    padding: 12px 20px;
    font-family: 'Orbitron', monospace;
    font-weight: 900;
    font-size: 16px;
    text-transform: uppercase;
    cursor: pointer;
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
    width: 100%;
    white-space: nowrap;
}

.cwst-cyberpunk-modal .download-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.6), transparent);
    transition: left 0.5s ease;
}

.cwst-cyberpunk-modal .download-btn:hover::before {
    left: 100%;
}

.cwst-cyberpunk-modal .right-panel {
    background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
    flex: 1;
    padding: 30px 25px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #00ffff;
    position: relative;
}

.cwst-cyberpunk-modal .success-title {
    font-family: 'Orbitron', monospace;
    font-size: 42px;
    font-weight: 900;
    color: #00ffff;
    text-transform: uppercase;
    margin-bottom: 12px;
    text-shadow: 0 0 20px #00ffff;
    text-align: center;
    animation: textGlow 2s ease-in-out infinite alternate;
}

@keyframes textGlow {
    from { text-shadow: 0 0 20px #00ffff, 0 0 30px #00ffff; }
    to { text-shadow: 0 0 30px #ff00ff, 0 0 40px #ff00ff; }
}

.cwst-cyberpunk-modal .success-message {
    color: #ff00ff;
    font-size: 16px;
    margin-bottom: 25px;
    font-weight: 700;
    text-align: center;
}

.cwst-cyberpunk-modal .code-container {
    background: #000;
    border: 1px solid #00ffff;
    border-radius: 0;
    padding: 20px;
    margin: 20px 0;
    position: relative;
    box-shadow: inset 0 0 20px rgba(0, 255, 255, 0.1);
}

.cwst-cyberpunk-modal .code-container::before {
    content: '◉ ACTIVATION PROTOCOL';
    position: absolute;
    top: -12px;
    left: 15px;
    background: #000;
    color: #00ffff;
    padding: 0 10px;
    font-size: 12px;
    font-weight: 700;
}

.cwst-cyberpunk-modal .key-section {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-top: 10px;
}

.cwst-cyberpunk-modal .how-to-download {
    color: #ff00ff;
    font-size: 12px;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
    margin-top: 15px;
    text-align: center;
    transition: all 0.3s ease;
}

.cwst-cyberpunk-modal .how-to-download:hover {
    color: #00ffff;
    text-shadow: 0 0 10px #00ffff;
}

.cwst-cyberpunk-modal .activation-code {
    font-family: 'Orbitron', monospace;
    font-size: 16px;
    color: #00ff00;
    background: #001100;
    padding: 15px;
    border: 1px solid #00ffff;
    border-radius: 0;
    flex: 1;
    text-align: center;
    letter-spacing: 2px;
    font-weight: 700;
}

.cwst-cyberpunk-modal .copy-btn {
    background: #ff00ff;
    color: #000;
    border: 1px solid #ff00ff;
    border-radius: 0;
    padding: 15px 20px;
    font-family: 'Orbitron', monospace;
    font-weight: 900;
    cursor: pointer;
    text-transform: uppercase;
    transition: all 0.3s ease;
    font-size: 14px;
}

.cwst-cyberpunk-modal .copy-btn:hover {
    background: #00ffff;
    border-color: #00ffff;
    box-shadow: 0 0 20px #00ffff;
}

.cwst-cyberpunk-modal .delivery-note {
    color: #ff00ff;
    font-size: 14px;
    margin-top: 20px;
    font-weight: 700;
    text-align: center;
}

.cwst-cyberpunk-modal .email-address {
    color: #00ffff;
    font-family: 'Orbitron', monospace;
    font-size: 12px;
    margin-top: 12px;
    font-weight: 700;
    text-align: center;
    text-shadow: 0 0 10px #00ffff;
}

.cwst-cyberpunk-modal .close-btn {
    position: absolute;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #ff00ff 0%, #ff0080 100%);
    color: #fff;
    border: 2px solid #00ffff;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    cursor: pointer;
    font-weight: 900;
    font-family: 'Orbitron', monospace;
    transition: all 0.3s ease;
    z-index: 1000;
    box-shadow: 0 0 15px rgba(255, 0, 255, 0.5);
}

.cwst-cyberpunk-modal .close-btn:hover {
    background: linear-gradient(135deg, #ff0080 0%, #ff00ff 100%);
    transform: scale(1.1);
    box-shadow: 0 0 25px rgba(255, 0, 255, 0.8);
}

@media (max-width: 768px) {
    .cwst-cyberpunk-modal {
        flex-direction: column;
        max-width: 400px;
        width: 90vw;
        height: auto;
        min-height: 500px;
    }
    
    .cwst-cyberpunk-modal .left-panel {
        border-right: none;
        border-bottom: 1px solid #00ffff;
        flex: none;
    }
    
    .cwst-cyberpunk-modal .right-panel {
        flex: 1;
    }
    
    .cwst-cyberpunk-modal .success-title {
        font-size: 24px;
    }
    
    .cwst-cyberpunk-modal .product-image {
        height: 280px;
        max-width: 160px;
    }
}
</style>

<div class="cwst-modal-overlay" id="cwst-cyberpunk-modal">
    <div class="cwst-cyberpunk-modal">
        <button class="close-btn" onclick="cwstCloseModal()">&times;</button>
        
        <div class="left-panel">
            <div class="product-container">
                <div class="product-image">
                    <img src="<?php echo esc_url($product_image_url); ?>" alt="<?php echo esc_attr($product_name); ?>" />
                </div>
            </div>
            <?php if (function_exists('cwst_is_gifting_enabled') && cwst_is_gifting_enabled()): ?>
            <button class="download-btn">Extract Giftable</button>
            <?php endif; ?>
        </div>
        
        <div class="right-panel">
            <h1 class="success-title">Access Granted</h1>
            <p class="success-message">Download protocol initiated. Your digital game key is ready for extraction.</p>
            
            <?php if (function_exists('cwst_is_modal_keys_enabled') && cwst_is_modal_keys_enabled()): ?>
            <div class="code-container">
                <div class="key-section">
                    <div class="activation-code"><?php echo esc_html($activation_code); ?></div>
                    <button class="copy-btn" onclick="cwstCopyCode('<?php echo esc_js($activation_code); ?>')">Copy</button>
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
            
            <p class="delivery-note">
                Data packet sent to your registered terminal. Check Inbox & Spam:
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
        btn.style.background = '#00ff00';
        setTimeout(() => {
            btn.textContent = originalText;
            btn.style.background = '#ff00ff';
        }, 2000);
    });
}

function cwstCloseModal() {
    document.getElementById('cwst-cyberpunk-modal').remove();
}
</script>

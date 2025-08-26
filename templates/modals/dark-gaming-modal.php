<?php
/**
 * Dark Gaming Modal Template
 * Sleek dark theme with neon accents and gaming aesthetics
 *
 * @package CW_Stock_Table
 * @since 1.0.0.8
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Extract variables from the data array
$product_name = isset($data['product_name']) ? esc_html($data['product_name']) : 'Your Game';
$product_image = isset($data['product_image']) ? esc_url($data['product_image']) : '';
$activation_key = isset($data['activation_key']) ? esc_html($data['activation_key']) : '';
$customer_email = isset($data['customer_email']) ? esc_html($data['customer_email']) : '';
$product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;600;700&display=swap');
    
    .cwst-modal-overlay.cwst-dark-gaming {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: transparent;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        padding: 40px;
        font-family: 'Rajdhani', sans-serif;
    }
    
    .cwst-modal-overlay.cwst-dark-gaming * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    .cwst-modal.cwst-dark-gaming {
        background: linear-gradient(145deg, #1e1e3e 0%, #2a2a4a 100%);
        border: 2px solid #00ff88;
        border-radius: 20px;
        max-width: 900px;
        width: 100%;
        min-height: 550px;
        position: relative;
        display: grid;
        grid-template-columns: 1fr 1fr;
        box-shadow: 
            0 0 50px rgba(0, 255, 136, 0.3),
            0 20px 40px rgba(0, 0, 0, 0.5),
            inset 0 1px 0 rgba(255, 255, 255, 0.1);
        overflow: hidden;
    }
    
    .cwst-modal.cwst-dark-gaming::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(45deg, transparent 30%, rgba(0, 255, 136, 0.1) 50%, transparent 70%);
        pointer-events: none;
        z-index: 1;
    }
    
    .cwst-modal.cwst-dark-gaming .product-section {
        background: linear-gradient(135deg, #1a1a3a 0%, #2d2d5d 100%);
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        position: relative;
        z-index: 2;
        border-right: 1px solid rgba(0, 255, 136, 0.3);
    }
    
    .cwst-modal.cwst-dark-gaming .product-frame {
        width: 100%;
        max-width: 280px;
        height: 200px;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        margin-bottom: 30px;
        border: 2px solid #00ff88;
        box-shadow: 
            0 0 30px rgba(0, 255, 136, 0.4),
            0 10px 20px rgba(0, 0, 0, 0.3);
        transition: all 0.4s ease;
    }
    
    .cwst-modal.cwst-dark-gaming .product-frame:hover {
        transform: scale(1.05);
        box-shadow: 
            0 0 40px rgba(0, 255, 136, 0.6),
            0 15px 30px rgba(0, 0, 0, 0.4);
    }
    
    .cwst-modal.cwst-dark-gaming .product-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .cwst-modal.cwst-dark-gaming .download-action {
        background: linear-gradient(135deg, #00ff88 0%, #00cc6a 100%);
        color: #0f0f23;
        border: none;
        padding: 16px 32px;
        border-radius: 30px;
        font-weight: 700;
        font-size: 16px;
        font-family: 'Orbitron', monospace;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: all 0.3s ease;
        box-shadow: 
            0 0 20px rgba(0, 255, 136, 0.4),
            0 8px 16px rgba(0, 0, 0, 0.3);
    }
    
    .cwst-modal.cwst-dark-gaming .download-action:hover {
        transform: translateY(-3px);
        box-shadow: 
            0 0 30px rgba(0, 255, 136, 0.6),
            0 12px 24px rgba(0, 0, 0, 0.4);
        background: linear-gradient(135deg, #00ffaa 0%, #00dd77 100%);
    }
    
    .cwst-modal.cwst-dark-gaming .success-section {
        background: linear-gradient(135deg, #2a2a4a 0%, #1e1e3e 100%);
        padding: 50px 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
        z-index: 2;
    }
    
    .cwst-modal.cwst-dark-gaming .success-icon {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: linear-gradient(135deg, #00ff88 0%, #00cc6a 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 25px;
        font-size: 28px;
        color: #0f0f23;
        font-weight: 900;
        font-family: 'Orbitron', monospace;
        box-shadow: 
            0 0 30px rgba(0, 255, 136, 0.5),
            0 8px 16px rgba(0, 0, 0, 0.3);
    }
    
    .cwst-modal.cwst-dark-gaming .success-title {
        font-family: 'Orbitron', monospace;
        font-size: 36px;
        font-weight: 900;
        color: #00ff88;
        margin-bottom: 8px;
        line-height: 1.2;
        text-transform: uppercase;
        letter-spacing: 2px;
        text-shadow: 0 0 20px rgba(0, 255, 136, 0.5);
    }
    
    .cwst-modal.cwst-dark-gaming .success-subtitle {
        color: #a0a0ff;
        font-size: 18px;
        margin-bottom: 30px;
        font-weight: 400;
        font-family: 'Rajdhani', sans-serif;
    }
    
    .cwst-modal.cwst-dark-gaming .key-container {
        background: linear-gradient(135deg, #1a1a3a 0%, #0f0f25 100%);
        border: 2px solid #00ff88;
        border-radius: 12px;
        padding: 25px;
        margin: 20px 0;
        position: relative;
        box-shadow: 
            0 0 20px rgba(0, 255, 136, 0.2),
            inset 0 1px 0 rgba(255, 255, 255, 0.1);
    }
    
    .cwst-modal.cwst-dark-gaming .key-label {
        color: #00ff88;
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-family: 'Orbitron', monospace;
    }
    
    .cwst-modal.cwst-dark-gaming .key-display {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .cwst-modal.cwst-dark-gaming .activation-key {
        font-family: 'Orbitron', monospace;
        font-size: 16px;
        color: #00ff88;
        background: linear-gradient(135deg, #0a0a1f 0%, #1a1a3f 100%);
        padding: 16px 20px;
        border: 1px solid #00cc6a;
        border-radius: 8px;
        flex: 1;
        text-align: center;
        font-weight: 700;
        letter-spacing: 2px;
        text-shadow: 0 0 10px rgba(0, 255, 136, 0.3);
    }
    
    .cwst-modal.cwst-dark-gaming .copy-action {
        background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
        color: #0f0f23;
        border: none;
        padding: 16px 20px;
        border-radius: 8px;
        font-weight: 700;
        font-family: 'Orbitron', monospace;
        cursor: pointer;
        transition: all 0.3s ease;
        min-width: 80px;
        text-transform: uppercase;
        letter-spacing: 1px;
        box-shadow: 0 0 15px rgba(255, 107, 53, 0.3);
    }
    
    .cwst-modal.cwst-dark-gaming .copy-action:hover {
        background: linear-gradient(135deg, #ff8c5a 0%, #ffad42 100%);
        transform: scale(1.05);
        box-shadow: 0 0 25px rgba(255, 107, 53, 0.5);
    }
    
    .cwst-modal.cwst-dark-gaming .delivery-note {
        color: #a0a0ff;
        font-size: 14px;
        line-height: 1.6;
        margin-top: 25px;
        font-family: 'Rajdhani', sans-serif;
    }
    
    .cwst-modal.cwst-dark-gaming .close-action {
        position: absolute;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #ff4757 0%, #ff3742 100%);
        color: white;
        border: none;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 20px;
        font-weight: 700;
        font-family: 'Orbitron', monospace;
        transition: all 0.3s ease;
        z-index: 3;
        box-shadow: 0 0 15px rgba(255, 71, 87, 0.4);
    }
    
    .cwst-modal.cwst-dark-gaming .close-action:hover {
        background: linear-gradient(135deg, #ff6b7a 0%, #ff5252 100%);
        transform: scale(1.1);
        box-shadow: 0 0 25px rgba(255, 71, 87, 0.6);
    }
    
    @media (max-width: 768px) {
        .cwst-modal.cwst-dark-gaming {
            grid-template-columns: 1fr;
            max-width: 500px;
            margin: 20px;
        }
        
        .cwst-modal.cwst-dark-gaming .product-section {
            border-right: none;
            border-bottom: 1px solid rgba(0, 255, 136, 0.3);
        }
        
        .cwst-modal.cwst-dark-gaming .success-title {
            font-size: 28px;
        }
        
        .cwst-modal.cwst-dark-gaming .key-display {
            flex-direction: column;
            gap: 12px;
        }
        
        .cwst-modal.cwst-dark-gaming .activation-key {
            font-size: 14px;
        }
    }
</style>

<div class="cwst-modal-overlay cwst-dark-gaming" id="cwst-modal-overlay">
    <div class="cwst-modal cwst-dark-gaming">
        <button class="close-action" onclick="cwstCloseModal()">&times;</button>
        
        <div class="product-section">
            <div class="product-frame">
                <?php if ($product_image): ?>
                    <img src="<?php echo $product_image; ?>" alt="<?php echo $product_name; ?>" />
                <?php else: ?>
                    <div style="background: linear-gradient(135deg, #00ff88 0%, #00cc6a 100%); width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #0f0f23; font-weight: 700; font-family: 'Orbitron', monospace; text-align: center; padding: 20px;">
                        <?php echo $product_name; ?>
                    </div>
                <?php endif; ?>
            </div>
            <button class="download-action">Extract Giftable</button>
        </div>
        
        <div class="success-section">
            <div class="success-icon">✓</div>
            <h1 class="success-title">Victory!</h1>
            <p class="success-subtitle">Your game is unlocked and ready to dominate.</p>
            
            <?php if ($activation_key): ?>
            <div class="key-container">
                <div class="key-label">Access Code</div>
                <div class="key-display">
                    <div class="activation-key"><?php echo $activation_key; ?></div>
                    <button class="copy-action" onclick="cwstCopyKey('<?php echo esc_js($activation_key); ?>')">Copy</button>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($product_id) && $product_id > 0): ?>
            <div style="text-align: center; margin: 15px 0;">
                <a href="javascript:void(0);" onclick="cwstOpenInstructions(<?php echo intval($product_id); ?>)" 
                   style="display: inline-block; color: #e74c3c; text-decoration: none; padding: 8px 16px; border: 1px solid #e74c3c; border-radius: 4px; font-size: 14px; transition: all 0.3s ease; background: rgba(231, 76, 60, 0.1);">
                    ⚡ Download Protocols
                </a>
            </div>
            <?php endif; ?>
            
            <p class="delivery-note">
                Battle instructions and download protocols have been transmitted to your command center.
            </p>
        </div>
    </div>
</div>

<script>
function cwstCopyKey(key) {
    navigator.clipboard.writeText(key).then(() => {
        const btn = event.target;
        const originalText = btn.textContent;
        btn.textContent = 'DONE';
        setTimeout(() => {
            btn.textContent = originalText;
        }, 2000);
    }).catch(() => {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = key;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        
        const btn = event.target;
        const originalText = btn.textContent;
        btn.textContent = 'DONE';
        setTimeout(() => {
            btn.textContent = originalText;
        }, 2000);
    });
}

function cwstCloseModal() {
    const overlay = document.getElementById('cwst-modal-overlay');
    if (overlay) {
        overlay.style.opacity = '0';
        setTimeout(() => {
            overlay.remove();
        }, 300);
    }
}
</script>

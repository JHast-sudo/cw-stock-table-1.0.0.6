<?php
/**
 * Minimal Gaming Modal Template
 * Clean, minimalist design with soft gradients and glass effects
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
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap');
    
    .cwst-modal-overlay.cwst-minimal {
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
        padding: 60px;
        font-family: 'Inter', sans-serif;
    }
    
    .cwst-modal-overlay.cwst-minimal * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    .cwst-modal.cwst-minimal {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 24px;
        max-width: 800px;
        width: 100%;
        min-height: 500px;
        position: relative;
        display: grid;
        grid-template-columns: 1fr 1fr;
        box-shadow: 
            0 25px 80px rgba(0, 0, 0, 0.15),
            0 0 0 1px rgba(255, 255, 255, 0.3);
        overflow: hidden;
    }
    
    .cwst-modal.cwst-minimal .product-section {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        position: relative;
    }
    
    .cwst-modal.cwst-minimal .product-frame {
        width: 100%;
        max-width: 280px;
        height: 200px;
        border-radius: 16px;
        overflow: hidden;
        position: relative;
        margin-bottom: 30px;
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.1);
        transition: transform 0.4s ease;
    }
    
    .cwst-modal.cwst-minimal .product-frame:hover {
        transform: scale(1.02) rotateY(5deg);
    }
    
    .cwst-modal.cwst-minimal .product-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .cwst-modal.cwst-minimal .download-action {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 16px 32px;
        border-radius: 50px;
        font-weight: 600;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
    }
    
    .cwst-modal.cwst-minimal .download-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
    }
    
    .cwst-modal.cwst-minimal .success-section {
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        padding: 50px 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
    }
    
    .cwst-modal.cwst-minimal .success-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 25px;
        font-size: 24px;
        color: white;
        font-weight: 900;
    }
    
    .cwst-modal.cwst-minimal .success-title {
        font-family: 'Inter', sans-serif;
        font-size: 32px;
        font-weight: 900;
        color: #2d3748;
        margin-bottom: 8px;
        line-height: 1.2;
    }
    
    .cwst-modal.cwst-minimal .success-subtitle {
        color: #718096;
        font-size: 16px;
        margin-bottom: 30px;
        font-weight: 400;
    }
    
    .cwst-modal.cwst-minimal .key-container {
        background: #f7fafc;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 25px;
        margin: 20px 0;
        position: relative;
    }
    
    .cwst-modal.cwst-minimal .key-label {
        color: #4a5568;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .cwst-modal.cwst-minimal .key-display {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .cwst-modal.cwst-minimal .activation-key {
        font-family: 'SF Mono', 'Monaco', 'Inconsolata', 'Roboto Mono', monospace;
        font-size: 16px;
        color: #2d3748;
        background: white;
        padding: 16px 20px;
        border: 1px solid #cbd5e0;
        border-radius: 8px;
        flex: 1;
        text-align: center;
        font-weight: 600;
        letter-spacing: 1px;
    }
    
    .cwst-modal.cwst-minimal .copy-action {
        background: #48bb78;
        color: white;
        border: none;
        padding: 16px 20px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        min-width: 70px;
    }
    
    .cwst-modal.cwst-minimal .copy-action:hover {
        background: #38a169;
        transform: scale(1.02);
    }
    
    .cwst-modal.cwst-minimal .delivery-note {
        color: #718096;
        font-size: 14px;
        line-height: 1.5;
        margin-top: 25px;
    }
    
    .cwst-modal.cwst-minimal .close-action {
        position: absolute;
        top: 20px;
        right: 20px;
        background: rgba(0, 0, 0, 0.1);
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 18px;
        color: #4a5568;
        transition: all 0.2s ease;
    }
    
    .cwst-modal.cwst-minimal .close-action:hover {
        background: rgba(0, 0, 0, 0.15);
        transform: scale(1.1);
    }
    
    @media (max-width: 768px) {
        .cwst-modal.cwst-minimal {
            grid-template-columns: 1fr;
            max-width: 450px;
            margin: 20px;
        }
        
        .cwst-modal.cwst-minimal .success-title {
            font-size: 24px;
        }
        
        .cwst-modal.cwst-minimal .key-display {
            flex-direction: column;
            gap: 10px;
        }
        
        .cwst-modal.cwst-minimal .activation-key {
            font-size: 14px;
        }
    }
</style>

<div class="cwst-modal-overlay cwst-minimal" id="cwst-modal-overlay">
    <div class="cwst-modal cwst-minimal">
        <button class="close-action" onclick="cwstCloseModal()">&times;</button>
        
        <div class="product-section">
            <div class="product-frame">
                <?php if ($product_image): ?>
                    <img src="<?php echo $product_image; ?>" alt="<?php echo $product_name; ?>" />
                <?php else: ?>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                        <?php echo $product_name; ?>
                    </div>
                <?php endif; ?>
            </div>
            <button class="download-action">Ready to Play</button>
        </div>
        
        <div class="success-section">
            <div class="success-icon">✓</div>
            <h1 class="success-title">All Set!</h1>
            <p class="success-subtitle">Your game is ready for download and installation.</p>
            
            <?php if ($activation_key): ?>
            <div class="key-container">
                <div class="key-label">Activation Key</div>
                <div class="key-display">
                    <div class="activation-key"><?php echo $activation_key; ?></div>
                    <button class="copy-action" onclick="cwstCopyKey('<?php echo esc_js($activation_key); ?>')">Copy</button>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($product_id) && $product_id > 0): ?>
            <div style="text-align: center; margin: 15px 0;">
                <a href="javascript:void(0);" onclick="cwstOpenInstructions(<?php echo intval($product_id); ?>)" 
                   style="display: inline-block; color: #667eea; text-decoration: none; padding: 8px 16px; border: 1px solid #667eea; border-radius: 4px; font-size: 14px; transition: all 0.3s ease;">
                    📥 Download Instructions
                </a>
            </div>
            <?php endif; ?>
            
            <p class="delivery-note">
                Your purchase confirmation and download instructions have been sent to your email address.
            </p>
        </div>
    </div>
</div>

<script>
function cwstCopyKey(key) {
    navigator.clipboard.writeText(key).then(() => {
        const btn = event.target;
        const originalText = btn.textContent;
        btn.textContent = 'Done';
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
        btn.textContent = 'Done';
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

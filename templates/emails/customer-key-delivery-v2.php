<?php
/**
 * Gaming-Focused Email Template v2.0
 * Minimal, polished, professional with gaming aesthetic
 * Optimized for deliverability and inbox compatibility
 */

if (!defined('ABSPATH')) exit;

// Helper function for rendering keys in email template - MUST be defined before use
if (!function_exists('cwst_render_key_in_email_template')) {
    function cwst_render_key_in_email_template($key, $item_id, $has_more = false) {
        $margin_bottom = $has_more ? '10px' : '0';
        
        // Check if this is an image key placeholder
        if (preg_match('/^\[IMAGE_KEY:(\d+)\]$/', $key, $matches)) {
            $attachment_id = intval($matches[1]);
            $image_url = wp_get_attachment_url($attachment_id);
            
            if ($image_url) {
                return sprintf(
                    '<div style="background: #2d3748; border-radius: 8px; padding: 15px; margin-bottom: %s; text-align: center; border: 1px solid #4a5568;">
                        <div style="color: #68d391; font-size: 12px; font-weight: 600; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px;">🖼️ IMAGE ACTIVATION KEY</div>
                        <img src="%s" style="max-width: 100%%; height: auto; border-radius: 6px; border: 1px solid #4a5568; max-height: 200px;" alt="Activation Key">
                        <div style="margin-top: 10px;">
                            <a href="%s" target="_blank" style="color: #68d391; text-decoration: none; font-size: 11px; font-weight: 500;">📥 Download Full Size</a>
                        </div>
                    </div>',
                    $margin_bottom,
                    esc_url($image_url),
                    esc_url($image_url)
                );
            } else {
                return sprintf(
                    '<div style="background: #fed7d7; color: #c53030; padding: 12px; border-radius: 8px; font-size: 12px; margin-bottom: %s; text-align: center;">⚠️ Image key not found</div>',
                    $margin_bottom
                );
            }
        } else {
            // Regular text key
            return sprintf(
                '<div style="background: #2d3748; border-radius: 8px; padding: 15px; margin-bottom: %s; font-family: \'Courier New\', monospace; font-size: 16px; color: #68d391; line-height: 1.6; word-break: break-all; border: 1px solid #4a5568;">
                    %s
                </div>',
                $margin_bottom,
                esc_html($key)
            );
        }
    }
}

do_action('woocommerce_email_header', $email_heading, $email);

// Get email delivery toggle settings (we'll add these to admin)
$email_delivery_type = get_option('cwst_email_delivery_type', 'upsells'); // 'upsells', 'cross_sells', or 'similar_tags'
$show_how_to_download = get_option('cwst_show_download_links', true);
?>

<!-- Main Email Container -->
<div style="max-width: 600px; margin: 0 auto; font-family: 'Segoe UI', Arial, sans-serif; background: #ffffff;">

    <!-- Header Section -->
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 8px 20px; text-align: center; border-radius: 12px;">
        <p style="color: #ffffff; font-size: 14px; margin: 0; font-weight: 600; letter-spacing: 0.5px;">
            Order #<?php echo esc_html($order->get_order_number()); ?>
        </p>
    </div>

    <!-- Keys Section - Vertical Layout -->
    <div style="padding: 15px 20px; background: #ffffff;">
        <?php foreach ($order->get_items() as $item) :
            $product = $item->get_product();
            $keys_raw = $item->get_meta('Digital Product Keys', true);
            $image_url = $product ? wp_get_attachment_url($product->get_image_id()) : '';
            
            if (!$product || !$keys_raw) continue;
            
            // Process keys - handle both comma-separated (bundle) and newline-separated (regular)
            if (strpos($keys_raw, ',') !== false && strpos($keys_raw, "\n") === false) {
                // Bundle keys - comma separated
                $keys = array_map('trim', explode(',', $keys_raw));
            } else {
                // Regular keys - newline separated, or already processed
                $keys = is_array($keys_raw) ? $keys_raw : array_filter(array_map('trim', explode("\n", $keys_raw)));
            }
        ?>
        
        <!-- Single Game Entry -->
        <div style="background: #f8f9fd; border: 2px solid #e1e5f7; border-radius: 16px; padding: 25px; margin-bottom: 25px; position: relative; overflow: hidden;">
            
            <!-- Game Info Row -->
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 20px;">
                <tr>
                    <?php if ($image_url) : ?>
                    <td width="100" style="vertical-align: top; padding-right: 20px;">
                        <img src="<?php echo esc_url($image_url); ?>" 
                             width="80" height="80" 
                             style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: 2px solid #ffffff;"
                             alt="<?php echo esc_attr($item->get_name()); ?>">
                    </td>
                    <?php endif; ?>
                    
                    <td style="vertical-align: top;">
                        <h2 style="color: #2d3748; font-size: 20px; font-weight: 700; margin: 0 0 8px 0; line-height: 1.3;">
                            <?php echo esc_html($item->get_name()); ?>
                        </h2>
                        <?php if ($item->get_quantity() > 1) : ?>
                        <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                            Quantity: <?php echo intval($item->get_quantity()); ?>
                        </span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <!-- Activation Key(s) Box -->
            <table width="100%" cellpadding="0" cellspacing="0" style="background: #1a202c; border-radius: 12px; border: 2px solid #2d3748; margin-bottom: 15px;">
                <tr>
                    <td style="padding: 20px;">
                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 12px;">
                            <tr>
                                <td>
                                    <span style="color: #68d391; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
                                        🔑 <?php echo (is_array($keys) && count($keys) > 1) ? 'Activation Keys' : 'Activation Key'; ?>
                                    </span>
                                </td>
                            </tr>
                        </table>
                
                <?php 
                // Enhanced key handling - supports both text and image keys with numbered display
                if (is_array($keys)) {
                    // Multiple keys as array - format as numbered list
                    $formatted_keys = cwst_format_keys_as_numbered_list($keys, 'array');
                    foreach ($formatted_keys as $index => $formatted_key) : 
                        echo cwst_render_key_in_email_template($formatted_key, $item->get_id(), $index < count($formatted_keys) - 1);
                    endforeach;
                } else {
                    // Single key or multiple keys as string - format as numbered list
                    $formatted_keys = cwst_format_keys_as_numbered_list($keys, 'array');
                    foreach ($formatted_keys as $index => $formatted_key) : 
                        echo cwst_render_key_in_email_template($formatted_key, $item->get_id(), $index < count($formatted_keys) - 1);
                    endforeach;
                }
                ?>
                
                    </td>
                </tr>
            </table>

            <?php if ($show_how_to_download) : ?>
            <?php 
                $instructions_url = cwst_get_product_instructions_url( $item->get_product_id() );
                if ( ! empty( $instructions_url ) ) : 
            ?>
            <!-- How To Download Link -->
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 15px;">
                <tr>
                    <td style="text-align: center;">
                        <a href="<?php echo esc_url( $instructions_url ); ?>" 
                           style="display: inline-block; background: linear-gradient(135deg, #667eea, #764ba2); color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 25px; font-weight: 600; font-size: 14px; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);">
                            📥 How To Download & Install
                        </a>
                    </td>
                </tr>
            </table>
            <?php endif; ?>
            <?php endif; ?>
            
        </div>
        
        <?php endforeach; ?>
    </div>

    <?php
    // Enhanced Cross-sell/Upsell Logic
    $first_item = current($order->get_items());
    $first_product = $first_item ? wc_get_product($first_item->get_product_id()) : null;
    
    $recommended_products = [];
    
    if ($first_product) {
        // Primary delivery type from settings
        if ($email_delivery_type === 'upsells') {
            $recommended_products = $first_product->get_upsell_ids();
        } elseif ($email_delivery_type === 'cross_sells') {
            $recommended_products = $first_product->get_cross_sell_ids();
        }
        
        // Fallback logic: if primary type is empty, try the other
        if (empty($recommended_products)) {
            $fallback_type = ($email_delivery_type === 'upsells') ? 'cross_sells' : 'upsells';
            $recommended_products = ($fallback_type === 'upsells') 
                ? $first_product->get_upsell_ids() 
                : $first_product->get_cross_sell_ids();
        }
        
        // Second fallback: similar tags if both upsells/cross-sells are empty
        if (empty($recommended_products)) {
            $product_tags = wp_get_post_terms($first_product->get_id(), 'product_tag', ['fields' => 'ids']);
            if (!empty($product_tags)) {
                $similar_products = wc_get_products([
                    'tag' => $product_tags,
                    'limit' => 4,
                    'exclude' => [$first_product->get_id()],
                    'status' => 'publish'
                ]);
                $recommended_products = wp_list_pluck($similar_products, 'id');
            }
        }
    }

    if (!empty($recommended_products)) :
        $recommended_products = array_slice($recommended_products, 0, 4); // Limit to 4
    ?>

    <!-- Recommendations Section -->
    <div style="background: linear-gradient(135deg, #f7fafc, #edf2f7); padding: 30px 20px; border-top: 3px solid #e2e8f0;">
        
        <!-- Section Header -->
        <div style="text-align: center; margin-bottom: 15px;">
            <h3 style="color: #2d3748; font-size: 22px; font-weight: 700; margin: 0 0 8px 0;">
                🥳 Level Up Your Gaming
            </h3>
            <div style="display: inline-block; background: linear-gradient(135deg, #ff6b6b, #ee5a24); color: #ffffff; padding: 8px 16px; border-radius: 25px; font-size: 14px; font-weight: 700; margin: 0 0 8px 0; box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3); text-transform: uppercase; letter-spacing: 0.5px;">
                🎟️ Use coupon 10%OFFDLC Today!
            </div>
        </div>

        <!-- Products Grid - Side by Side Layout (Matches Current Design) -->
        <table width="100%" cellpadding="10" cellspacing="0" style="text-align:center;">
            <tr>
            <?php
                $cols = min(4, count($recommended_products));
                $width = intval(100 / max(1, $cols));
                $count = 0;
                foreach ($recommended_products as $product_id) :
                    if ($count++ === 4) break;
                    $product = wc_get_product($product_id);
                    if (!$product) continue;
                    
                    $image_url = wp_get_attachment_url($product->get_image_id());
                    $price = $product->get_price_html();
            ?>
                <td width="<?php echo $width; ?>%" valign="top" style="padding:0 8px;">
                    <?php if ($image_url) : ?>
                    <img src="<?php echo esc_url($image_url); ?>"
                         width="80" style="border:1px solid #eee;border-radius:8px;margin-bottom:8px;"
                         alt="<?php echo esc_attr($product->get_name()); ?>">
                    <?php endif; ?>

                    <p style="font-family:'Segoe UI',Arial,sans-serif;color:#2d3748;font-size:13px;
                              margin:8px 0 4px;display:-webkit-box;-webkit-line-clamp:2;
                              -webkit-box-orient:vertical;overflow:hidden;text-overflow:ellipsis;font-weight:600;">
                        <?php echo esc_html($product->get_name()); ?>
                    </p>

                    <p style="font-family:'Segoe UI',Arial,sans-serif;color:#667eea;font-size:14px;margin:0 0 8px;font-weight:700;">
                        <?php echo $price; ?>
                    </p>

                    <a href="<?php echo esc_url($product->get_permalink()); ?>"
                       style="display:inline-block;padding:8px 16px;background:linear-gradient(135deg, #667eea, #764ba2);
                              color:#fff;text-decoration:none;border-radius:20px;font-size:12px;font-weight:600;
                              font-family:'Segoe UI',Arial,sans-serif;">
                        View Game
                    </a>
                </td>
            <?php endforeach; ?>
            </tr>
        </table>
        
    </div>
    
    <?php endif; ?>

    <!-- Footer -->
    <div style="background: #f7fafc; padding: 25px 20px; text-align: center; border-top: 1px solid #e2e8f0; border-radius: 0 0 12px 12px;">
        
        <!-- Customer Support Section -->
        <div style="background: #ffffff; border: 2px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 20px;">
            <div style="margin-bottom: 15px;">
                <h4 style="color: #2d3748; font-size: 16px; font-weight: 700; margin: 0 0 8px 0;">
                    🎮 Need Help? We're Here for You!
                </h4>
                <p style="color: #4a5568; font-size: 14px; margin: 0 0 12px 0; line-height: 1.5;">
                    Questions? Contact us: 
                    <a href="mailto:<?php echo antispambot(get_option('admin_email')); ?>" 
                       style="color: #667eea; text-decoration: none; font-weight: 600;">
                        <?php echo esc_html(get_option('admin_email')); ?>
                    </a>
                </p>
                <p style="color: #718096; font-size: 13px; margin: 0; line-height: 1.4;">
                    <strong>⚡ Fast Resolution:</strong> We resolve 95% of issues within 24 hours! Before starting PayPal cases or bank disputes (which can take 30+ days), please reach out to us first for instant support.
                </p>
            </div>
            
            <?php 
            // Social Media Settings
            $show_social_x = get_option('cwst_social_show_x', false);
            $show_social_facebook = get_option('cwst_social_show_facebook', false);
            $show_social_instagram = get_option('cwst_social_show_instagram', false);
            $show_social_whatsapp = get_option('cwst_social_show_whatsapp', false);
            $show_social_tiktok = get_option('cwst_social_show_tiktok', false);
            
            $social_x_url = get_option('cwst_social_x_url', '');
            $social_facebook_url = get_option('cwst_social_facebook_url', '');
            $social_instagram_url = get_option('cwst_social_instagram_url', '');
            $social_whatsapp_url = get_option('cwst_social_whatsapp_url', '');
            $social_tiktok_url = get_option('cwst_social_tiktok_url', '');
            
            $has_social = ($show_social_x && $social_x_url) || 
                         ($show_social_facebook && $social_facebook_url) || 
                         ($show_social_instagram && $social_instagram_url) || 
                         ($show_social_whatsapp && $social_whatsapp_url) || 
                         ($show_social_tiktok && $social_tiktok_url);
            
            if ($has_social) : ?>
            <!-- Social Media Section -->
            <div style="border-top: 1px solid #e2e8f0; padding-top: 15px;">
                <p style="color: #4a5568; font-size: 13px; margin: 0 0 10px 0; font-weight: 600;">
                    Follow Us for Gaming Updates:
                </p>
                <div style="display: inline-flex; gap: 15px; align-items: center; justify-content: center;">
                    <?php if ($show_social_x && $social_x_url) : ?>
                    <a href="<?php echo esc_url($social_x_url); ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: #1da1f2; border-radius: 50%; text-decoration: none; color: #ffffff; font-weight: bold; font-size: 16px;">
                        𝕏
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($show_social_facebook && $social_facebook_url) : ?>
                    <a href="<?php echo esc_url($social_facebook_url); ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: #1877f2; border-radius: 50%; text-decoration: none; color: #ffffff; font-weight: bold; font-size: 16px;">
                        f
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($show_social_instagram && $social_instagram_url) : ?>
                    <a href="<?php echo esc_url($social_instagram_url); ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: linear-gradient(45deg, #f09433 0%,#e6683c 25%,#dc2743 50%,#cc2366 75%,#bc1888 100%); border-radius: 50%; text-decoration: none; color: #ffffff; font-weight: bold; font-size: 16px;">
                        📷
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($show_social_whatsapp && $social_whatsapp_url) : ?>
                    <a href="<?php echo esc_url($social_whatsapp_url); ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: #25d366; border-radius: 50%; text-decoration: none; color: #ffffff; font-weight: bold; font-size: 16px;">
                        💬
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($show_social_tiktok && $social_tiktok_url) : ?>
                    <a href="<?php echo esc_url($social_tiktok_url); ?>" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; background: #000000; border-radius: 50%; text-decoration: none; color: #ffffff; font-weight: bold; font-size: 16px;">
                        🎵
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Copyright and Legal Links -->
        <div style="border-top: 1px solid #e2e8f0; padding-top: 15px;">
            <p style="color: #718096; font-size: 12px; margin: 0; line-height: 1.5;">
                &copy; <?php echo date('Y'); ?> <?php echo esc_html(get_bloginfo('name')); ?> • 
                <a href="<?php echo esc_url(wc_get_page_permalink('privacy')); ?>" style="color: #718096; text-decoration: none;">Privacy Policy</a> • 
                <a href="<?php echo esc_url(wc_logout_url()); ?>" style="color: #718096; text-decoration: none;">Unsubscribe</a>
            </p>
        </div>
        
    </div>

</div>

<?php do_action('woocommerce_email_footer', $email); ?>

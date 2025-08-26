<?php
/**
 * Gaming Email Template v2.1 - Email Client Compatible
 * Fixed: Replaced flexbox with tables, removed unsupported CSS properties
 * Optimized for Outlook, Gmail, Apple Mail, and other email clients
 */

defined('ABSPATH') || exit;

// Get order and items
$order = $email->object;
$items = $order->get_items();

// Get settings
$logo_url = get_option('cwst_email_logo_url', '');
$social_enabled = get_option('cwst_social_enabled', 'yes');
$social_facebook = get_option('cwst_social_facebook', '');
$social_twitter = get_option('cwst_social_twitter', '');
$social_instagram = get_option('cwst_social_instagram', '');
$social_discord = get_option('cwst_social_discord', '');
$social_youtube = get_option('cwst_social_youtube', '');
?>

<div style="max-width: 600px; margin: 0 auto; font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; background: #ffffff;">

    <!-- Header Section -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px 12px 0 0;">
        <tr>
            <td style="padding: 30px 20px; text-align: center;">
                <h1 style="color: #ffffff; font-size: 28px; font-weight: 600; margin: 0; text-shadow: 0 2px 4px rgba(0,0,0,0.3); letter-spacing: 0.5px;">
                    🎮 Your Game Keys Have Arrived!
                </h1>
                <p style="color: #e8eaff; font-size: 16px; margin: 8px 0 0 0; opacity: 0.9;">
                    Hi <?php echo esc_html($order->get_billing_first_name()); ?>, your order <strong>#<?php echo $order->get_order_number(); ?></strong> is ready
                </p>
            </td>
        </tr>
    </table>

    <!-- Keys Section -->
    <div style="padding: 30px 20px; background: #ffffff;">
        
        <?php foreach ($items as $item_id => $item): 
            $product = $item->get_product();
            if (!$product) continue;
            
            // Get activation keys - try current meta field first, then fallback
            $keys_raw = $item->get_meta('Digital Product Keys', true) ?: get_post_meta($item_id, '_activation_keys', true);
            if (empty($keys_raw)) continue;
            
            // Process keys - handle both comma-separated (bundle) and newline-separated (regular)
            if (strpos($keys_raw, ',') !== false && strpos($keys_raw, "\n") === false) {
                // Bundle keys - comma separated
                $keys = array_map('trim', explode(',', $keys_raw));
            } else {
                // Regular keys - newline separated, or already processed
                $keys = is_array($keys_raw) ? $keys_raw : array_filter(array_map('trim', explode("\n", $keys_raw)));
            }
            
            $product_image = wp_get_attachment_image_url($product->get_image_id(), 'thumbnail');
            $fallback_image = 'https://via.placeholder.com/80x80/667eea/ffffff?text=' . urlencode(substr($product->get_name(), 0, 1));
        ?>
        
        <!-- Single Game Entry -->
        <table width="100%" cellpadding="0" cellspacing="0" style="background: #f8f9fd; border: 2px solid #e1e5f7; border-radius: 16px; margin-bottom: 25px;">
            <tr>
                <td style="padding: 25px;">
                    
                    <!-- Game Info Row -->
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <!-- Game Image -->
                            <td width="100" style="vertical-align: top; padding-right: 20px;">
                                <img src="<?php echo esc_url($product_image ?: $fallback_image); ?>" 
                                     alt="<?php echo esc_attr($product->get_name()); ?>"
                                     width="80" height="80"
                                     style="border-radius: 12px; border: 2px solid #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.15);" />
                            </td>
                            
                            <!-- Game Details -->
                            <td style="vertical-align: top;">
                                <h2 style="color: #2d3748; font-size: 20px; font-weight: 700; margin: 0 0 8px 0; line-height: 1.3;">
                                    <?php echo esc_html($product->get_name()); ?>
                                </h2>
                                <p style="color: #718096; font-size: 14px; margin: 0 0 8px 0;">
                                    <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                        🎮 DIGITAL KEY
                                    </span>
                                </p>
                            </td>
                        </tr>
                    </table>

                    <!-- Activation Keys Section -->
                    <table width="100%" cellpadding="0" cellspacing="0" style="background: #1a202c; border-radius: 12px; border: 2px solid #2d3748; margin-top: 20px;">
                        <tr>
                            <td style="padding: 20px;">
                                
                                <!-- Keys Header -->
                                <table width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td>
                                            <h3 style="color: #ffffff; font-size: 16px; font-weight: 600; margin: 0 0 12px 0;">
                                                🔑 Activation <?php echo (is_array($keys) && count($keys) > 1) ? 'Keys' : 'Key'; ?>
                                            </h3>
                                        </td>
                                    </tr>
                                </table>

                                <!-- Keys Display -->
                                <?php if (is_array($keys)): ?>
                                    <?php foreach ($keys as $index => $key): ?>
                                        <table width="100%" cellpadding="0" cellspacing="0" style="background: #2d3748; border-radius: 8px; border: 1px solid #4a5568; margin-bottom: <?php echo ($index < count($keys) - 1) ? '10px' : '0'; ?>;">
                                            <tr>
                                                <td style="padding: 15px; font-family: 'Courier New', Courier, monospace; font-size: 16px; color: #68d391; line-height: 1.6; word-break: break-all;">
                                                    <?php echo esc_html($key); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <?php
                                    $formatted_keys = cwst_format_keys_as_numbered_list($keys, 'array');
                                    foreach ($formatted_keys as $index => $formatted_key):
                                    ?>
                                        <table width="100%" cellpadding="0" cellspacing="0" style="background: #2d3748; border-radius: 8px; border: 1px solid #4a5568; margin-bottom: <?php echo ($index < count($formatted_keys) - 1) ? '10px' : '0'; ?>;">
                                            <tr>
                                                <td style="padding: 15px; font-family: 'Courier New', Courier, monospace; font-size: 16px; color: #68d391; line-height: 1.6; word-break: break-all;">
                                                    <?php echo esc_html($formatted_key); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <!-- Download Link -->
                                <?php if (!empty(get_option('cwst_how_to_download_url', ''))): ?>
                                    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 15px;">
                                        <tr>
                                            <td style="text-align: center;">
                                                <a href="<?php echo esc_url(get_option('cwst_how_to_download_url')); ?>" 
                                                   style="display: inline-block; background: linear-gradient(135deg, #667eea, #764ba2); color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 25px; font-weight: 600; font-size: 14px; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);">
                                                    📥 How to Download & Install
                                                </a>
                                            </td>
                                        </tr>
                                    </table>
                                <?php endif; ?>

                            </td>
                        </tr>
                    </table>

                </td>
            </tr>
        </table>
        
        <?php endforeach; ?>

        <!-- Recommendations Section -->
        <?php
        $recommendations = [];
        
        // Try upsells first
        foreach ($items as $item) {
            $product = $item->get_product();
            if ($product && method_exists($product, 'get_upsell_ids')) {
                $upsells = $product->get_upsell_ids();
                if (!empty($upsells)) {
                    $recommendations = array_merge($recommendations, array_slice($upsells, 0, 3));
                }
            }
        }
        
        // If no upsells, try cross-sells
        if (empty($recommendations)) {
            foreach ($items as $item) {
                $product = $item->get_product();
                if ($product && method_exists($product, 'get_cross_sell_ids')) {
                    $cross_sells = $product->get_cross_sell_ids();
                    if (!empty($cross_sells)) {
                        $recommendations = array_merge($recommendations, array_slice($cross_sells, 0, 3));
                    }
                }
            }
        }
        
        // If still empty, get products with similar tags
        if (empty($recommendations)) {
            $tags = [];
            foreach ($items as $item) {
                $product = $item->get_product();
                if ($product) {
                    $product_tags = wp_get_post_terms($product->get_id(), 'product_tag', array('fields' => 'ids'));
                    $tags = array_merge($tags, $product_tags);
                }
            }
            
            if (!empty($tags)) {
                $similar_products = wc_get_products(array(
                    'limit' => 3,
                    'tag' => $tags,
                    'exclude' => array_column($items, 'product_id'),
                    'status' => 'publish'
                ));
                $recommendations = wp_list_pluck($similar_products, 'id');
            }
        }
        
        if (!empty($recommendations)):
            $recommendations = array_unique(array_slice($recommendations, 0, 3));
        ?>
        
        <!-- Recommendations Header -->
        <table width="100%" cellpadding="0" cellspacing="0" style="margin: 40px 0 25px 0;">
            <tr>
                <td style="text-align: center;">
                    <h2 style="color: #2d3748; font-size: 22px; font-weight: 700; margin: 0 0 8px 0;">
                        🎯 You Might Also Like
                    </h2>
                    <p style="color: #718096; font-size: 14px; margin: 0;">
                        More epic games handpicked for you
                    </p>
                </td>
            </tr>
        </table>

        <!-- Recommendations Grid -->
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <?php 
                $recommendation_products = wc_get_products(array('include' => $recommendations));
                foreach ($recommendation_products as $index => $rec_product): 
                    $rec_image = wp_get_attachment_image_url($rec_product->get_image_id(), 'thumbnail');
                    $rec_fallback = 'https://via.placeholder.com/120x160/667eea/ffffff?text=' . urlencode(substr($rec_product->get_name(), 0, 1));
                ?>
                
                <td width="33.33%" style="vertical-align: top; padding: 0 <?php echo ($index === 1) ? '10px' : ($index === 0 ? '10px 5px 10px 0' : '5px 0 10px 10px'); ?>;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="background: #ffffff; border: 2px solid #e2e8f0; border-radius: 12px; text-align: center;">
                        <tr>
                            <td style="padding: 15px;">
                                <img src="<?php echo esc_url($rec_image ?: $rec_fallback); ?>" 
                                     alt="<?php echo esc_attr($rec_product->get_name()); ?>"
                                     width="100%" style="max-width: 120px; height: auto; border-radius: 8px; margin-bottom: 10px;" />
                                <h4 style="color: #2d3748; font-size: 14px; font-weight: 600; margin: 0 0 8px 0; line-height: 1.3;">
                                    <?php echo esc_html(wp_trim_words($rec_product->get_name(), 4)); ?>
                                </h4>
                                <p style="color: #667eea; font-size: 16px; font-weight: 700; margin: 0 0 12px 0;">
                                    <?php echo $rec_product->get_price_html(); ?>
                                </p>
                                <a href="<?php echo esc_url($rec_product->get_permalink()); ?>" 
                                   style="display: inline-block; background: #667eea; color: #ffffff; text-decoration: none; padding: 8px 16px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                    View Game
                                </a>
                            </td>
                        </tr>
                    </table>
                </td>
                
                <?php endforeach; ?>
            </tr>
        </table>
        
        <?php endif; ?>

    </div>

    <!-- Customer Support Section -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background: #f7fafc; border-top: 3px solid #e2e8f0;">
        <tr>
            <td style="padding: 30px 20px; text-align: center;">
                <h3 style="color: #2d3748; font-size: 18px; font-weight: 600; margin: 0 0 15px 0;">
                    🎧 Need Help?
                </h3>
                <p style="color: #4a5568; font-size: 14px; margin: 0 0 20px 0; line-height: 1.6;">
                    Having trouble with your keys? Our gaming support team is here to help!<br/>
                    <strong>Please contact us first before opening any disputes.</strong> We resolve 99% of issues within 24 hours.
                </p>
                <a href="mailto:<?php echo esc_attr(get_option('admin_email')); ?>" 
                   style="display: inline-block; background: #48bb78; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 25px; font-weight: 600; font-size: 14px; margin: 0 10px 10px 0;">
                    📧 Contact Support
                </a>
                <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" 
                   style="display: inline-block; background: #667eea; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 25px; font-weight: 600; font-size: 14px; margin: 0 10px 10px 0;">
                    👤 My Account
                </a>
            </td>
        </tr>
    </table>

    <!-- Social Media Footer -->
    <?php if ($social_enabled === 'yes' && ($social_facebook || $social_twitter || $social_instagram || $social_discord || $social_youtube)): ?>
    <table width="100%" cellpadding="0" cellspacing="0" style="background: #2d3748;">
        <tr>
            <td style="padding: 25px 20px; text-align: center;">
                <p style="color: #a0aec0; font-size: 14px; margin: 0 0 15px 0;">
                    🎮 Follow us for gaming news, deals & giveaways!
                </p>
                <table cellpadding="0" cellspacing="0" style="margin: 0 auto;">
                    <tr>
                        <?php if ($social_facebook): ?>
                        <td style="padding: 0 8px;">
                            <a href="<?php echo esc_url($social_facebook); ?>" style="display: inline-block; background: #1877f2; color: #ffffff; text-decoration: none; padding: 10px; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 20px;">📘</a>
                        </td>
                        <?php endif; ?>
                        
                        <?php if ($social_twitter): ?>
                        <td style="padding: 0 8px;">
                            <a href="<?php echo esc_url($social_twitter); ?>" style="display: inline-block; background: #1da1f2; color: #ffffff; text-decoration: none; padding: 10px; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 20px;">🐦</a>
                        </td>
                        <?php endif; ?>
                        
                        <?php if ($social_instagram): ?>
                        <td style="padding: 0 8px;">
                            <a href="<?php echo esc_url($social_instagram); ?>" style="display: inline-block; background: linear-gradient(45deg, #f09433 0%,#e6683c 25%,#dc2743 50%,#cc2366 75%,#bc1888 100%); color: #ffffff; text-decoration: none; padding: 10px; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 20px;">📷</a>
                        </td>
                        <?php endif; ?>
                        
                        <?php if ($social_discord): ?>
                        <td style="padding: 0 8px;">
                            <a href="<?php echo esc_url($social_discord); ?>" style="display: inline-block; background: #5865f2; color: #ffffff; text-decoration: none; padding: 10px; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 20px;">💬</a>
                        </td>
                        <?php endif; ?>
                        
                        <?php if ($social_youtube): ?>
                        <td style="padding: 0 8px;">
                            <a href="<?php echo esc_url($social_youtube); ?>" style="display: inline-block; background: #ff0000; color: #ffffff; text-decoration: none; padding: 10px; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 20px;">📺</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php endif; ?>

    <!-- Footer -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background: #1a202c;">
        <tr>
            <td style="padding: 20px; text-align: center;">
                <p style="color: #718096; font-size: 12px; margin: 0; line-height: 1.5;">
                    Thanks for shopping with us! Questions? Reply to this email.<br/>
                    © <?php echo date('Y'); ?> <?php echo esc_html(get_bloginfo('name')); ?> - All rights reserved.
                </p>
            </td>
        </tr>
    </table>

</div>

<?php
defined( 'ABSPATH' ) || exit;

// Only proceed if WooCommerce is loaded and WC_Email class exists
if ( ! class_exists( 'WC_Email' ) ) {
    return;
}

/**
 * Logging helper (if not already defined)
 */
if ( ! function_exists( 'cwse_log' ) ) {
    function cwse_log( $message, $level = 'info', $context = [] ) {
        // Use the main plugin's conditional logging system
        if ( function_exists( 'cwst_log' ) ) {
            cwst_log( $message, 'api' );
        }
    }
}

if ( ! class_exists( 'CWST_Email_Key_Delivery_Order', false ) ) :

class CWST_Email_Key_Delivery_Order extends WC_Email {

    public function __construct() {
        $this->id             = 'cwst_key_delivery';
        $this->title          = 'Key Delivery';
        $this->description    = 'Sent once your license keys have been purchased and delivered.';
        $this->heading        = 'Your License Keys Are Here!';
        $this->subject        = 'Your License Keys for Order {order_number} — placed on {order_date}';
        $this->template_base  = CWST_PATH . 'templates/';
        
        // Always use v2 template (gaming design) - this is the primary template now
        $this->template_html  = 'emails/customer-key-delivery-v2.php';
        $this->template_plain = 'emails/plain/customer-key-delivery-v2.php';
        
        // Mark as customer email to show "Customer" recipient in admin
        $this->customer_email = true;
        
        // Set default enabled state
        $this->enabled = 'yes';

        // placeholders
        $this->placeholders['{order_date}']  = '';
        $this->placeholders['{order_total}'] = '';

        parent::__construct();
    }

    public function trigger( $order_id, $order = false ) {
        cwse_log( "Email::trigger() called for Order #{$order_id}" );
        if ( ! $order_id ) {
            cwse_log( "Email::trigger(): no order_id passed", 'warning' );
            return;
        }
        if ( ! is_a( $order, 'WC_Order' ) ) {
            $order = wc_get_order( $order_id );
        }
        if ( ! $order ) {
            cwse_log( "Email::trigger(): could not retrieve order #{$order_id}", 'error' );
            return;
        }

        // Check if keys exist - either by flag OR by actual keys in order items
        $has_keys_flag = get_post_meta( $order_id, '_cwst_has_keys', true );
        
        // Also check for actual keys in order items (fixes timing issue with local stock)
        $has_actual_keys = false;
        foreach ( $order->get_items() as $item ) {
            if ( !empty( $item->get_meta( 'Digital Product Keys', true ) ) ) {
                $has_actual_keys = true;
                break;
            }
        }
        
        if ( ! $has_keys_flag && ! $has_actual_keys ) {
            cwse_log( "Email::trigger(): no keys flag and no actual keys found for order #{$order_id}", 'info' );
            return;
        }
        
        cwse_log( "Email::trigger(): keys confirmed for order #{$order_id} (flag: " . ($has_keys_flag ? 'YES' : 'NO') . ", actual: " . ($has_actual_keys ? 'YES' : 'NO') . ")" );

        $this->object                      = $order;
        $this->placeholders['{order_number}'] = $order->get_order_number();
        $this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
        $this->placeholders['{order_total}']  = $order->get_formatted_order_total();
        $this->recipient                   = $order->get_billing_email();

        if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
            cwse_log( "Email::trigger(): disabled or no recipient for order #{$order_id}", 'warning' );
            return;
        }

        cwse_log( "Email::trigger(): sending email to {$this->recipient} for order #{$order_id}" );
        $this->send(
            $this->get_recipient(),
            $this->get_subject(),
            $this->get_content(),
            $this->get_headers(),
            $this->get_attachments()
        );
    }

    public function get_content_html() {
        return wc_get_template_html(
            $this->template_html,
            [
                'order'         => $this->object,
                'email_heading' => $this->get_heading(),
                'sent_to_admin' => false,
                'plain_text'    => false,
                'email'         => $this,
            ],
            '',
            $this->template_base
        );
    }

    public function get_content_plain() {
        return wc_get_template_html(
            $this->template_plain,
            [
                'order'         => $this->object,
                'email_heading' => $this->get_heading(),
                'sent_to_admin' => false,
                'plain_text'    => true,
                'email'         => $this,
            ],
            '',
            $this->template_base
        );
    }

    /**
     * Enhanced get_attachments method to include image keys as email attachments
     */
    public function get_attachments() {
        $attachments = parent::get_attachments();
        
        if ( $this->object && is_a( $this->object, 'WC_Order' ) ) {
            foreach ( $this->object->get_items() as $item ) {
                $keys = $item->get_meta( 'Digital Product Keys', true );
                if ( $keys ) {
                    $key_lines = explode( "\n", $keys );
                    foreach ( $key_lines as $key ) {
                        // Check if this is an image key placeholder
                        if ( preg_match( '/^\[IMAGE_KEY:(\d+)\]$/', $key, $matches ) ) {
                            $attachment_id = intval( $matches[1] );
                            $file_path = get_attached_file( $attachment_id );
                            if ( $file_path && file_exists( $file_path ) ) {
                                $attachments[] = $file_path;
                                cwse_log( "Adding image key attachment to email: {$file_path}" );
                            }
                        }
                    }
                }
            }
        }
        
        return $attachments;
    }
}

endif;
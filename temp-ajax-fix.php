<?php
// Temporary file with the WoodMart AJAX fix
// This will be applied to the development clone

/*
The fix adds these hooks in the register_woocommerce_hooks function:

        // CRITICAL: Hook to fix WoodMart AJAX subtotal calculation for free gifts
        add_action( 'wp_ajax_woodmart_ajax_add_to_cart', array( $this, 'fix_woodmart_ajax_subtotal' ), 99 );
        add_action( 'wp_ajax_nopriv_woodmart_ajax_add_to_cart', array( $this, 'fix_woodmart_ajax_subtotal' ), 99 );

And adds this new function at the end of the class:

    /**
     * Fix WoodMart AJAX subtotal calculation for free gifts
     * This runs after WoodMart calculates the subtotal but before the response is sent
     */
    public function fix_woodmart_ajax_subtotal() {
        error_log("CWST Debug: Fixing WoodMart AJAX subtotal for free gifts");
        
        // Force cart calculation to apply our free gift pricing
        if ( class_exists( 'WC' ) && WC()->cart ) {
            // Apply our gift pricing hooks
            $this->set_gift_cart_price( WC()->cart );
            
            // Force cart totals recalculation
            WC()->cart->calculate_totals();
            
            error_log("CWST Debug: Cart totals recalculated with free gift pricing");
        }
    }
*/

<?php if ( ! defined( 'ABSPATH' ) ) exit;
do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p style="font-family:Arial,sans-serif;color:#555;font-size:14px;">
  Hi <strong><?php echo esc_html( $order->get_billing_first_name() ); ?></strong>,
  thank you for your order <strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>.
  Below are your license keys:
</p>

<?php foreach ( $order->get_items() as $item ) :
    $product   = $item->get_product();
    $keys      = $item->get_meta( 'Digital Product Keys', true );
    $image_url = $product ? wp_get_attachment_url( $product->get_image_id() ) : '';
    if ( ! $product || ! $keys ) {
        continue;
    }
?>
  <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
    <tr>
      <td width="25%" align="center" style="padding:10px;">
        <?php if ( $image_url ) : ?>
        <img src="<?php echo esc_url( $image_url ); ?>"
             width="120" style="border:1px solid #eee;border-radius:4px;"
             alt="<?php echo esc_attr( $item->get_name() ); ?>">
        <?php endif; ?>
      </td>
      <td width="75%" style="padding:10px;vertical-align:top;">
        <h2 style="font-family:Arial,sans-serif;color:#333;font-size:16px;margin:0 0 8px;">
          <?php echo esc_html( $item->get_name() ); ?> (x<?php echo intval( $item->get_quantity() ); ?>)
        </h2>
        <p style="font-family:Courier New,monospace;font-size:14px;color:#000;
                  background:#f1f1f1;padding:10px;border-radius:4px;display:inline-block;">
          <strong>KEY:</strong><br>
          <?php echo nl2br( esc_html( $keys ) ); ?>
        </p>
      </td>
    </tr>
  </table>
<?php endforeach; ?>

<h3 style="font-family:Arial,sans-serif;color:#333;margin-top:40px;">
  Use Coupon: <strong>10%OFFDLC</strong> to Enhance Your Game Even Further:
</h3>
<table width="100%" cellpadding="10" cellspacing="0" style="text-align:center;">
  <tr>
  <?php
    $first   = current( $order->get_items() );
    $upsells = $first ? wc_get_product( $first->get_product_id() )->get_upsell_ids() : [];
    $cols    = min( 4, count( $upsells ) );
    $width   = intval( 100 / max(1, $cols) );
    $count   = 0;
    foreach ( $upsells as $upsell_id ) :
      if ( $count++ === 4 ) break;
      $prod    = wc_get_product( $upsell_id );
      $img_url = wp_get_attachment_url( $prod->get_image_id() );
      $price   = wc_price( $prod->get_price() );
  ?>
    <td width="<?php echo $width; ?>%" valign="top" style="padding:0 8px;">
      <?php if ( $img_url ) : ?>
      <img src="<?php echo esc_url( $img_url ); ?>"
           width="80" style="border:1px solid #eee;border-radius:4px;"
           alt="<?php echo esc_attr( $prod->get_name() ); ?>">
      <?php endif; ?>

      <p style="font-family:Arial,sans-serif;color:#333;font-size:14px;
                margin:8px 0 4px;display:-webkit-box;-webkit-line-clamp:2;
                -webkit-box-orient:vertical;overflow:hidden;text-overflow:ellipsis;">
        <?php echo esc_html( $prod->get_name() ); ?>
      </p>

      <p style="font-family:Arial,sans-serif;color:#0073aa;font-size:14px;margin:0 0 8px;">
        <?php echo $price; ?>
      </p>

      <a href="<?php echo esc_url( $prod->get_permalink() ); ?>"
         style="display:inline-block;padding:6px 12px;background:#3478f6;
                color:#fff;text-decoration:none;border-radius:4px;
                font-family:Arial,sans-serif;">
        More Details
      </a>
    </td>
  <?php endforeach; ?>
  </tr>
</table>

<p style="font-family:Arial,sans-serif;color:#555;font-size:12px;margin-top:30px;">
  Questions? Email <a href="mailto:<?php echo antispambot( get_option( 'admin_email' ) ); ?>">
    <?php echo esc_html( get_option( 'admin_email' ) ); ?>
  </a><br>
  &copy; <?php echo date( 'Y' ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?> —
  <a href="<?php echo esc_url( wc_logout_url() ); ?>">Unsubscribe</a> —
  <a href="<?php echo esc_url( wc_get_page_permalink( 'privacy' ) ); ?>">Privacy Policy</a>
</p>

<?php do_action( 'woocommerce_email_footer', $email ); ?>
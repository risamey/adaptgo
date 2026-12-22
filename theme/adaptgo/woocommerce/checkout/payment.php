<?php
/**
 * Способы оплаты (кнопка заказа — в сводке справа).
 *
 * @version 9.8.0
 */
defined('ABSPATH') || exit;
?>
<div id="payment" class="woocommerce-checkout-payment">
  <?php if (WC()->cart && WC()->cart->needs_payment()) : ?>
    <div class="options wc_payment_methods payment_methods" role="radiogroup" aria-label="Способ оплаты">
      <?php foreach ((array) $available_gateways as $gateway) : ?>
        <label class="option-card wc_payment_method payment_method_<?php echo esc_attr($gateway->id); ?>">
          <input class="check__input check__input--radio input-radio" id="payment_method_<?php echo esc_attr($gateway->id); ?>" type="radio" name="payment_method" value="<?php echo esc_attr($gateway->id); ?>"<?php checked($gateway->chosen, true); ?>>
          <span class="check__box"></span>
          <span class="option-card__title"><?php echo esc_html(wp_strip_all_tags($gateway->get_title())); ?></span>
          <span class="option-card__price"></span>
          <?php if ($gateway->get_description() && !$gateway->has_fields()) : ?><span class="option-card__text"><?php echo esc_html(wp_strip_all_tags($gateway->get_description())); ?></span><?php endif; ?>
        </label>
        <?php if ($gateway->has_fields()) : ?><div class="payment_box payment_method_<?php echo esc_attr($gateway->id); ?>"<?php echo $gateway->chosen ? '' : ' style="display:none"'; ?>><?php $gateway->payment_fields(); ?></div><?php endif; ?>
      <?php endforeach; ?>
      <?php if (!$available_gateways) : ?><p class="note"><?php echo adaptgo_icon('info'); ?><span>Онлайн-оплата пока не подключена. Позвоните нам, оформим заказ по телефону.</span></p><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php wp_nonce_field('woocommerce-process_checkout', 'woocommerce-process-checkout-nonce'); ?>
</div>

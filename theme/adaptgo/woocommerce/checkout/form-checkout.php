<?php
/**
 * Оформление заказа.
 *
 * @version 9.4.0
 */
defined('ABSPATH') || exit;

do_action('woocommerce_before_checkout_form', $checkout);
if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
    echo '<p class="note">Чтобы оформить заказ, войдите в аккаунт.</p>';
    return;
}
$b = $checkout->get_checkout_fields('billing');
$o = $checkout->get_checkout_fields('order');
$num = 0;
$head = function (string $title) use (&$num) {
    $num++;
    printf('<div class="checkout-step__head"><span class="checkout-step__num" aria-hidden="true">%1$d</span><h2 class="checkout-step__title" id="step-%1$d">%2$s</h2></div>', $num, esc_html($title));
};
$policy = get_privacy_policy_url();
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout order" action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data" novalidate data-checkout>
  <div class="order__main">
    <section class="checkout-step">
      <?php $head('Контактные данные'); ?>
      <div class="form-grid form-grid--2">
        <div class="field"><?php adaptgo_field('billing_first_name', $b['billing_first_name']); ?></div>
        <div class="field"><?php adaptgo_field('billing_phone', $b['billing_phone']); ?></div>
        <div class="field form-grid__full"><?php adaptgo_field('billing_email', $b['billing_email']); ?></div>
      </div>
      <?php adaptgo_field('billing_country', $b['billing_country']); ?>
    </section>

    <?php if (WC()->cart->needs_shipping()) : ?>
      <section class="checkout-step">
        <?php $head('Получение'); ?>
        <?php echo adaptgo_shipping_html(); ?>
        <div class="checkout-step__collapse form-grid form-grid--2" data-address<?php echo adaptgo_is_pickup() ? ' hidden' : ''; ?>>
          <div class="field form-grid__full"><?php adaptgo_field('billing_city', $b['billing_city']); ?></div>
          <div class="field form-grid__full"><?php adaptgo_field('billing_address_1', $b['billing_address_1']); ?></div>
          <div class="field"><?php adaptgo_field('billing_floor', $b['billing_floor']); ?></div>
          <div class="field"><?php adaptgo_field('billing_lift', $b['billing_lift']); ?></div>
        </div>
      </section>
    <?php endif; ?>

    <?php if (adaptgo_services()) : ?>
      <section class="checkout-step">
        <?php $head('Дополнительные услуги'); ?>
        <div><?php adaptgo_services_html('checkout'); ?></div>
        <p class="note"><?php echo adaptgo_icon('info'); ?><span>Подъём крупногабаритных товаров рассчитывается индивидуально. 1 грузовое место — не более 100×70×50 см и 35 кг.</span></p>
      </section>
    <?php endif; ?>

    <section class="checkout-step">
      <?php $head('Оплата'); ?>
      <?php woocommerce_checkout_payment(); ?>
      <div class="field"><?php adaptgo_field('order_comments', $o['order_comments']); ?></div>
    </section>

    <label class="check check--muted">
      <input class="check__input" type="checkbox" id="ag_consent" name="ag_consent" value="1" required>
      <span class="check__box"></span>
      <span class="check__text">Я согласен на обработку персональных данных<?php if ($policy) : ?> и принимаю <a href="<?php echo esc_url($policy); ?>" target="_blank">политику конфиденциальности</a><?php endif; ?></span>
    </label>
  </div>

  <aside class="summary" aria-labelledby="summary-title">
    <h2 class="summary__title" id="summary-title">Ваш заказ</h2>
    <?php echo adaptgo_summary_html(); ?>
    <button class="btn btn--primary btn--block" type="submit" name="woocommerce_checkout_place_order" id="place_order" value="1" data-value="Подтвердить заказ">Подтвердить заказ</button>
    <p class="note note--accent"><?php echo adaptgo_icon('cert'); ?><span>Можно оплатить электронным сертификатом. Подскажем, как это сделать</span></p>
  </aside>
</form>
<?php do_action('woocommerce_after_checkout_form', $checkout);

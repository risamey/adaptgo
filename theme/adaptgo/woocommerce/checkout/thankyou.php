<?php
/**
 * Заказ принят.
 *
 * @version 8.1.0
 */
defined('ABSPATH') || exit;
?>
<div class="empty">
  <?php if (!$order) : ?>
    <p class="empty__title">Спасибо! Заказ принят</p>
  <?php elseif ($order->has_status('failed')) : ?>
    <p class="empty__title">Оплата не прошла</p>
    <p class="empty__text">Заказ № <?php echo esc_html($order->get_order_number()); ?> сохранён. Попробуйте оплатить ещё раз или позвоните нам.</p>
    <a class="btn btn--primary" href="<?php echo esc_url($order->get_checkout_payment_url()); ?>">Оплатить ещё раз</a>
  <?php else : ?>
    <p class="empty__title">Спасибо! Заказ № <?php echo esc_html($order->get_order_number()); ?> принят</p>
    <p class="empty__text">Менеджер позвонит, подтвердит наличие и согласует доставку. Сумма заказа: <?php echo esc_html(adaptgo_rub((float) $order->get_total())); ?>.</p>
    <?php if (str_contains($order->get_shipping_method(), ': ') && array_filter($order->get_shipping_methods(), fn($m) => $m->get_method_id() === 'local_pickup')) : ?><p class="empty__text"><?php echo esc_html($order->get_shipping_method()); ?></p><?php endif; ?>
    <?php do_action('woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id()); ?>
  <?php endif; ?>
  <a class="btn btn--light" href="<?php echo esc_url(adaptgo_shop_url()); ?>">Вернуться в каталог</a>
</div>

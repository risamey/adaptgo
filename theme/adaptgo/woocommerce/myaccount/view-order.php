<?php
/** @version 10.6.0 */
defined('ABSPATH') || exit;
[$status, $mod] = adaptgo_order_status($order);
$row = fn($l, $v) => printf('<div class="summary__row"><span>%s</span><span>%s</span></div>', esc_html($l), esc_html($v));
$who = array_filter([
    'Получатель' => trim($order->get_formatted_billing_full_name()),
    'Телефон' => $order->get_billing_phone(),
    'E-mail' => $order->get_billing_email(),
    'Получение' => $order->get_shipping_method(),
    'Адрес' => implode(', ', array_filter([$order->get_billing_city(), $order->get_billing_address_1()])),
    'Этаж' => $order->get_meta('_billing_floor'),
    'Грузовой лифт' => $order->get_meta('_billing_lift'),
    'Оплата' => $order->get_payment_method_title(),
    'Комментарий' => $order->get_customer_note(),
]);
$notes = $order->get_customer_order_notes();
?>
<div class="account-order">
  <div class="account-order__head">
    <span class="order-status order-status--<?php echo esc_attr($mod); ?>"><?php echo esc_html($status); ?></span>
    <span class="order-card__date">Оформлен <?php echo esc_html(wc_format_datetime($order->get_date_created(), 'j F Y, H:i')); ?></span>
  </div>
  <div class="order order--account">
    <div class="order__main">
      <section class="account-card">
        <h2 class="account-card__title">Состав заказа</h2>
        <?php foreach ($order->get_items() as $item) :
            $p = $item->get_product();
            $url = $p && $p->is_visible() ? $p->get_permalink($item) : '';
            $meta = wc_display_item_meta($item, ['echo' => false, 'before' => '', 'after' => '', 'separator' => ', ', 'label_before' => '', 'label_after' => ': ', 'autop' => false]); ?>
          <div class="account-item">
            <span class="account-item__media"><?php echo $p ? $p->get_image('woocommerce_gallery_thumbnail', ['alt' => '', 'loading' => 'lazy']) : adaptgo_icon('cart'); ?></span>
            <div class="account-item__info">
              <?php echo $url ? '<a class="account-item__name" href="' . esc_url($url) . '">' . esc_html($item->get_name()) . '</a>' : '<span class="account-item__name">' . esc_html($item->get_name()) . '</span>'; ?>
              <?php if ($meta) : ?><span class="account-item__meta"><?php echo esc_html(wp_strip_all_tags($meta)); ?></span><?php endif; ?>
              <?php if ($p && $p->get_sku()) : ?><span class="account-item__meta">Код товара: <?php echo esc_html($p->get_sku()); ?></span><?php endif; ?>
            </div>
            <div class="account-item__sum"><b><?php echo esc_html(adaptgo_rub((float) $item->get_total())); ?></b><?php if ($item->get_quantity() > 1) : ?><span><?php echo (int) $item->get_quantity(); ?> × <?php echo esc_html(adaptgo_rub($item->get_total() / $item->get_quantity())); ?></span><?php endif; ?></div>
          </div>
        <?php endforeach; ?>
      </section>
      <section class="account-card">
        <h2 class="account-card__title">Данные заказа</h2>
        <dl class="account-data"><?php foreach ($who as $l => $v) : ?><div><dt><?php echo esc_html($l); ?></dt><dd><?php echo esc_html($v); ?></dd></div><?php endforeach; ?></dl>
      </section>
      <?php if ($notes) : ?>
        <section class="account-card">
          <h2 class="account-card__title">Сообщения магазина</h2>
          <?php foreach ($notes as $note) : ?><div class="account-note"><span class="order-card__date"><?php echo esc_html(date_i18n('j F Y, H:i', strtotime($note->comment_date))); ?></span><?php echo wp_kses_post(wpautop($note->comment_content)); ?></div><?php endforeach; ?>
        </section>
      <?php endif; ?>
      <?php do_action('woocommerce_view_order', $order_id); ?>
    </div>
    <aside class="summary">
      <h2 class="summary__title">Итого</h2>
      <?php
      $row('Товары, ' . $order->get_item_count() . ' шт.', adaptgo_rub((float) $order->get_subtotal()));
      if ($order->get_total_discount() > 0) {
          $row('Скидка', '−' . adaptgo_rub((float) $order->get_total_discount()));
      }
      foreach ($order->get_fees() as $fee) {
          $row($fee->get_name(), adaptgo_rub((float) $fee->get_total()));
      }
      if ($order->get_shipping_method()) {
          $row('Доставка', (float) $order->get_shipping_total() > 0 ? adaptgo_rub((float) $order->get_shipping_total()) : (str_contains(implode(',', array_map(fn($m) => $m->get_method_id(), $order->get_shipping_methods())), 'local_pickup') ? 'Бесплатно' : 'Согласует менеджер'));
      } ?>
      <div class="summary__total"><span class="summary__total-label">Итого</span><span class="summary__total-value"><?php echo esc_html(adaptgo_rub((float) $order->get_total())); ?></span></div>
      <?php if ($order->needs_payment()) : ?><a class="btn btn--primary btn--block" href="<?php echo esc_url($order->get_checkout_payment_url()); ?>">Оплатить</a><?php endif; ?>
      <?php if ($order->has_status(apply_filters('woocommerce_valid_order_statuses_for_order_again', ['completed']))) : ?><a class="btn btn--light btn--block" href="<?php echo esc_url(wp_nonce_url(add_query_arg('order_again', $order->get_id(), wc_get_cart_url()), 'woocommerce-order_again')); ?>"><?php echo adaptgo_icon('refresh'); ?>Повторить заказ</a><?php endif; ?>
      <a class="btn btn--outline btn--block" href="<?php echo adaptgo_link('contacts', '#feedback'); ?>">Вопрос по заказу</a>
    </aside>
  </div>
</div>

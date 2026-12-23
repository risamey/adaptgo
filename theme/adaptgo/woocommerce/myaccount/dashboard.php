<?php
/** @version 4.4.0 */
defined('ABSPATH') || exit;
$uid = get_current_user_id();
$name = trim((string) $current_user->first_name) ?: $current_user->display_name;
$orders = wc_get_orders(['customer' => $uid, 'limit' => 2, 'orderby' => 'date', 'order' => 'DESC', 'paginate' => true, 'status' => array_diff(array_keys(wc_get_order_statuses()), ['wc-checkout-draft'])]);
$address = adaptgo_customer_address($uid);
$phone = (string) get_user_meta($uid, 'billing_phone', true);
$tile = function (string $url, string $icon, string $title, string $text) {
    printf('<a class="account-tile" href="%s"><span class="icon-chip">%s</span><span class="account-tile__title">%s</span><span class="account-tile__text">%s</span></a>', esc_url($url), adaptgo_icon($icon), esc_html($title), $text); // $text собран ниже
};
?>
<p class="account__hello">Здравствуйте, <?php echo esc_html($name); ?>!</p>
<div class="account-tiles">
  <?php
  $tile(wc_get_account_endpoint_url('orders'), 'cart', 'Мои заказы', $orders->total ? 'Всего: ' . (int) $orders->total : 'Пока нет заказов');
  $tile(html_entity_decode(adaptgo_link('favorites')), 'heart', 'Избранное', '<span data-saved-text="fav">Сохранённые товары</span>');
  $tile(wc_get_account_endpoint_url('edit-address'), 'pin', 'Адрес доставки', $address ? esc_html(implode(', ', array_column(array_intersect_key($address, ['billing_city' => 1, 'billing_address_1' => 1]), 1))) : 'Не указан');
  $tile(wc_get_account_endpoint_url('edit-account'), 'user', 'Профиль и пароль', esc_html($phone ?: $current_user->user_email));
  ?>
</div>
<section class="account-section">
  <div class="account-section__head">
    <h2 class="account-section__title">Последние заказы</h2>
    <?php if ($orders->total > 2) : ?><a class="section__link" href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">Все заказы<?php echo adaptgo_icon('arrow-up-right'); ?></a><?php endif; ?>
  </div>
  <?php if ($orders->total) :
      foreach ($orders->orders as $o) {
          adaptgo_order_card($o);
      }
  else : ?>
    <div class="empty">
      <span class="empty__icon"><?php echo adaptgo_icon('cart'); ?></span>
      <p class="empty__title">Заказов пока нет</p>
      <p class="empty__text">Здесь появятся ваши покупки и их статус.</p>
      <a class="btn btn--primary" href="<?php echo adaptgo_link('catalog'); ?>">Перейти в каталог<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a>
    </div>
  <?php endif; ?>
</section>
<?php do_action('woocommerce_account_dashboard');

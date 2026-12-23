<?php
/** @version 9.5.0 */
defined('ABSPATH') || exit;
do_action('woocommerce_before_account_orders', $has_orders);
if ($has_orders) : ?>
  <div class="account-section">
    <?php foreach ($customer_orders->orders as $o) {
        if ($o = wc_get_order($o)) {
            adaptgo_order_card($o);
        }
    } ?>
  </div>
  <?php do_action('woocommerce_before_account_orders_pagination');
  if ($customer_orders->max_num_pages > 1) : ?>
    <nav class="account__pages" aria-label="Страницы заказов">
      <?php if ($current_page > 1) : ?><a class="btn btn--light btn--sm" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page - 1)); ?>">Новее</a><?php endif; ?>
      <span>Страница <?php echo (int) $current_page; ?> из <?php echo (int) $customer_orders->max_num_pages; ?></span>
      <?php if ($current_page < $customer_orders->max_num_pages) : ?><a class="btn btn--light btn--sm" href="<?php echo esc_url(wc_get_endpoint_url('orders', $current_page + 1)); ?>">Раньше</a><?php endif; ?>
    </nav>
  <?php endif;
else : ?>
  <div class="empty">
    <span class="empty__icon"><?php echo adaptgo_icon('cart'); ?></span>
    <p class="empty__title">Заказов пока нет</p>
    <p class="empty__text">Здесь появятся ваши покупки и их статус.</p>
    <a class="btn btn--primary" href="<?php echo adaptgo_link('catalog'); ?>">Перейти в каталог<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a>
  </div>
<?php endif;
do_action('woocommerce_after_account_orders', $has_orders);

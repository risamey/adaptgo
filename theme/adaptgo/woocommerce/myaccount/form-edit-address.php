<?php
/** @version 9.3.0 */
defined('ABSPATH') || exit;
$uid = get_current_user_id();
do_action('woocommerce_before_edit_account_address_form');
if (!$load_address) :
    $address = adaptgo_customer_address($uid); ?>
  <?php if ($address) : ?>
    <section class="account-card">
      <dl class="account-data"><?php foreach ($address as [$l, $v]) : ?><div><dt><?php echo esc_html($l); ?></dt><dd><?php echo esc_html($v); ?></dd></div><?php endforeach; ?></dl>
      <div><a class="btn btn--light" href="<?php echo esc_url(wc_get_endpoint_url('edit-address', 'billing')); ?>">Изменить адрес</a></div>
    </section>
    <p class="account__hint">Адрес подставится сам, когда будете оформлять заказ.</p>
  <?php else : ?>
    <div class="empty">
      <span class="empty__icon"><?php echo adaptgo_icon('pin'); ?></span>
      <p class="empty__title">Адрес ещё не указан</p>
      <p class="empty__text">Добавьте его один раз, и он будет подставляться при оформлении заказа.</p>
      <a class="btn btn--primary" href="<?php echo esc_url(wc_get_endpoint_url('edit-address', 'billing')); ?>">Добавить адрес</a>
    </div>
  <?php endif; ?>
<?php else : ?>
  <form class="account-card" method="post">
    <div class="form-grid form-grid--2">
      <?php foreach (adaptgo_address_fields() as $key => [$label, $a]) : ?><div class="field<?php echo !empty($a['required']) ? ' form-grid__full' : ''; ?>"><?php adaptgo_account_field($key, $label, adaptgo_posted($key, (string) get_user_meta($uid, $key, true)), $a); ?></div><?php endforeach; ?>
    </div>
    <input type="hidden" name="billing_country" value="RU">
    <input type="hidden" name="action" value="edit_address">
    <?php wp_nonce_field('woocommerce-edit_address', 'woocommerce-edit-address-nonce'); ?>
    <div class="account__buttons"><button class="btn btn--primary" type="submit" name="save_address" value="1">Сохранить адрес</button><a class="btn btn--light" href="<?php echo esc_url(wc_get_account_endpoint_url('edit-address')); ?>">Отмена</a></div>
  </form>
<?php endif;
do_action('woocommerce_after_edit_account_address_form');

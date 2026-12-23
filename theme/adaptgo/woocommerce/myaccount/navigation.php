<?php
/** @version 9.3.0 */
defined('ABSPATH') || exit;
$icons = adaptgo_account_sections();
do_action('woocommerce_before_account_navigation'); ?>
<nav class="account__nav" aria-label="Разделы кабинета">
  <?php foreach (wc_get_account_menu_items() as $key => $label) :
      $on = wc_is_current_account_menu_item($key); ?>
    <a class="account__link<?php echo $key === 'customer-logout' ? ' account__link--out' : ''; ?>" href="<?php echo esc_url($key === 'customer-logout' ? wc_logout_url() : wc_get_account_endpoint_url($key)); ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>><?php echo adaptgo_icon($icons[$key][1] ?? 'arrow'); ?><?php echo esc_html($label); ?></a>
  <?php endforeach; ?>
</nav>
<?php do_action('woocommerce_after_account_navigation');

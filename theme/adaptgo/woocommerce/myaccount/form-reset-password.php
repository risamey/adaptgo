<?php
/** @version 9.2.0 */
defined('ABSPATH') || exit; ?>
<div class="auth auth--single"><div class="auth__card">
  <?php do_action('woocommerce_before_reset_password_form'); ?>
  <form class="auth__form" method="post">
    <div class="field"><?php adaptgo_account_field('password_1', 'Новый пароль', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'minlength' => ADAPTGO_PASS_MIN, 'hint' => 'Не короче ' . ADAPTGO_PASS_MIN . ' символов']); ?></div>
    <div class="field"><?php adaptgo_account_field('password_2', 'Новый пароль ещё раз', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']); ?></div>
    <input type="hidden" name="reset_key" value="<?php echo esc_attr($args['key']); ?>">
    <input type="hidden" name="reset_login" value="<?php echo esc_attr($args['login']); ?>">
    <input type="hidden" name="wc_reset_password" value="true">
    <?php do_action('woocommerce_resetpassword_form'); ?>
    <?php wp_nonce_field('reset_password', 'woocommerce-reset-password-nonce'); ?>
    <button class="btn btn--primary btn--block" type="submit">Сохранить пароль</button>
  </form>
  <?php do_action('woocommerce_after_reset_password_form'); ?>
</div></div>

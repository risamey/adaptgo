<?php
/** @version 9.2.0 */
defined('ABSPATH') || exit; ?>
<div class="auth auth--single"><div class="auth__card">
  <?php do_action('woocommerce_before_lost_password_form'); ?>
  <p>Укажите e-mail, с которым регистрировались. Пришлём ссылку, чтобы задать новый пароль.</p>
  <form class="auth__form" method="post">
    <div class="field"><?php adaptgo_account_field('user_login', 'E-mail', adaptgo_posted('user_login'), ['required' => true, 'autocomplete' => 'username', 'placeholder' => 'ivan@mail.ru']); ?></div>
    <?php do_action('woocommerce_lostpassword_form'); ?>
    <input type="hidden" name="wc_reset_password" value="true">
    <?php wp_nonce_field('lost_password', 'woocommerce-lost-password-nonce'); ?>
    <button class="btn btn--primary btn--block" type="submit">Получить ссылку</button>
  </form>
  <a class="auth__link" href="<?php echo adaptgo_link('account'); ?>">Вернуться ко входу</a>
  <?php do_action('woocommerce_after_lost_password_form'); ?>
</div></div>

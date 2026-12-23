<?php
/** @version 11.3.0 */
defined('ABSPATH') || exit; ?>
<div class="auth auth--single"><div class="auth__card">
  <h2 class="account-card__title">Подтвердите e-mail</h2>
  <p>Введите пароль от кабинета<?php echo $email ? ', чтобы подтвердить <b>' . esc_html($email) . '</b>' : ', чтобы подтвердить адрес'; ?>.</p>
  <form class="auth__form" method="post">
    <?php if ($email) : ?><input type="hidden" name="wc_confirm_username" autocomplete="username" value="<?php echo esc_attr($email); ?>"><?php endif; ?>
    <div class="field"><?php adaptgo_account_field('wc_confirm_password', 'Пароль', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']); ?></div>
    <?php wp_nonce_field('woocommerce-confirm-email', 'woocommerce-confirm-email-nonce'); ?>
    <button class="btn btn--primary btn--block" type="submit" name="wc_confirm_email" value="1">Подтвердить</button>
  </form>
  <a class="auth__link" href="<?php echo esc_url($lost_password_url); ?>">Забыли пароль?</a>
</div></div>

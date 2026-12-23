<?php
/** @version 11.0.0 */
defined('ABSPATH') || exit;
do_action('woocommerce_before_edit_account_form'); ?>
<form class="account-form" method="post" <?php do_action('woocommerce_edit_account_form_tag'); ?>>
  <?php do_action('woocommerce_edit_account_form_start'); ?>
  <section class="account-card">
    <h2 class="account-card__title">Контакты</h2>
    <div class="form-grid form-grid--2">
      <div class="field form-grid__full"><?php adaptgo_account_field('account_first_name', 'Имя и фамилия', adaptgo_posted('account_first_name', trim($user->first_name . ' ' . $user->last_name)), ['required' => true, 'autocomplete' => 'name']); ?></div>
      <div class="field"><?php adaptgo_account_field('ag_phone', 'Телефон', adaptgo_posted('ag_phone', (string) get_user_meta($user->ID, 'billing_phone', true)), ['type' => 'tel', 'placeholder' => '+7 (___) ___-__-__', 'autocomplete' => 'tel']); ?></div>
      <div class="field"><?php adaptgo_account_field('account_email', 'E-mail', adaptgo_posted('account_email', $user->user_email), ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'hint' => 'С ним вы входите в кабинет']); ?></div>
    </div>
    <?php do_action('woocommerce_edit_account_form_fields'); ?>
  </section>
  <section class="account-card">
    <h2 class="account-card__title">Смена пароля</h2>
    <p class="account__hint">Если пароль менять не нужно, оставьте поля пустыми.</p>
    <div class="form-grid form-grid--2">
      <div class="field form-grid__full"><?php adaptgo_account_field('password_current', 'Текущий пароль', '', ['type' => 'password', 'autocomplete' => 'current-password']); ?></div>
      <div class="field"><?php adaptgo_account_field('password_1', 'Новый пароль', '', ['type' => 'password', 'autocomplete' => 'new-password', 'minlength' => ADAPTGO_PASS_MIN, 'hint' => 'Не короче ' . ADAPTGO_PASS_MIN . ' символов']); ?></div>
      <div class="field"><?php adaptgo_account_field('password_2', 'Новый пароль ещё раз', '', ['type' => 'password', 'autocomplete' => 'new-password']); ?></div>
    </div>
  </section>
  <?php do_action('woocommerce_edit_account_form'); ?>
  <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
  <input type="hidden" name="action" value="save_account_details">
  <div class="account__buttons"><button class="btn btn--primary" type="submit" name="save_account_details" value="1">Сохранить изменения</button></div>
  <?php do_action('woocommerce_edit_account_form_end'); ?>
</form>
<?php do_action('woocommerce_after_edit_account_form');

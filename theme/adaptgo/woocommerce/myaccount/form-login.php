<?php
/** @version 9.9.0 */
defined('ABSPATH') || exit;
$can_register = get_option('woocommerce_enable_myaccount_registration') === 'yes';
$tab = $can_register && isset($_POST['register']) ? 'register' : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
$policy = get_privacy_policy_url();
?>
<div class="auth" data-auth="<?php echo $tab; ?>">
  <div class="auth__card">
    <?php if ($can_register) : ?>
      <div class="auth__tabs" role="tablist" aria-label="Вход или регистрация" data-auth-tabs hidden>
        <button class="auth__tab" type="button" role="tab" id="auth-tab-login" aria-controls="auth-login" data-auth-tab="login">Вход</button>
        <button class="auth__tab" type="button" role="tab" id="auth-tab-register" aria-controls="auth-register" data-auth-tab="register">Регистрация</button>
      </div>
    <?php endif; ?>
    <?php do_action('woocommerce_before_customer_login_form'); // здесь же выводятся ошибки ?>
    <section class="auth__panel" id="auth-login" data-auth-panel="login">
      <h2 class="auth__title">Вход</h2>
      <form class="auth__form" method="post">
        <?php do_action('woocommerce_login_form_start'); ?>
        <div class="field"><?php adaptgo_account_field('username', 'E-mail', $tab === 'login' ? adaptgo_posted('username') : '', ['required' => true, 'autocomplete' => 'username', 'placeholder' => 'ivan@mail.ru']); ?></div>
        <div class="field"><?php adaptgo_account_field('password', 'Пароль', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']); ?></div>
        <?php do_action('woocommerce_login_form'); ?>
        <div class="auth__row">
          <label class="check"><input class="check__input" type="checkbox" name="rememberme" value="forever"><span class="check__box"></span><span class="check__text">Запомнить меня</span></label>
          <a class="auth__link" href="<?php echo esc_url(wc_lostpassword_url()); ?>">Забыли пароль?</a>
        </div>
        <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
        <button class="btn btn--primary btn--block" type="submit" name="login" value="1">Войти</button>
        <?php do_action('woocommerce_login_form_end'); ?>
      </form>
    </section>
    <?php if ($can_register) : ?>
      <section class="auth__panel" id="auth-register" data-auth-panel="register">
        <h2 class="auth__title">Регистрация</h2>
        <form class="auth__form" method="post" <?php do_action('woocommerce_register_form_tag'); ?>>
          <?php do_action('woocommerce_register_form_start'); ?>
          <div class="field"><?php adaptgo_account_field('ag_name', 'Имя и фамилия', adaptgo_posted('ag_name'), ['required' => true, 'autocomplete' => 'name', 'placeholder' => 'Иван Петров']); ?></div>
          <div class="field"><?php adaptgo_account_field('email', 'E-mail', adaptgo_posted('email'), ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'placeholder' => 'ivan@mail.ru']); ?></div>
          <div class="field"><?php adaptgo_account_field('password', 'Пароль', '', ['id' => 'reg-password', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'minlength' => ADAPTGO_PASS_MIN, 'hint' => 'Не короче ' . ADAPTGO_PASS_MIN . ' символов']); ?></div>
          <?php remove_action('woocommerce_register_form', 'wc_registration_privacy_policy_text', 20); // своё согласие ниже
          do_action('woocommerce_register_form'); ?>
          <div class="visually-hidden" aria-hidden="true"><input type="text" name="ag_website" tabindex="-1" autocomplete="off"></div>
          <label class="check check--muted"><input class="check__input" type="checkbox" name="ag_consent" value="1" required><span class="check__box"></span><span class="check__text">Я согласен на обработку персональных данных<?php if ($policy) : ?> и принимаю <a href="<?php echo esc_url($policy); ?>" target="_blank">политику конфиденциальности</a><?php endif; ?></span></label>
          <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
          <button class="btn btn--primary btn--block" type="submit" name="register" value="1">Зарегистрироваться</button>
          <?php do_action('woocommerce_register_form_end'); ?>
        </form>
      </section>
    <?php endif; ?>
  </div>
  <aside class="auth__side">
    <p class="auth__side-title">Зачем нужен кабинет</p>
    <ul class="auth__list">
      <li><span class="icon-chip icon-chip--glass"><?php echo adaptgo_icon('cart'); ?></span><span><b>Все заказы в одном месте</b>Видно статус, состав и сумму</span></li>
      <li><span class="icon-chip icon-chip--glass"><?php echo adaptgo_icon('pin'); ?></span><span><b>Адрес не нужно вводить заново</b>Подставим его при оформлении</span></li>
      <li><span class="icon-chip icon-chip--glass"><?php echo adaptgo_icon('refresh'); ?></span><span><b>Повтор заказа</b>Выполненный заказ можно собрать снова одной кнопкой</span></li>
    </ul>
    <p class="auth__side-note">Заказать можно и без регистрации.</p>
  </aside>
</div>
<?php do_action('woocommerce_after_customer_login_form');

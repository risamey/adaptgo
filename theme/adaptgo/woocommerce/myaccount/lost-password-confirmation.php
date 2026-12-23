<?php
/** @version 3.9.0 */
defined('ABSPATH') || exit;
do_action('woocommerce_before_lost_password_confirmation_message'); ?>
<div class="empty">
  <span class="empty__icon"><?php echo adaptgo_icon('check'); ?></span>
  <p class="empty__title">Проверьте почту</p>
  <p class="empty__text">Если такой адрес есть у нас, на него придёт ссылка для нового пароля. Обычно письмо доходит за несколько минут, загляните и в «Спам».</p>
  <a class="btn btn--light" href="<?php echo adaptgo_link('account'); ?>">Вернуться ко входу</a>
</div>
<?php do_action('woocommerce_after_lost_password_confirmation_message');

<?php
/**
 * Пустая корзина.
 *
 * @version 7.0.1
 */
defined('ABSPATH') || exit;
?>
<div data-cart>
  <?php wc_print_notices(); ?>
  <span data-cart-total="0" hidden></span>
  <div class="empty">
    <p class="empty__title">Корзина пуста</p>
    <p class="empty__text">Загляните в каталог или позвоните: поможем подобрать технику под ваши задачи.</p>
    <a class="btn btn--primary" href="<?php echo esc_url(adaptgo_shop_url()); ?>">Перейти в каталог</a>
  </div>
</div>

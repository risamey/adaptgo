<?php
/**
 * Меню каталога. Десктоп: сетка категорий, при наведении — список слева и товары справа. Мобильный: полный экран.
 */
defined('ABSPATH') || exit;
if (!function_exists('adaptgo_menu_terms') || !($terms = adaptgo_menu_terms())) {
    return;
}
$cert = adaptgo_link('payment');
?>
<div class="cmenu" id="catalog-menu" data-cmenu data-state="grid" hidden>
  <div class="cmenu__scrim" data-cmenu-close></div>
  <div class="cmenu__back" aria-hidden="true"></div>
  <div class="cmenu__panel" role="dialog" aria-label="Каталог товаров" data-cmenu-panel>
    <div class="cmenu__top">
      <p class="cmenu__top-title">Каталог</p>
      <button class="icon-btn" type="button" aria-label="Закрыть каталог" data-cmenu-close><?php echo adaptgo_icon('close'); ?></button>
      <form class="search cmenu__search" role="search" action="<?php echo esc_url(home_url('/')); ?>">
        <label class="visually-hidden" for="cmenu-q">Поиск по каталогу</label>
        <input class="search__input" id="cmenu-q" type="search" name="s" placeholder="Поиск по названию или модели" autocomplete="off">
        <input type="hidden" name="post_type" value="product">
        <button class="search__submit" type="submit" aria-label="Найти"><?php echo adaptgo_icon('search'); ?></button>
      </form>
    </div>
    <ul class="cmenu__list">
      <?php foreach ($terms as $t) :
          $thumb = (int) get_term_meta($t->term_id, 'thumbnail_id', true); ?>
        <li><a class="cmenu__item" href="<?php echo esc_url(get_term_link($t)); ?>" data-cmenu-item="<?php echo (int) $t->term_id; ?>"><span class="cmenu__thumb"><?php echo $thumb ? wp_get_attachment_image($thumb, 'medium', false, ['alt' => '', 'loading' => 'lazy']) : ''; ?></span><span class="cmenu__name"><?php echo esc_html($t->name); ?></span><?php echo adaptgo_icon('chevron-right', 'icon cmenu__chev'); ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="cmenu__pane" data-cmenu-pane aria-live="polite"></div>
    <div class="cmenu__promos">
      <a class="cmenu__promo cmenu__promo--primary" href="<?php echo $cert; ?>">
        <span class="icon-chip icon-chip--glass"><?php echo adaptgo_icon('cert'); ?></span>
        <span class="cmenu__promo-body"><span class="cmenu__promo-title">Покупка по электронному сертификату</span><span class="cmenu__promo-text">Какие ТСР можно приобрести и как оформить покупку</span></span>
        <span class="cmenu__promo-link">Подробнее<?php echo adaptgo_icon('arrow-up-right'); ?></span>
      </a>
      <a class="cmenu__promo" href="#">
        <span class="icon-chip icon-chip--white"><?php echo adaptgo_icon('refresh'); ?></span>
        <span class="cmenu__promo-body"><span class="cmenu__promo-title">Маркетплейс б/у ТСР</span><span class="cmenu__promo-text">Объявления о продаже от пользователей</span></span>
        <span class="cmenu__promo-link">Смотреть объявления<?php echo adaptgo_icon('arrow-up-right'); ?></span>
      </a>
      <a class="btn btn--light cmenu__all" href="<?php echo adaptgo_link('catalog'); ?>">Весь каталог<?php echo adaptgo_icon('arrow'); ?></a>
    </div>
    <div class="cmenu__foot">
      <a class="btn btn--light btn--sm" href="<?php echo $cert; ?>"><?php echo adaptgo_icon('cert'); ?>Сертификат</a>
      <a class="btn btn--light btn--sm" href="#"><?php echo adaptgo_icon('refresh'); ?>Маркетплейс б/у</a>
    </div>
  </div>
</div>

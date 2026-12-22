<?php
defined('ABSPATH') || exit;
$products = $args['products'] ?? [];
if (!$products) : ?>
  <div class="container page-head__row"><h1 class="page-head__title">Избранное</h1></div>
  <div class="container page-body">
    <div class="empty empty--big">
      <span class="empty__icon"><?php echo adaptgo_icon('heart'); ?></span>
      <p class="empty__title">В избранном пока пусто</p>
      <p class="empty__text">Нажмите на сердечко на карточке товара — он сохранится здесь, и к нему будет легко вернуться.</p>
      <div class="empty__actions"><a class="btn btn--primary" href="<?php echo adaptgo_link('catalog'); ?>">Перейти в каталог<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a><a class="btn btn--light" href="<?php echo adaptgo_link('home', '#assistant'); ?>">Помощь с выбором</a></div>
    </div>
  </div>
  <?php get_template_part('template-parts/home/popular');
    return;
endif;
$groups = adaptgo_saved_groups($products);
?>
<div class="container page-head__row saved-head">
  <h1 class="page-head__title">Избранное</h1>
  <span class="page-head__count"><?php echo esc_html(adaptgo_goods_count(count($products))); ?></span>
  <div class="saved-head__actions">
    <button class="btn btn--primary btn--sm" type="button" data-saved-buy><?php echo adaptgo_icon('cart'); ?>Добавить всё в корзину</button>
    <button class="text-btn" type="button" data-saved-clear><?php echo adaptgo_icon('trash'); ?>Очистить</button>
  </div>
</div>
<div class="container">
  <?php if (count($groups) > 1) : ?>
    <div class="pills" role="group" aria-label="Категории">
      <button class="pill" type="button" aria-pressed="true" data-saved-tab="">Все <span class="pill__n"><?php echo count($products); ?></span></button>
      <?php foreach ($groups as $id => $g) : ?><button class="pill" type="button" aria-pressed="false" data-saved-tab="<?php echo (int) $id; ?>"><?php echo esc_html($g['name']); ?> <span class="pill__n"><?php echo count($g['items']); ?></span></button><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="products products--4 saved-list">
    <?php foreach ($groups as $id => $g) :
        foreach ($g['items'] as $p) : ?><div class="saved-list__item" data-group="<?php echo (int) $id; ?>"><?php get_template_part('template-parts/product-card', null, ['product' => $p, 'variant' => 'catalog', 'meta' => $g['name']]); ?></div><?php endforeach;
    endforeach; ?>
  </div>
</div>

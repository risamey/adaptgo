<?php
defined('ABSPATH') || exit;

if (!adaptgo_home_show('popular') || !function_exists('wc_get_products')) {
    return;
}

$ids = adaptgo_home('popular_products', []);
if (!$ids) {
    $ids = wc_get_products([
        'status'  => 'publish',
        'limit'   => 4,
        'orderby' => 'popularity',
        'return'  => 'ids',
    ]);
}
if (!$ids) {
    return; // товаров ещё нет — блок не показываем
}
?>
<section class="section container" id="popular" aria-labelledby="popular-title">
  <div class="section__head">
    <h2 class="section__title" id="popular-title"><?php echo esc_html(adaptgo_home('popular_title', 'Популярные товары')); ?></h2>
    <a class="section__link" href="<?php echo adaptgo_link('catalog'); ?>">В каталог<?php echo adaptgo_icon('arrow-up-right'); ?></a>
  </div>
  <div class="products products--4">
    <?php foreach (array_values($ids) as $i => $id) {
        get_template_part('template-parts/product-card', null, ['product' => $id, 'index' => $i, 'variant' => 'inline']);
    } ?>
  </div>
</section>

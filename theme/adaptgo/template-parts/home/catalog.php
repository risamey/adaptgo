<?php
defined('ABSPATH') || exit;

if (!adaptgo_home_show('catalog') || !taxonomy_exists('product_cat')) {
    return;
}

$terms = adaptgo_home('catalog_terms', []);
if (!$terms) {
    $terms = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => 0,
        'hide_empty' => false,
        'exclude'    => [(int) get_option('default_product_cat')], // «Без категории»
    ]);
}
$terms = is_array($terms) ? array_filter($terms, fn($t) => $t instanceof WP_Term) : [];
if (!$terms) {
    return;
}
?>
<section class="section container" aria-labelledby="catalog-title">
  <div class="section__head">
    <h2 class="section__title" id="catalog-title"><?php echo esc_html(adaptgo_home('catalog_title', 'Каталог')); ?></h2>
    <a class="section__link" href="<?php echo adaptgo_link('catalog'); ?>">Показать все категории<?php echo adaptgo_icon('arrow-up-right'); ?></a>
  </div>
  <div class="categories">
    <?php foreach (array_values($terms) as $i => $term) :
        $thumb = (int) get_term_meta($term->term_id, 'thumbnail_id', true); ?>
      <a class="category-card" href="<?php echo esc_url(get_term_link($term)); ?>" data-reveal style="--reveal-delay: <?php echo esc_attr(($i % 3) * 0.06); ?>s">
        <span class="category-card__title"><?php echo esc_html($term->name); ?></span>
        <?php if ($thumb) : ?>
          <span class="category-card__media"><?php echo wp_get_attachment_image($thumb, 'medium_large', false, ['alt' => '', 'loading' => 'lazy']); ?></span>
        <?php endif; ?>
        <span class="icon-chip category-card__arrow"><?php echo adaptgo_icon('arrow-up-right'); ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="section__more">
    <a class="btn btn--outline btn--sm" href="<?php echo adaptgo_link('catalog'); ?>">Все категории<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a>
  </div>
</section>

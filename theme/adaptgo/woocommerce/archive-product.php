<?php
/**
 * Каталог, категория, бренд и поиск по товарам.
 */
defined('ABSPATH') || exit;
get_header();

global $wp_query;
$term     = is_product_taxonomy() ? get_queried_object() : null;
$is_cat   = $term && $term->taxonomy === 'product_cat';
$total    = (int) $wp_query->found_posts;
$filters  = adaptgo_filters();
$selected = adaptgo_filters_count($filters);
$paged    = max(1, (int) get_query_var('paged'));
$base     = $term ? get_term_link($term) : (is_search() ? home_url('/') : adaptgo_shop_url());
$orderby  = sanitize_key(is_scalar($_GET['orderby'] ?? '') ? ($_GET['orderby'] ?? '') : '');

if (is_search()) {
    $title  = 'Результаты поиска: «' . get_search_query(false) . '»';
    $crumbs = [['Каталог', adaptgo_shop_url()], ['Поиск', '']];
} elseif ($is_cat) {
    $title  = get_term_meta($term->term_id, '_adaptgo_h1', true) ?: $term->name;
    $crumbs = adaptgo_term_crumbs($term);
} elseif ($term) {
    $title  = get_term_meta($term->term_id, '_adaptgo_h1', true) ?: $term->name;
    $crumbs = [['Каталог', adaptgo_shop_url()], [$term->name, '']];
} else {
    $title  = 'Каталог';
    $crumbs = [['Каталог', '']];
}
$children = $is_cat ? adaptgo_child_terms($term->term_id) : [];
$sections = is_shop() && !is_search() && $paged === 1 && !$selected ? adaptgo_child_terms(0) : [];

$check = function (string $name, string $value, string $text, bool $on) {
    printf(
        '<label class="check"><input class="check__input" type="checkbox" name="%s" value="%s"%s><span class="check__box"></span><span class="check__text">%s</span></label>',
        esc_attr($name), esc_attr($value), checked($on, true, false), esc_html($text)
    );
};
?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs($crumbs); ?>
  <div class="page-head__row">
    <h1 class="page-head__title"><?php echo esc_html($title); ?></h1>
    <span class="page-head__count"><?php echo esc_html(adaptgo_goods_count($total)); ?></span>
  </div>
  <?php if ($children) : ?>
    <nav class="chips page-head__chips" aria-label="Подкатегории">
      <?php foreach ($children as $c) : ?><a class="btn btn--light btn--sm" href="<?php echo esc_url(get_term_link($c)); ?>"><?php echo esc_html($c->name); ?></a><?php endforeach; ?>
    </nav>
  <?php endif; ?>
</div>

<?php if ($sections) : ?>
  <div class="container section section--tight">
    <div class="categories">
      <?php foreach ($sections as $i => $s) :
          $thumb = (int) get_term_meta($s->term_id, 'thumbnail_id', true); ?>
        <a class="category-card" href="<?php echo esc_url(get_term_link($s)); ?>">
          <span class="category-card__title"><?php echo esc_html($s->name); ?></span>
          <?php if ($thumb) : ?><span class="category-card__media"><?php echo wp_get_attachment_image($thumb, 'woocommerce_thumbnail', false, ['alt' => '', 'loading' => $i < 6 ? 'eager' : 'lazy']); ?></span><?php endif; ?>
          <span class="icon-chip category-card__arrow"><?php echo adaptgo_icon('arrow-up-right'); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="container catalog" data-catalog>
  <div class="sheet-scrim" data-sheet-close></div>
  <aside class="filters" id="filters" aria-label="Фильтры" data-sheet>
    <button class="filters__handle" type="button" aria-label="Свернуть фильтры" data-sheet-handle></button>
    <div class="filters__head" data-sheet-drag>
      <h2 class="filters__title">Фильтры</h2>
      <button class="icon-btn filters__close" type="button" aria-label="Закрыть фильтры" data-sheet-close><?php echo adaptgo_icon('close'); ?></button>
    </div>
    <form class="filters__body" id="filters-form" action="<?php echo esc_url($base); ?>" method="get" data-filters>
      <?php if (is_search()) : ?><input type="hidden" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
      <?php if ($orderby) : ?><input type="hidden" name="orderby" value="<?php echo esc_attr($orderby); ?>"><?php endif; ?>
      <fieldset class="filters__group">
        <legend class="filters__legend">Цена, ₽</legend>
        <div class="filters__range">
          <label><span class="visually-hidden">Цена от</span><input class="field__input" type="number" inputmode="numeric" min="0" name="price_min" placeholder="От" value="<?php echo $filters['min'] ?: ''; ?>"></label>
          <label><span class="visually-hidden">Цена до</span><input class="field__input" type="number" inputmode="numeric" min="0" name="price_max" placeholder="До" value="<?php echo $filters['max'] ?: ''; ?>"></label>
        </div>
      </fieldset>
      <fieldset class="filters__group">
        <legend class="filters__legend">Наличие</legend>
        <?php
        $check('stock[]', 'in', 'В наличии', in_array('in', $filters['stock'], true));
        $check('stock[]', 'cert', 'По электронному сертификату', in_array('cert', $filters['stock'], true));
        ?>
      </fieldset>
      <?php foreach (adaptgo_filter_groups() as [$label, $name, $values]) :
          $on = $name === 'brand[]' ? $filters['brand'] : ($filters['attr'][preg_replace('~^f\[(.*?)\].*$~', '$1', $name)] ?? []);
          uksort($values, fn($a, $b) => (int) in_array((string) $b, $on, true) <=> (int) in_array((string) $a, $on, true));
          $chunks = array_chunk($values, 6, true); ?>
        <fieldset class="filters__group">
          <legend class="filters__legend"><?php echo esc_html($label); ?></legend>
          <?php foreach ($chunks[0] as $slug => $text) {
              $check($name, (string) $slug, $text, in_array((string) $slug, $on, true));
          }
          if (count($values) > 6) : ?>
            <details class="filters__more">
              <summary class="link">Показать ещё <?php echo count($values) - 6; ?></summary>
              <?php foreach (array_slice($values, 6, null, true) as $slug => $text) {
                  $check($name, (string) $slug, $text, in_array((string) $slug, $on, true));
              } ?>
            </details>
          <?php endif; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="visually-hidden" type="submit">Применить фильтры</button>
    </form>
    <div class="filters__foot">
      <a class="btn btn--outline btn--sm" href="<?php echo esc_url(is_search() ? add_query_arg(['s' => rawurlencode(get_search_query(false)), 'post_type' => 'product'], home_url('/')) : $base); ?>" data-filters-reset>Сбросить фильтры</a>
      <button class="btn btn--primary btn--sm filters__apply" type="button" data-sheet-close data-filters-total>Показать <?php echo esc_html(adaptgo_goods_count($total)); ?></button>
    </div>
  </aside>

  <div class="catalog__content" data-catalog-content>
    <div class="catalog__toolbar">
      <button class="btn btn--light catalog__filters-btn" type="button" aria-controls="filters" aria-expanded="false" data-sheet-open><?php echo adaptgo_icon('filter'); ?>Фильтры<?php echo ' · '; ?><span data-filters-count><?php echo (int) $selected; ?></span></button>
      <label class="select catalog__sort">
        <span class="visually-hidden">Сортировка</span>
        <select class="select__control" name="orderby" data-sort>
          <?php foreach (apply_filters('woocommerce_catalog_orderby', []) as $key => $text) : ?>
            <option value="<?php echo esc_attr($key === 'menu_order' ? '' : $key); ?>"<?php selected($orderby, $key); ?>><?php echo esc_html($text); ?></option>
          <?php endforeach; ?>
        </select>
        <?php echo adaptgo_icon('chevron-down', 'icon select__icon'); ?>
      </label>
      <div class="catalog__view" role="group" aria-label="Вид списка">
        <button class="icon-btn" type="button" aria-label="Плиткой" aria-pressed="true" data-view="grid"><?php echo adaptgo_icon('grid'); ?></button>
        <button class="icon-btn icon-btn--white" type="button" aria-label="Списком" aria-pressed="false" data-view="list"><?php echo adaptgo_icon('list'); ?></button>
      </div>
    </div>

    <?php if (have_posts()) : ?>
      <div class="products" data-products>
        <?php while (have_posts()) {
            the_post();
            get_template_part('template-parts/product-card', null, ['product' => get_the_ID(), 'variant' => 'catalog']);
        } ?>
      </div>
      <?php
      $pages = (int) $wp_query->max_num_pages;
      if ($pages > 1) :
          $links = paginate_links(['type' => 'array', 'prev_next' => false, 'mid_size' => 1, 'total' => $pages, 'current' => $paged]) ?: []; ?>
        <nav class="pagination" aria-label="Страницы каталога" data-pagination>
          <?php if ($paged < $pages) : ?><a class="btn btn--outline" href="<?php echo esc_url(get_pagenum_link($paged + 1, false)); ?>" data-more>Показать ещё</a><?php endif; ?>
          <ul class="pagination__list">
            <?php foreach ($links as $l) {
                if (str_contains($l, 'dots')) {
                    echo '<li class="pagination__gap" aria-hidden="true">…</li>';
                } elseif (str_contains($l, 'aria-current')) {
                    echo '<li><a class="pagination__link" aria-current="page">' . esc_html(wp_strip_all_tags($l)) . '</a></li>';
                } else {
                    echo '<li>' . str_replace('page-numbers', 'pagination__link', $l) . '</li>';
                }
            } ?>
          </ul>
        </nav>
      <?php endif; ?>
    <?php else : ?>
      <div class="empty">
        <p class="empty__title"><?php echo $selected ? 'По этим фильтрам ничего не нашлось' : (is_search() ? 'Ничего не нашлось' : 'В этом разделе пока нет товаров'); ?></p>
        <p class="empty__text"><?php echo $selected ? 'Попробуйте убрать часть условий.' : 'Попробуйте изменить запрос или посмотрите весь каталог. Можно и позвонить: поможем подобрать.'; ?></p>
        <a class="btn btn--primary" href="<?php echo esc_url($selected ? $base : adaptgo_shop_url()); ?>"><?php echo $selected ? 'Сбросить фильтры' : 'Весь каталог'; ?></a>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
// «О категории» — только если в описании есть что-то кроме названия
$about = $term && $paged === 1 ? trim((string) $term->description) : '';
if ($about !== '' && mb_strlen(wp_strip_all_tags($about)) > mb_strlen($term->name) + 40) :
    $thumb = (int) get_term_meta($term->term_id, 'thumbnail_id', true); ?>
  <section class="section container" aria-labelledby="cat-about">
    <div class="category-about<?php echo $thumb ? '' : ' category-about--text'; ?>">
      <div class="category-about__text">
        <h2 class="section__title" id="cat-about"><?php echo $is_cat ? 'О категории' : 'О производителе'; ?></h2>
        <?php echo adaptgo_description($about); ?>
      </div>
      <?php if ($thumb) : ?><div class="category-about__media category-about__media--single"><?php echo wp_get_attachment_image($thumb, 'woocommerce_single', false, ['alt' => '', 'loading' => 'lazy']); ?></div><?php endif; ?>
    </div>
  </section>
<?php endif;
get_footer();

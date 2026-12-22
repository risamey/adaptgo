<?php
/**
 * Меню каталога (кнопка «Каталог» в шапке): категории + товары выбранной категории.
 */
defined('ABSPATH') || exit;

/** Категории меню — те же, что в блоке «Каталог» на главной. */
function adaptgo_menu_terms(): array
{
    $terms = adaptgo_home('catalog_terms', []);
    $terms = is_array($terms) ? array_filter($terms, fn($t) => $t instanceof WP_Term && !get_term_meta($t->term_id, '_ag_hidden', true)) : [];
    return array_values($terms ?: adaptgo_child_terms(0));
}

/** Правая часть меню: популярные товары и быстрый выбор. */
function adaptgo_menu_pane(WP_Term $term): string
{
    $key = 'ag_menu_' . $term->term_id . '_' . WC_Cache_Helper::get_transient_version('product');
    $html = get_transient($key);
    if (is_string($html)) {
        return $html;
    }
    $base = ['post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'no_found_rows' => true,
        'tax_query' => [['taxonomy' => 'product_cat', 'terms' => $term->term_id]]];
    $all = get_posts($base + ['posts_per_page' => -1, 'orderby' => 'none']);
    // Популярные: по продажам; без фото и без цены в витрину меню не берём
    $top = get_posts($base + ['posts_per_page' => 4, 'meta_key' => 'total_sales', 'orderby' => ['meta_value_num' => 'DESC', 'menu_order' => 'ASC', 'title' => 'ASC'],
        'meta_query' => [['key' => '_thumbnail_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC'], ['key' => '_price', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC']]]);

    $url = get_term_link($term);
    $chips = [];
    $has = fn(string $k, string $v) => (bool) get_posts($base + ['posts_per_page' => 1, 'meta_query' => [['key' => $k, 'value' => $v]]]);
    if ($all && $has('_stock_status', 'instock')) {
        $chips['В наличии'] = add_query_arg('stock[]', 'in', $url);
    }
    if ($all && $has('cert_eligible', '1')) {
        $chips['По электронному сертификату'] = add_query_arg('stock[]', 'cert', $url);
    }
    // Самые частые производители категории
    $counts = [];
    foreach ($all && taxonomy_exists('product_brand') ? wp_get_object_terms($all, 'product_brand', ['fields' => 'all_with_object_id']) : [] as $b) {
        $counts[$b->slug] = [($counts[$b->slug][0] ?? 0) + 1, $b->name];
    }
    uasort($counts, fn($a, $b) => $b[0] <=> $a[0]);
    foreach (array_slice($counts, 0, 2, true) as $slug => [$n, $name]) {
        $chips[$name] = add_query_arg('brand[]', $slug, $url);
    }

    ob_start(); ?>
    <div class="cmenu__pane-head">
      <h2 class="cmenu__title"><?php echo esc_html($term->name); ?></h2>
      <a class="section__link" href="<?php echo esc_url($url); ?>">Все товары · <?php echo count($all); ?><?php echo adaptgo_icon('arrow-up-right'); ?></a>
    </div>
    <?php if ($top) : ?>
      <p class="cmenu__label">Популярное в категории</p>
      <div class="cmenu__products">
        <?php foreach ($top as $id) :
            $p = wc_get_product($id);
            if (!$p) {
                continue;
            } ?>
          <a class="mini-card" href="<?php echo esc_url($p->get_permalink()); ?>">
            <span class="mini-card__media"><?php echo $p->get_image('woocommerce_thumbnail', ['alt' => '', 'loading' => 'eager']); ?></span>
            <span class="mini-card__title"><?php echo esc_html($p->get_name()); ?></span>
            <span class="mini-card__price"><?php echo esc_html(adaptgo_price($p)['text']); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif;
    if ($chips) : ?>
      <div class="cmenu__quick">
        <span class="cmenu__label">Быстрый выбор</span>
        <?php foreach ($chips as $text => $href) : ?><a class="cmenu__chip" href="<?php echo esc_url($href); ?>"><?php echo esc_html($text); ?></a><?php endforeach; ?>
      </div>
    <?php endif;
    $html = trim((string) ob_get_clean());
    set_transient($key, $html, 6 * HOUR_IN_SECONDS);
    return $html;
}

add_action('rest_api_init', function () {
    register_rest_route('adaptgo/v1', '/menu/(?P<id>\d+)', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $term = get_term((int) $r['id'], 'product_cat');
            if (!$term instanceof WP_Term || get_term_meta($term->term_id, '_ag_hidden', true)) {
                return new WP_Error('not_found', 'Нет такой категории', ['status' => 404]);
            }
            return ['html' => adaptgo_menu_pane($term)];
        },
    ]);
});

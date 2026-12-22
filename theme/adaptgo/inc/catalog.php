<?php
/**
 * Каталог: цены, подписи, фильтры, хлебные крошки, SEO из старого сайта.
 */
defined('ABSPATH') || exit;

/* ---------- Цена и подписи ---------- */

function adaptgo_rub(float $n): string
{
    $dec = abs($n - round($n)) > 0.004 ? 2 : 0;
    return number_format($n, $dec, ',', "\u{00A0}") . "\u{00A0}₽";
}

/** Цена для карточки: ['text' => 'от 24 800 ₽', 'old' => '30 000 ₽'|'', 'value' => 24800.0]. 0 — цены нет. */
function adaptgo_price(WC_Product $p): array
{
    if ($p->is_type('variable')) {
        $prices = $p->get_variation_prices(true);
        $list = array_filter($prices['price'], fn($v) => (float) $v > 0);
        if (!$list) {
            return ['text' => 'Цена по запросу', 'old' => '', 'value' => 0.0];
        }
        $min = (float) min($list);
        $id = array_search(min($list), $list, false);
        $reg = (float) ($prices['regular_price'][$id] ?? 0);
        return [
            'text'  => ((float) max($list) > $min ? 'от ' : '') . adaptgo_rub($min),
            'old'   => $reg > $min ? adaptgo_rub($reg) : '',
            'value' => $min,
        ];
    }
    $price = (float) $p->get_price();
    if ($price <= 0) {
        return ['text' => 'Цена по запросу', 'old' => '', 'value' => 0.0];
    }
    $reg = (float) $p->get_regular_price();
    return ['text' => adaptgo_rub($price), 'old' => $reg > $price ? adaptgo_rub($reg) : '', 'value' => $price];
}

function adaptgo_plural(int $n, string $one, string $few, string $many): string
{
    $a = $n % 10;
    $b = $n % 100;
    return $a === 1 && $b !== 11 ? $one : ($a >= 2 && $a <= 4 && ($b < 12 || $b > 14) ? $few : $many);
}

function adaptgo_goods_count(int $n): string
{
    return number_format($n, 0, '', "\u{00A0}") . ' ' . adaptgo_plural($n, 'товар', 'товара', 'товаров');
}

/** Наличие: [модификатор, иконка, текст]. */
function adaptgo_stock(WC_Product $p): array
{
    switch ($p->get_stock_status()) {
        case 'instock':
            return ['in', 'check', 'В наличии'];
        case 'onbackorder':
            return ['order', 'clock', 'Под заказ'];
        default:
            return ['order', 'clock', 'Нет в наличии'];
    }
}

/** Короткие характеристики для карточки. */
function adaptgo_card_props(WC_Product $p): array
{
    $want = ['ширина сиденья' => 'Сиденье', 'грузоподъемность' => 'Нагрузка', 'вес' => 'Вес'];
    $out = [];
    foreach ($p->get_attributes() as $a) {
        $key = $a instanceof WC_Product_Attribute && !$a->is_taxonomy() ? mb_strtolower($a->get_name()) : '';
        if (!isset($want[$key])) {
            continue;
        }
        $v = trim(implode(', ', $a->get_options()));
        if ($v !== '' && mb_strtolower($v) !== $key && mb_strlen($v) <= 26) {
            // «Вес: 14,5» → «Вес: 14,5 кг»
            $unit = $key === 'ширина сиденья' ? ' см' : ' кг';
            $out[$want[$key]] = $want[$key] . ': ' . $v . (preg_match('~\p{L}~u', $v) ? '' : $unit);
        }
    }
    return array_values(array_filter(array_map(fn($k) => $out[$k] ?? '', $want)));
}

function adaptgo_is_cert(int $id): bool
{
    return (bool) (int) get_post_meta($id, 'cert_eligible', true);
}

/** Самая глубокая категория товара (для крошек и подписи). */
function adaptgo_main_term(int $product_id): ?WP_Term
{
    $terms = get_the_terms($product_id, 'product_cat');
    if (!$terms || is_wp_error($terms)) {
        return null;
    }
    $best = null;
    $depth = -1;
    foreach ($terms as $t) {
        $d = count(get_ancestors($t->term_id, 'product_cat', 'taxonomy'));
        if ($d > $depth && !get_term_meta($t->term_id, '_ag_hidden', true)) {
            $best = $t;
            $depth = $d;
        }
    }
    return $best;
}

/** Видимые дочерние категории. */
function adaptgo_child_terms(int $parent): array
{
    $terms = get_terms([
        'taxonomy' => 'product_cat', 'parent' => $parent, 'hide_empty' => true,
        'exclude' => [(int) get_option('default_product_cat')],
    ]);
    return is_wp_error($terms) ? [] : array_values(array_filter($terms, fn($t) => !get_term_meta($t->term_id, '_ag_hidden', true)));
}

/* ---------- Хлебные крошки ---------- */

/** @param array $items [[название, url], ...]; последний — текущая страница. «Главная» добавляется сама. */
function adaptgo_breadcrumbs(array $items): void
{
    array_unshift($items, ['Главная', home_url('/')]);
    $last = count($items) - 1;
    $ld = [];
    echo '<nav aria-label="Хлебные крошки"><ol class="breadcrumbs">';
    foreach ($items as $i => [$name, $url]) {
        $name = wp_strip_all_tags(html_entity_decode((string) $name, ENT_QUOTES, 'UTF-8'));
        echo '<li class="breadcrumbs__item">';
        echo $i === $last
            ? '<span aria-current="page">' . esc_html($name) . '</span>'
            : '<a class="breadcrumbs__link" href="' . esc_url($url) . '">' . esc_html($name) . '</a>';
        echo '</li>';
        $ld[] = array_filter(['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $i === $last ? '' : $url]);
    }
    echo '</ol></nav>';
    echo '<script type="application/ld+json">' . wp_json_encode(
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ld],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
    ) . '</script>';
}

function adaptgo_term_crumbs(WP_Term $term, bool $link_self = false): array
{
    $items = [['Каталог', adaptgo_shop_url()]];
    foreach (array_reverse(get_ancestors($term->term_id, 'product_cat', 'taxonomy')) as $id) {
        $t = get_term($id, 'product_cat');
        $items[] = [$t->name, get_term_link($t)];
    }
    $items[] = [$term->name, $link_self ? get_term_link($term) : ''];
    return $items;
}

function adaptgo_shop_url(): string
{
    return wc_get_page_permalink('shop');
}

/* ---------- Фильтры каталога ---------- */

/** Что выбрано в адресной строке. */
function adaptgo_filters(): array
{
    $arr = function ($v) {
        return array_values(array_unique(array_filter(array_map(fn($x) => is_scalar($x) ? sanitize_title(wp_unslash((string) $x)) : '', (array) $v))));
    };
    $f = ['min' => 0, 'max' => 0, 'stock' => [], 'brand' => [], 'attr' => []];
    // phpcs:disable WordPress.Security.NonceVerification
    $f['min'] = max(0, (int) (is_scalar($_GET['price_min'] ?? 0) ? ($_GET['price_min'] ?? 0) : 0));
    $f['max'] = max(0, (int) (is_scalar($_GET['price_max'] ?? 0) ? ($_GET['price_max'] ?? 0) : 0));
    $f['stock'] = array_values(array_intersect($arr($_GET['stock'] ?? []), ['in', 'cert']));
    $f['brand'] = $arr($_GET['brand'] ?? []);
    foreach ((array) ($_GET['f'] ?? []) as $slug => $values) {
        $slug = sanitize_title((string) $slug);
        if (taxonomy_exists('pa_' . $slug) && ($v = $arr($values))) {
            $f['attr'][$slug] = $v;
        }
    }
    // phpcs:enable
    return $f;
}

function adaptgo_filters_count(array $f): int
{
    return ($f['min'] ? 1 : 0) + ($f['max'] ? 1 : 0) + count($f['stock']) + count($f['brand']) + array_sum(array_map('count', $f['attr']));
}

add_action('woocommerce_product_query', function (WP_Query $q) {
    $f = adaptgo_filters();
    $q->set('posts_per_page', 24);

    $tax = (array) $q->get('tax_query');
    if ($f['brand']) {
        $tax[] = ['taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => $f['brand']];
    }
    foreach ($f['attr'] as $slug => $values) {
        $tax[] = ['taxonomy' => 'pa_' . $slug, 'field' => 'slug', 'terms' => $values];
    }
    $q->set('tax_query', $tax);

    $meta = (array) $q->get('meta_query');
    if (in_array('in', $f['stock'], true)) {
        $meta[] = ['key' => '_stock_status', 'value' => 'instock'];
    }
    if (in_array('cert', $f['stock'], true)) {
        $meta[] = ['key' => 'cert_eligible', 'value' => '1'];
    }
    $q->set('meta_query', $meta);
    $q->set('adaptgo_price', [$f['min'], $f['max']]);
});

// Цена — по таблице WooCommerce (учитывает вариации и акции)
add_filter('posts_clauses', function (array $c, WP_Query $q) {
    [$min, $max] = $q->get('adaptgo_price') ?: [0, 0];
    if (!$min && !$max) {
        return $c;
    }
    global $wpdb;
    $c['join'] .= " INNER JOIN {$wpdb->prefix}wc_product_meta_lookup ag_pl ON ag_pl.product_id = {$wpdb->posts}.ID";
    if ($min) {
        $c['where'] .= $wpdb->prepare(' AND ag_pl.max_price >= %d', $min);
    }
    if ($max) {
        $c['where'] .= $wpdb->prepare(' AND ag_pl.min_price <= %d AND ag_pl.min_price > 0', $max);
    }
    return $c;
}, 20, 2);

/** ID всех товаров текущего раздела без учёта фильтров (для списка доступных значений). */
function adaptgo_section_ids(): array
{
    $term = is_tax(['product_cat', 'product_brand']) ? get_queried_object() : null;
    $args = [
        'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1,
        'no_found_rows' => true, 'orderby' => 'none', 'update_post_meta_cache' => false, 'update_post_term_cache' => false,
    ];
    if ($term) {
        $args['tax_query'] = [['taxonomy' => $term->taxonomy, 'terms' => $term->term_id]];
    }
    if (is_search()) {
        $args['s'] = get_search_query(false);
        return get_posts($args + ['suppress_filters' => false]);
    }
    $key = 'ag_ids_' . ($term ? $term->term_id : 0) . '_' . WC_Cache_Helper::get_transient_version('product');
    $ids = get_transient($key);
    if (!is_array($ids)) {
        $ids = get_posts($args);
        set_transient($key, $ids, DAY_IN_SECONDS);
    }
    return $ids;
}

/** Группы фильтров со значениями, которые реально есть в разделе: [[название, имя поля, [slug => название]], ...]. */
function adaptgo_filter_groups(): array
{
    $ids = adaptgo_section_ids();
    if (!$ids) {
        return [];
    }
    $key = 'ag_flt_' . md5(implode(',', $ids)) . '_' . WC_Cache_Helper::get_transient_version('product');
    $groups = get_transient($key);
    if (is_array($groups)) {
        return $groups;
    }
    $taxes = [];
    if (taxonomy_exists('product_brand') && !is_tax('product_brand')) {
        $taxes['product_brand'] = ['Производитель', 'brand[]'];
    }
    foreach (wc_get_attribute_taxonomies() as $a) {
        $taxes['pa_' . $a->attribute_name] = [$a->attribute_label, 'f[' . $a->attribute_name . '][]'];
    }
    $groups = [];
    foreach ($taxes as $tax => [$label, $name]) {
        $terms = taxonomy_exists($tax) ? get_terms(['taxonomy' => $tax, 'object_ids' => $ids]) : [];
        if (!is_wp_error($terms) && count($terms) > 1) {
            $groups[] = [$label, $name, wp_list_pluck($terms, 'name', 'slug')];
        }
    }
    set_transient($key, $groups, DAY_IN_SECONDS);
    return $groups;
}

// Сортировка — как в макете
add_filter('woocommerce_catalog_orderby', fn() => [
    'menu_order' => 'По умолчанию',
    'price'      => 'Сначала дешевле',
    'price-desc' => 'Сначала дороже',
    'title'      => 'По названию',
]);

/* ---------- SEO: заголовки и описания со старого сайта ---------- */

function adaptgo_seo(string $field): string
{
    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')) {
        return ''; // появится SEO-плагин — он главный
    }
    if (is_singular('product')) {
        return (string) get_post_meta(get_queried_object_id(), '_adaptgo_seo_' . $field, true);
    }
    if (is_tax(['product_cat', 'product_brand'])) {
        return (string) get_term_meta(get_queried_object_id(), '_adaptgo_seo_' . $field, true);
    }
    return '';
}

add_filter('pre_get_document_title', function ($title) {
    $seo = adaptgo_seo('title');
    if ($seo === '') {
        return $title;
    }
    $page = max(1, (int) get_query_var('paged'));
    return $seo . ($page > 1 ? ' — страница ' . $page : '');
});

add_action('wp_head', function () {
    $d = is_paged() ? '' : adaptgo_seo('description');
    if ($d !== '') {
        printf('<meta name="description" content="%s">' . "\n", esc_attr($d));
    }
    // Страницы с фильтрами и сортировкой не нужны в поиске: это дубли раздела
    if ((is_shop() || is_product_taxonomy()) && (adaptgo_filters_count(adaptgo_filters()) || isset($_GET['orderby']))) {
        echo '<meta name="robots" content="noindex, follow">' . "\n";
    }
}, 2);

/* ---------- Описание товара ---------- */

/** Картинка старого сайта в медиатеке (по метке импорта). */
function adaptgo_old_image(string $path): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ag_src' AND meta_value = %s LIMIT 1", $path));
}

/**
 * Готовит описание со старого сайта: свои картинки — из медиатеки, чужие убираем
 * (они грузились бы с посторонних, в том числе зарубежных серверов), таблицы — с прокруткой.
 */
function adaptgo_description(string $html): string
{
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    $html = (string) preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($host) {
        if (!preg_match('~\ssrc=(["\'])(.*?)\1~is', $m[0], $s)) {
            return '';
        }
        $src = html_entity_decode($s[2]);
        $h = (string) wp_parse_url($src, PHP_URL_HOST);
        if (str_starts_with($src, 'data:image/')) {
            return '<img src="' . esc_attr($src) . '" alt="" loading="lazy">';
        }
        if (preg_match('~(?:^|adaptgo\.ru)/image/(.+)$~i', $src, $old) && ($id = adaptgo_old_image(rawurldecode($old[1])))) {
            return wp_get_attachment_image($id, 'large', false, ['loading' => 'lazy', 'alt' => '']);
        }
        if ($h === $host) {
            return $m[0];
        }
        return '';
    }, $html);
    // Ссылки на старый домен — на новый (старые адреса сработают через редиректы)
    $html = (string) preg_replace('~(href=["\'])https?://(?:www\.)?adaptgo\.ru/~i', '$1' . esc_url(home_url('/')), $html);
    // Шрифты и цвета старого редактора
    $html = (string) preg_replace('~</?font\b[^>]*>~i', '', $html);
    $html = (string) preg_replace('~\s(?:style|face|color|bgcolor|width|height|align|valign|border|cellpadding|cellspacing)=("[^"]*"|\'[^\']*\')~i', '', $html);
    // H1 на странице один — название товара
    $html = (string) preg_replace(['~<h1\b[^>]*>~i', '~</h1>~i'], ['<h2>', '</h2>'], $html);
    $html = (string) preg_replace('~<table\b.*?</table>~is', '<div class="table-wrap">$0</div>', $html);
    $html = (string) preg_replace('~<(p|b|strong|h2|h3|a|figure)\b[^>]*>(\s|&nbsp;|<br\s*/?>)*</\1>~i', '', $html);
    return wp_kses(wpautop($html), 'post', array_merge(wp_allowed_protocols(), ['data']));
}


/* ---------- Страница товара ---------- */

/** Характеристики: текстовые атрибуты + габариты. */
function adaptgo_specs(WC_Product $p): array
{
    $rows = [];
    foreach ($p->get_attributes() as $a) {
        if (!$a instanceof WC_Product_Attribute || !$a->get_visible() || $a->get_variation()) {
            continue;
        }
        $v = $a->is_taxonomy()
            ? implode(', ', wc_get_product_terms($p->get_id(), $a->get_name(), ['fields' => 'names']))
            : trim(implode(', ', $a->get_options()));
        $name = wc_attribute_label($a->get_name());
        if ($v !== '' && mb_strtolower($v) !== mb_strtolower($name)) {
            $rows[mb_strtolower($name)] = [$name, $v];
        }
    }
    if ($p->has_weight() && !isset($rows['вес'])) {
        $rows['вес'] = ['Вес', str_replace('.', ',', $p->get_weight()) . ' кг'];
    }
    return array_values($rows);
}

/**
 * Варианты товара для выбора на странице:
 * groups — опции со значениями и доплатами, variations — [id, [значения по порядку опций], цена, старая цена, можно купить].
 */
function adaptgo_variation_data(WC_Product $p): ?array
{
    $key = 'ag_var_' . $p->get_id() . '_' . WC_Cache_Helper::get_transient_version('product');
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached ?: null;
    }
    $groups = [];
    foreach ($p->get_attributes() as $k => $a) {
        if ($a instanceof WC_Product_Attribute && $a->get_variation()) {
            $groups[$k] = ['key' => $k, 'name' => wc_attribute_label($a->get_name(), $p), 'values' => [], 'extra' => []];
        }
    }
    $children = $p->get_children();
    _prime_post_caches($children, false, true);
    $vars = [];
    foreach ($children as $cid) {
        $v = wc_get_product($cid);
        if (!$v || $v->get_status() !== 'publish') {
            continue;
        }
        $attrs = $v->get_attributes();
        $values = [];
        foreach ($groups as $k => &$g) {
            $val = (string) ($attrs[$k] ?? '');
            if ($val === '') {
                continue 2; // вариация без значения — не показываем, чтобы не ошибиться с ценой
            }
            $values[] = $val;
            if (!in_array($val, $g['values'], true)) {
                $g['values'][] = $val;
            }
        }
        unset($g);
        $price = (float) $v->get_price();
        $reg = (float) $v->get_regular_price();
        $vars[] = [$cid, $values, $price > 0 ? adaptgo_rub($price) : 'Цена по запросу', $reg > $price && $price > 0 ? adaptgo_rub($reg) : '', $price > 0 && $v->is_in_stock() ? 1 : 0, $price];
    }
    // Доплаты показываем, только если опция одна: при нескольких они зависят от сочетания
    if (count($groups) === 1 && $vars) {
        $min = min(array_column($vars, 5));
        $k = array_key_first($groups);
        foreach ($vars as $v) {
            $groups[$k]['extra'][$v[1][0]] = $min > 0 ? $v[5] - $min : 0;
        }
    }
    $data = $vars && $groups ? ['groups' => array_values($groups), 'variations' => array_map(fn($v) => array_slice($v, 0, 5), $vars)] : [];
    set_transient($key, $data, DAY_IN_SECONDS);
    return $data ?: null;
}

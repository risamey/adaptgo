<?php
/**
 * «Избранное» и «Сравнение». Списки товаров живут в браузере посетителя (localStorage),
 * сервер по переданным ID отдаёт готовую разметку. Ничего личного не хранится и не передаётся.
 */
defined('ABSPATH') || exit;

const ADAPTGO_SAVED_MAX = 60;

add_action('rest_api_init', function () {
    foreach (['favorites', 'compare'] as $kind) {
        register_rest_route('adaptgo/v1', '/' . $kind, [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'args' => ['ids' => ['type' => 'string', 'default' => '']],
            'callback' => function (WP_REST_Request $r) use ($kind) {
                $ids = array_slice(array_values(array_unique(array_filter(array_map('absint', explode(',', (string) $r['ids']))))), 0, ADAPTGO_SAVED_MAX);
                _prime_post_caches($ids);
                $products = array_values(array_filter(array_map('wc_get_product', $ids), fn($p) => $p && !$p->is_type('variation') && $p->get_status() === 'publish'));
                ob_start();
                get_template_part('template-parts/saved/' . $kind, null, ['products' => $products]);
                return ['html' => trim((string) ob_get_clean()), 'ids' => array_map(fn($p) => (string) $p->get_id(), $products)];
            },
        ]);
    }
});

/** Верхняя категория товара — по ней делим списки на вкладки. */
function adaptgo_root_term(int $product_id): ?WP_Term
{
    $term = adaptgo_main_term($product_id);
    if (!$term) {
        return null;
    }
    $up = get_ancestors($term->term_id, 'product_cat', 'taxonomy');
    $root = $up ? get_term((int) end($up), 'product_cat') : $term;
    return $root instanceof WP_Term ? $root : $term;
}

/** [term_id => ['name' => ..., 'items' => WC_Product[]]] */
function adaptgo_saved_groups(array $products): array
{
    $groups = [];
    foreach ($products as $p) {
        $t = adaptgo_root_term($p->get_id());
        $id = $t ? $t->term_id : 0;
        $groups[$id]['name'] = $t ? $t->name : 'Другое';
        $groups[$id]['items'][] = $p;
    }
    return $groups;
}

/**
 * Строки таблицы сравнения: [раздел => [[название, [значение по каждому товару], [html-класс/метка]], ...]].
 * Каждое значение: ['text' => '', 'num' => ?float, 'html' => ''].
 */
function adaptgo_compare_rows(array $products): array
{
    $cell = fn(string $t, ?float $n = null, string $html = '') => ['text' => $t, 'num' => $n, 'html' => $html ?: esc_html($t)];
    $main = ['Цена' => [], 'Наличие' => [], 'Код товара' => [], 'Производитель' => [], 'Электронный сертификат' => []];
    $attrs = [];
    foreach ($products as $i => $p) {
        $price = adaptgo_price($p);
        $main['Цена'][$i] = $cell($price['text'], $price['value'] ?: null);
        [$mod, $icon, $text] = adaptgo_stock($p);
        $main['Наличие'][$i] = $cell($text, null, '<span class="stock stock--' . esc_attr($mod) . '">' . adaptgo_icon($icon) . esc_html($text) . '</span>');
        $main['Код товара'][$i] = $cell($p->get_sku());
        $b = taxonomy_exists('product_brand') ? get_the_terms($p->get_id(), 'product_brand') : [];
        $main['Производитель'][$i] = $cell(is_array($b) && $b ? $b[0]->name : '');
        $main['Электронный сертификат'][$i] = $cell(adaptgo_is_cert($p->get_id()) ? 'Можно купить' : 'Нет');
        foreach (adaptgo_specs($p) as [$name, $value]) {
            if (mb_strtolower($name) === 'бренд') {
                continue; // уже есть «Производитель»
            }
            $num = preg_match('~^\D{0,4}(\d+(?:[.,]\d+)?)\s*(кг)?\.?$~u', trim($value), $m) ? (float) str_replace(',', '.', $m[1]) : null;
            if (mb_strtolower($name) === 'вес' && $num !== null && empty($m[2])) {
                $value .= ' кг';
            }
            $attrs[$name][$i] = $cell($value, $num);
        }
    }
    $sizes = $other = [];
    foreach ($attrs as $name => $cells) {
        if (preg_match('~ширин|высот|длин|глубин|^вес|нагруз|грузопод|диаметр|рост|расстояни|угол|размер~iu', $name)) {
            $sizes[$name] = $cells;
        } else {
            $other[$name] = $cells;
        }
    }
    $n = count($products);
    $out = [];
    foreach (['Основное' => $main, 'Размеры и вес' => $sizes, 'Характеристики' => $other] as $title => $rows) {
        foreach ($rows as $name => $cells) {
            $values = [];
            for ($i = 0; $i < $n; $i++) {
                $values[$i] = ($cells[$i]['text'] ?? '') !== '' ? $cells[$i] : ['text' => '', 'num' => null, 'html' => '<span class="compare__none">—</span>'];
            }
            if (!array_filter(array_column($values, 'text'))) {
                continue;
            }
            $same = $n > 1 && count(array_unique(array_map(fn($v) => mb_strtolower($v['text']), $values))) === 1;
            // Лучшее значение подсвечиваем, только если оно одно и известно у всех
            $label = ['Цена' => 'ниже цена', 'Вес' => 'легче'][$name] ?? '';
            $best = -1;
            $nums = array_column($values, 'num');
            if ($label && $n > 1 && !in_array(null, $nums, true)) {
                $keys = array_keys($nums, min($nums), true);
                $best = count($keys) === 1 ? $keys[0] : -1;
            }
            $out[$title][] = ['name' => $name, 'values' => $values, 'same' => $same, 'best' => $best, 'label' => $label];
        }
    }
    return $out;
}

// Личные списки в поиске не нужны
add_action('wp_head', function () {
    if (is_page(['favorites', 'compare'])) {
        echo '<meta name="robots" content="noindex, follow">' . "\n";
    }
}, 2);

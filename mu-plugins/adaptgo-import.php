<?php
/**
 * Plugin Name: AdaptGo — импорт каталога со старого сайта
 * Description: Переносит каталог adaptgo.ru (OpenCart): категории, бренды, фильтры, товары с вариациями, характеристики, акции, SEO-поля, картинки (скачивает со старого сайта), сопутствующие товары. Инструменты → Импорт каталога.
 * Author: ARTECT
 *
 * Работает пачками по ~20 секунд, позиция хранится в опции — можно закрыть вкладку и продолжить.
 * Повторный запуск обновляет то, что уже перенесено (поиск по метке _oc_id), а не создаёт дубли.
 * Данные: mu-plugins/adaptgo-import/data (собраны из дампа скриптом migrate/build.py, без данных клиентов).
 */
defined('ABSPATH') || exit;

const AG_IMPORT_DIR    = __DIR__ . '/adaptgo-import/data';
const AG_IMPORT_BUDGET = 20; // секунд на один запрос
const AG_IMPORT_STEPS  = ['filters', 'brands', 'categories', 'products', 'images', 'links', 'finish'];

// Запас памяти на время импорта (обработка больших картинок)
if (wp_doing_ajax() && ($_POST['action'] ?? '') === 'adaptgo_import') {
    add_filter('admin_memory_limit', fn() => '1024M');
}

// Картинки качаем со старого сайта — разрешаем его в белом списке исходящих запросов
add_filter('adaptgo_allowed_hosts', function ($hosts) {
    $hosts[] = 'adaptgo.ru';
    return $hosts;
});

/* ================================================================
 * Данные
 * ================================================================ */

function ag_import_read(string $name): array
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $raw = @file_get_contents(AG_IMPORT_DIR . '/' . $name . '.json.gz');
        $cache[$name] = $raw ? (json_decode(gzdecode($raw), true) ?: []) : [];
    }
    return $cache[$name];
}

function ag_import_meta(): array
{
    return ag_import_read('meta');
}

function ag_import_chunk(int $i): array
{
    return ag_import_read(sprintf('products/%03d', $i));
}

/* ================================================================
 * Сопоставление старых ID с новыми
 * ================================================================ */

function ag_map_posts(): array
{
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT pm.meta_value oc, pm.post_id id FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = '_oc_id' AND p.post_type = 'product'"
    );
    return wp_list_pluck($rows, 'id', 'oc');
}

function ag_map_terms(string $taxonomy): array
{
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT tm.meta_value oc, tm.term_id id FROM {$wpdb->termmeta} tm
         JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
         WHERE tm.meta_key = '_oc_id' AND tt.taxonomy = %s",
        $taxonomy
    ));
    return array_map('intval', wp_list_pluck($rows, 'id', 'oc'));
}

/* ================================================================
 * Шаги
 * ================================================================ */

/** Фильтры OCFilter → глобальные атрибуты WooCommerce (pa_*) с терминами. */
function ag_step_filters(array &$st): bool
{
    foreach (ag_import_meta()['filters'] as $f) {
        $tax = wc_attribute_taxonomy_name($f['slug']);
        if (!wc_attribute_taxonomy_id_by_name($f['slug'])) {
            wc_create_attribute(['name' => $f['name'], 'slug' => $f['slug'], 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false]);
            $st['log'][] = "Фильтр «{$f['name']}» создан";
        }
        if (!taxonomy_exists($tax)) {
            register_taxonomy($tax, ['product'], ['hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false]);
        }
        foreach ($f['values'] as $v) {
            if (!term_exists($v['slug'], $tax)) {
                $r = wp_insert_term($v['name'], $tax, ['slug' => $v['slug']]);
                if (!is_wp_error($r)) {
                    update_term_meta($r['term_id'], 'order', (int) $v['sort']);
                }
            }
        }
    }
    return true;
}

/** Производители → бренды WooCommerce. */
function ag_step_brands(array &$st): bool
{
    if (!taxonomy_exists('product_brand')) {
        $st['log'][] = 'Таксономии брендов нет (нужен WooCommerce 9.6+) — бренды пропущены';
        return true;
    }
    $map = ag_map_terms('product_brand');
    foreach (ag_import_meta()['brands'] as $b) {
        $id = $map[$b['oc_id']] ?? 0;
        if (!$id) {
            $exists = get_term_by('slug', $b['slug'], 'product_brand') ?: get_term_by('name', $b['name'], 'product_brand');
            $id = $exists ? $exists->term_id : 0;
        }
        $args = ['slug' => $b['slug'], 'description' => $b['description']];
        if ($id) {
            wp_update_term($id, 'product_brand', $args + ['name' => $b['name']]);
        } else {
            $r = wp_insert_term($b['name'], 'product_brand', $args);
            if (is_wp_error($r)) {
                continue;
            }
            $id = $r['term_id'];
        }
        update_term_meta($id, '_oc_id', $b['oc_id']);
        if ($b['image']) {
            update_term_meta($id, '_ag_src_image', $b['image']);
        }
    }
    $st['log'][] = 'Бренды: ' . count(ag_import_meta()['brands']);
    return true;
}

/** Категории (родители раньше детей). Существующие с тем же названием на том же уровне — переиспользуются. */
function ag_step_categories(array &$st): bool
{
    $map = ag_map_terms('product_cat');
    $created = 0;
    foreach (ag_import_meta()['categories'] as $c) {
        $parent = $c['parent'] !== '0' ? (int) ($map[$c['parent']] ?? 0) : 0;
        $id = (int) ($map[$c['oc_id']] ?? 0);

        if (!$id) {
            // Категории из наполнения макета: то же название на том же уровне (тире/дефис/регистр/пробелы не важны)
            foreach (get_terms(['taxonomy' => 'product_cat', 'parent' => $parent, 'hide_empty' => false]) as $t) {
                if (ag_norm_name($t->name) === ag_norm_name($c['name']) && !get_term_meta($t->term_id, '_oc_id', true)) {
                    $id = $t->term_id;
                    break;
                }
            }
        }
        $args = ['slug' => $c['slug'], 'parent' => $parent, 'description' => $c['description']];
        if ($id) {
            $r = wp_update_term($id, 'product_cat', $args + ['name' => $c['name']]);
        } else {
            $r = wp_insert_term($c['name'], 'product_cat', $args);
            $created++;
        }
        if (is_wp_error($r)) {
            $st['log'][] = "Категория «{$c['name']}»: " . $r->get_error_message();
            continue;
        }
        $id = (int) $r['term_id'];
        $map[$c['oc_id']] = $id;
        update_term_meta($id, '_oc_id', $c['oc_id']);
        update_term_meta($id, 'order', (int) $c['sort']);
        update_term_meta($id, '_ag_hidden', $c['status'] ? '' : '1');
        ag_save_seo_term($id, $c['seo']);
        if ($c['image']) {
            update_term_meta($id, '_ag_src_image', $c['image']);
        }
    }
    $st['log'][] = 'Категории: ' . count(ag_import_meta()['categories']) . " (новых {$created})";
    return true;
}

function ag_norm_name(string $s): string
{
    $s = html_entity_decode($s, ENT_QUOTES, 'UTF-8');
    $s = str_replace(['—', '–', '‑'], '-', $s);
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
}

/** Товары: по чанкам, с бюджетом времени. */
function ag_step_products(array &$st, float $deadline): bool
{
    $chunks = (int) ag_import_meta()['chunks'];
    $cats   = ag_map_terms('product_cat');
    $brands = taxonomy_exists('product_brand') ? ag_map_terms('product_brand') : [];
    $posts  = ag_map_posts();

    while ($st['chunk'] < $chunks) {
        $items = ag_import_chunk($st['chunk']);
        while ($st['index'] < count($items)) {
            if (microtime(true) > $deadline) {
                return false;
            }
            $p = $items[$st['index']];
            try {
                $id = ag_import_product($p, (int) ($posts[$p['oc_id']] ?? 0), $cats, $brands);
                $posts[$p['oc_id']] = $id;
                $st['stats']['products']++;
                $st['stats']['variations'] += count($p['variations']);
            } catch (Throwable $e) {
                $st['log'][] = "Товар {$p['oc_id']} «{$p['name']}»: " . $e->getMessage();
            }
            $st['index']++;
        }
        $st['chunk']++;
        $st['index'] = 0;
    }
    return true;
}

function ag_import_product(array $p, int $id, array $cats, array $brands): int
{
    $variable = !empty($p['variations']);
    $existing = $id ? wc_get_product($id) : null;

    if ($existing && $existing->is_type('variable') !== $variable) {
        wp_set_object_terms($id, $variable ? 'variable' : 'simple', 'product_type');
        $existing = wc_get_product($id);
    }
    $product = $existing ?: ($variable ? new WC_Product_Variable() : new WC_Product_Simple());

    $product->set_name($p['name']);
    $product->set_slug($p['slug']);
    $product->set_status($p['status']);
    $product->set_description($p['description']);
    $product->set_menu_order((int) $p['sort']);
    $product->set_catalog_visibility('visible');

    // Артикул: при совпадении у другого товара — без артикула, чтобы не падать
    try {
        $product->set_sku($p['sku']);
    } catch (WC_Data_Exception $e) {
        $product->set_sku('');
    }

    $product->set_category_ids(array_values(array_filter(array_map(fn($c) => $cats[$c] ?? 0, $p['cats']))));
    $product->set_weight($p['weight']);
    [$l, $w, $h] = $p['dims'];
    $product->set_length($l);
    $product->set_width($w);
    $product->set_height($h);

    // Цена / акция
    if (!$variable) {
        $product->set_regular_price($p['price'] > 0 ? (string) $p['price'] : '');
        $product->set_sale_price($p['sale'] ? (string) $p['sale']['price'] : '');
        $product->set_date_on_sale_from($p['sale']['from'] ?? null ?: null);
        $product->set_date_on_sale_to($p['sale']['to'] ?? null ?: null);
    }

    // Наличие
    $s = $p['stock'];
    $product->set_manage_stock($s['manage'] && !$variable);
    if ($s['manage'] && !$variable) {
        $product->set_stock_quantity($s['qty']);
        $product->set_backorders('no');
    }
    $product->set_stock_status($s['status']);

    // Атрибуты: варианты (для вариаций) + фильтры (глобальные) + характеристики
    $attributes = [];
    $pos = 0;
    $option_names = [];
    foreach ($p['options'] as $o) {
        $a = new WC_Product_Attribute();
        $a->set_name($o['name']);
        $a->set_options($o['values']);
        $a->set_visible(true);
        $a->set_variation(true);
        $a->set_position($pos++);
        $attributes[] = $a;
        $option_names[mb_strtolower($o['name'])] = true;
    }
    foreach ($p['filters'] as $slug => $values) {
        $tax = wc_attribute_taxonomy_name($slug);
        $aid = wc_attribute_taxonomy_id_by_name($slug);
        if (!$aid) {
            continue;
        }
        $term_ids = [];
        foreach ($values as $v) {
            $t = get_term_by('slug', $v, $tax);
            if ($t) {
                $term_ids[] = $t->term_id;
            }
        }
        if ($term_ids) {
            $a = new WC_Product_Attribute();
            $a->set_id($aid);
            $a->set_name($tax);
            $a->set_options($term_ids);
            $a->set_visible(false); // фильтр каталога; в характеристиках показываем текстовые
            $a->set_position($pos++);
            $attributes[] = $a;
        }
    }
    $seen = [];
    foreach ($p['attrs'] as [$name, $value]) {
        $key = mb_strtolower($name);
        if (isset($option_names[$key]) || isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $a = new WC_Product_Attribute();
        $a->set_name($name);
        $a->set_options([$value]);
        $a->set_visible(true);
        $a->set_variation(false);
        $a->set_position($pos++);
        $attributes[] = $a;
    }
    $product->set_attributes($attributes);

    $id = $product->save();

    // Бренд
    if (taxonomy_exists('product_brand')) {
        wp_set_object_terms($id, $p['brand'] && isset($brands[$p['brand']]) ? [(int) $brands[$p['brand']]] : [], 'product_brand');
    }

    // Метаданные
    update_post_meta($id, '_oc_id', $p['oc_id']);
    update_post_meta($id, '_ag_src_images', array_values(array_filter(array_merge([$p['image']], $p['gallery']))));
    update_post_meta($id, '_ag_related', $p['related']);
    update_post_meta($id, '_adaptgo_availability', $s['note']);
    update_post_meta($id, 'cert_eligible', $p['cert'] ? '1' : '0');
    update_post_meta($id, '_cert_eligible', 'field_ag_cert_eligible');
    ag_save_seo_post($id, $p['seo']);

    if ($variable) {
        ag_import_variations($id, $p);
    }
    return $id;
}

function ag_import_variations(int $parent_id, array $p): void
{
    $parent = wc_get_product($parent_id);
    foreach ($parent->get_children() as $child) {
        wp_delete_post($child, true);
    }
    $keys = array_map(fn($o) => sanitize_title($o['name']), $p['options']);
    foreach ($p['variations'] as $i => $v) {
        $var = new WC_Product_Variation();
        $var->set_parent_id($parent_id);
        $var->set_attributes(array_combine($keys, $v['attrs']));
        $var->set_regular_price($v['price'] > 0 ? (string) $v['price'] : '');
        $var->set_sale_price($v['sale'] !== null ? (string) $v['sale'] : '');
        if ($p['sale']) {
            $var->set_date_on_sale_from($p['sale']['from'] ?: null);
            $var->set_date_on_sale_to($p['sale']['to'] ?: null);
        }
        if ($v['qty'] !== null) {
            $var->set_manage_stock(true);
            $var->set_stock_quantity($v['qty']);
            $var->set_stock_status($v['qty'] > 0 ? 'instock' : $p['stock']['status']);
        } else {
            $var->set_manage_stock(false);
            $var->set_stock_status($p['stock']['status']);
        }
        $var->set_menu_order($i);
        $var->set_status('publish');
        $var->save();
    }
    WC_Product_Variable::sync($parent_id);
    wc_delete_product_transients($parent_id);
}

/* ----------------------------------------------------------------
 * Картинки: качаются в фоне (WP-Cron), вкладку держать не нужно.
 * Товар считается готовым (_ag_images_ok), только когда скачаны ВСЕ его фото.
 * При отказах старого сайта — пауза и повтор, причина видна на экране импорта.
 * ---------------------------------------------------------------- */

/** Этап импорта: просто включает фоновую догрузку. */
function ag_step_images(array &$st, float $deadline): bool
{
    update_option('adaptgo_images_on', 1, false);
    $st['log'][] = 'Картинки: включена фоновая загрузка';
    return true;
}

function ag_images_state(): array
{
    return (array) get_option('adaptgo_images_state', []) + ['retry_at' => 0, 'fails' => 0, 'error' => '', 'last' => 0, 'terms' => 0];
}

function ag_images_left(): int
{
    global $wpdb;
    return (int) $wpdb->get_var(
        "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_ag_src_images'
         LEFT JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = '_ag_images_ok'
         WHERE p.post_type = 'product' AND p.post_status IN ('publish','draft') AND k.post_id IS NULL"
    );
}

add_filter('cron_schedules', function ($s) {
    $s['adaptgo_minute'] = ['interval' => 60, 'display' => 'Каждую минуту (AdaptGo)'];
    return $s;
});

add_action('init', function () {
    // Импорт уже пройден старой версией — тоже догружаем
    $on = get_option('adaptgo_images_on') || !empty(get_option('adaptgo_import_state', [])['done']);
    $next = wp_next_scheduled('adaptgo_images_tick');
    if ($on && !get_option('adaptgo_images_done') && !$next) {
        wp_schedule_event(time(), 'adaptgo_minute', 'adaptgo_images_tick');
    }
});

add_action('adaptgo_images_tick', 'ag_images_run');

function ag_images_run(): void
{
    global $wpdb;
    $is = ag_images_state();
    if (time() < $is['retry_at'] || !$wpdb->get_var("SELECT GET_LOCK('adaptgo_images', 0)")) {
        return;
    }
    @set_time_limit(120);
    ignore_user_abort(true);
    wp_raise_memory_limit('image');
    // Только размеры, которые использует тема: на 6,8 тыс. фото это экономит гигабайты
    add_filter('intermediate_image_sizes_advanced', fn($sizes) => array_diff_key($sizes, ['medium' => 1, 'medium_large' => 1, '1536x1536' => 1, '2048x2048' => 1]));

    // Версия до проверки квоты могла пометить товары «готовыми» без фото — возвращаем в очередь
    if (!get_option('adaptgo_images_requeued')) {
        $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_ag_images_ok' AND meta_value = 'partial'");
        wp_cache_flush();
        update_option('adaptgo_images_requeued', 1, false);
    }
    // Места нет — ничего не качаем, проверяем снова через 5 минут
    if (!ag_disk_ok()) {
        $is['error'] = 'на хостинге нет места для картинок';
        $is['disk'] = ag_disk_test();
        $is['last'] = time();
        $is['retry_at'] = time() + 5 * MINUTE_IN_SECONDS;
        update_option('adaptgo_images_state', $is, false);
        $wpdb->query("SELECT RELEASE_LOCK('adaptgo_images')");
        return;
    }
    $is['error'] = $is['disk'] = '';

    $deadline = microtime(true) + 45;
    $GLOBALS['ag_media_error'] = '';
    $fails = 0;
    $got = 0;

    if (!$is['terms']) {
        $is['terms'] = ag_images_terms($deadline) ? 1 : 0;
    }

    // Сначала опубликованные, чтобы витрина ожила раньше черновиков
    $ids = $wpdb->get_col(
        "SELECT p.ID FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_ag_src_images'
         LEFT JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = '_ag_images_ok'
         LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_ag_images_try'
         WHERE p.post_type = 'product' AND p.post_status IN ('publish','draft') AND k.post_id IS NULL
         ORDER BY COALESCE(t.meta_value + 0, 0), p.post_status DESC, p.ID LIMIT 60"
    );
    foreach ($ids as $id) {
        if (microtime(true) > $deadline || $fails >= 4) {
            break;
        }
        $id = (int) $id;
        $src = array_values(array_unique(array_filter((array) get_post_meta($id, '_ag_src_images', true))));
        $GLOBALS['ag_media_final'] = [];
        $files = ag_import_prefetch($src);
        $atts = [];
        $missing = 0;
        $late = false;
        foreach ($src as $n => $path) {
            if (microtime(true) > $deadline + 20) {
                $late = true;
                break;
            }
            $att = ag_import_media($path, $id, get_the_title($id), $files[$path] ?? '');
            $att ? $atts[$n] = $att : $missing++;
        }
        ag_import_cleanup($files);
        // Картинки старого сайта внутри описания (в галерею не идут)
        preg_match_all('~adaptgo\.ru/image/([^"\'\s?]+)~i', (string) get_post_field('post_content', $id), $inline);
        foreach (array_unique($inline[1]) as $path) {
            ag_import_media(rawurldecode($path), $id, get_the_title($id));
        }
        if ($atts) {
            set_post_thumbnail($id, $atts[array_key_first($atts)]);
            update_post_meta($id, '_product_image_gallery', implode(',', array_slice(array_values($atts), 1)));
            clean_post_cache($id);
            wc_delete_product_transients($id);
            $got++;
        }
        if ($late) {
            break;
        }
        // Нет файла на старом сайте (404) или формат не картинка — повторять бесполезно.
        // Всё остальное (отказ, таймаут, диск) — временное: товар остаётся в очереди.
        $final = !empty($GLOBALS['ag_media_final']);
        if (!$missing || $missing === count($final ? $GLOBALS['ag_media_final'] : [])) {
            update_post_meta($id, '_ag_images_ok', $missing ? 'partial' : '1');
            $fails = 0;
        } else {
            update_post_meta($id, '_ag_images_try', (int) get_post_meta($id, '_ag_images_try', true) + 1); // в конец очереди
            $fails++;
        }
    }

    $is['last'] = time();
    if ($GLOBALS['ag_media_error']) {
        $is['error'] = $GLOBALS['ag_media_error'];
        $is['disk'] = str_starts_with($is['error'], 'сохранение') ? ag_disk_test() : '';
    }
    if ($fails >= 4) {
        // Старый сайт не отвечает: ждём 5, 10, 20… минут, максимум час.
        $is['fails']++;
        $is['retry_at'] = time() + min(60, 5 * 2 ** ($is['fails'] - 1)) * MINUTE_IN_SECONDS;
    } elseif ($got) {
        $is['fails'] = 0;
        $is['retry_at'] = 0;
    }
    update_option('adaptgo_images_state', $is, false);

    if ($is['terms'] && !ag_images_left()) {
        update_option('adaptgo_images_done', 1, false);
        wp_clear_scheduled_hook('adaptgo_images_tick');
    }
    $wpdb->query("SELECT RELEASE_LOCK('adaptgo_images')");
}

/** Есть ли куда писать (квота хостинга, права). */
function ag_disk_ok(): bool
{
    $f = wp_upload_dir()['path'] . '/adaptgo-disk-test.tmp';
    $ok = @file_put_contents($f, str_repeat('x', 8 * MB_IN_BYTES)) === 8 * MB_IN_BYTES;
    @unlink($f);
    return $ok;
}

/** Проверка записи в uploads: чтобы отличить кончившееся место от прав на папку. */
function ag_disk_test(): string
{
    $dir = wp_upload_dir();
    if (!empty($dir['error'])) {
        return 'папка: ' . $dir['error'];
    }
    $f = $dir['path'] . '/adaptgo-disk-test.tmp';
    error_clear_last();
    $written = @file_put_contents($f, str_repeat('x', 2 * MB_IN_BYTES));
    $err = error_get_last()['message'] ?? '';
    @unlink($f);
    return sprintf(
        'запись 2 МБ: %s; папка доступна для записи: %s; свободно на диске: %s%s',
        $written === false ? 'нет' : size_format($written),
        is_writable($dir['path']) ? 'да' : 'нет',
        function_exists('disk_free_space') && ($free = @disk_free_space($dir['path'])) !== false ? size_format($free) : 'неизвестно',
        $err ? '; ' . preg_replace('~^.*: ~', '', $err) : ''
    );
}

/** Картинки категорий и брендов. Уже стоящие (из макета) не трогаем. */
function ag_images_terms(float $deadline): bool
{
    foreach (['product_cat', 'product_brand'] as $tax) {
        if (!taxonomy_exists($tax)) {
            continue;
        }
        foreach (get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'meta_key' => '_ag_src_image']) as $t) {
            if (microtime(true) > $deadline) {
                return false;
            }
            if (!(int) get_term_meta($t->term_id, 'thumbnail_id', true)
                && ($att = ag_import_media((string) get_term_meta($t->term_id, '_ag_src_image', true), 0, $t->name))) {
                update_term_meta($t->term_id, 'thumbnail_id', $att);
            }
        }
    }
    return true;
}

// Ход загрузки без входа в админку: только счётчики, ничего чувствительного
add_action('rest_api_init', function () {
    register_rest_route('adaptgo/v1', '/images', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function () {
            $is = ag_images_state();
            return [
                'left'     => ag_images_left(),
                'done'     => (bool) get_option('adaptgo_images_done'),
                'error'    => current_user_can('manage_options') ? $is['error'] : preg_replace('~[/\\\\][^\s]*~', '…', $is['error']),
                'disk'     => $is['disk'] ?? '',
                'last'     => $is['last'] ? wp_date('H:i:s', $is['last']) : '',
                'retry_at' => $is['retry_at'] > time() ? wp_date('H:i', $is['retry_at']) : '',
            ];
        },
    ]);
});

/** Параллельная загрузка картинок, которых ещё нет в медиатеке. Возвращает [путь => временный файл]. */
function ag_import_prefetch(array $paths): array
{
    global $wpdb;
    $need = [];
    foreach (array_unique(array_filter(array_map('trim', $paths))) as $path) {
        $exists = $wpdb->get_var($wpdb->prepare("SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = '_ag_src' AND meta_value = %s LIMIT 1", $path));
        if (!$exists) {
            $need[$path] = ag_import_url($path);
        }
    }
    if (count($need) < 2 || !class_exists('WpOrg\\Requests\\Requests')) {
        return [];
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $requests = [];
    $files = [];
    foreach ($need as $path => $url) {
        // Только старый сайт — тот же хост, что разрешён в белом списке исходящих запросов
        if (wp_parse_url($url, PHP_URL_HOST) !== 'adaptgo.ru') {
            continue;
        }
        $files[$path] = wp_tempnam(basename($path));
        $requests[$path] = ['url' => $url, 'type' => 'GET', 'options' => ['filename' => $files[$path], 'timeout' => 30]];
    }
    $responses = \WpOrg\Requests\Requests::request_multiple($requests, ['timeout' => 30, 'connect_timeout' => 10]);
    $ok = [];
    foreach ($files as $path => $file) {
        $r = $responses[$path] ?? null;
        if ($r instanceof \WpOrg\Requests\Response && $r->status_code === 200 && filesize($file) > 0) {
            $ok[$path] = $file;
        } else {
            $GLOBALS['ag_media_error'] = $r instanceof \WpOrg\Requests\Response ? 'старый сайт ответил ' . $r->status_code : ($r instanceof Exception ? $r->getMessage() : 'пустой ответ');
            @unlink($file);
        }
    }
    return $ok;
}

function ag_import_cleanup(array $files): void
{
    foreach ($files as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

function ag_import_url(string $path): string
{
    return ag_import_meta()['image_base'] . implode('/', array_map('rawurlencode', explode('/', trim($path))));
}

function ag_import_media(string $path, int $parent, string $title, string $tmp = ''): int
{
    global $wpdb;
    $path = trim($path);
    if ($path === '') {
        return 0;
    }
    $found = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ag_src' AND meta_value = %s LIMIT 1",
        $path
    ));
    if ($found) {
        return (int) $found;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    if ($tmp === '' || !is_file($tmp)) {
        $tmp = download_url(ag_import_url($path), 30);
        if (is_wp_error($tmp)) {
            $GLOBALS['ag_media_error'] = 'загрузка: ' . $tmp->get_error_message();
            if ((int) (((array) $tmp->get_error_data())['code'] ?? 0) === 404) {
                $GLOBALS['ag_media_final'][$path] = 1;
            }
            return 0;
        }
    }
    $name = sanitize_file_name(basename($path));
    $id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], $parent, $title);
    if (is_wp_error($id)) {
        $GLOBALS['ag_media_error'] = 'сохранение: ' . $id->get_error_message();
        // Окончательно — только если файл скачан целиком, но это не картинка
        if (is_file($tmp) && filesize($tmp) > 0 && (!wp_check_filetype($name)['type'] || !@getimagesize($tmp)) && ag_disk_ok()) {
            $GLOBALS['ag_media_final'][$path] = 1;
        }
        @unlink($tmp);
        return 0;
    }
    update_post_meta($id, '_ag_src', $path);
    update_post_meta($id, '_wp_attachment_image_alt', $title);
    return (int) $id;
}

/** Сопутствующие товары (related в OpenCart → «Рекомендуем» / upsells). */
function ag_step_links(array &$st, float $deadline): bool
{
    $posts = ag_map_posts();
    $ids = array_values($posts);
    sort($ids);
    while ($st['index'] < count($ids)) {
        if (microtime(true) > $deadline) {
            return false;
        }
        $id = (int) $ids[$st['index']];
        $related = array_values(array_filter(array_map(fn($oc) => (int) ($posts[$oc] ?? 0), (array) get_post_meta($id, '_ag_related', true))));
        update_post_meta($id, '_upsell_ids', $related);
        $st['index']++;
    }
    return true;
}

/** Финал: редиректы, пересчёт, постоянные ссылки. */
function ag_step_finish(array &$st): bool
{
    $meta = ag_import_meta();
    update_option('adaptgo_old_keywords', $meta['redirect_keywords'], false);
    update_option('adaptgo_old_info', $meta['info_redirects'], false);

    // Короткие адреса: /catalog/<категория>/, /product/<товар>/
    $perm = (array) get_option('woocommerce_permalinks', []);
    if (empty($perm['category_base']) || $perm['category_base'] === 'product-category') {
        $perm['category_base'] = 'catalog';
        update_option('woocommerce_permalinks', $perm);
    }

    if (function_exists('wc_recount_all_terms')) {
        wc_recount_all_terms();
    }
    wc_delete_product_transients();
    flush_rewrite_rules(false);
    $st['log'][] = 'Готово: редиректы со старых адресов включены, счётчики пересчитаны';
    return true;
}

/* ---------- SEO-поля (выводит тема; при подключении SEO-плагина — перенесём) ---------- */

function ag_save_seo_post(int $id, array $seo): void
{
    update_post_meta($id, '_adaptgo_seo_title', $seo['title']);
    update_post_meta($id, '_adaptgo_seo_description', $seo['description']);
    update_post_meta($id, '_adaptgo_h1', $seo['h1']);
}

function ag_save_seo_term(int $id, array $seo): void
{
    update_term_meta($id, '_adaptgo_seo_title', $seo['title']);
    update_term_meta($id, '_adaptgo_seo_description', $seo['description']);
    update_term_meta($id, '_adaptgo_h1', $seo['h1']);
}

/* ================================================================
 * Раннер: один AJAX-запрос = работа ~20 секунд
 * ================================================================ */

function ag_import_state(): array
{
    return get_option('adaptgo_import_state', []) + [
        'step' => 0, 'chunk' => 0, 'index' => 0, 'done' => false, 'log' => [],
        'stats' => ['products' => 0, 'variations' => 0, 'images' => 0, 'images_failed' => 0],
    ];
}

add_action('wp_ajax_adaptgo_import', function () {
    check_ajax_referer('adaptgo_import');
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Нет прав', 403);
    }
    if (!class_exists('WooCommerce')) {
        wp_send_json_error('WooCommerce не активен');
    }
    @set_time_limit(120);
    wp_raise_memory_limit('admin');

    // Фатальная ошибка (память, таймаут) не ловится try/catch — сохраняем её, экран импорта покажет
    register_shutdown_function(function () {
        $e = error_get_last();
        if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            update_option('adaptgo_import_last_error', sprintf('%s (%s:%d)', $e['message'], str_replace(ABSPATH, '', $e['file']), $e['line']), false);
        }
    });
    delete_option('adaptgo_import_last_error');
    wp_defer_term_counting(true);

    $st = ag_import_state();
    $deadline = microtime(true) + AG_IMPORT_BUDGET;

    while (!$st['done'] && microtime(true) < $deadline) {
        $step = AG_IMPORT_STEPS[$st['step']];
        $fn = 'ag_step_' . $step;
        try {
            $finished = in_array($step, ['products', 'images', 'links'], true) ? $fn($st, $deadline) : $fn($st);
        } catch (Throwable $e) {
            update_option('adaptgo_import_state', $st, false);
            wp_send_json_error(sprintf('Шаг «%s»: %s (%s:%d)', $step, $e->getMessage(), str_replace(ABSPATH, '', $e->getFile()), $e->getLine()));
        }
        if ($finished) {
            $st['step']++;
            $st['chunk'] = 0;
            $st['index'] = 0;
            if ($st['step'] >= count(AG_IMPORT_STEPS)) {
                $st['done'] = true;
            }
            break; // каждый завершённый этап сразу сохраняем
        }
    }
    $st['log'] = array_slice($st['log'], -200);
    update_option('adaptgo_import_state', $st, false);

    wp_defer_term_counting(false);

    $meta = ag_import_meta();
    wp_send_json_success([
        'done'  => $st['done'],
        'step'  => AG_IMPORT_STEPS[min($st['step'], count(AG_IMPORT_STEPS) - 1)],
        'stats' => $st['stats'],
        'total' => $meta['counts'],
        'log'   => array_slice($st['log'], -15),
        'mem'   => round(memory_get_peak_usage() / 1048576) . ' МБ из ' . ini_get('memory_limit'),
    ]);
});

add_action('admin_post_adaptgo_import_reset', function () {
    check_admin_referer('adaptgo_import_reset');
    if (current_user_can('manage_options')) {
        delete_option('adaptgo_import_state');
    }
    wp_safe_redirect(admin_url('tools.php?page=adaptgo-import'));
    exit;
});

/* ================================================================
 * Экран: Инструменты → Импорт каталога
 * ================================================================ */

add_action('admin_menu', function () {
    add_management_page('Импорт каталога', 'Импорт каталога', 'manage_options', 'adaptgo-import', 'ag_import_screen');
});

function ag_import_screen(): void
{
    $meta = ag_import_meta();
    $st = ag_import_state();
    $c = $meta['counts'] ?? [];
    $labels = ['filters' => 'Фильтры', 'brands' => 'Бренды', 'categories' => 'Категории', 'products' => 'Товары', 'images' => 'Картинки', 'links' => 'Сопутствующие', 'finish' => 'Завершение'];
    ?>
    <div class="wrap">
      <h1>Импорт каталога со старого сайта</h1>
      <p>Источник: <b><?php echo esc_html($meta['source'] ?? '—'); ?></b>.
        В файле: товаров <b><?php echo (int) ($c['products'] ?? 0); ?></b> (вариаций <?php echo (int) ($c['variations'] ?? 0); ?>),
        категорий <b><?php echo (int) ($c['categories'] ?? 0); ?></b>, брендов <b><?php echo (int) ($c['brands'] ?? 0); ?></b>,
        картинок <b><?php echo (int) ($c['images'] ?? 0); ?></b> (≈1,5 ГБ, качаются со старого сайта).</p>
      <?php $is = ag_images_state(); $left = ag_images_left(); ?>
      <p><b>Картинки:</b> <?php echo get_option('adaptgo_images_done') ? '✅ все загружены' : 'грузятся в фоне, вкладка не нужна. Осталось товаров: <b>' . (int) $left . '</b>'; ?><?php
        if (!get_option('adaptgo_images_done') && $is['error']) { echo '<br>Последняя ошибка: <code>' . esc_html($is['error']) . '</code>' . (empty($is['disk']) ? '' : '<br>' . esc_html($is['disk'])) . ($is['retry_at'] > time() ? ', повтор в ' . esc_html(wp_date('H:i', $is['retry_at'])) : ''); } ?></p>
      <p>Идёт пачками. Вкладку можно закрыть — при следующем нажатии продолжит с того же места.</p>
      <p>
        <button class="button button-primary" id="ag-start"><?php echo $st['done'] ? 'Запустить заново' : ($st['step'] || $st['index'] ? 'Продолжить' : 'Начать импорт'); ?></button>
        <button class="button" id="ag-stop" disabled>Пауза</button>
      </p>
      <?php if ($err = get_option('adaptgo_import_last_error')) : ?>
        <div class="notice notice-error"><p><b>Последняя ошибка на сервере:</b> <code><?php echo esc_html($err); ?></code></p></div>
      <?php endif; ?>
      <p id="ag-status" style="font-size:14px"><?php
        echo $st['done'] ? '✅ Импорт завершён.' : 'Этап: <b>' . esc_html($labels[AG_IMPORT_STEPS[$st['step']]] ?? '') . '</b>';
      ?></p>
      <div style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-height:320px;overflow:auto;font-family:monospace;font-size:12px" id="ag-log"><?php
        foreach (array_slice($st['log'], -15) as $l) {
            echo esc_html($l) . '<br>';
        }
      ?></div>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:16px">
        <input type="hidden" name="action" value="adaptgo_import_reset">
        <?php wp_nonce_field('adaptgo_import_reset'); ?>
        <button class="button-link" onclick="return confirm('Сбросить прогресс? Уже перенесённое не удалится, импорт начнётся сначала и обновит товары.')">Сбросить прогресс</button>
      </form>
    </div>
    <script>
    (function () {
      const labels = <?php echo wp_json_encode($labels); ?>;
      const btn = document.getElementById('ag-start'), stop = document.getElementById('ag-stop');
      const status = document.getElementById('ag-status'), log = document.getElementById('ag-log');
      let running = false, fails = 0;
      if (<?php echo $st['done'] ? 'true' : 'false'; ?>) {
        btn.addEventListener('click', e => { if (!confirm('Импорт уже завершён. Сбросьте прогресс внизу, чтобы прогнать заново.')) e.preventDefault(); }, {once: true});
      }
      async function tick() {
        if (!running) return;
        const body = new URLSearchParams({action: 'adaptgo_import', _ajax_nonce: '<?php echo esc_js(wp_create_nonce('adaptgo_import')); ?>'});
        try {
          const r = await fetch(ajaxurl, {method: 'POST', body, credentials: 'same-origin'});
          const raw = await r.text();
          let j;
          try { j = JSON.parse(raw); } catch (_) {
            // Сервер упал с HTML-страницей ошибки — перезагружаем экран, он покажет сохранённую причину
            running = false; location.reload(); return;
          }
          if (!j.success) { status.innerHTML += '<br>⚠️ ' + String(j.data).replace(/</g, '&lt;'); running = false; btn.disabled = false; stop.disabled = true; return; }
          fails = 0;
          const d = j.data, s = d.stats, t = d.total;
          status.innerHTML = d.done ? '✅ Импорт завершён.' :
            `Этап: <b>${labels[d.step]}</b> · товаров ${s.products} / ${t.products} · вариаций ${s.variations}` + ` · память ${d.mem}`;
          log.innerHTML = d.log.map(l => l.replace(/</g, '&lt;')).join('<br>');
          if (d.done) { running = false; btn.disabled = false; stop.disabled = true; return; }
        } catch (e) {
          if (++fails > 5) { status.innerHTML += '<br>⚠️ Остановлено после 5 ошибок подряд: ' + e.message + '. Нажмите «Продолжить».'; running = false; btn.disabled = false; stop.disabled = true; return; }
          await new Promise(r => setTimeout(r, 5000));
        }
        tick();
      }
      btn.addEventListener('click', () => { running = true; btn.disabled = true; stop.disabled = false; btn.textContent = 'Продолжить'; tick(); });
      stop.addEventListener('click', () => { running = false; btn.disabled = false; stop.disabled = true; });
    })();
    </script>
    <?php
}

/* Одинаковые адреса у товаров: WordPress открывает только один из них. Разводим один раз после импорта. */
add_action('adaptgo_images_tick', function () {
    if (get_option('adaptgo_slugs_fixed')) {
        return;
    }
    global $wpdb;
    $dups = $wpdb->get_col("SELECT post_name FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status IN ('publish','draft') AND post_name <> '' GROUP BY post_name HAVING COUNT(*) > 1");
    foreach ($dups as $slug) {
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_name = %s AND post_status IN ('publish','draft') ORDER BY post_status DESC, ID", $slug));
        foreach (array_slice($ids, 1) as $id) { // опубликованный остаётся с прежним адресом
            $wpdb->update($wpdb->posts, ['post_name' => mb_substr($slug, 0, 180) . '-' . $id], ['ID' => $id]);
            clean_post_cache((int) $id);
        }
    }
    update_option('adaptgo_slugs_fixed', count($dups) ?: 'ok', false);
}, 5);

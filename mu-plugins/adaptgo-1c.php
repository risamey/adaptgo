<?php
/**
 * Plugin Name: AdaptGo — обмен с 1С
 * Description: Настройки поверх плагина EDI (e-commerce-data-interchange): не даёт обмену скрывать товары, менять карточки и снимать «Под заказ».
 */
defined('ABSPATH') || exit;

/* ---------- Правила обмена (действуют всегда) ---------- */

// Полная выгрузка не снимает с публикации товары, которых нет в файле
add_filter('edi_should_mark_products_pending', '__return_false');

// Название, адрес страницы и описание остаются такими, как на сайте
add_filter('edi_parse_product_update_product_data', function ($data) {
    unset($data['name'], $data['slug'], $data['description']);
    return $data;
});

/**
 * «Под заказ» при нулевом остатке. Плагин включает учёт остатков и при нуле ставит «Нет в наличии».
 * Товару, который до обмена был «Под заказ», разрешаем предзаказ: WooCommerce сам покажет
 * «В наличии» при остатке и вернёт «Под заказ», когда он кончится. Остальные при нуле — «Нет в наличии».
 */
add_action('edi_offer_before_save', function ($product) {
    $before = $product->get_data(); // значения до обмена, без ещё не сохранённых изменений
    if (($before['stock_status'] ?? '') === 'onbackorder' && $product->get_manage_stock('edit') && $product->get_backorders('edit') === 'no') {
        $product->set_backorders('yes');
    }
});

/* ---------- Подготовка к первой тестовой выгрузке (один раз) ---------- */

const ADAPTGO_1C_SETUP = 1;

/**
 * Полная копия базы в папку adaptgo-backup рядом с папкой сайта (не внутри неё — в базе есть данные покупателей).
 * Имя файла случайное, папка закрыта. Путь наружу не показываем.
 */
function adaptgo_1c_backup(): array
{
    global $wpdb;
    @set_time_limit(600);
    $dir = dirname(untrailingslashit(ABSPATH)) . '/adaptgo-backup';
    if ((!is_dir($dir) && !@mkdir($dir, 0700)) || !is_writable($dir)) {
        return ['ok' => false, 'error' => 'нет доступа к папке выше сайта'];
    }
    @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    @file_put_contents($dir . '/index.html', '');
    $file = $dir . '/db-' . gmdate('Y-m-d-His') . '-' . bin2hex(random_bytes(12)) . '.sql.gz';
    $gz = @gzopen($file, 'wb6');
    if (!$gz) {
        return ['ok' => false, 'error' => 'не удалось создать файл'];
    }
    @chmod($file, 0600);
    $db = $wpdb->dbh;
    $ok = true;
    $put = function (string $s) use ($gz, &$ok) {
        $ok = $ok && gzwrite($gz, $s) === strlen($s);
    };
    $put("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $tables = $wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($wpdb->prefix) . '%'));
    $rows = 0;
    foreach ($tables as $t) {
        $create = $wpdb->get_row("SHOW CREATE TABLE `$t`", ARRAY_N);
        $res = mysqli_query($db, "SELECT * FROM `$t`", MYSQLI_USE_RESULT);
        if (!$create || !$res) {
            $ok = false;
            break;
        }
        $put("\nDROP TABLE IF EXISTS `$t`;\n{$create[1]};\n");
        $buf = [];
        $len = 0;
        while ($r = mysqli_fetch_row($res)) {
            $v = '(' . implode(',', array_map(function ($x) use ($db) {
                if ($x === null) {
                    return 'NULL';
                }
                return preg_match('//u', $x) ? "'" . mysqli_real_escape_string($db, $x) . "'" : '0x' . bin2hex($x);
            }, $r)) . ')';
            $buf[] = $v;
            $len += strlen($v);
            $rows++;
            if ($len > 500000) {
                $put("INSERT INTO `$t` VALUES\n" . implode(",\n", $buf) . ";\n");
                $buf = [];
                $len = 0;
            }
        }
        $ok = $ok && !mysqli_errno($db);
        mysqli_free_result($res);
        if ($buf) {
            $put("INSERT INTO `$t` VALUES\n" . implode(",\n", $buf) . ";\n");
        }
    }
    $put("\nSET FOREIGN_KEY_CHECKS=1;\n-- end\n");
    $ok = gzclose($gz) && $ok && $tables;
    // Перечитываем файл: дошёл ли до конца
    $tail = '';
    if ($ok && ($h = gzopen($file, 'rb'))) {
        while (!gzeof($h)) {
            $chunk = gzread($h, 1048576);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $tail = substr($tail . $chunk, -8);
        }
        gzclose($h);
    }
    $ok = $ok && $tail === "\n-- end\n";
    if (!$ok) {
        @unlink($file);
        return ['ok' => false, 'error' => 'копия не записалась полностью'];
    }
    clearstatcache();
    return ['ok' => true, 'time' => gmdate('c'), 'tables' => count($tables), 'rows' => $rows, 'mb' => round(filesize($file) / 1048576, 1)];
}

add_action('wp_loaded', function () {
    if ((int) get_option('adaptgo_1c_setup', 0) >= ADAPTGO_1C_SETUP || !function_exists('wc_get_product')) {
        return;
    }
    if (!wp_doing_cron() && !(is_admin() && !wp_doing_ajax() && current_user_can('manage_options'))) {
        return;
    }
    // Плагин EDI ещё не настроен — ждём, иначе обмен пойдёт с лишними галочками
    if (!is_array(get_option('edi'))) {
        return;
    }
    if (!add_option('adaptgo_1c_lock', time(), '', false)) {
        return;
    }
    // Сначала копия базы; без неё ничего не меняем
    $report = ['backup' => adaptgo_1c_backup()];
    if (empty($report['backup']['ok'])) {
        update_option('adaptgo_1c_report', $report, false);
        return; // блокировка остаётся: повторять по кругу незачем
    }

    // Включена только загрузка товаров; логин, пароль и прочие настройки не трогаем
    $edi = get_option('edi');
    foreach (['import_categories', 'import_attributes', 'import_images', 'import_orders', 'export_orders'] as $k) {
        $edi[$k] = '';
    }
    $edi['import_products'] = 'on';
    update_option('edi', $edi);
    $report['settings'] = array_values(array_filter(['import_categories', 'import_products', 'import_attributes', 'import_images', 'import_orders', 'export_orders'], fn($k) => !empty($edi[$k])));

    // Артикулы 1С на семи карточках: адрес страницы => артикул
    $skus = [
        'detskaya-invalidnaya-kolyaska-dcp-mywam-pegaz'              => 'ТС-000120',
        'kreslo-kolyaska-dlya-detej-s-dcp-thomashilfen-swifty-1'     => 'ТС-000124',
        'kreslo-kolyaska-dlya-detej-s-dcp-thomashilfen-swifty-2'     => 'ТС-000123',
        'kreslo-stul-s-sanitarnym-osnasheniem-svift-ru-swift-ru'     => 'ТС-000119',
        'begovaya-dorozhka-tx001-0-4'                                => 'ТС-000118',
        'begovaya-dorozhka-amf-8612h-0-1'                            => 'ТС-000117',
        'velotrenazher-s-elektrodvigatelem-hsm-50ce'                 => 'ТС-000116',
    ];
    foreach ($skus as $slug => $sku) {
        $post = get_page_by_path($slug, OBJECT, 'product');
        $p = $post ? wc_get_product($post->ID) : null;
        if (!$p) {
            $report['sku'][$sku] = 'карточка не найдена';
            continue;
        }
        // Как было до обмена — чтобы можно было вернуть
        add_post_meta($p->get_id(), '_ag_before_1c', [
            'sku' => $p->get_sku('edit'), 'price' => $p->get_regular_price('edit'), 'sale' => $p->get_sale_price('edit'),
            'manage' => $p->get_manage_stock('edit'), 'qty' => $p->get_stock_quantity('edit'), 'status' => $p->get_stock_status('edit'),
            'backorders' => $p->get_backorders('edit'),
        ], true);
        if ($p->get_sku('edit') !== $sku) {
            try {
                $p->set_sku($sku);
                $p->save();
            } catch (Exception $e) {
                $report['sku'][$sku] = $e->getMessage();
                continue;
            }
        }
        $report['sku'][$sku] = $p->get_id();
    }
    update_option('adaptgo_1c_report', $report, false);
    update_option('adaptgo_1c_setup', ADAPTGO_1C_SETUP, true);
    delete_option('adaptgo_1c_lock');
}, 50);

// Готовность к выгрузке: без логинов и паролей
add_action('rest_api_init', function () {
    register_rest_route('adaptgo/v1', '/1c', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => fn() => ['ready' => (int) get_option('adaptgo_1c_setup', 0) >= ADAPTGO_1C_SETUP] + (array) get_option('adaptgo_1c_report', []),
    ]);
});

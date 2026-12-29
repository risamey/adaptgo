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

/* ---------- Склады ---------- */

// Список складов из offers.xml: идёт в файле раньше товаров. Правки из админки не затираем
add_action('_/КоммерческаяИнформация/ПакетПредложений/Склады/Склад', function ($xml) {
    $d = $xml->GetArray()['Склад']['#'] ?? [];
    $id = trim((string) ($d['Ид'][0]['#'] ?? ''));
    $name = trim((string) ($d['Наименование'][0]['#'] ?? ''));
    if ($id === '' || $name === '') {
        return;
    }
    $a = [];
    foreach ($d['Адрес'][0]['#']['АдресноеПоле'] ?? [] as $f) {
        $a[$f['#']['Тип'][0]['#'] ?? ''] = trim((string) ($f['#']['Значение'][0]['#'] ?? ''));
    }
    $all = adaptgo_1c_warehouses();
    $all[$id] = array_merge(['title' => '', 'place' => '', 'hide' => 1], $all[$id] ?? [], [
        'name' => sanitize_text_field($name),
        'address' => sanitize_text_field(implode(', ', array_filter([$a['Город'] ?? '', empty($a['Улица']) ? '' : 'ул. ' . $a['Улица'], $a['Дом'] ?? '']))),
    ]);
    update_option('adaptgo_1c_warehouses', $all, false);
});

// Остаток товара на каждом складе
add_filter('edi_parse_offer_xml_object', function ($data, $xml) {
    $data['ag_warehouses'] = empty($xml['Склад']) ? null : [];
    foreach ($xml['Склад'] ?? [] as $w) {
        $id = trim((string) ($w['@']['ИдСклада'] ?? ''));
        $qty = (float) str_replace(',', '.', (string) ($w['@']['КоличествоНаСкладе'] ?? 0));
        if ($id !== '' && $qty > 0) {
            $data['ag_warehouses'][$id] = $qty;
        }
    }
    return $data;
}, 10, 2);
add_action('edi_offer_before_save', function ($product, $data) {
    // Пустой список — «нигде нет», null — склады в файле не переданы
    if (($data['ag_warehouses'] ?? null) !== null) {
        $product->update_meta_data('_ag_warehouses', $data['ag_warehouses']);
    } else {
        $product->delete_meta_data('_ag_warehouses');
    }
}, 10, 2);

function adaptgo_1c_warehouses(): array
{
    $all = get_option('adaptgo_1c_warehouses', []);
    return is_array($all) ? $all : [];
}

/** Склады для покупателей (карточка товара, самовывоз): [ид => [название, адрес]]. */
function adaptgo_1c_points(): array
{
    $out = [];
    foreach (adaptgo_1c_warehouses() as $id => $w) {
        if (empty($w['hide'])) {
            $out[$id] = [$w['title'] ?: $w['name'], $w['place'] ?: $w['address']];
        }
    }
    return $out;
}

/** Ид складов, где товар есть, или null, если 1С по складам о нём ничего не сообщала. Количество не показываем: между обменами оно устаревает. */
function adaptgo_product_warehouse_ids(WC_Product $p): ?array
{
    $ids = null;
    foreach ($p->is_type('variable') ? $p->get_children() : [$p->get_id()] as $id) {
        $w = get_post_meta($id, '_ag_warehouses', true);
        if (is_array($w)) {
            $ids = ($ids ?? []) + (get_post_meta($id, '_stock_status', true) === 'instock' ? $w : []);
        }
    }
    return $ids === null ? null : array_keys($ids);
}

/** Остаток товара или вариации по складам: [ид => количество]. */
function adaptgo_product_warehouse_qty(WC_Product $p): array
{
    $w = get_post_meta($p->get_id(), '_ag_warehouses', true);
    return is_array($w) ? array_filter(array_map('floatval', $w)) : [];
}

/** Склады, где товар сейчас есть, для карточки: [[название, адрес], …]. */
function adaptgo_product_warehouses(WC_Product $p): array
{
    $ids = $p->get_stock_status() === 'instock' ? adaptgo_product_warehouse_ids($p) : null;
    return $ids ? array_values(array_intersect_key(adaptgo_1c_points(), array_flip($ids))) : [];
}

/* Один раз: покупателям показываем два склада, остальные скрыты; самовывоз — с выбором склада */
add_action('wp_loaded', function () {
    if (get_option('adaptgo_1c_points_v') || !wp_doing_cron() && !(is_admin() && !wp_doing_ajax() && current_user_can('manage_options'))) {
        return;
    }
    update_option('adaptgo_1c_points_v', 1, true);
    $all = array_map(fn($w) => ['hide' => 1] + $w, adaptgo_1c_warehouses());
    foreach ([
        '994377cd-123b-11ec-83f5-00155d46ae0b' => ['Магазин Ганза', 'Магазин «Ганза»', 'Нижний Новгород, ул. Родионова, 165, корп. 13, ТЦ «Ганза», 2 этаж'],
        '132ad5e8-037b-11f2-910f-00155d46e179' => ['Склад (г.Н. Новгород, ул. Геологов)', 'Склад на Геологов', 'Нижний Новгород, ул. Геологов'],
    ] as $id => [$name, $title, $place]) {
        $w = $all[$id] ?? ['name' => $name, 'address' => '', 'title' => '', 'place' => ''];
        $all[$id] = ['title' => $w['title'] ?: $title, 'place' => $w['place'] ?: $place, 'hide' => 0] + $w;
    }
    update_option('adaptgo_1c_warehouses', $all, false);

    global $wpdb;
    foreach ($wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'woocommerce\\_local\\_pickup\\_%\\_settings'") as $key) {
        $s = get_option($key);
        if (is_array($s) && ($s['title'] ?? '') === 'Самовывоз из выставочного зала') {
            $s['title'] = 'Самовывоз';
            $s['ag_note'] = 'Из магазина или со склада в Нижнем Новгороде';
            update_option($key, $s);
        }
    }
    if (class_exists('WC_Cache_Helper')) {
        WC_Cache_Helper::get_transient_version('shipping', true);
    }
}, 45);

// WooCommerce → Склады 1С: понятные покупателю названия, адреса, скрытие
add_action('admin_menu', function () {
    add_submenu_page('woocommerce', 'Склады 1С', 'Склады 1С', 'manage_woocommerce', 'adaptgo-warehouses', function () {
        $all = adaptgo_1c_warehouses();
        if (isset($_POST['w']) && is_array($_POST['w']) && check_admin_referer('adaptgo_warehouses')) {
            foreach ($all as $id => $w) {
                $in = (array) wp_unslash($_POST['w'][$id] ?? []);
                $all[$id]['title'] = sanitize_text_field((string) ($in['title'] ?? ''));
                $all[$id]['place'] = sanitize_text_field((string) ($in['place'] ?? ''));
                $all[$id]['hide'] = empty($in['show']) ? 1 : 0;
            }
            update_option('adaptgo_1c_warehouses', $all, false);
            echo '<div class="notice notice-success"><p>Сохранено.</p></div>';
        } ?>
      <div class="wrap"><h1>Склады 1С</h1>
      <p>Список приходит из 1С при обмене. Пустые поля — на сайте будет как в 1С. Отмеченные склады видны в карточке товара и в самовывозе. Скрытый склад покупатели не видят, но его остаток входит в общее наличие.</p>
      <?php if (!$all) : ?><p><b>Складов пока нет: они появятся после обмена.</b></p><?php else : ?>
      <form method="post"><?php wp_nonce_field('adaptgo_warehouses'); ?>
      <table class="widefat striped" style="max-width:1100px"><thead><tr><th>Показывать</th><th>В 1С</th><th>Название на сайте</th><th>Адрес на сайте</th></tr></thead><tbody>
      <?php foreach ($all as $id => $w) : $n = 'w[' . esc_attr($id) . ']'; ?>
        <tr><td><input type="checkbox" name="<?php echo $n; ?>[show]" value="1" aria-label="Показывать: <?php echo esc_attr($w['name']); ?>"<?php checked(empty($w['hide'])); ?>></td>
        <td><?php echo esc_html($w['name']); ?></td>
        <td><input class="regular-text" name="<?php echo $n; ?>[title]" value="<?php echo esc_attr($w['title']); ?>" placeholder="<?php echo esc_attr($w['name']); ?>" aria-label="Название на сайте"></td>
        <td><input class="regular-text" name="<?php echo $n; ?>[place]" value="<?php echo esc_attr($w['place']); ?>" placeholder="<?php echo esc_attr($w['address']); ?>" aria-label="Адрес на сайте"></td></tr>
      <?php endforeach; ?>
      </tbody></table><?php submit_button('Сохранить'); ?></form><?php endif; ?></div>
    <?php });
}, 60);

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

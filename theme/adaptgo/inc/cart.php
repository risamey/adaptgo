<?php
/**
 * Корзина и оформление: счётчик, услуги, поля, доставка.
 */
defined('ABSPATH') || exit;

/* ---------- Скрипты WooCommerce: только на оформлении ---------- */
add_action('wp_enqueue_scripts', function () {
    if (is_checkout()) {
        return;
    }
    foreach (['wc-add-to-cart', 'woocommerce', 'wc-cart', 'wc-cart-fragments', 'wc-single-product', 'wc-add-to-cart-variation', 'wc-order-attribution', 'sourcebuster-js'] as $h) {
        wp_dequeue_script($h);
    }
}, 99);

/* ---------- Добавление в корзину без перезагрузки ---------- */
add_filter('woocommerce_add_to_cart_fragments', function ($f) {
    $f['ag_count'] = WC()->cart->get_cart_contents_count();
    return $f;
});

/* ---------- Дополнительные услуги (сборка, настройка, подъём) ---------- */

/** [id => [title, price, where]]; where: cart — в корзине и оформлении, checkout — только в оформлении. */
function adaptgo_services(): array
{
    $rows = adaptgo_option('services_paid', []);
    if (!is_array($rows) || !$rows) {
        return [];
    }
    $out = [];
    foreach ($rows as $r) {
        if (!empty($r['title']) && (float) ($r['price'] ?? 0) > 0) {
            $out[substr(md5($r['title']), 0, 8)] = ['title' => $r['title'], 'price' => (float) $r['price'], 'where' => $r['where'] ?? 'cart'];
        }
    }
    return $out;
}

function adaptgo_services_selected(): array
{
    $ids = WC()->session ? (array) WC()->session->get('ag_services', []) : [];
    return array_intersect_key(adaptgo_services(), array_flip(array_filter($ids, 'is_string')));
}

/** Сохраняет выбор, если форма его прислала (скрытое поле ag_services_sent). */
function adaptgo_services_save(array $data): void
{
    if (empty($data['ag_services_sent']) || !WC()->session) {
        return;
    }
    $sent = array_map('sanitize_key', array_filter((array) ($data['ag_service'] ?? []), 'is_scalar'));
    // В корзине видны не все услуги: выбранные ранее на оформлении не теряем
    $keep = $data['ag_services_sent'] === 'cart'
        ? array_keys(array_filter(adaptgo_services_selected(), fn($s) => $s['where'] === 'checkout'))
        : [];
    WC()->session->set('ag_services', array_values(array_unique(array_merge($sent, $keep))));
}

add_action('woocommerce_before_calculate_totals', function () {
    static $done = false;
    if ($done || empty($_POST['ag_services_sent'])) { // phpcs:ignore WordPress.Security.NonceVerification -- выбор услуг, не секрет
        return;
    }
    $done = true;
    adaptgo_services_save(wp_unslash($_POST)); // phpcs:ignore
}, 1);

add_action('woocommerce_checkout_update_order_review', function ($raw) {
    parse_str((string) $raw, $data);
    adaptgo_services_save($data);
});

add_action('woocommerce_cart_calculate_fees', function (WC_Cart $cart) {
    foreach (adaptgo_services_selected() as $s) {
        $cart->add_fee($s['title'], $s['price']);
    }
});
add_action('woocommerce_cart_emptied', fn() => WC()->session && WC()->session->set('ag_services', []));

function adaptgo_services_html(string $where): void
{
    $list = $where === 'cart' ? array_filter(adaptgo_services(), fn($s) => $s['where'] === 'cart') : adaptgo_services();
    $on = adaptgo_services_selected();
    echo '<input type="hidden" name="ag_services_sent" value="' . esc_attr($where) . '">';
    foreach ($list as $id => $s) {
        printf(
            '<label class="check"><input class="check__input" type="checkbox" name="ag_service[]" value="%s" data-service%s><span class="check__box"></span><span class="check__text">%s</span><span class="check__price">%s</span></label>',
            esc_attr($id), checked(isset($on[$id]), true, false), esc_html($s['title']), esc_html(adaptgo_rub($s['price']))
        );
    }
}

/** Очистить корзину. */
add_action('wp_loaded', function () {
    if (isset($_POST['ag_clear_cart']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce-cart-nonce'] ?? '')), 'woocommerce-cart')) {
        WC()->cart->empty_cart();
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }
}, 5);

/* ---------- Поля оформления ---------- */
add_filter('pre_option_woocommerce_ship_to_destination', fn() => 'billing_only');
add_filter('woocommerce_enable_order_notes_field', '__return_true');

function adaptgo_is_pickup(): bool
{
    $m = $_POST['shipping_method'] ?? (WC()->session ? WC()->session->get('chosen_shipping_methods') : []); // phpcs:ignore
    return is_array($m) && str_starts_with((string) reset($m), 'local_pickup');
}

add_filter('woocommerce_checkout_fields', function ($fields) {
    $need_address = WC()->cart && WC()->cart->needs_shipping() && !adaptgo_is_pickup();
    $f = fn($label, $extra = []) => $extra + ['label' => $label, 'type' => 'text', 'required' => false, 'class' => [], 'placeholder' => ''];
    $fields['billing'] = [
        'billing_first_name' => $f('Имя и фамилия', ['required' => true, 'placeholder' => 'Иван Петров', 'autocomplete' => 'name']),
        'billing_phone'      => $f('Телефон', ['required' => true, 'type' => 'tel', 'placeholder' => '+7 (___) ___-__-__', 'autocomplete' => 'tel', 'validate' => ['phone']]),
        'billing_email'      => $f('E-mail', ['type' => 'email', 'placeholder' => 'Для чека и статуса заказа', 'autocomplete' => 'email', 'validate' => ['email']]),
        'billing_country'    => $f('Страна', ['type' => 'hidden', 'default' => 'RU']),
        'billing_city'       => $f('Город', ['required' => $need_address, 'placeholder' => 'Нижний Новгород', 'autocomplete' => 'address-level2']),
        'billing_address_1'  => $f('Адрес доставки', ['required' => $need_address, 'placeholder' => 'Улица, дом, квартира', 'autocomplete' => 'address-line1']),
        'billing_floor'      => $f('Этаж'),
        'billing_lift'       => $f('Грузовой лифт', ['placeholder' => 'Есть / нет']),
    ];
    $fields['shipping'] = [];
    $fields['order'] = ['order_comments' => $f('Комментарий к заказу', ['type' => 'textarea', 'placeholder' => 'Удобное время доставки, вопросы по товару'])];
    return $fields;
}, 50);

add_action('woocommerce_checkout_process', function () {
    if (empty($_POST['ag_consent'])) { // phpcs:ignore
        wc_add_notice('Чтобы оформить заказ, нужно согласие на обработку персональных данных.', 'error', ['id' => 'ag_consent']);
    }
});
add_action('woocommerce_checkout_create_order', function (WC_Order $order) {
    $order->update_meta_data('_ag_consent', wp_date('Y-m-d H:i:s'));
});
add_action('woocommerce_admin_order_data_after_billing_address', function (WC_Order $order) {
    foreach (['_billing_floor' => 'Этаж', '_billing_lift' => 'Грузовой лифт', '_ag_consent' => 'Согласие на обработку ПДн'] as $k => $label) {
        if ($v = $order->get_meta($k)) {
            echo '<p><strong>' . esc_html($label) . ':</strong> ' . esc_html($v) . '</p>';
        }
    }
});

function adaptgo_field(string $key, array $f): void
{
    $id = esc_attr($key);
    $value = (string) WC()->checkout()->get_value($key);
    if ($f['type'] === 'hidden') {
        printf('<input type="hidden" name="%1$s" id="%1$s" value="%2$s">', $id, esc_attr($value ?: ($f['default'] ?? '')));
        return;
    }
    printf('<label class="field__label" for="%s">%s%s</label>', $id, esc_html($f['label']), $f['required'] || in_array($key, ['billing_city', 'billing_address_1'], true) ? ' <span class="field__req" aria-hidden="true">*</span>' : '');
    $attrs = sprintf('class="field__input" id="%1$s" name="%1$s" placeholder="%2$s"%3$s%4$s', $id, esc_attr($f['placeholder']), empty($f['autocomplete']) ? '' : ' autocomplete="' . esc_attr($f['autocomplete']) . '"', $f['required'] ? ' required' : '');
    echo $f['type'] === 'textarea'
        ? "<textarea {$attrs}>" . esc_textarea($value) . '</textarea>'
        : sprintf('<input type="%s" %s value="%s">', esc_attr($f['type']), $attrs, esc_attr($value));
}

/* ---------- Способы доставки: пояснение и подпись цены настраиваются в WooCommerce ---------- */
foreach (['flat_rate', 'local_pickup', 'free_shipping'] as $adaptgo_method) {
    add_filter('woocommerce_shipping_instance_form_fields_' . $adaptgo_method, function ($fields) {
        $fields['ag_note'] = ['title' => 'Пояснение на сайте', 'type' => 'textarea', 'default' => ''];
        $fields['ag_price'] = ['title' => 'Подпись вместо цены', 'type' => 'text', 'default' => '', 'description' => 'Например «от 3 800 ₽» или «По согласованию». Пусто — показывается стоимость.'];
        return $fields;
    });
}

function adaptgo_rate_info(WC_Shipping_Rate $rate): array
{
    $s = (array) get_option('woocommerce_' . $rate->get_method_id() . '_' . $rate->get_instance_id() . '_settings', []);
    $cost = (float) $rate->get_cost();
    return ['note' => (string) ($s['ag_note'] ?? ''), 'price' => (string) ($s['ag_price'] ?? '') ?: ($cost > 0 ? adaptgo_rub($cost) : 'Бесплатно')];
}

/* ---------- Самовывоз: откуда забрать (склады приходят из 1С) ---------- */

/**
 * Где забрать корзину. Возвращает:
 *   points — склады, где есть сразу всё: [ид => [название, адрес]] (один — выбирать не из чего, несколько — выбор);
 *   split  — если всё сразу нигде не лежит: [ид => [название, адрес, [товары]]];
 *   rest   — товары, по которым склад неизвестен (1С его не передала или он скрыт) либо там не хватает количества.
 */
function adaptgo_pickup_plan(): array
{
    $plan = ['points' => [], 'split' => [], 'rest' => []];
    $all = function_exists('adaptgo_1c_points') ? adaptgo_1c_points() : [];
    if (!$all || !WC()->cart) {
        return $plan;
    }
    $label = fn(string $name, float $qty) => $name . ($qty > 1 ? ' × ' . $qty : '');
    $items = [];
    foreach (WC()->cart->get_cart() as $item) {
        $has = array_intersect_key(adaptgo_product_warehouse_qty($item['data']), $all);
        if ($has) {
            $items[] = ['name' => $item['data']->get_name(), 'qty' => (float) $item['quantity'], 'has' => $has];
        } else {
            $plan['rest'][] = $label($item['data']->get_name(), (float) $item['quantity']);
        }
    }
    if (!$items) {
        return $plan;
    }
    foreach ($all as $id => $pt) {
        if (!array_filter($items, fn($it) => ($it['has'][$id] ?? 0) < $it['qty'])) {
            $plan['points'][$id] = $pt;
        }
    }
    if ($plan['points']) {
        return $plan;
    }
    // Сначала товары, у которых склад один: остальные по возможности добавляем туда же, чтобы не гонять покупателя
    usort($items, fn($a, $b) => count($a['has']) <=> count($b['has']));
    $take = [];
    foreach ($items as $it) {
        $ids = array_keys($it['has']);
        usort($ids, fn($a, $b) => [$it['has'][$b] >= $it['qty'], isset($take[$b]), $it['has'][$b]] <=> [$it['has'][$a] >= $it['qty'], isset($take[$a]), $it['has'][$a]]);
        $left = $it['qty'];
        foreach ($ids as $id) {
            $n = min($left, $it['has'][$id]);
            if ($n > 0) {
                $take[$id][] = $label($it['name'], $n);
                $left -= $n;
            }
        }
        if ($left > 0) {
            $plan['rest'][] = $label($it['name'], $left);
        }
    }
    foreach (array_intersect_key($all, $take) as $id => $pt) {
        $plan['split'][$id] = [$pt[0], $pt[1], $take[$id]];
    }
    return $plan;
}

/** Выбранный склад: из формы, из сессии или первый подходящий. */
function adaptgo_pickup_chosen(array $points): string
{
    $id = (string) wc_clean(wp_unslash($_POST['ag_pickup'] ?? '')); // phpcs:ignore
    if (!isset($points[$id])) {
        $id = WC()->session ? (string) WC()->session->get('ag_pickup', '') : '';
    }
    return isset($points[$id]) ? $id : (string) array_key_first($points);
}

add_action('woocommerce_checkout_update_order_review', function ($raw) {
    parse_str((string) $raw, $data);
    if (WC()->session && is_string($data['ag_pickup'] ?? null)) {
        WC()->session->set('ag_pickup', sanitize_text_field($data['ag_pickup']));
    }
});
add_action('woocommerce_cart_emptied', fn() => WC()->session && WC()->session->set('ag_pickup', ''));

// Склад попадает в название доставки: его видно в письмах, в заказе и в личном кабинете
add_action('woocommerce_checkout_create_order_shipping_item', function ($item) {
    if (!str_starts_with((string) $item->get_method_id(), 'local_pickup')) {
        return;
    }
    $plan = adaptgo_pickup_plan();
    $place = fn(array $pt) => $pt[0] . ($pt[1] !== '' ? ', ' . $pt[1] : '');
    $text = [];
    $ids = [];
    if ($plan['points']) {
        $ids = [adaptgo_pickup_chosen($plan['points'])];
        $text[] = $place($plan['points'][$ids[0]]);
    }
    foreach ($plan['split'] as $id => $pt) {
        $ids[] = $id;
        $text[] = $place($pt) . ' — ' . implode(', ', $pt[2]);
    }
    if ($plan['rest'] && $text) {
        $text[] = 'место уточнит менеджер — ' . implode(', ', $plan['rest']);
    }
    if ($text) {
        $item->set_method_title($item->get_method_title() . ': ' . implode('; ', $text));
        $item->add_meta_data('_ag_pickup_id', implode(',', $ids), true);
    }
});

function adaptgo_pickup_html(): string
{
    if (!function_exists('adaptgo_1c_points') || !adaptgo_1c_points()) {
        return '';
    }
    $plan = adaptgo_pickup_plan();
    $list = $plan['points'] ?: $plan['split'];
    $choose = count($plan['points']) > 1;
    $html = '<div class="pickup" data-pickup' . (adaptgo_is_pickup() ? '' : ' hidden') . '>';
    if ($list) {
        $html .= '<p class="pickup__title" id="ag-pickup-t">' . ($choose ? 'Откуда заберёте' : ($plan['points'] ? 'Где забрать' : (count($list) > 1 ? 'Товары на разных складах' : 'Где забрать'))) . '</p>';
        if (count($plan['split']) > 1) {
            $html .= '<p class="pickup__text">Забрать нужно по каждому адресу. Если удобнее в одном месте, напишите в комментарии к заказу.</p>';
        }
        $html .= '<div class="options"' . ($choose ? ' role="radiogroup" aria-labelledby="ag-pickup-t"' : '') . '>';
        $chosen = $choose ? adaptgo_pickup_chosen($list) : '';
        foreach ($list as $id => $pt) {
            $body = '<span class="option-card__title">' . esc_html($pt[0]) . '</span>'
                . ($pt[1] !== '' ? '<span class="option-card__text">' . esc_html($pt[1]) . '</span>' : '')
                . (empty($pt[2]) ? '' : '<span class="option-card__text pickup__goods">' . implode('<br>', array_map('esc_html', $pt[2])) . '</span>');
            $html .= $choose
                ? '<label class="option-card"><input class="check__input check__input--radio" type="radio" name="ag_pickup" value="' . esc_attr($id) . '"' . checked((string) $id, $chosen, false) . '><span class="check__box"></span>' . $body . '</label>'
                : '<div class="option-card option-card--static">' . adaptgo_icon('pin') . $body . '</div>';
        }
        $html .= '</div>';
    }
    if ($plan['rest']) {
        $html .= '<p class="note">' . adaptgo_icon('info') . '<span>' . ($list
            ? 'Где забрать, уточнит менеджер: ' . esc_html(implode(', ', $plan['rest']))
            : 'Менеджер позвонит и подтвердит, где и когда можно забрать заказ.') . '</span></p>';
    }
    return $html . '</div>';
}

function adaptgo_shipping_html(): string
{
    ob_start();
    echo '<div id="ag-shipping"><div class="options" role="radiogroup" aria-label="Способ получения">';
    $any = false;
    foreach (WC()->shipping()->get_packages() as $i => $package) {
        $chosen = (string) (WC()->session->get('chosen_shipping_methods')[$i] ?? '');
        foreach ($package['rates'] as $rate) {
            $any = true;
            $info = adaptgo_rate_info($rate);
            printf(
                '<label class="option-card"><input class="check__input check__input--radio shipping_method" type="radio" name="shipping_method[%1$d]" data-index="%1$d" value="%2$s"%3$s><span class="check__box"></span><span class="option-card__title">%4$s</span><span class="option-card__price">%5$s</span>%6$s</label>',
                (int) $i, esc_attr($rate->get_id()), checked($rate->get_id(), $chosen, false), esc_html($rate->get_label()), esc_html($info['price']),
                $info['note'] !== '' ? '<span class="option-card__text">' . esc_html($info['note']) . '</span>' : ''
            );
        }
    }
    if (!$any) {
        echo '<p class="note">' . adaptgo_icon('info') . '<span>Стоимость доставки рассчитает менеджер после оформления заказа.</span></p>';
    }
    echo '</div>' . adaptgo_pickup_html() . '</div>';
    return (string) ob_get_clean();
}

/** Сводка заказа в оформлении. */
function adaptgo_summary_html(): string
{
    $cart = WC()->cart;
    ob_start(); ?>
    <div class="summary__body" id="ag-summary">
      <div class="summary__items">
        <?php foreach ($cart->get_cart() as $item) :
            $p = $item['data']; ?>
          <div class="summary__item"><?php echo $p->get_image('woocommerce_gallery_thumbnail', ['alt' => '']); ?><span><?php echo esc_html($p->get_name()); ?><?php echo $item['quantity'] > 1 ? ' × ' . (int) $item['quantity'] : ''; ?></span><b><?php echo esc_html(adaptgo_rub((float) $item['line_total'])); ?></b></div>
        <?php endforeach; ?>
      </div>
      <?php adaptgo_totals_html(true); ?>
    </div>
    <?php
    return (string) ob_get_clean();
}

function adaptgo_totals_html(bool $checkout): void
{
    $cart = WC()->cart;
    $row = fn($l, $v) => printf('<div class="summary__row"><span>%s</span><span>%s</span></div>', esc_html($l), esc_html($v));
    $row('Товары, ' . $cart->get_cart_contents_count() . ' шт.', adaptgo_rub((float) $cart->get_subtotal()));
    foreach ($cart->get_coupons() as $code => $c) {
        $row('Промокод ' . $code, '−' . adaptgo_rub((float) $cart->get_coupon_discount_amount($code)));
    }
    foreach ($cart->get_fees() as $fee) {
        $row($fee->name, adaptgo_rub((float) $fee->amount));
    }
    $total = (float) $cart->get_total('edit');
    if ($checkout) {
        $label = 'Рассчитает менеджер';
        foreach (WC()->shipping()->get_packages() as $i => $package) {
            $id = WC()->session->get('chosen_shipping_methods')[$i] ?? '';
            if (isset($package['rates'][$id])) {
                $label = adaptgo_rate_info($package['rates'][$id])['price'];
            }
        }
        $row('Доставка', $label);
    } else {
        $row('Доставка', 'Рассчитаем при оформлении');
        $total -= (float) $cart->get_shipping_total();
    }
    printf('<div class="summary__total"><span class="summary__total-label">Итого</span><span class="summary__total-value">%s</span></div>', esc_html(adaptgo_rub($total)));
}

add_filter('woocommerce_update_order_review_fragments', function ($f) {
    unset($f['.woocommerce-checkout-review-order-table']);
    $f['#ag-shipping'] = adaptgo_shipping_html();
    $f['#ag-summary'] = adaptgo_summary_html();
    return $f;
});

/* ---------- Тексты ---------- */
add_filter('woocommerce_order_button_text', fn() => 'Подтвердить заказ');
add_filter('woocommerce_checkout_show_terms', '__return_false'); // своё согласие в форме
remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10);
remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10);
add_filter('woocommerce_checkout_required_field_notice', fn($notice, $label) => sprintf('Заполните поле «%s».', wp_strip_all_tags(preg_replace('~^(Выставление счёта|Биллинг|Billing)\s+~u', '', (string) $label))), 10, 2);

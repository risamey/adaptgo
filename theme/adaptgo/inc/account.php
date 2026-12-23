<?php
/**
 * Личный кабинет: вход, регистрация, заказы, адрес, профиль.
 */
defined('ABSPATH') || exit;

const ADAPTGO_PASS_MIN = 8;

/** Разделы кабинета: ключ => [название, иконка]. */
function adaptgo_account_sections(): array
{
    return [
        'dashboard'       => ['Обзор', 'home'],
        'orders'          => ['Мои заказы', 'cart'],
        'edit-address'    => ['Адрес доставки', 'pin'],
        'edit-account'    => ['Профиль и пароль', 'user'],
        'customer-logout' => ['Выйти', 'arrow'],
    ];
}
add_filter('woocommerce_account_menu_items', fn() => array_map(fn($s) => $s[0], adaptgo_account_sections()), 99);

/** Заголовок страницы и вложенность для хлебных крошек: [заголовок, [[раздел, ссылка], ...]]. */
function adaptgo_account_heading(): array
{
    $root = ['Личный кабинет', wc_get_page_permalink('myaccount')];
    if (is_wc_endpoint_url('lost-password')) {
        return [isset($_GET['show-reset-form']) ? 'Новый пароль' : 'Восстановление пароля', [$root]]; // phpcs:ignore
    }
    if (!is_user_logged_in()) {
        return ['Личный кабинет', []];
    }
    if (is_wc_endpoint_url('view-order')) {
        $order = wc_get_order(absint(get_query_var('view-order')));
        return [$order && current_user_can('view_order', $order->get_id()) ? 'Заказ № ' . $order->get_order_number() : 'Заказ', [$root, ['Мои заказы', wc_get_account_endpoint_url('orders')]]];
    }
    foreach (adaptgo_account_sections() as $key => [$title]) {
        if ($key !== 'dashboard' && is_wc_endpoint_url($key)) {
            return [$title, [$root]];
        }
    }
    return ['Личный кабинет', []];
}
add_filter('document_title_parts', function ($parts) {
    if (function_exists('is_account_page') && is_account_page()) {
        $parts['title'] = adaptgo_account_heading()[0];
    }
    return $parts;
}, 20);

/** Статус заказа понятными словами: [текст, модификатор]. */
function adaptgo_order_status(WC_Order $order): array
{
    return [
        'pending'    => ['Ждёт оплаты', 'wait'],
        'on-hold'    => ['Ждёт подтверждения', 'wait'],
        'processing' => ['В работе', 'work'],
        'completed'  => ['Выполнен', 'done'],
        'cancelled'  => ['Отменён', 'off'],
        'refunded'   => ['Возврат', 'off'],
        'failed'     => ['Оплата не прошла', 'bad'],
    ][$order->get_status()] ?? [wc_get_order_status_name($order->get_status()), 'work'];
}

/** Карточка заказа в списке. */
function adaptgo_order_card(WC_Order $order): void
{
    [$status, $mod] = adaptgo_order_status($order);
    $items = array_values($order->get_items());
    $count = $order->get_item_count();
    ?>
    <article class="order-card">
      <div class="order-card__head">
        <a class="order-card__num" href="<?php echo esc_url($order->get_view_order_url()); ?>">Заказ № <?php echo esc_html($order->get_order_number()); ?></a>
        <span class="order-card__date">от <?php echo esc_html(wc_format_datetime($order->get_date_created(), 'j F Y')); ?></span>
        <span class="order-status order-status--<?php echo esc_attr($mod); ?>"><?php echo esc_html($status); ?></span>
      </div>
      <div class="order-card__body">
        <div class="order-card__thumbs" aria-hidden="true">
          <?php foreach (array_slice($items, 0, 4) as $item) :
              $p = $item->get_product(); ?><span class="order-card__thumb"><?php echo $p ? $p->get_image('woocommerce_gallery_thumbnail', ['alt' => '', 'loading' => 'lazy']) : adaptgo_icon('cart'); ?></span><?php endforeach; ?>
          <?php if (count($items) > 4) : ?><span class="order-card__thumb order-card__thumb--more">+<?php echo count($items) - 4; ?></span><?php endif; ?>
        </div>
        <p class="order-card__names"><?php echo esc_html(implode(', ', array_map(fn($i) => $i->get_name(), array_slice($items, 0, 2)))); ?><?php echo count($items) > 2 ? ' и ещё ' . (count($items) - 2) : ''; ?></p>
        <p class="order-card__sum"><b><?php echo esc_html(adaptgo_rub((float) $order->get_total())); ?></b><span><?php echo esc_html(adaptgo_goods_count($count)); ?></span></p>
        <div class="order-card__actions">
          <?php if ($order->needs_payment()) : ?><a class="btn btn--primary btn--sm" href="<?php echo esc_url($order->get_checkout_payment_url()); ?>">Оплатить</a><?php endif; ?>
          <a class="btn btn--light btn--sm" href="<?php echo esc_url($order->get_view_order_url()); ?>">Подробнее</a>
        </div>
      </div>
    </article>
    <?php
}

/** Поле формы в стиле сайта. $a: type, required, placeholder, autocomplete, hint, attrs. */
function adaptgo_account_field(string $name, string $label, string $value = '', array $a = []): void
{
    $type = $a['type'] ?? 'text';
    $id = 'ac-' . ($a['id'] ?? $name);
    $pass = $type === 'password';
    printf('<label class="field__label" for="%s">%s%s</label>', esc_attr($id), esc_html($label), empty($a['required']) ? '' : ' <span class="field__req" aria-hidden="true">*</span>');
    $input = sprintf(
        '<input class="field__input" type="%s" id="%s" name="%s" value="%s"%s%s%s%s%s>',
        esc_attr($type), esc_attr($id), esc_attr($name), $pass ? '' : esc_attr($value),
        empty($a['required']) ? '' : ' required',
        empty($a['placeholder']) ? '' : ' placeholder="' . esc_attr($a['placeholder']) . '"',
        empty($a['autocomplete']) ? '' : ' autocomplete="' . esc_attr($a['autocomplete']) . '"',
        empty($a['minlength']) ? '' : ' minlength="' . (int) $a['minlength'] . '"',
        empty($a['hint']) ? '' : ' aria-describedby="' . esc_attr($id) . '-hint"'
    );
    echo $pass
        ? '<span class="field__pass">' . $input . '<button class="field__eye" type="button" aria-label="Показать пароль" aria-pressed="false" data-pass-toggle hidden>' . adaptgo_icon('eye') . '</button></span>'
        : $input;
    if (!empty($a['hint'])) {
        printf('<p class="field__hint" id="%s-hint">%s</p>', esc_attr($id), esc_html($a['hint']));
    }
}

/** Значение, введённое в форму до ошибки (пароли сюда не попадают). */
function adaptgo_posted(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : $default; // phpcs:ignore WordPress.Security.NonceVerification
}

/* ---------- Скрипты WooCommerce в кабинете не нужны ---------- */
add_action('wp_enqueue_scripts', function () {
    if (!is_account_page()) {
        return;
    }
    foreach (['wc-password-strength-meter', 'password-strength-meter', 'wc-country-select', 'wc-address-i18n', 'selectWoo', 'select2', 'wc-lost-password', 'wc-account-i18n'] as $h) {
        wp_dequeue_script($h);
    }
    wp_dequeue_style('select2');
}, 99);

/* ---------- Регистрация ---------- */
add_filter('woocommerce_registration_errors', function (WP_Error $errors, $username, $email) {
    if (!isset($_POST['register'])) { // phpcs:ignore -- учётки, созданные не из формы кабинета
        return $errors;
    }
    // phpcs:disable WordPress.Security.NonceVerification -- nonce проверен в WC_Form_Handler::process_registration()
    if (trim((string) ($_POST['ag_website'] ?? '')) !== '') {
        return new WP_Error('spam', 'Не получилось зарегистрироваться. Позвоните нам, пожалуйста.');
    }
    $key = 'ag_reg_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $tries = (int) get_transient($key);
    set_transient($key, $tries + 1, HOUR_IN_SECONDS);
    if ($tries >= 15) {
        return new WP_Error('too_many', 'Слишком много попыток. Попробуйте через час.');
    }
    if (adaptgo_posted('ag_name') === '') {
        $errors->add('name', 'Напишите, как к вам обращаться.');
    }
    if (mb_strlen((string) wp_unslash($_POST['password'] ?? '')) < ADAPTGO_PASS_MIN) {
        $errors->add('password', 'Пароль должен быть не короче ' . ADAPTGO_PASS_MIN . ' символов.');
    }
    if (empty($_POST['ag_consent'])) {
        $errors->add('consent', 'Чтобы зарегистрироваться, нужно согласие на обработку персональных данных.');
    }
    // phpcs:enable
    return $errors;
}, 10, 3);

add_action('woocommerce_created_customer', function ($id) {
    if (!isset($_POST['register'])) { // phpcs:ignore
        return;
    }
    $name = adaptgo_posted('ag_name');
    wp_update_user(['ID' => $id, 'first_name' => $name, 'display_name' => $name]);
    update_user_meta($id, 'billing_first_name', $name);
    update_user_meta($id, '_ag_consent', wp_date('Y-m-d H:i:s'));
});

/* ---------- Профиль: одно поле «Имя и фамилия», телефон, длина пароля ---------- */
add_filter('woocommerce_save_account_details_required_fields', fn() => ['account_first_name' => 'Имя и фамилия', 'account_email' => 'E-mail']);
add_action('woocommerce_save_account_details_errors', function (WP_Error $errors, $user) {
    $user->display_name = $user->first_name;
    $user->last_name = '';
    $pass = (string) wp_unslash($_POST['password_1'] ?? ''); // phpcs:ignore
    if ($pass !== '' && mb_strlen($pass) < ADAPTGO_PASS_MIN) {
        $errors->add('password', 'Новый пароль должен быть не короче ' . ADAPTGO_PASS_MIN . ' символов.');
    }
    $digits = preg_replace('~\D~', '', adaptgo_posted('ag_phone'));
    if ($digits !== '' && strlen($digits) < 11) {
        $errors->add('phone', 'Введите номер телефона полностью.');
    }
}, 10, 2);
add_action('woocommerce_save_account_details', function ($id) {
    $c = new WC_Customer($id);
    $c->set_billing_phone(adaptgo_posted('ag_phone'));
    $c->set_billing_first_name(adaptgo_posted('account_first_name'));
    $c->save();
});
add_action('validate_password_reset', function (WP_Error $errors) {
    $pass = (string) wp_unslash($_POST['password_1'] ?? ''); // phpcs:ignore
    if ($pass !== '' && mb_strlen($pass) < ADAPTGO_PASS_MIN) {
        $errors->add('short', 'Пароль должен быть не короче ' . ADAPTGO_PASS_MIN . ' символов.');
    }
});

/* ---------- Адрес: те же поля, что в оформлении заказа ---------- */
function adaptgo_address_fields(): array
{
    return [
        'billing_city'      => ['Город', ['required' => true, 'placeholder' => 'Нижний Новгород', 'autocomplete' => 'address-level2']],
        'billing_address_1' => ['Адрес', ['required' => true, 'placeholder' => 'Улица, дом, квартира', 'autocomplete' => 'address-line1']],
        'billing_floor'     => ['Этаж', []],
        'billing_lift'      => ['Грузовой лифт', ['placeholder' => 'Есть / нет']],
    ];
}
add_filter('woocommerce_billing_fields', function ($fields) {
    if (is_admin() || !is_account_page()) {
        return $fields;
    }
    $out = ['billing_country' => ['type' => 'hidden', 'label' => 'Страна', 'required' => false]];
    foreach (adaptgo_address_fields() as $key => [$label, $a]) {
        $out[$key] = ['label' => $label, 'type' => 'text', 'required' => !empty($a['required'])];
    }
    return $out;
}, 60);

/** Адрес пользователя: ['Город' => ..., ...] без пустых. */
function adaptgo_customer_address(int $user_id): array
{
    $out = [];
    foreach (adaptgo_address_fields() as $key => [$label]) {
        $v = trim((string) get_user_meta($user_id, $key, true));
        if ($v !== '') {
            $out[$key] = [$label, $v];
        }
    }
    return $out;
}

// Состав заказа выводим своим шаблоном
add_action('init', function () {
    remove_action('woocommerce_view_order', 'woocommerce_order_details_table', 10);
});

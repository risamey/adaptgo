<?php
/**
 * Contact Form 7: формы в модалках на странице товара.
 * Сами формы лежат в админке («Contact Form 7») — поля, тексты и адрес получателя правятся там.
 * Отправку и показ ошибок делает main.js, поэтому стили и скрипты плагина на витрине не нужны.
 */
defined('ABSPATH') || exit;

const ADAPTGO_CF7_VERSION = 3;

add_filter('wpcf7_load_js', '__return_false');
add_filter('wpcf7_load_css', '__return_false');
add_filter('wpcf7_autop_or_not', '__return_false');

/** ID формы по роли: question | quote | order | general. */
function adaptgo_cf7_id(string $role): int
{
    $id = (int) (get_option('adaptgo_cf7_forms', [])[$role] ?? 0);
    return $id && get_post_type($id) === 'wpcf7_contact_form' && get_post_status($id) === 'publish' ? $id : 0;
}

/* ---------- Создание форм (один раз, дальше они принадлежат админке) ---------- */
add_action('wp_loaded', function () {
    if (!class_exists('WPCF7_ContactForm') || (int) get_option('adaptgo_cf7_version', 0) >= ADAPTGO_CF7_VERSION) {
        return;
    }
    if (!wp_doing_cron() && !(is_admin() && !wp_doing_ajax() && current_user_can('manage_options'))) {
        return;
    }
    if (!add_option('adaptgo_cf7_lock', 1, '', false)) {
        return;
    }
    $forms = (array) get_option('adaptgo_cf7_forms', []);
    $make = function (string $title, string $subject, string $field, string $placeholder, string $label, bool $required, string $button, string $ok) {
        $star = ' <span class="field__req" aria-hidden="true">*</span>';
        $form = WPCF7_ContactForm::get_template(['title' => $title, 'locale' => 'ru_RU']);
        $body = '<div class="form-grid form-grid--2">' . "\n"
            . '<div class="field"><label class="field__label" for="' . $field . '-name">Ваше имя' . $star . "</label>\n"
            . '[text* your-name id:' . $field . '-name class:field__input maxlength:100 autocomplete:name placeholder "Как к вам обращаться"]</div>' . "\n"
            . '<div class="field"><label class="field__label" for="' . $field . '-phone">Телефон' . $star . "</label>\n"
            . '[tel* your-phone id:' . $field . '-phone class:field__input maxlength:30 autocomplete:tel placeholder "+7 (___) ___-__-__"]</div>' . "\n"
            . '<div class="field form-grid__full"><label class="field__label" for="' . $field . '-text">' . $label . ($required ? $star : '') . "</label>\n"
            . '[textarea' . ($required ? '*' : '') . ' your-message id:' . $field . '-text class:field__input maxlength:3000 placeholder "' . $placeholder . '"]</div>' . "\n"
            . "</div>\n"
            . '[acceptance consent class:check__input] Я согласен на обработку персональных данных и принимаю <a href="#policy" target="_blank">политику конфиденциальности</a> [/acceptance]' . "\n"
            . '[hidden product-id][hidden product-options]' . "\n"
            . '<div class="modal__submit">[submit class:btn class:btn--primary class:btn--block "' . $button . '"]</div>';
        $props = $form->get_properties();
        $props['form'] = $body;
        $props['mail'] = array_merge($props['mail'], [
            'subject' => $subject . ': [ag-product]',
            'recipient' => '[_site_admin_email]',
            'additional_headers' => '',
            'body' => "Имя: [your-name]\nТелефон: [your-phone]\n\n{$label}:\n[your-message]\n\nТовар: [ag-product]\nКод товара: [ag-sku]\nВыбрано: [product-options]\nСсылка: [ag-link]\n\nСогласие на обработку персональных данных: получено [_date] [_time]",
            'use_html' => false,
            'exclude_blank' => false,
        ]);
        $props['messages'] = array_merge($props['messages'], [
            'mail_sent_ok' => $ok,
            'mail_sent_ng' => 'Не получилось отправить. Попробуйте ещё раз или позвоните нам.',
            'validation_error' => 'Проверьте поля, отмеченные красным.',
            'spam' => 'Не получилось отправить. Позвоните нам, пожалуйста.',
            'accept_terms' => 'Нужно согласие на обработку персональных данных.',
            'invalid_required' => 'Заполните это поле.',
        ]);
        $props['additional_settings'] = 'acceptance_as_validation: on';
        $form->set_properties($props);
        return (int) $form->save();
    };
    if (empty($forms['question'])) {
        $forms['question'] = $make('Вопрос о товаре', 'Вопрос о товаре', 'q', 'Например, какой размер подойдёт', 'Вопрос', true, 'Отправить вопрос', 'Вопрос отправлен');
    }
    if (empty($forms['quote'])) {
        $forms['quote'] = $make('Индивидуальное ценовое предложение', 'Запрос цены', 'p', 'Например, сколько штук нужно и к какому сроку', 'Комментарий', false, 'Отправить запрос', 'Запрос отправлен');
    }
    if (empty($forms['order'])) {
        $forms['order'] = $make('Заявка на товар под заказ', 'Заявка под заказ', 'o', 'Например, нужный размер или срок', 'Комментарий', false, 'Отправить заявку', 'Заявка отправлена');
    }
    if (empty($forms['general'])) {
        $forms['general'] = $make('Вопрос с сайта', 'Вопрос с сайта', 'g', 'Например, какая коляска подойдёт для дома', 'Вопрос', true, 'Отправить вопрос', 'Вопрос отправлен');
        // Здесь вместо товара — откуда задали вопрос
        $form = WPCF7_ContactForm::get_instance($forms['general']);
        $props = $form->get_properties();
        $props['form'] = str_replace('[hidden product-id][hidden product-options]', '[hidden topic]', $props['form']);
        $props['mail']['subject'] = 'Вопрос с сайта: [your-name]';
        $props['mail']['body'] = "Имя: [your-name]\nТелефон: [your-phone]\n\nВопрос:\n[your-message]\n\nГде задали: [topic]\nСтраница: [_url]\n\nСогласие на обработку персональных данных: получено [_date] [_time]";
        $form->set_properties($props);
        $form->save();
    }
    update_option('adaptgo_cf7_forms', $forms, true);
    update_option('adaptgo_cf7_version', ADAPTGO_CF7_VERSION, true);

    /* Страницы «Избранное» и «Сравнение» */
    foreach (['favorites' => 'Избранное', 'compare' => 'Сравнение'] as $slug => $title) {
        if (!get_page_by_path($slug)) {
            wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug]);
        }
    }
    delete_option('adaptgo_cf7_lock');
}, 30);

/* ---------- Вывод ---------- */

// Ссылка на политику: пока страницы нет — без неё, чтобы не вести в никуда
add_filter('wpcf7_form_elements', function ($html) {
    $url = get_privacy_policy_url();
    return $url
        ? str_replace('href="#policy"', 'href="' . esc_url($url) . '"', $html)
        : preg_replace('~\s*и принимаю\s*<a href="#policy".*?</a>~us', '', $html);
});

/* ---------- Проверка ---------- */

$adaptgo_tel = function ($result, $tag) {
    $digits = preg_replace('~\D~', '', (string) wp_unslash($_POST[$tag->name] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification
    if ($digits !== '' && strlen($digits) < 11) {
        $result->invalidate($tag, 'Введите номер полностью');
    }
    return $result;
};
add_filter('wpcf7_validate_tel', $adaptgo_tel, 5, 2);
add_filter('wpcf7_validate_tel*', $adaptgo_tel, 5, 2);

// Понятные подсказки у пустых полей
add_filter('wpcf7_feedback_response', function ($response) {
    $texts = ['your-name' => 'Напишите, как к вам обращаться', 'your-phone' => 'Введите номер телефона', 'your-message' => 'Напишите, что хотите узнать'];
    foreach ($response['invalid_fields'] ?? [] as $i => $f) {
        $empty = !is_string($_POST[$f['field']] ?? null) || trim((string) $_POST[$f['field']]) === ''; // phpcs:ignore
        if ($empty && isset($texts[$f['field']])) {
            $response['invalid_fields'][$i]['message'] = $texts[$f['field']];
        }
    }
    return $response;
});

// Боты: скрытое поле и не больше 5 отправок в час с одного адреса
add_filter('wpcf7_spam', function ($spam, $submission = null) {
    if ($spam) {
        return $spam;
    }
    if (trim((string) ($_POST['ag_website'] ?? '')) !== '') { // phpcs:ignore
        return true;
    }
    $key = 'ag_cf7_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $n = (int) get_transient($key);
    set_transient($key, $n + 1, HOUR_IN_SECONDS);
    return $n >= 5;
}, 10, 2);

/* ---------- Данные о товаре в письме: берём из базы по ID, а не из браузера ---------- */
add_filter('wpcf7_special_mail_tags', function ($out, $name) {
    if (!in_array($name, ['ag-product', 'ag-sku', 'ag-link'], true)) {
        return $out;
    }
    $id = absint($_POST['product-id'] ?? 0); // phpcs:ignore
    $p = $id && function_exists('wc_get_product') ? wc_get_product($id) : null;
    if (!$p || $p->get_status() !== 'publish') {
        return '—';
    }
    return ['ag-product' => $p->get_name(), 'ag-sku' => $p->get_sku() ?: '—', 'ag-link' => $p->get_permalink()][$name];
}, 10, 2);
add_filter('wpcf7_mail_tag_replaced', function ($value, $submitted, $html, $tag) {
    return $tag && $tag->field_name() === 'product-options' && trim((string) $value) === '' ? '—' : $value;
}, 10, 4);

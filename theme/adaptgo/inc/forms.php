<?php
/**
 * Форма связи: письмо магазину. В базе сообщения не хранятся.
 */
defined('ABSPATH') || exit;

function adaptgo_feedback_handle(): void
{
    $p = wp_unslash($_POST);
    $get = fn($k) => is_scalar($p[$k] ?? '') ? trim((string) ($p[$k] ?? '')) : '';
    $fail = fn(string $m, int $code = 400) => wp_send_json_error($m, $code);

    if (!wp_verify_nonce($get('_ag'), 'ag_feedback')) {
        $fail('Страница устарела. Обновите её и отправьте ещё раз.', 403);
    }
    if ($get('website') !== '') {
        wp_send_json_success(); // поле-ловушка для ботов
    }
    $key = 'ag_fb_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $sent = (int) get_transient($key);
    if ($sent >= 5) {
        $fail('Слишком много сообщений подряд. Попробуйте через час или позвоните нам.', 429);
    }
    $name  = mb_substr(sanitize_text_field($get('fb-name')), 0, 100);
    $email = sanitize_email($get('fb-email'));
    $text  = mb_substr(sanitize_textarea_field($get('fb-message')), 0, 5000);
    if ($name === '' || $text === '' || !is_email($email)) {
        $fail('Заполните имя, e-mail и сообщение.');
    }
    if ($get('consent') === '') {
        $fail('Нужно согласие на обработку персональных данных.');
    }
    set_transient($key, $sent + 1, HOUR_IN_SECONDS);

    $body = "Имя: {$name}\nE-mail: {$email}\n";
    $product = absint($get('product'));
    if ($product && get_post_type($product) === 'product') {
        $body .= 'Товар: ' . get_the_title($product) . "\n" . get_permalink($product) . "\n";
    }
    $body .= "\n{$text}\n\nСогласие на обработку персональных данных получено: " . wp_date('d.m.Y H:i');
    $to = sanitize_email((string) adaptgo_option('email')) ?: get_option('admin_email');
    if (!wp_mail($to, 'Сообщение с сайта AdaptGo', $body, ['Reply-To: ' . $email])) {
        $fail('Не получилось отправить сообщение. Позвоните нам, пожалуйста: ' . adaptgo_phone()[0], 500);
    }
    wp_send_json_success();
}
add_action('wp_ajax_ag_feedback', 'adaptgo_feedback_handle');
add_action('wp_ajax_nopriv_ag_feedback', 'adaptgo_feedback_handle');

<?php
defined('ABSPATH') || exit;

/**
 * ИИ-консультант (АРТЕКТ): окно чата с сервера ai-demo.artect.ru (Россия, 152-ФЗ).
 *
 * Скрипт сам рисует окно, своей кнопки у него нет (data-button="none"): окно
 * открывают кнопки сайта — плавающая «Помощь с выбором», «Начать диалог» в блоке
 * #assistant и все ссылки на #assistant (main.js, initAssistant). Пока скрипт
 * не загрузился или выключен, эти ссылки ведут к блоку #assistant, как раньше.
 *
 * Тот же бот и та же база переписок и заявок, что у демо ai-demo.artect.ru/?demo=adaptgo.
 * Сервер чата пускает окно только на adaptgo.ru, *.adaptgo.ru и *.artect.ru.
 *
 * Выключить: add_filter('adaptgo_assistant_src', '__return_empty_string');
 */
function adaptgo_assistant_src(): string
{
    return (string) apply_filters('adaptgo_assistant_src', 'https://ai-demo.artect.ru/widget.js');
}

// CSP сайта (mu-plugins/adaptgo-privacy.php) пускает скрипты и кадры только с сайта
// и Яндекса — серверу чата нужно разрешение на скрипт и на кадр с окном
add_filter('adaptgo_csp', function (array $csp): array {
    $src = adaptgo_assistant_src();
    $scheme = wp_parse_url($src, PHP_URL_SCHEME);
    $host = wp_parse_url($src, PHP_URL_HOST);
    if (!$scheme || !$host) {
        return $csp;
    }
    foreach ($csp as $i => $rule) {
        if (str_starts_with($rule, 'script-src ') || str_starts_with($rule, 'frame-src ')) {
            $csp[$i] = $rule . ' ' . $scheme . '://' . $host;
        }
    }
    return $csp;
});

add_action('wp_footer', function () {
    $src = adaptgo_assistant_src();
    if ($src === '') {
        return;
    }
    printf(
        '<script src="%s" data-demo="adaptgo-site" data-color="#2D4FD6" data-label="%s" data-button="none" async></script>' . "\n",
        esc_url($src),
        esc_attr__('Помощь с выбором', 'adaptgo')
    );
}, 50);

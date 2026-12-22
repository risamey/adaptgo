<?php
/**
 * Поля текстовых страниц: О нас, Доставка, Оплата, Контакты.
 */
defined('ABSPATH') || exit;

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }
    $icons = ['choices' => [
        'user' => 'Человек', 'doc' => 'Документ', 'cert' => 'Сертификат', 'home' => 'Дом', 'tool' => 'Инструмент', 'truck' => 'Доставка',
        'settings' => 'Настройка', 'up' => 'Подъём', 'pin' => 'Метка на карте', 'access' => 'Доступная среда', 'eye' => 'Глаз',
        'shop' => 'Магазин', 'globe' => 'Онлайн', 'check' => 'Галочка',
    ]];
    $icon = fn() => ag_f('select', 'icon', 'Иконка', $icons);
    $add = function (string $slug, string $title, array $fields) {
        $page = get_page_by_path($slug);
        if ($page) {
            acf_add_local_field_group([
                'key' => 'group_ag_page_' . $slug, 'title' => $title, 'fields' => $fields,
                'location' => [[['param' => 'page', 'operator' => '==', 'value' => (string) $page->ID]]],
            ]);
        }
    };
    $rows_hint = ['instructions' => 'Каждая строка: название | значение', 'rows' => 6];

    $add('about', 'О нас', [
        ag_textarea('ab_lead', 'Вступление'), ag_textarea('ab_goal', 'Наша цель', ['rows' => 2]), ag_textarea('ab_team', 'О команде', ['rows' => 2]),
        ag_text('ab_services_title', 'Заголовок услуг'),
        ag_repeater('ab_services', 'Услуги', [$icon(), ag_text('text', 'Текст')], ['layout' => 'table']),
        ag_text('ab_shop_title', 'Заголовок ассортимента'), ag_textarea('ab_shop_items', 'Ассортимент (каждый пункт с новой строки)', ['rows' => 8]),
        ag_text('ab_hall_title', 'Заголовок выставочного зала'),
        ag_repeater('ab_hall', 'Выставочный зал', [$icon(), ag_textarea('text', 'Текст', ['rows' => 2])], ['layout' => 'table']),
        ag_text('ab_sign', 'Подпись внизу'),
    ]);
    $add('delivery', 'Доставка и сборка', [
        ag_textarea('dl_lead', 'Вступление'),
        ag_repeater('dl_cards', 'Карточки с ценами', [$icon(), ag_text('title', 'Заголовок'), ag_textarea('rows', 'Цены', $rows_hint), ag_textarea('note', 'Примечание', ['rows' => 2])]),
        ag_text('dl_promo_title', 'Плашка: заголовок'), ag_textarea('dl_promo_text', 'Плашка: текст'), ag_text('dl_promo_price', 'Плашка: цена'),
        ag_text('dl_foot', 'Сноска'),
    ]);
    $add('payment', 'Оплата', [
        ag_repeater('pm_cards', 'Способы оплаты', [$icon(), ag_text('title', 'Заголовок'), ag_textarea('items', 'Пункты (с новой строки)'), ag_textarea('chips', 'Плашки (с новой строки)')]),
        ag_text('pm_promo_title', 'Сертификат: заголовок'), ag_textarea('pm_promo_text', 'Сертификат: текст'), ag_link('pm_promo_link', 'Сертификат: кнопка'),
    ]);
    $add('contacts', 'Контакты', [
        ag_textarea('ct_hours', 'Время работы'), ag_text('ct_hours_note', 'Примечание к времени работы'),
        ag_text('ct_map_query', 'Что искать на Яндекс Карте', ['instructions' => 'Пусто — берётся адрес из «Настроек сайта»']),
        ag_textarea('ct_req', 'Реквизиты', $rows_hint), ag_textarea('ct_req_note', 'Примечание к реквизитам'),
    ]);
}, 20);

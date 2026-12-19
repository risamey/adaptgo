<?php
/**
 * Короткие конструкторы полей ACF, чтобы описания групп читались.
 * Ключ поля = 'field_ag_' . <путь>, имя = последний сегмент.
 */
defined('ABSPATH') || exit;

function ag_f(string $type, string $name, string $label, array $extra = [], string $prefix = ''): array
{
    return array_merge([
        'key'   => 'field_ag_' . ($prefix ? $prefix . '_' : '') . $name,
        'name'  => $name,
        'label' => $label,
        'type'  => $type,
    ], $extra);
}

function ag_tab(string $label, string $key): array
{
    return ['key' => 'field_ag_tab_' . $key, 'label' => $label, 'type' => 'tab', 'placement' => 'left'];
}

function ag_text(string $name, string $label, array $extra = [], string $prefix = ''): array
{
    return ag_f('text', $name, $label, $extra, $prefix);
}

function ag_textarea(string $name, string $label, array $extra = [], string $prefix = ''): array
{
    return ag_f('textarea', $name, $label, array_merge(['rows' => 3, 'new_lines' => ''], $extra), $prefix);
}

function ag_link(string $name, string $label, string $prefix = ''): array
{
    return ag_f('link', $name, $label, ['return_format' => 'array'], $prefix);
}

function ag_image(string $name, string $label, string $prefix = ''): array
{
    return ag_f('image', $name, $label, ['return_format' => 'id', 'preview_size' => 'medium', 'library' => 'all'], $prefix);
}

function ag_show(string $section): array
{
    return ag_f('true_false', $section . '_show', 'Показывать блок', ['ui' => 1, 'default_value' => 1]);
}

function ag_repeater(string $name, string $label, array $sub, array $extra = []): array
{
    foreach ($sub as &$s) {
        $s['key'] = 'field_ag_' . $name . '__' . $s['name'];
    }
    return ag_f('repeater', $name, $label, array_merge([
        'layout'       => 'block',
        'button_label' => 'Добавить',
        'sub_fields'   => $sub,
    ], $extra));
}

<?php
/**
 * Plugin Name: AdaptGo — транслит адресов и имён файлов
 * Description: Кириллица в ярлыках (адресах) и именах загружаемых файлов → латиница, по тем же правилам, что на старом сайте (щ→sh, й→j, х→h, ц→c).
 * Author: ARTECT
 */
defined('ABSPATH') || exit;

function adaptgo_translit(string $s): string
{
    static $map = null;
    if ($map === null) {
        $lower = ['а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'j',
            'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f',
            'х' => 'h', 'ц' => 'c', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sh', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya'];
        $map = $lower;
        foreach ($lower as $k => $v) {
            $map[mb_strtoupper($k)] = $v;
        }
    }
    return strtr($s, $map);
}

/**
 * Два транслитератора с разными таблицами недопустимы: ключи атрибутов не сходятся,
 * и WooCommerce бесконечно пересохраняет вариативный товар (кончается память, страница 500).
 *
 * Cyr-To-Lat переводит ключи только в админке, а на витрине — нет, и получается то же несовпадение.
 * Поэтому: если он активен, везде используем ЕГО таблицу; если нет — свою.
 */
function adaptgo_translit_any(string $s): string
{
    if (function_exists('cyr_to_lat')) {
        $main = cyr_to_lat();
        if (is_object($main) && method_exists($main, 'transliterate')) {
            return (string) $main->transliterate($s);
        }
    }
    return adaptgo_translit($s);
}

add_filter('sanitize_title', function ($title, $raw = '', $context = 'save') {
    if ($context === 'save' && preg_match('/[\x{0400}-\x{04FF}]/u', (string) $title)) {
        $title = adaptgo_translit_any((string) $title);
    }
    return $title;
}, 9, 3);

add_filter('sanitize_file_name', function ($name) {
    return preg_match('/[\x{0400}-\x{04FF}]/u', $name) ? adaptgo_translit_any($name) : $name;
}, 9);

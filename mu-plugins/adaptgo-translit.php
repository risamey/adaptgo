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

add_filter('sanitize_title', function ($title, $raw = '', $context = 'save') {
    if ($context === 'save' && preg_match('/[\x{0400}-\x{04FF}]/u', (string) $title)) {
        $title = adaptgo_translit((string) $title);
    }
    return $title;
}, 9, 3);

add_filter('sanitize_file_name', function ($name) {
    return preg_match('/[\x{0400}-\x{04FF}]/u', $name) ? adaptgo_translit($name) : $name;
}, 9);

<?php
/**
 * Главная. Всё содержимое — из полей ACF страницы «Главная» (вкладки по блокам).
 * Порядок блоков — как в макете.
 */
defined('ABSPATH') || exit;
get_header();

foreach (['hero', 'benefits', 'catalog', 'popular', 'promo', 'services', 'market', 'articles', 'faq'] as $block) {
    get_template_part('template-parts/home/' . $block);
}

get_footer();

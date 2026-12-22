<?php
/** Сравнение. Список хранится в браузере, разметку отдаёт /wp-json/adaptgo/v1/compare. */
defined('ABSPATH') || exit;
get_header(); ?>
<div class="container page-head"><?php adaptgo_breadcrumbs([['Сравнение', '']]); ?><div class="page-head__row"><h1 class="page-head__title">Сравнение товаров</h1></div></div>
<div class="saved container page-body" data-saved="compare" data-src="<?php echo esc_url(rest_url('adaptgo/v1/compare')); ?>" aria-busy="true">
  <p class="container saved__wait">Загружаем список…</p>
  <noscript><p class="container">Чтобы увидеть список, включите JavaScript.</p></noscript>
</div>
<?php get_footer();

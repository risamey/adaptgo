<?php
/** Избранное. Список хранится в браузере, разметку отдаёт /wp-json/adaptgo/v1/favorites. */
defined('ABSPATH') || exit;
get_header(); ?>
<div class="container page-head"><?php adaptgo_breadcrumbs([['Избранное', '']]); ?></div>
<div class="saved" data-saved="fav" data-src="<?php echo esc_url(rest_url('adaptgo/v1/favorites')); ?>" aria-busy="true">
  <p class="container saved__wait">Загружаем список…</p>
  <noscript><p class="container">Чтобы увидеть список, включите JavaScript.</p></noscript>
</div>
<?php get_footer();

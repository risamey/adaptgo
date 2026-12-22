<?php
defined('ABSPATH') || exit;
get_header(); ?>
<div class="container page-body">
  <div class="empty">
    <h1 class="empty__title">Страница не найдена</h1>
    <p class="empty__text">Возможно, товар сняли с продажи или адрес изменился. Поищите в каталоге или позвоните нам.</p>
    <a class="btn btn--primary" href="<?php echo adaptgo_link('catalog'); ?>">Перейти в каталог</a>
  </div>
</div>
<?php get_footer();

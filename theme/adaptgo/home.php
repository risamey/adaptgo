<?php
/** Список статей «Полезные материалы» (Настройки → Чтение → Страница записей). */
defined('ABSPATH') || exit;
$title = get_the_title((int) get_option('page_for_posts')) ?: 'Полезные материалы';
get_header(); ?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs([[$title, '']]); ?>
  <div class="page-head__row"><h1 class="page-head__title"><?php echo esc_html($title); ?></h1></div>
</div>
<div class="container page-body">
  <?php if (have_posts()) : ?>
    <div class="articles articles--page">
      <?php while (have_posts()) {
          the_post();
          get_template_part('template-parts/article-card', null, ['id' => get_the_ID(), 'tag' => 'h2', 'excerpt' => true]);
      } ?>
    </div>
    <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => 'Назад', 'next_text' => 'Дальше', 'class' => 'pages']); ?>
  <?php else : ?>
    <p>Скоро здесь появятся статьи.</p>
  <?php endif; ?>
</div>
<?php get_footer();

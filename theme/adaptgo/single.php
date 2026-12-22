<?php
/**
 * Статья («Полезные материалы»).
 */
defined('ABSPATH') || exit;
get_header();
the_post();
$list = (int) get_option('page_for_posts');
$more = get_posts(['numberposts' => 3, 'post__not_in' => [get_the_ID()], 'fields' => 'ids']);
?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs([[$list ? get_the_title($list) : 'Полезные материалы', $list ? get_permalink($list) : home_url('/#articles')], [get_the_title(), '']]); ?>
  <div class="page-head__row"><h1 class="page-head__title"><?php the_title(); ?></h1></div>
</div>
<div class="container page-body article">
  <article class="content">
    <?php the_post_thumbnail('large', ['class' => 'article__cover', 'alt' => '', 'loading' => 'eager']); ?>
    <?php the_content(); ?>
  </article>
  <aside class="article__side">
    <div class="article__help">
      <p class="article__side-title">Остались вопросы?</p>
      <p>Расскажите, для кого подбираете средство реабилитации, — поможем разобраться.</p>
      <a class="btn btn--primary btn--block" href="<?php echo adaptgo_link('contacts', '#feedback'); ?>">Задать вопрос</a>
    </div>
    <?php if ($more) : ?>
      <nav class="article__more" aria-label="Другие статьи">
        <p class="article__side-title">Читайте также</p>
        <?php foreach ($more as $id) : ?><a class="article__more-link" href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo get_the_post_thumbnail($id, 'thumbnail', ['alt' => '', 'loading' => 'lazy']); ?><span><?php echo esc_html(get_the_title($id)); ?></span></a><?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </aside>
</div>
<?php get_footer();

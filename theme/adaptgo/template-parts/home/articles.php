<?php
defined('ABSPATH') || exit;

if (!adaptgo_home_show('articles')) {
    return;
}
$ids = adaptgo_home('articles_posts', []);
if (!$ids) {
    $ids = get_posts(['post_type' => 'post', 'numberposts' => 3, 'fields' => 'ids']);
}
if (!$ids) {
    return; // записей ещё нет — блок не показываем
}
?>
<section class="section container" id="articles" aria-labelledby="articles-title">
  <div class="section__head">
    <h2 class="section__title" id="articles-title"><?php echo esc_html(adaptgo_home('articles_title', 'Полезные материалы')); ?></h2>
    <a class="section__link" href="#faq">Вопросы и ответы<?php echo adaptgo_icon('arrow-up-right'); ?></a>
  </div>
  <div class="articles">
    <?php foreach ($ids as $id) : ?>
      <article class="article-card">
        <?php if (has_post_thumbnail($id)) : ?>
          <div class="article-card__media"><?php echo get_the_post_thumbnail($id, 'medium_large', ['alt' => '', 'loading' => 'lazy']); ?></div>
        <?php endif; ?>
        <h3 class="article-card__title"><a href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html(get_the_title($id)); ?></a></h3>
        <span class="link article-card__link" aria-hidden="true">Читать<?php echo adaptgo_icon('arrow-up-right'); ?></span>
      </article>
    <?php endforeach; ?>
  </div>
</section>

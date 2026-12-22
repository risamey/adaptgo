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
    <a class="section__link" href="<?php echo adaptgo_link('articles'); ?>">Все материалы<?php echo adaptgo_icon('arrow-up-right'); ?></a>
  </div>
  <div class="articles">
    <?php foreach ($ids as $id) {
        get_template_part('template-parts/article-card', null, ['id' => $id]);
    } ?>
  </div>
</section>

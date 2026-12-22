<?php
/**
 * Статья («Полезные материалы»).
 */
defined('ABSPATH') || exit;
get_header();
the_post();
?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs([[get_the_title(), '']]); ?>
  <div class="page-head__row"><h1 class="page-head__title"><?php the_title(); ?></h1></div>
</div>
<div class="container page-body"><article class="content"><?php the_post_thumbnail('large'); ?><?php the_content(); ?></article></div>
<?php get_footer();

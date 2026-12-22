<?php
/** Карточка статьи. Аргументы: id, tag (h2|h3), excerpt. */
defined('ABSPATH') || exit;
$id = (int) $args['id'];
$tag = ($args['tag'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
?>
<article class="article-card">
  <?php if (has_post_thumbnail($id)) : ?>
    <div class="article-card__media"><?php echo get_the_post_thumbnail($id, 'medium_large', ['alt' => '', 'loading' => 'lazy']); ?></div>
  <?php endif; ?>
  <<?php echo $tag; ?> class="article-card__title"><a href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html(get_the_title($id)); ?></a></<?php echo $tag; ?>>
  <?php if (!empty($args['excerpt']) && has_excerpt($id)) : ?><p class="article-card__text"><?php echo esc_html(get_the_excerpt($id)); ?></p><?php endif; ?>
  <span class="link article-card__link" aria-hidden="true">Читать<?php echo adaptgo_icon('arrow-up-right'); ?></span>
</article>

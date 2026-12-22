<?php
defined('ABSPATH') || exit;

$items = adaptgo_home_show('benefits') ? adaptgo_home('benefits', []) : [];
if (!$items) {
    return;
}
?>
<div class="container benefits">
  <?php foreach ($items as $i => $b) : ?><a class="benefit" href="<?php echo esc_url(adaptgo_own_url($b['url'] ?: '#')); ?>" data-reveal style="--reveal-delay: <?php echo esc_attr(($i % 3) * 0.06); ?>s"><span><span class="benefit__title"><?php echo esc_html($b['title']); ?></span><span class="benefit__text"><?php echo esc_html($b['text']); ?></span></span><span class="icon-chip benefit__arrow"><?php echo adaptgo_icon('arrow'); ?></span></a><?php endforeach; ?>
</div>

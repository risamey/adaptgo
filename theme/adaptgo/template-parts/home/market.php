<?php
defined('ABSPATH') || exit;

if (!adaptgo_home_show('market') || !adaptgo_home('market_title')) {
    return;
}
$steps = adaptgo_lines(adaptgo_home('market_steps', ''));
?>
<section class="section container" aria-labelledby="market-title">
  <div class="market">
    <span class="market__deco" aria-hidden="true"><?php echo adaptgo_icon('wheel'); ?></span>
    <div class="market__content" data-reveal>
      <h2 class="market__title" id="market-title"><?php echo esc_html(adaptgo_home('market_title')); ?></h2>
      <p class="market__text"><?php echo esc_html(adaptgo_home('market_text', '')); ?></p>
      <div class="market__actions">
        <?php
        echo adaptgo_btn(adaptgo_home('market_link_primary'), 'btn btn--primary');
        echo adaptgo_btn(adaptgo_home('market_link_secondary'), 'btn btn--outline-dark', '');
        ?>
      </div>
    </div>
    <?php if ($steps) : ?>
      <ol class="steps">
        <?php foreach ($steps as $i => $step) : ?>
          <li class="steps__item" data-reveal style="--reveal-delay: <?php echo esc_attr($i * 0.1); ?>s"><span class="steps__dot" aria-hidden="true"></span><span class="steps__num" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span><span class="steps__label"><?php echo esc_html($step); ?></span></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </div>
</section>

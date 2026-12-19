<?php
/**
 * Блоки «Частые вопросы» и «О компании».
 */
defined('ABSPATH') || exit;

$items = adaptgo_home_show('faq') ? adaptgo_home('faq_items', []) : [];
if ($items) : ?>
<section class="section container" id="faq" aria-labelledby="faq-title">
  <div class="faq">
    <div class="faq__intro">
      <h2 class="section__title" id="faq-title"><?php echo esc_html(adaptgo_home('faq_title', 'Частые вопросы')); ?></h2>
      <?php if ($text = adaptgo_home('faq_text')) : ?><p><?php echo esc_html($text); ?></p><?php endif; ?>
      <?php echo adaptgo_btn(adaptgo_home('faq_link'), 'btn btn--primary btn--sm', ''); ?>
    </div>
    <div class="accordion">
      <?php foreach ($items as $q) : ?>
        <details class="accordion__item" data-accordion>
          <summary class="accordion__summary"><?php echo esc_html($q['question']); ?><span class="accordion__plus" aria-hidden="true"><?php echo adaptgo_icon('plus'); ?></span></summary>
          <div class="accordion__content"><div class="accordion__answer"><?php echo wp_kses_post($q['answer']); ?></div></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif;

if (adaptgo_home_show('about') && adaptgo_home('about_title')) : ?>
<section class="section container" aria-labelledby="about-title">
  <div class="about-company" data-reveal>
    <h2 class="section__title" id="about-title"><?php echo esc_html(adaptgo_home('about_title')); ?></h2>
    <div class="about-company__body">
      <?php echo wp_kses_post(adaptgo_home('about_text', '')); ?>
      <?php if ($links = adaptgo_home('about_links', [])) : ?>
        <div class="about-company__links">
          <?php foreach ($links as $l) {
              echo adaptgo_btn($l['link'] ?? null, 'link', 'arrow-up-right', 'icon');
          } ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif;

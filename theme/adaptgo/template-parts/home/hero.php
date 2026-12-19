<?php
defined('ABSPATH') || exit;

$slides = adaptgo_home('hero_slides', []);
if (!$slides) {
    return;
}
?>
<section class="hero" aria-roledescription="карусель" aria-label="Акции и предложения">
  <div class="swiper hero__swiper" data-hero>
    <div class="swiper-wrapper">
      <?php foreach ($slides as $i => $s) : ?>
        <div class="swiper-slide hero__slide">
          <div class="container hero__inner">
            <div class="hero__content" data-swiper-parallax="-120" data-swiper-parallax-opacity="0">
              <?php if (!empty($s['badge'])) : ?>
                <span class="badge badge--white"><?php echo esc_html($s['badge']); ?></span>
              <?php endif; ?>
              <?php if ($i === 0) : ?>
                <h1 class="hero__title"><?php echo esc_html($s['title']); ?></h1>
              <?php else : ?>
                <p class="hero__title" role="heading" aria-level="2"><?php echo esc_html($s['title']); ?></p>
              <?php endif; ?>
              <?php if (!empty($s['text'])) : ?>
                <p class="hero__text"><?php echo esc_html($s['text']); ?></p>
              <?php endif; ?>
              <div class="hero__actions">
                <?php
                echo adaptgo_btn($s['btn_primary'] ?? null, 'btn btn--white');
                echo adaptgo_btn($s['btn_secondary'] ?? null, 'btn btn--glass', '');
                ?>
              </div>
            </div>

            <?php $media = $s['media'] ?? 'image'; ?>
            <?php if ($media === 'image' && !empty($s['image'])) : ?>
              <div class="hero__media" data-swiper-parallax="-260" data-swiper-parallax-scale="0.92">
                <span class="hero__glow" aria-hidden="true"></span>
                <?php
                echo wp_get_attachment_image((int) $s['image'], 'large', false, [
                    'class'         => 'hero__image',
                    'loading'       => $i === 0 ? 'eager' : 'lazy',
                    'fetchpriority' => $i === 0 ? 'high' : 'auto',
                ]);
                ?>
              </div>
            <?php elseif ($media === 'cert') : ?>
              <div class="hero__media" data-swiper-parallax="-260" aria-hidden="true">
                <span class="hero__glow"></span>
                <div class="hero-art">
                  <div class="hero-art__card hero-art__card--back"></div>
                  <div class="hero-art__card">
                    <p class="hero-art__title">Электронный<br>сертификат</p>
                    <div class="hero-art__row"><span class="hero-art__bar"></span><span class="hero-art__label">ТСР</span></div>
                  </div>
                </div>
              </div>
            <?php elseif ($media === 'steps') : ?>
              <div class="hero__media" data-swiper-parallax="-260" aria-hidden="true">
                <span class="hero__glow"></span>
                <ol class="hero-steps">
                  <?php foreach (adaptgo_lines($s['steps'] ?? '') as $n => $step) : ?>
                    <li class="hero-steps__item"><span class="hero-steps__num"><?php echo esc_html(sprintf('%02d', $n + 1)); ?></span><?php echo esc_html($step); ?></li>
                  <?php endforeach; ?>
                </ol>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="container hero__pagination" data-hero-pagination></div>
  </div>
</section>

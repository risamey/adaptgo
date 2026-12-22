<?php
/**
 * Блоки «Услуги» и «Производители».
 */
defined('ABSPATH') || exit;

$services = adaptgo_home_show('services') ? adaptgo_home('services', []) : [];
if ($services) : ?>
<section class="section container" aria-labelledby="services-title">
  <div class="section__head"><h2 class="section__title" id="services-title"><?php echo esc_html(adaptgo_home('services_title', 'Услуги AdaptGo')); ?></h2></div>
  <div class="services">
    <?php foreach ($services as $i => $s) : ?>
      <article class="service-card" data-reveal style="--reveal-delay: <?php echo esc_attr(($i % 3) * 0.06); ?>s">
        <h3 class="service-card__title"><?php echo esc_html($s['title']); ?></h3>
        <?php if (!empty($s['text'])) : ?><p class="service-card__text"><?php echo esc_html($s['text']); ?></p><?php endif; ?>
        <?php echo adaptgo_btn($s['link'] ?? null, 'link service-card__link', 'arrow-up-right', 'icon'); ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif;

$brands = adaptgo_home_show('brands') ? adaptgo_home('brands', []) : [];
if ($brands) : ?>
<section class="section container" aria-labelledby="brands-title">
  <div class="section__head"><h2 class="section__title" id="brands-title"><?php echo esc_html(adaptgo_home('brands_title', 'Производители')); ?></h2></div>
  <ul class="brands">
    <?php foreach ($brands as $b) :
        if (empty($b['logo'])) {
            continue;
        }
        $img = wp_get_attachment_image((int) $b['logo'], 'medium', false, ['alt' => $b['name'] ?? '', 'loading' => 'lazy']); ?>
      <li>
        <?php if (!empty($b['url'])) : ?>
          <a class="brand-card" href="<?php echo esc_url(adaptgo_own_url($b['url'])); ?>" aria-label="Товары <?php echo esc_attr($b['name'] ?? ''); ?>"><?php echo $img; ?></a>
        <?php else : ?>
          <span class="brand-card"><?php echo $img; ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif;

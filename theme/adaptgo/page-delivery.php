<?php
/** Доставка и сборка. Поля: Страницы → Услуги по доставке и сборке. */
defined('ABSPATH') || exit;
get_header();
the_post();
$id = get_the_ID();
$g = fn(string $k, $d = '') => function_exists('get_field') && ($v = get_field($k, $id)) ? $v : $d;
?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs([[get_the_title(), '']]); ?>
  <div class="page-head__row"><h1 class="page-head__title"><?php the_title(); ?></h1></div>
  <?php if ($g('dl_lead')) : ?><p class="page-head__lead"><?php echo esc_html($g('dl_lead')); ?></p><?php endif; ?>
</div>
<div class="container price-cards">
  <?php foreach ($g('dl_cards', []) as $c) : ?>
    <section class="price-card" data-reveal>
      <div class="price-card__head"><span class="icon-chip"><?php echo adaptgo_icon($c['icon'] ?: 'truck'); ?></span><h2 class="price-card__title"><?php echo esc_html($c['title']); ?></h2></div>
      <dl class="price-list">
        <?php foreach (adaptgo_lines($c['rows']) as $r) :
            [$k, $v] = array_map('trim', explode('|', $r, 2)) + [1 => '']; ?><div class="price-list__row"><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div><?php endforeach; ?>
      </dl>
      <?php if (!empty($c['note'])) : ?><p class="note"><?php echo adaptgo_icon('info'); ?><span><?php echo esc_html($c['note']); ?></span></p><?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>
<?php if ($g('dl_promo_title')) : ?>
<div class="container section section--tight">
  <div class="promo-band" data-reveal>
    <span class="icon-chip icon-chip--glass icon-chip--lg"><?php echo adaptgo_icon('home'); ?></span>
    <div><h2 class="promo-band__title"><?php echo esc_html($g('dl_promo_title')); ?></h2><p class="promo-band__text"><?php echo esc_html($g('dl_promo_text')); ?></p></div>
    <p class="promo-band__price"><?php echo esc_html($g('dl_promo_price')); ?></p>
  </div>
  <?php if ($g('dl_foot')) : ?><p class="footnote footnote--gap"><?php echo esc_html($g('dl_foot')); ?></p><?php endif; ?>
</div>
<?php endif;
if (trim(get_the_content())) : ?><div class="container section section--tight"><div class="content"><?php the_content(); ?></div></div><?php endif;
get_footer();

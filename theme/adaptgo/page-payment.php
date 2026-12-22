<?php
/** Оплата. Поля: Страницы → Оплата. */
defined('ABSPATH') || exit;
get_header();
the_post();
$id = get_the_ID();
$g = fn(string $k, $d = '') => function_exists('get_field') && ($v = get_field($k, $id)) ? $v : $d;
?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs([[get_the_title(), '']]); ?>
  <div class="page-head__row"><h1 class="page-head__title"><?php the_title(); ?></h1></div>
</div>
<div class="container pay-cards">
  <?php foreach ($g('pm_cards', []) as $c) : ?>
    <section class="pay-card" data-reveal>
      <div class="pay-card__head"><span class="icon-chip icon-chip--lg"><?php echo adaptgo_icon($c['icon'] ?: 'shop'); ?></span><h2 class="pay-card__title"><?php echo esc_html($c['title']); ?></h2></div>
      <ul class="check-list"><?php foreach (adaptgo_lines($c['items']) as $t) : ?><li class="check-list__item"><?php echo adaptgo_icon('check'); ?><span><?php echo esc_html($t); ?></span></li><?php endforeach; ?></ul>
      <ul class="chips"><?php foreach (adaptgo_lines($c['chips']) as $t) : ?><li class="chip"><?php echo esc_html($t); ?></li><?php endforeach; ?></ul>
    </section>
  <?php endforeach; ?>
</div>
<?php if ($g('pm_promo_title')) : ?>
<div class="container section section--tight">
  <div class="promo-band promo-band--tint" data-reveal>
    <span class="icon-chip icon-chip--white icon-chip--lg"><?php echo adaptgo_icon('cert'); ?></span>
    <div><h2 class="promo-band__title"><?php echo esc_html($g('pm_promo_title')); ?></h2><p class="promo-band__text"><?php echo esc_html($g('pm_promo_text')); ?></p></div>
    <?php echo adaptgo_btn($g('pm_promo_link', null), 'btn btn--primary btn--wrap', ''); ?>
  </div>
</div>
<?php endif;
if (trim(get_the_content())) : ?><div class="container section section--tight"><div class="content"><?php the_content(); ?></div></div><?php endif;
get_footer();

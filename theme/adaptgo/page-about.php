<?php
/** О нас. Поля: Страницы → О нас. */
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
<?php if ($g('ab_lead')) : ?>
<div class="container section section--tight">
  <div class="about-hero" data-reveal>
    <p class="about-hero__lead"><?php echo esc_html($g('ab_lead')); ?></p>
    <div class="about-hero__side">
      <?php if ($g('ab_goal')) : ?><div class="about-hero__goal"><p class="about-hero__goal-label">Наша цель</p><p class="about-hero__goal-text"><?php echo esc_html($g('ab_goal')); ?></p></div><?php endif; ?>
      <?php if ($g('ab_team')) : ?><div class="about-hero__team"><?php echo adaptgo_icon('access'); ?><p><?php echo esc_html($g('ab_team')); ?></p></div><?php endif; ?>
    </div>
  </div>
</div>
<?php endif;
if ($list = $g('ab_services', [])) : ?>
<section class="section container" id="services" aria-labelledby="svc-title">
  <div class="section__head"><h2 class="section__title" id="svc-title"><?php echo esc_html($g('ab_services_title', 'Наши услуги')); ?></h2></div>
  <ul class="tile-grid">
    <?php foreach ($list as $i => $s) : ?><li class="tile" data-reveal style="--reveal-delay: <?php echo esc_attr(($i % 4) * 0.05); ?>s"><span class="icon-chip"><?php echo adaptgo_icon($s['icon'] ?: 'check'); ?></span><p class="tile__text"><?php echo esc_html($s['text']); ?></p></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<section class="section container split">
  <?php if ($items = adaptgo_lines($g('ab_shop_items'))) : ?>
  <div class="split__card" data-reveal>
    <h2 class="split__title"><?php echo esc_html($g('ab_shop_title')); ?></h2>
    <ul class="check-list"><?php foreach ($items as $t) : ?><li class="check-list__item"><?php echo adaptgo_icon('check'); ?><span><?php echo esc_html($t); ?></span></li><?php endforeach; ?></ul>
    <a class="btn btn--primary" href="<?php echo adaptgo_link('catalog'); ?>">Перейти в каталог</a>
  </div>
  <?php endif;
  if ($hall = $g('ab_hall', [])) : ?>
  <div class="split__card split__card--tint" data-reveal style="--reveal-delay: 0.08s">
    <h2 class="split__title"><?php echo esc_html($g('ab_hall_title', 'Выставочный зал')); ?></h2>
    <ul class="feature-list">
      <?php foreach ($hall as $i => $h) : ?><li class="feature-list__item"><span class="icon-chip icon-chip--white"><?php echo adaptgo_icon($h['icon'] ?: 'check'); ?></span><p><?php echo $i ? esc_html($h['text']) : '<strong>' . esc_html($h['text']) . '</strong>'; ?></p></li><?php endforeach; ?>
    </ul>
    <?php [$phone, $href] = adaptgo_phone(); $mobile = adaptgo_option('mobile'); $chat = adaptgo_option('telegram_url') ?: adaptgo_option('whatsapp_url'); ?>
    <div class="callout">
      <div><p class="callout__label">Заказ онлайн, по телефону или в мессенджерах</p><p class="callout__value"><?php echo esc_html($mobile ?: $phone); ?></p></div>
      <a class="btn btn--light btn--sm" href="<?php echo esc_url($chat ?: $href, ['http', 'https', 'tel']); ?>"><?php echo $chat ? 'Написать' : 'Позвонить'; ?></a>
    </div>
  </div>
  <?php endif; ?>
</section>
<?php if (trim(get_the_content())) : ?><div class="container section section--tight"><div class="content"><?php the_content(); ?></div></div><?php endif; ?>
<?php if ($g('ab_sign')) : ?><div class="container"><p class="signature"><?php echo esc_html($g('ab_sign')); ?></p></div><?php endif;
get_footer();

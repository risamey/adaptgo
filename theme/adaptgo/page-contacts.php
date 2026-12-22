<?php
/** Контакты. Поля: Страницы → Контакты и «Настройки сайта». */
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
<?php
[$phone, $href] = adaptgo_phone();
$address = (string) adaptgo_option('address');
$wa = adaptgo_option('whatsapp_url');
$tg = adaptgo_option('telegram_url');
$policy = get_privacy_policy_url();
$product = absint(is_scalar($_GET['product'] ?? 0) ? ($_GET['product'] ?? 0) : 0);
$product = $product && get_post_type($product) === 'product' && get_post_status($product) === 'publish' ? $product : 0;
?>
<div class="container info-cards">
  <?php if ($address) : ?><section class="info-card" data-reveal><span class="icon-chip"><?php echo adaptgo_icon('pin'); ?></span><h2 class="info-card__title">Адрес</h2><p class="info-card__text"><?php echo nl2br(esc_html($address)); ?></p><p class="info-card__note">Магазин технических средств реабилитации</p></section><?php endif; ?>
  <?php if ($g('ct_hours')) : ?><section class="info-card" data-reveal style="--reveal-delay: 0.06s"><span class="icon-chip"><?php echo adaptgo_icon('clock'); ?></span><h2 class="info-card__title">Время работы</h2><p class="info-card__text"><?php echo nl2br(esc_html($g('ct_hours'))); ?></p><?php if ($g('ct_hours_note')) : ?><p class="info-card__note"><?php echo esc_html($g('ct_hours_note')); ?></p><?php endif; ?></section><?php endif; ?>
  <section class="info-card" data-reveal style="--reveal-delay: 0.12s"><span class="icon-chip"><?php echo adaptgo_icon('phone'); ?></span><h2 class="info-card__title">Телефон и мессенджеры</h2>
    <a class="info-card__phone" href="<?php echo esc_attr($href); ?>"><?php echo esc_html($phone); ?></a>
    <?php if ($m = adaptgo_option('messengers')) : ?><p class="info-card__note"><?php echo esc_html($m); ?></p><?php endif; ?>
    <?php if ($wa || $tg) : ?><div class="chips"><?php if ($wa) : ?><a class="btn btn--light btn--sm" href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?><?php if ($tg) : ?><a class="btn btn--light btn--sm" href="<?php echo esc_url($tg); ?>" target="_blank" rel="noopener">Telegram</a><?php endif; ?></div><?php endif; ?>
  </section>
</div>
<?php if ($address) : ?>
<div class="container section section--tight"><div class="map"><iframe class="map__frame" src="<?php echo esc_url('https://yandex.ru/map-widget/v1/?mode=search&z=16&text=' . rawurlencode($g('ct_map_query', $address))); ?>" title="AdaptGo на карте" loading="lazy" allowfullscreen></iframe></div></div>
<?php endif; ?>
<div class="container section section--tight contact-grid">
  <form class="form-card" id="feedback" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" method="post" data-feedback novalidate>
    <h2 class="form-card__title">Форма связи</h2>
    <p class="form-card__status" role="status">Спасибо! Сообщение отправлено.</p>
    <?php if ($product) : ?><p class="note"><?php echo adaptgo_icon('info'); ?><span>Вопрос о товаре: <?php echo esc_html(get_the_title($product)); ?></span></p><input type="hidden" name="product" value="<?php echo $product; ?>"><?php endif; ?>
    <input type="hidden" name="action" value="ag_feedback"><?php echo '<input type="hidden" name="_ag" value="' . esc_attr(wp_create_nonce('ag_feedback')) . '">'; ?>
    <div class="visually-hidden" aria-hidden="true"><label>Не заполняйте это поле<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="form-grid form-grid--2">
      <div class="field"><label class="field__label" for="f-fb-name">Ваше имя <span class="field__req" aria-hidden="true">*</span></label><input class="field__input" id="f-fb-name" name="fb-name" type="text" required maxlength="100" autocomplete="name"></div>
      <div class="field"><label class="field__label" for="f-fb-email">E-mail для связи <span class="field__req" aria-hidden="true">*</span></label><input class="field__input" id="f-fb-email" name="fb-email" type="email" required autocomplete="email"></div>
      <div class="field form-grid__full"><label class="field__label" for="f-fb-message">Сообщение <span class="field__req" aria-hidden="true">*</span></label><textarea class="field__input" id="f-fb-message" name="fb-message" required maxlength="5000"></textarea></div>
    </div>
    <label class="check check--muted"><input class="check__input" type="checkbox" name="consent" value="1" required><span class="check__box"></span><span class="check__text">Я согласен на обработку персональных данных<?php if ($policy) : ?> и принимаю <a href="<?php echo esc_url($policy); ?>" target="_blank">политику конфиденциальности</a><?php endif; ?></span></label>
    <p class="form-card__error" role="alert" hidden></p>
    <div><button class="btn btn--primary" type="submit">Отправить сообщение</button></div>
  </form>
  <?php if ($req = adaptgo_lines($g('ct_req'))) : ?>
  <section class="requisites" id="requisites" aria-labelledby="req-title">
    <h2 class="requisites__title" id="req-title">Реквизиты</h2>
    <dl class="props"><?php foreach ($req as $r) : [$k, $v] = array_map('trim', explode('|', $r, 2)) + [1 => '']; ?><div class="props__row"><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div><?php endforeach; ?></dl>
    <?php if ($g('ct_req_note')) : ?><p class="requisites__note"><?php echo nl2br(esc_html($g('ct_req_note'))); ?></p><?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php get_footer();

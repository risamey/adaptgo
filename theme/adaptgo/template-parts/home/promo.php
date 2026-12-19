<?php
/**
 * Блоки «Сертификат» и «ИИ-консультант».
 */
defined('ABSPATH') || exit;

if (adaptgo_home_show('cert') && adaptgo_home('cert_title')) : ?>
<section class="section container" id="cert" aria-labelledby="cert-title">
  <div class="cert-promo" data-reveal>
    <div class="cert-promo__content">
      <h2 class="section__title" id="cert-title"><?php echo esc_html(adaptgo_home('cert_title')); ?></h2>
      <p class="cert-promo__text"><?php echo esc_html(adaptgo_home('cert_text', '')); ?></p>
      <?php echo adaptgo_btn(adaptgo_home('cert_link'), 'btn btn--primary'); ?>
    </div>
    <div class="cert-promo__visual" aria-hidden="true">
      <div class="cert-card">
        <p class="cert-card__title">Электронный<br>сертификат</p>
        <div class="cert-card__row"><span class="cert-card__bar"></span><span class="cert-card__label">ТСР</span></div>
      </div>
    </div>
  </div>
</section>
<?php endif;

if (adaptgo_home_show('assistant') && adaptgo_home('assistant_title')) : ?>
<section class="section container" id="assistant" aria-labelledby="assistant-title">
  <div class="assistant">
    <div class="assistant__content" data-reveal>
      <h2 class="assistant__title" id="assistant-title"><?php echo esc_html(adaptgo_home('assistant_title')); ?></h2>
      <p class="assistant__text"><?php echo esc_html(adaptgo_home('assistant_text', '')); ?></p>
      <?php echo adaptgo_btn(adaptgo_home('assistant_link'), 'btn btn--primary'); ?>
    </div>
    <div class="assistant__stage">
      <div class="chat is-staged" data-chat>
        <div class="chat__head">
          <span class="icon-chip chat__avatar"><?php echo adaptgo_icon('chat'); ?></span>
          <div>
            <p class="chat__name">Помощник AdaptGo</p>
            <p class="chat__role">ИИ-консультант</p>
          </div>
        </div>
        <div class="chat__log" role="group" aria-label="Пример диалога">
          <p class="chat__msg chat__msg--bot">Здравствуйте! Помогу найти подходящее средство реабилитации.</p>
          <p class="chat__msg chat__msg--user">Какие коляски удобно брать с собой в машину?</p>
          <p class="chat__msg chat__msg--bot">Давайте сравним складные модели. Что важнее — небольшой вес или компактные размеры?</p>
        </div>
        <form class="chat__form" action="#" onsubmit="return false;">
          <label class="visually-hidden" for="chat-msg">Сообщение консультанту</label>
          <input class="chat__input" id="chat-msg" type="text" placeholder="Напишите сообщение…">
          <button class="icon-btn icon-btn--primary chat__send" type="submit" aria-label="Отправить"><?php echo adaptgo_icon('send'); ?></button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php endif;

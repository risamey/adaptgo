<?php
/**
 * Главная. Этап 1: разметка перенесена из вёрстки как есть (статичные данные).
 * Динамика (слайды, категории, популярные товары, статьи, FAQ) — следующие этапы, см. PROGRESS.md.
 */
defined('ABSPATH') || exit;
get_header();
?>

      <section class="hero" aria-roledescription="карусель" aria-label="Акции и предложения">
        <div class="swiper hero__swiper" data-hero>
          <div class="swiper-wrapper">
            <div class="swiper-slide hero__slide">
              <div class="container hero__inner">
                <div class="hero__content" data-swiper-parallax="-120" data-swiper-parallax-opacity="0">
                  <span class="badge badge--white">Акция до 31 декабря</span>
                  <h1 class="hero__title">Скидка до 6 500 ₽ на вертикализатор RTX18</h1>
                  <p class="hero__text">
                    5 000 ₽ на 1 и 2 размер, 6 500 ₽ на 3 размер. Доставка и сборка по Нижнему Новгороду и области.
                  </p>
                  <div class="hero__actions">
                    <a class="btn btn--white" href="<?php echo adaptgo_link('catalog'); ?>"
                      >Подробнее об акции<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
                    ></a>
                    <a class="btn btn--glass" href="<?php echo adaptgo_link('contacts', '#feedback'); ?>">Задать вопрос</a>
                  </div>
                </div>
                <div class="hero__media" data-swiper-parallax="-260" data-swiper-parallax-scale="0.92">
                  <span class="hero__glow" aria-hidden="true"></span>
                  <img
                    class="hero__image"
                    src="<?php echo adaptgo_asset('img/hero/rtx18.png'); ?>"
                    alt="Вертикализатор RTX18"
                    fetchpriority="high"
                    width="563"
                    height="773"
                  />
                </div>
              </div>
            </div>
            <div class="swiper-slide hero__slide">
              <div class="container hero__inner">
                <div class="hero__content" data-swiper-parallax="-120" data-swiper-parallax-opacity="0">
                  <span class="badge badge--white">Электронный сертификат</span>
                  <p class="hero__title" role="heading" aria-level="2">Приобретение ТСР по электронному сертификату</p>
                  <p class="hero__text">
                    Узнайте, какие средства реабилитации можно приобрести по электронному сертификату и как оформить
                    покупку в AdaptGo.
                  </p>
                  <div class="hero__actions">
                    <a class="btn btn--white" href="#"
                      >Подробнее<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
                    ></a>
                  </div>
                </div>
                <div class="hero__media" data-swiper-parallax="-260" aria-hidden="true">
                  <span class="hero__glow"></span>
                  <div class="hero-art">
                    <div class="hero-art__card hero-art__card--back"></div>
                    <div class="hero-art__card">
                      <p class="hero-art__title">Электронный<br />сертификат</p>
                      <div class="hero-art__row">
                        <span class="hero-art__bar"></span><span class="hero-art__label">ТСР</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="swiper-slide hero__slide">
              <div class="container hero__inner">
                <div class="hero__content" data-swiper-parallax="-120" data-swiper-parallax-opacity="0">
                  <span class="badge badge--white">Маркетплейс б/у</span>
                  <p class="hero__title" role="heading" aria-level="2">Маркетплейс б/у ТСР</p>
                  <p class="hero__text">
                    Продайте средство реабилитации, которое больше не нужно, или найдите подходящее среди объявлений
                    других пользователей.
                  </p>
                  <div class="hero__actions">
                    <a class="btn btn--white" href="#"
                      >Разместить объявление<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
                    ></a>
                    <a class="btn btn--glass" href="#">Смотреть объявления</a>
                  </div>
                </div>
                <div class="hero__media" data-swiper-parallax="-260" aria-hidden="true">
                  <span class="hero__glow"></span>
                  <ol class="hero-steps">
                    <li class="hero-steps__item"><span class="hero-steps__num">01</span>Разместите объявление</li>
                    <li class="hero-steps__item"><span class="hero-steps__num">02</span>Проверка объявления</li>
                    <li class="hero-steps__item"><span class="hero-steps__num">03</span>Договоритесь о сделке</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>
          <div class="container hero__pagination" data-hero-pagination></div>
        </div>
      </section>

      <div class="container benefits">
        <a class="benefit" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0s"
          ><span
            ><span class="benefit__title">Большой каталог ТСР</span
            ><span class="benefit__text">Все направления в одном месте</span></span
          ><span class="icon-chip benefit__arrow"
            ><svg class="icon" aria-hidden="true"><use href="#i-arrow" /></svg></span></a
        ><a class="benefit" href="#assistant" data-reveal style="--reveal-delay: 0.06s"
          ><span
            ><span class="benefit__title">Помощь с подбором</span
            ><span class="benefit__text">Разберёмся в характеристиках</span></span
          ><span class="icon-chip benefit__arrow"
            ><svg class="icon" aria-hidden="true"><use href="#i-arrow" /></svg></span></a
        ><a class="benefit" href="#cert" data-reveal style="--reveal-delay: 0.12s"
          ><span
            ><span class="benefit__title">Электронный сертификат</span
            ><span class="benefit__text">Приобретение ТСР по сертификату</span></span
          ><span class="icon-chip benefit__arrow"
            ><svg class="icon" aria-hidden="true"><use href="#i-arrow" /></svg></span
        ></a>
      </div>

      <section class="section container" aria-labelledby="catalog-title">
        <div class="section__head">
          <h2 class="section__title" id="catalog-title">Каталог</h2>
          <a class="section__link" href="<?php echo adaptgo_link('catalog'); ?>"
            >Показать все категории<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
          ></a>
        </div>
        <div class="categories">
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0s">
            <span class="category-card__title">Товары для слабовидящих</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/visually-impaired.jpg'); ?>" alt="" loading="lazy" width="480" height="320"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.06s">
            <span class="category-card__title">ТСР — региональный перечень Нижегородской области</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/regional-list.jpg'); ?>" alt="" loading="lazy" width="480" height="632"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.12s">
            <span class="category-card__title">Кресло-коляски с ручным приводом</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/wheelchairs-manual.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0s">
            <span class="category-card__title">Кресло-коляски с дополнительными поддержками (ДЦП)</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/wheelchairs-cp.jpg'); ?>" alt="" loading="lazy" width="480" height="536"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.06s">
            <span class="category-card__title">Кресло-коляски активного типа</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/wheelchairs-active.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.12s">
            <span class="category-card__title">Кресло-коляски с электроприводом</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/wheelchairs-electric.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0s">
            <span class="category-card__title">Трости и костыли</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/canes-crutches.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.06s">
            <span class="category-card__title">Функциональные опоры, вертикализаторы</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/standing-frames.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.12s">
            <span class="category-card__title">Ортопедические изделия</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/orthopedic.png'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0s">
            <span class="category-card__title">Коляски и стулья с санитарным оснащением</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/sanitary-chairs.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.06s">
            <span class="category-card__title">Ходунки, роллаторы</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/walkers.jpg'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
          <a class="category-card" href="<?php echo adaptgo_link('catalog'); ?>" data-reveal style="--reveal-delay: 0.12s">
            <span class="category-card__title">Обувь</span>
            <span class="category-card__media"
              ><img src="<?php echo adaptgo_asset('img/categories/shoes.png'); ?>" alt="" loading="lazy" width="480" height="480"
            /></span>
            <span class="icon-chip category-card__arrow"
              ><svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </a>
        </div>
        <div class="section__more">
          <a class="btn btn--outline btn--sm" href="<?php echo adaptgo_link('catalog'); ?>"
            >Все категории<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
          ></a>
        </div>
      </section>

      <section class="section container" id="popular" aria-labelledby="popular-title">
        <div class="section__head">
          <h2 class="section__title" id="popular-title">Популярные товары</h2>
          <a class="section__link" href="<?php echo adaptgo_link('catalog'); ?>"
            >В каталог<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
          ></a>
        </div>
        <div class="products products--4">
          <article class="product-card" data-reveal style="--reveal-delay: 0s">
            <div class="product-card__media">
              <img
                src="<?php echo adaptgo_asset('img/products/ortonica-base-lite-350.jpg'); ?>"
                alt="Кресло-коляска Ortonica Base Lite 350"
                loading="lazy"
                width="600"
                height="600"
              />
              <div class="product-card__badges">
                <span
                  class="icon-btn icon-btn--sm product-card__cert"
                  title="Можно купить по электронному сертификату"
                  aria-label="Можно купить по электронному сертификату"
                  role="img"
                  ><svg class="icon" aria-hidden="true"><use href="#i-cert" /></svg
                ></span>
              </div>
              <div class="product-card__tools">
                <button
                  class="icon-btn icon-btn--white"
                  type="button"
                  aria-label="В избранное"
                  aria-pressed="false"
                  data-toggle
                >
                  <svg class="icon" aria-hidden="true"><use href="#i-heart" /></svg>
                </button>
              </div>
            </div>
            <div class="product-card__body">
              <p class="product-card__meta">Кресло-коляски с ручным приводом</p>
              <h3 class="product-card__title"><a href="<?php echo adaptgo_link('catalog'); ?>">Кресло-коляска Ortonica Base Lite 350</a></h3>

              <p class="product-card__note">Наличие и параметры уточняйте</p>
            </div>
            <div class="product-card__footer product-card__footer--inline">
              <span class="product-card__price">32 600 ₽</span
              ><button
                class="icon-btn icon-btn--primary"
                type="button"
                aria-label="Добавить в корзину: Кресло-коляска Ortonica Base Lite 350"
                data-add-to-cart
              >
                <svg class="icon" aria-hidden="true"><use href="#i-cart" /></svg>
              </button>
            </div>
          </article>
          <article class="product-card" data-reveal style="--reveal-delay: 0.06s">
            <div class="product-card__media">
              <img
                src="<?php echo adaptgo_asset('img/products/ortonica-pulse-330.jpg'); ?>"
                alt="Кресло-коляска Ortonica Pulse 330"
                loading="lazy"
                width="600"
                height="600"
              />
              <div class="product-card__badges">
                <span
                  class="icon-btn icon-btn--sm product-card__cert"
                  title="Можно купить по электронному сертификату"
                  aria-label="Можно купить по электронному сертификату"
                  role="img"
                  ><svg class="icon" aria-hidden="true"><use href="#i-cert" /></svg
                ></span>
              </div>
              <div class="product-card__tools">
                <button
                  class="icon-btn icon-btn--white"
                  type="button"
                  aria-label="В избранное"
                  aria-pressed="false"
                  data-toggle
                >
                  <svg class="icon" aria-hidden="true"><use href="#i-heart" /></svg>
                </button>
              </div>
            </div>
            <div class="product-card__body">
              <p class="product-card__meta">Кресло-коляски с электроприводом</p>
              <h3 class="product-card__title"><a href="<?php echo adaptgo_link('catalog'); ?>">Кресло-коляска Ortonica Pulse 330</a></h3>

              <p class="product-card__note">Наличие и параметры уточняйте</p>
            </div>
            <div class="product-card__footer product-card__footer--inline">
              <span class="product-card__price">259 000 ₽</span
              ><button
                class="icon-btn icon-btn--primary"
                type="button"
                aria-label="Добавить в корзину: Кресло-коляска Ortonica Pulse 330"
                data-add-to-cart
              >
                <svg class="icon" aria-hidden="true"><use href="#i-cart" /></svg>
              </button>
            </div>
          </article>
          <article class="product-card" data-reveal style="--reveal-delay: 0.12s">
            <div class="product-card__media">
              <img
                src="<?php echo adaptgo_asset('img/products/patron-tampa-classic.jpg'); ?>"
                alt="Кресло-коляска Patron Tampa Classic"
                loading="lazy"
                width="533"
                height="800"
              />
              <div class="product-card__badges">
                <span
                  class="icon-btn icon-btn--sm product-card__cert"
                  title="Можно купить по электронному сертификату"
                  aria-label="Можно купить по электронному сертификату"
                  role="img"
                  ><svg class="icon" aria-hidden="true"><use href="#i-cert" /></svg
                ></span>
              </div>
              <div class="product-card__tools">
                <button
                  class="icon-btn icon-btn--white"
                  type="button"
                  aria-label="В избранное"
                  aria-pressed="false"
                  data-toggle
                >
                  <svg class="icon" aria-hidden="true"><use href="#i-heart" /></svg>
                </button>
              </div>
            </div>
            <div class="product-card__body">
              <p class="product-card__meta">Кресло-коляски с дополнительными поддержками (ДЦП)</p>
              <h3 class="product-card__title"><a href="<?php echo adaptgo_link('catalog'); ?>">Кресло-коляска Patron Tampa Classic</a></h3>

              <p class="product-card__note">Наличие и параметры уточняйте</p>
            </div>
            <div class="product-card__footer product-card__footer--inline">
              <span class="product-card__price">180 300 ₽</span
              ><button
                class="icon-btn icon-btn--primary"
                type="button"
                aria-label="Добавить в корзину: Кресло-коляска Patron Tampa Classic"
                data-add-to-cart
              >
                <svg class="icon" aria-hidden="true"><use href="#i-cart" /></svg>
              </button>
            </div>
          </article>
          <article class="product-card" data-reveal style="--reveal-delay: 0.18s">
            <div class="product-card__media">
              <img
                src="<?php echo adaptgo_asset('img/products/ortonica-xr204.jpg'); ?>"
                alt="Ходунки Ortonica XR204"
                loading="lazy"
                width="600"
                height="600"
              />
              <div class="product-card__badges">
                <span
                  class="icon-btn icon-btn--sm product-card__cert"
                  title="Можно купить по электронному сертификату"
                  aria-label="Можно купить по электронному сертификату"
                  role="img"
                  ><svg class="icon" aria-hidden="true"><use href="#i-cert" /></svg
                ></span>
              </div>
              <div class="product-card__tools">
                <button
                  class="icon-btn icon-btn--white"
                  type="button"
                  aria-label="В избранное"
                  aria-pressed="false"
                  data-toggle
                >
                  <svg class="icon" aria-hidden="true"><use href="#i-heart" /></svg>
                </button>
              </div>
            </div>
            <div class="product-card__body">
              <p class="product-card__meta">Ходунки, роллаторы</p>
              <h3 class="product-card__title"><a href="<?php echo adaptgo_link('catalog'); ?>">Ходунки Ortonica XR204</a></h3>

              <p class="product-card__note">Наличие и параметры уточняйте</p>
            </div>
            <div class="product-card__footer product-card__footer--inline">
              <span class="product-card__price">3 700 ₽</span
              ><button
                class="icon-btn icon-btn--primary"
                type="button"
                aria-label="Добавить в корзину: Ходунки Ortonica XR204"
                data-add-to-cart
              >
                <svg class="icon" aria-hidden="true"><use href="#i-cart" /></svg>
              </button>
            </div>
          </article>
        </div>
        <div class="section__more">
          <a class="btn btn--outline btn--sm" href="<?php echo adaptgo_link('catalog'); ?>"
            >Смотреть все товары<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
          ></a>
        </div>
      </section>

      <section class="section container" id="cert" aria-labelledby="cert-title">
        <div class="cert-promo" data-reveal>
          <div class="cert-promo__content">
            <h2 class="section__title" id="cert-title">Приобретение ТСР по электронному сертификату</h2>
            <p class="cert-promo__text">
              Узнайте, какие средства реабилитации можно приобрести по электронному сертификату и как оформить покупку в
              AdaptGo.
            </p>
            <a class="btn btn--primary" href="#"
              >Подробнее<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
            ></a>
          </div>
          <div class="cert-promo__visual" aria-hidden="true">
            <div class="cert-card">
              <p class="cert-card__title">Электронный<br />сертификат</p>
              <div class="cert-card__row">
                <span class="cert-card__bar"></span><span class="cert-card__label">ТСР</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="section container" id="assistant" aria-labelledby="assistant-title">
        <div class="assistant">
          <div class="assistant__content" data-reveal>
            <h2 class="assistant__title" id="assistant-title">Не знаете, что выбрать?</h2>
            <p class="assistant__text">
              ИИ-консультант поможет разобраться в ассортименте, сравнить модели и найти подходящие варианты. Просто
              задайте свой вопрос.
            </p>
            <a class="btn btn--primary" href="#"
              >Начать диалог<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
            ></a>
          </div>
          <div class="assistant__stage">
            <div class="chat is-staged" data-chat>
              <div class="chat__head">
                <span class="icon-chip chat__avatar"
                  ><svg class="icon" aria-hidden="true"><use href="#i-chat" /></svg
                ></span>
                <div>
                  <p class="chat__name">Помощник AdaptGo</p>
                  <p class="chat__role">ИИ-консультант</p>
                </div>
              </div>
              <div class="chat__log" role="group" aria-label="Пример диалога">
                <p class="chat__msg chat__msg--bot">Здравствуйте! Помогу найти подходящее средство реабилитации.</p>
                <p class="chat__msg chat__msg--user">Какие коляски удобно брать с собой в машину?</p>
                <p class="chat__msg chat__msg--bot">
                  Давайте сравним складные модели. Что важнее — небольшой вес или компактные размеры?
                </p>
              </div>
              <form class="chat__form" action="#" onsubmit="return false;">
                <label class="visually-hidden" for="chat-msg">Сообщение консультанту</label>
                <input class="chat__input" id="chat-msg" type="text" placeholder="Напишите сообщение…" />
                <button class="icon-btn icon-btn--primary chat__send" type="submit" aria-label="Отправить">
                  <svg class="icon" aria-hidden="true"><use href="#i-send" /></svg>
                </button>
              </form>
            </div>
          </div>
        </div>
      </section>

      <section class="section container" aria-labelledby="services-title">
        <div class="section__head"><h2 class="section__title" id="services-title">Услуги AdaptGo</h2></div>
        <div class="services">
          <article class="service-card" data-reveal style="--reveal-delay: 0s">
            <h3 class="service-card__title">Индивидуальный подбор ТСР</h3>
            <p class="service-card__text">Подбор оборудования с учётом размеров и потребностей пользователя.</p>
            <a class="link service-card__link" href="<?php echo adaptgo_link('contacts'); ?>"
              >Связаться с нами<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></a>
          </article>
          <article class="service-card" data-reveal style="--reveal-delay: 0.06s">
            <h3 class="service-card__title">Прокат оборудования</h3>
            <p class="service-card__text">Средства реабилитации во временное пользование.</p>
            <a class="link service-card__link" href="#"
              >Подробнее<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></a>
          </article>
          <article class="service-card" data-reveal style="--reveal-delay: 0.12s">
            <h3 class="service-card__title">Ремонт и обслуживание</h3>
            <p class="service-card__text">Сервисная поддержка технических средств реабилитации.</p>
            <a class="link service-card__link" href="<?php echo adaptgo_link('contacts'); ?>"
              >Связаться с нами<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></a>
          </article>
          <article class="service-card" data-reveal style="--reveal-delay: 0s">
            <h3 class="service-card__title">Помощь с документами</h3>
            <p class="service-card__text">Консультации по ИПРА и электронному сертификату.</p>
            <a class="link service-card__link" href="#"
              >Подробнее<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></a>
          </article>
          <article class="service-card" data-reveal style="--reveal-delay: 0.06s">
            <h3 class="service-card__title">Доставка и сборка</h3>
            <p class="service-card__text">Сборка и наладка приобретённого оборудования.</p>
            <a class="link service-card__link" href="<?php echo adaptgo_link('delivery'); ?>"
              >Связаться с нами<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></a>
          </article>
          <article class="service-card" data-reveal style="--reveal-delay: 0.12s">
            <h3 class="service-card__title">Настройка оборудования</h3>
            <p class="service-card__text">Индивидуальная настройка ТСР под пользователя.</p>
            <a class="link service-card__link" href="<?php echo adaptgo_link('contacts'); ?>"
              >Связаться с нами<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></a>
          </article>
        </div>
      </section>

      <section class="section container" aria-labelledby="brands-title">
        <div class="section__head"><h2 class="section__title" id="brands-title">Производители</h2></div>
        <ul class="brands">
          <li>
            <a class="brand-card" href="<?php echo adaptgo_link('catalog'); ?>" aria-label="Товары Ortonica"
              ><img src="<?php echo adaptgo_asset('img/brand/ortonica.png'); ?>" alt="Ortonica" loading="lazy" width="360" height="103"
            /></a>
          </li>
          <li>
            <a class="brand-card" href="<?php echo adaptgo_link('catalog'); ?>" aria-label="Товары Caterwil"
              ><img src="<?php echo adaptgo_asset('img/brand/caterwil.png'); ?>" alt="Caterwil" loading="lazy" width="360" height="89"
            /></a>
          </li>
          <li>
            <a class="brand-card" href="<?php echo adaptgo_link('catalog'); ?>" aria-label="Товары Vermeiren"
              ><img src="<?php echo adaptgo_asset('img/brand/vermeiren.png'); ?>" alt="Vermeiren" loading="lazy" width="360" height="132"
            /></a>
          </li>
          <li>
            <a class="brand-card" href="<?php echo adaptgo_link('catalog'); ?>" aria-label="Товары Meyra"
              ><img src="<?php echo adaptgo_asset('img/brand/meyra.png'); ?>" alt="Meyra" loading="lazy" width="360" height="60"
            /></a>
          </li>
          <li>
            <a class="brand-card" href="<?php echo adaptgo_link('catalog'); ?>" aria-label="Товары Remedica"
              ><img src="<?php echo adaptgo_asset('img/brand/remedica.png'); ?>" alt="Remedica" loading="lazy" width="360" height="49"
            /></a>
          </li>
          <li>
            <a class="brand-card" href="<?php echo adaptgo_link('catalog'); ?>" aria-label="Товары Rebotec"
              ><img src="<?php echo adaptgo_asset('img/brand/rebotec.png'); ?>" alt="Rebotec" loading="lazy" width="360" height="53"
            /></a>
          </li>
        </ul>
      </section>

      <section class="section container" aria-labelledby="market-title">
        <div class="market">
          <span class="market__deco" aria-hidden="true"
            ><svg class="icon" aria-hidden="true"><use href="#i-wheel" /></svg
          ></span>
          <div class="market__content" data-reveal>
            <h2 class="market__title" id="market-title">Маркетплейс б/у ТСР</h2>
            <p class="market__text">
              Продайте средство реабилитации, которое больше не нужно, или найдите подходящее среди объявлений других
              пользователей. Объявления размещают сами люди.
            </p>
            <div class="market__actions">
              <a class="btn btn--primary" href="#"
                >Разместить объявление<svg class="icon btn__arrow" aria-hidden="true"><use href="#i-arrow" /></svg
              ></a>
              <a class="btn btn--outline-dark" href="#">Смотреть объявления</a>
            </div>
          </div>
          <ol class="steps">
            <li class="steps__item" data-reveal style="--reveal-delay: 0s">
              <span class="steps__dot" aria-hidden="true"></span><span class="steps__num" aria-hidden="true">01</span
              ><span class="steps__label">Разместите объявление</span>
            </li>
            <li class="steps__item" data-reveal style="--reveal-delay: 0.1s">
              <span class="steps__dot" aria-hidden="true"></span><span class="steps__num" aria-hidden="true">02</span
              ><span class="steps__label">Проверка объявления</span>
            </li>
            <li class="steps__item" data-reveal style="--reveal-delay: 0.2s">
              <span class="steps__dot" aria-hidden="true"></span><span class="steps__num" aria-hidden="true">03</span
              ><span class="steps__label">Договоритесь о сделке</span>
            </li>
          </ol>
        </div>
      </section>

      <section class="section container" id="articles" aria-labelledby="articles-title">
        <div class="section__head">
          <h2 class="section__title" id="articles-title">Полезные материалы</h2>
          <a class="section__link" href="#faq"
            >Вопросы и ответы<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
          ></a>
        </div>
        <div class="articles">
          <article class="article-card">
            <div class="article-card__media">
              <img src="<?php echo adaptgo_asset('img/articles/article-1.jpg'); ?>" alt="" loading="lazy" width="800" height="500" />
            </div>
            <h3 class="article-card__title"><a href="#">Как определить ширину сиденья коляски</a></h3>
            <span class="link article-card__link" aria-hidden="true"
              >Читать<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </article>
          <article class="article-card">
            <div class="article-card__media">
              <img src="<?php echo adaptgo_asset('img/articles/article-2.jpg'); ?>" alt="" loading="lazy" width="800" height="500" />
            </div>
            <h3 class="article-card__title"><a href="#">На что обратить внимание при выборе ходунков</a></h3>
            <span class="link article-card__link" aria-hidden="true"
              >Читать<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </article>
          <article class="article-card">
            <div class="article-card__media">
              <img src="<?php echo adaptgo_asset('img/articles/article-3.jpg'); ?>" alt="" loading="lazy" width="800" height="500" />
            </div>
            <h3 class="article-card__title"><a href="#">Какие параметры проверить перед покупкой</a></h3>
            <span class="link article-card__link" aria-hidden="true"
              >Читать<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
            ></span>
          </article>
        </div>
      </section>

      <section class="section container" id="faq" aria-labelledby="faq-title">
        <div class="faq">
          <div class="faq__intro">
            <h2 class="section__title" id="faq-title">Частые вопросы</h2>
            <p>Нужна помощь с конкретной моделью? Задайте вопрос через консультанта или свяжитесь с магазином.</p>
            <a class="btn btn--primary btn--sm" href="<?php echo adaptgo_link('contacts', '#feedback'); ?>">Задать вопрос</a>
          </div>
          <div class="accordion">
            <details class="accordion__item" data-accordion>
              <summary class="accordion__summary">
                Как правильно выбрать размер кресла-коляски?<span class="accordion__plus" aria-hidden="true"
                  ><svg class="icon" aria-hidden="true"><use href="#i-plus" /></svg
                ></span>
              </summary>
              <div class="accordion__content"><p class="accordion__answer">[ЗАПРОСИТЬ: ответ на вопрос]</p></div>
            </details>
            <details class="accordion__item" data-accordion>
              <summary class="accordion__summary">
                Как уточнить характеристики товара?<span class="accordion__plus" aria-hidden="true"
                  ><svg class="icon" aria-hidden="true"><use href="#i-plus" /></svg
                ></span>
              </summary>
              <div class="accordion__content"><p class="accordion__answer">[ЗАПРОСИТЬ: ответ на вопрос]</p></div>
            </details>
            <details class="accordion__item" data-accordion>
              <summary class="accordion__summary">
                Как узнать стоимость доставки?<span class="accordion__plus" aria-hidden="true"
                  ><svg class="icon" aria-hidden="true"><use href="#i-plus" /></svg
                ></span>
              </summary>
              <div class="accordion__content"><p class="accordion__answer">[ЗАПРОСИТЬ: ответ на вопрос]</p></div>
            </details>
            <details class="accordion__item" data-accordion>
              <summary class="accordion__summary">
                Как оплатить ТСР электронным сертификатом?<span class="accordion__plus" aria-hidden="true"
                  ><svg class="icon" aria-hidden="true"><use href="#i-plus" /></svg
                ></span>
              </summary>
              <div class="accordion__content"><p class="accordion__answer">[ЗАПРОСИТЬ: ответ на вопрос]</p></div>
            </details>
            <details class="accordion__item" data-accordion>
              <summary class="accordion__summary">
                Можно ли взять оборудование напрокат?<span class="accordion__plus" aria-hidden="true"
                  ><svg class="icon" aria-hidden="true"><use href="#i-plus" /></svg
                ></span>
              </summary>
              <div class="accordion__content"><p class="accordion__answer">[ЗАПРОСИТЬ: ответ на вопрос]</p></div>
            </details>
          </div>
        </div>
      </section>

      <section class="section container" aria-labelledby="about-title">
        <div class="about-company" data-reveal>
          <h2 class="section__title" id="about-title">О компании AdaptGo</h2>
          <div class="about-company__body">
            <p>
              AdaptGo — специализированный интернет-магазин технических средств реабилитации для детей и взрослых. В
              ассортименте — оборудование российских и зарубежных производителей: механические и электрические
              кресла-коляски, функциональные опоры, кровати, ходунки, трости, костыли, подъёмники, средства ухода и
              реабилитационные тренажёры.
            </p>
            <p>
              Специалисты AdaptGo помогают подобрать ТСР с учётом индивидуальных особенностей пользователя и
              консультируют по ИПРА и электронным сертификатам. Компания также занимается прокатом, ремонтом и сервисным
              обслуживанием оборудования, его сборкой и настройкой.
            </p>
            <div class="about-company__links">
              <a class="link" href="<?php echo adaptgo_link('catalog'); ?>"
                >Каталог ТСР<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
              ></a>
              <a class="link" href="<?php echo adaptgo_link('about', '#services'); ?>"
                >Услуги AdaptGo<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
              ></a>
              <a class="link" href="<?php echo adaptgo_link('contacts'); ?>"
                >Контакты<svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right" /></svg
              ></a>
            </div>
          </div>
        </div>
      </section>
    
<?php get_footer();

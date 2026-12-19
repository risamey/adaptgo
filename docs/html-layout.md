# AdaptGo — статическая вёрстка

ARTECT · 10 страниц · БЭМ · mobile-first · без сборщика.
Макет: Figma «AdaptGo — сайт, макет для разработки (ARTECT)» — https://www.figma.com/design/rYFcAJI3WXx5CdlCQfsOCY

## Как открыть

Шрифты и `<dialog>` стабильнее работают через локальный сервер, а не через `file://`:

```
php -S localhost:8000      # или: npx serve .
```

## Страницы

| Файл | Страница | Шаблон WP / WooCommerce |
|---|---|---|
| `index.html` | Главная | `front-page.php` |
| `catalog.html` | Каталог (категория) | `woocommerce/archive-product.php` / `taxonomy-product_cat` |
| `product.html` | Карточка товара | `woocommerce/single-product.php` |
| `cart.html` | Корзина | `woocommerce/cart/cart.php` |
| `checkout.html` | Оформление заказа | `woocommerce/checkout/form-checkout.php` |
| `contacts.html` | Контакты | `page-contacts.php` |
| `about.html` | О нас | `page-about.php` |
| `delivery.html` | Услуги по доставке и сборке | `page-delivery.php` |
| `payment.html` | Оплата | `page-payment.php` |
| `page.html` | Типовая текстовая | `page.php` |

Пути к шаблонам WooCommerce и состав их хуков — проверить в документации под установленную версию WooCommerce. Особенно корзину и оформление, если на сайте блочные Cart/Checkout, а не классические шорткоды.

## Структура

```
assets/
  css/main.css          — все стили: токены → база → компоненты → блоки страниц
  js/main.js            — vanilla JS, без jQuery; Swiper подключается отдельно
  fonts/                — Onest 400–800, кириллица + латиница (OFL, лицензия в fonts/OFL.txt)
  img/                  — картинки из макета (с текущего сайта adaptgo.ru)
  vendor/swiper/        — Swiper 11.2.10 (MIT), локально
```

Иконки — SVG-спрайт в начале `<body>` каждой страницы, вызов: `<svg class="icon"><use href="#i-cart"/></svg>`. В WP вынести спрайт в отдельный partial и подключать один раз в `header.php`.

## Токены

`:root` в `main.css` совпадает с Variables в Figma (коллекции *AdaptGo / Colors* и *Spacing & Radius*):

- **Цвета:** primary `#2D4FD6`, текст `#161D45`, вторичный текст `#4F5677`, линия `#E0E5F7`, поле `#F7F8FF`, акция `#D42A2A`.
- **Скругления:** 12 / 16 / 24 / 32.
- **Контейнер:** 1280. Отступы по краям 16 / 24 / 32 — меняются на брейкпоинтах 768 и 1024.
- **Брейкпоинты:** 640 / 768 / 1024 / 1280, mobile-first (`min-width`).
- **Обводка карточек:** `box-shadow: inset 0 0 0 1px` (`--hairline`), а не `border`, чтобы не сдвигать размеры.

## БЭМ

**Блоки страниц.** У каждого блока свой файл-раздел в CSS (поиск по `/* ===`):

- **Общие:** `header`, `menu`, `search`, `drawer`, `footer`, `help-fab`.
- **Главная:** `hero`, `benefits`/`benefit`, `categories`/`category-card`, `cert-promo`/`cert-card`, `assistant`/`chat`, `services`/`service-card`, `brands`/`brand-card`, `market`/`steps`, `articles`/`article-card`, `faq`/`accordion`, `about-company`.
- **Каталог и товар:** `products`/`product-card`, `catalog`, `filters`, `pagination`, `category-about`, `product`, `gallery`, `buy`, `segments`, `tabs`, `panel`, `description`, `specs`, `size-table`, `props`, `doc-row`, `carousel`, `lightbox`.
- **Корзина и оформление:** `order`, `cart-head`, `cart-item`, `addons`, `summary`, `checkout-step`, `option-card`.
- **Остальные страницы:** `info-cards`, `map`, `form-card`, `requisites`, `about-hero`, `tile`, `split`, `feature-list`, `callout`, `price-card`, `price-list`, `promo-band`, `pay-card`, `text-layout`, `side-nav`, `content`.

**Переиспользуемые компоненты:** `btn` (`--primary --light --outline --outline-dark --white --glass --sm --block`), `icon-btn`, `icon-chip`, `badge`, `chip`, `field`, `select`, `check` (чекбокс/радио на нативных input), `stepper`, `note`, `link`, `stock`.

**`.content`** — обёртка для `the_content()`: стили заданы для голых тегов `p, h2, h3, ul, ol, blockquote, table, a, img`. Классы в редакторе не нужны.

## JS

JS цепляется только к `data-*`, не к классам. Переименование БЭМ-классов JS не ломает.

| Атрибут | Что делает |
|---|---|
| `data-header`, `data-header-bar` | Шапка закрепляется после прокрутки, показывается при прокрутке вверх. Пишет в `:root` `--bar-h` и `--bar-offset`, от них считаются `top` у липких блоков. |
| `data-drawer*` | Мобильное меню: выезжает справа, тянется пальцем, закрывается свайпом. |
| `data-hero`, `data-hero-pagination` | Слайдер первого экрана (Swiper: loop, parallax, autoplay с прогрессом на активной точке). Пауза при наведении и вне экрана. |
| `data-reveal` | Появление при прокрутке; задержка через `style="--reveal-delay:.06s"`. |
| `data-accordion` | Нативный `<details>`, высота анимируется. |
| `data-sheet*`, `data-filters-*`, `data-view` | Фильтры каталога: на мобильных — нижняя шторка с перетаскиванием, на ПК — колонка. Счётчик фильтров, вид плиткой или списком. |
| `data-product`, `data-gallery*`, `data-lightbox*`, `data-tabs`, `data-related*` | Карточка товара: галерея с миниатюрами, лайтбокс с зумом, цена от выбранного размера, вкладки-якоря со scrollspy, карусель «Похожие». |
| `data-cart*`, `data-summary`, `data-addon`, `data-stepper` | Пересчёт корзины и итогов. |
| `data-checkout` | Способ получения меняет доставку и итог; при самовывозе скрывается адрес. |
| `data-add-to-cart`, `data-toggle`, `data-toast` | Добавление в корзину, тост, кнопки «избранное» и «сравнить». |

**Движение** — по Apple «Designing Fluid Interfaces»:

- **Отклик:** реакция на нажатие (`:active`).
- **Перетаскивание:** 1:1 с учётом точки захвата.
- **Пружины:** параметры response/damping, по умолчанию без отскока. Небольшой отскок — только после резкого свайпа.
- **Скорость и импульс:** скорость пальца передаётся в пружину, точка остановки считается по импульсу.
- **Края:** «резинка» у границ.
- **Прерываемость:** любую анимацию можно перехватить.
- **Пути:** панели закрываются туда же, откуда пришли. Лайтбокс раскрывается из кнопки зума.

**Доступность движения:**

- `prefers-reduced-motion` — без автопрокрутки слайдера и без смещений, только плавная смена прозрачности.
- `prefers-reduced-transparency` — плотные фоны вместо размытия.

**Демо-логика без бэкенда.** Корзина, оформление, форма связи и счётчик в шапке работают только на стороне браузера. Счётчик хранится в `localStorage` под ключом `adaptgo-cart`. В WP заменить на WooCommerce: fragments, AJAX add to cart.

## Что ещё нужно от клиента

В вёрстке помечено `[ЗАПРОСИТЬ: …]` или `data-todo`:

- Ответы на 5 частых вопросов (главная).
- Финальный набор слайдов первого экрана. Слайды 2–3 сейчас временные, тексты взяты из блоков главной.
- Код Яндекс Карты («Контакты») — вставить внутрь `.map`, плейсхолдер удалить.
- Ссылки WhatsApp / Telegram.
- Файл руководства Tom 4 («Документация»).
- Страница электронного сертификата и политика конфиденциальности — ссылки сейчас `#`.
- Favicon.
- Исходник RTX18 без фона. Текущий вырезан из старого баннера.
- Логотипы брендов в SVG.
- Подтверждение самовывоза из выставочного зала и стоимости «Бесплатно».
- Согласование микротекстов оформления заказа и шагов-примеров на текстовой странице.

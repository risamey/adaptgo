<?php
defined('ABSPATH') || exit;
[$adaptgo_phone, $adaptgo_phone_href] = adaptgo_phone();
$adaptgo_logo       = adaptgo_asset('img/brand/logo.png');
$adaptgo_cart_count = adaptgo_cart_count();
$adaptgo_account    = is_user_logged_in() ? 'Личный кабинет' : 'Войти в личный кабинет';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php get_template_part('template-parts/sprite'); ?>
<a class="skip-link" href="#main">Перейти к содержимому</a>

<header class="header" data-header>
    <div class="header__topbar">
        <div class="container header__topbar-inner">
            <p class="header__tagline"><?php echo esc_html(adaptgo_option('tagline', 'Интернет-магазин технических средств реабилитации')); ?></p>
            <ul class="header__topbar-links">
                <li><a href="<?php echo adaptgo_link('payment'); ?>">Оплата и доставка</a></li>
                <li><a href="<?php echo adaptgo_link('home', '#faq'); ?>">Вопросы и ответы</a></li>
                <li><a href="<?php echo adaptgo_link('contacts'); ?>">Контакты</a></li>
                <li><a href="<?php echo adaptgo_link('account'); ?>">Личный кабинет</a></li>
            </ul>
        </div>
    </div>
    <div class="header__bar" data-header-bar>
        <div class="container header__main">
            <a class="header__logo" href="<?php echo adaptgo_link('home'); ?>" aria-label="AdaptGo — на главную">
                <img src="<?php echo $adaptgo_logo; ?>" alt="AdaptGo" width="480" height="125">
            </a>
            <a class="btn btn--primary header__catalog" href="<?php echo adaptgo_link('catalog'); ?>" aria-controls="catalog-menu" aria-expanded="false" data-cmenu-open><?php echo adaptgo_icon('menu', 'icon header__catalog-open') . adaptgo_icon('close', 'icon header__catalog-close'); ?>Каталог</a>
            <a class="btn btn--light header__market" href="#" aria-label="Маркетплейс б/у"><?php echo adaptgo_icon('refresh'); ?><span class="header__market-text">Маркетплейс б/у</span></a>
            <form class="search header__search" role="search" action="<?php echo esc_url(home_url('/')); ?>">
                <label class="visually-hidden" for="search-q">Поиск по каталогу</label>
                <input class="search__input" id="search-q" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="Поиск по названию или модели" autocomplete="off">
                <input type="hidden" name="post_type" value="product">
                <button class="search__submit" type="submit" aria-label="Найти"><?php echo adaptgo_icon('search'); ?></button>
            </form>
            <div class="header__contacts">
                <a class="header__contacts-phone" href="<?php echo esc_attr($adaptgo_phone_href); ?>"><?php echo esc_html($adaptgo_phone); ?></a>
                <a class="header__contacts-note" href="<?php echo adaptgo_link('contacts'); ?>">Связаться с нами</a>
            </div>
            <div class="header__actions">
                <a class="icon-btn header__phone-btn" href="<?php echo esc_attr($adaptgo_phone_href); ?>" aria-label="Позвонить: <?php echo esc_attr($adaptgo_phone); ?>"><?php echo adaptgo_icon('phone'); ?></a>
                <a class="icon-btn header__account" href="<?php echo adaptgo_link('account'); ?>" aria-label="<?php echo esc_attr($adaptgo_account); ?>" title="Личный кабинет"><?php echo adaptgo_icon('user'); ?></a>
                <a class="icon-btn header__compare" href="<?php echo adaptgo_link('compare'); ?>" aria-label="Сравнение"><?php echo adaptgo_icon('compare'); ?><span class="icon-btn__badge icon-btn__badge--soft" data-saved-count="compare" hidden></span></a>
                <a class="icon-btn" href="<?php echo adaptgo_link('favorites'); ?>" aria-label="Избранное"><?php echo adaptgo_icon('heart'); ?><span class="icon-btn__badge icon-btn__badge--soft" data-saved-count="fav" hidden></span></a>
                <a class="icon-btn" href="<?php echo adaptgo_link('cart'); ?>" aria-label="Корзина" data-cart-link><?php echo adaptgo_icon('cart'); ?><span class="icon-btn__badge" data-cart-count<?php echo $adaptgo_cart_count ? '' : ' hidden'; ?>><?php echo (int) $adaptgo_cart_count; ?></span></a>
                <button class="icon-btn icon-btn--primary header__burger" type="button" aria-label="Открыть меню" aria-controls="drawer" aria-expanded="false" data-drawer-open><?php echo adaptgo_icon('menu'); ?></button>
            </div>
        </div>
    </div>
    <div class="header__bar-spacer" aria-hidden="true"></div>
    <nav class="header__nav" aria-label="Разделы магазина">
        <div class="container">
            <?php adaptgo_main_menu(); ?>
        </div>
    </nav>
</header>

<?php get_template_part('template-parts/catalog-menu'); ?>

<div class="drawer" id="drawer" data-drawer inert>
    <div class="drawer__scrim" data-drawer-close></div>
    <div class="drawer__panel" role="dialog" aria-modal="true" aria-label="Меню" data-drawer-panel>
        <div class="drawer__head">
            <img src="<?php echo $adaptgo_logo; ?>" alt="AdaptGo" width="480" height="125">
            <button class="icon-btn" type="button" aria-label="Закрыть меню" data-drawer-close><?php echo adaptgo_icon('close'); ?></button>
        </div>
        <nav class="drawer__body" aria-label="Мобильное меню">
            <?php adaptgo_main_menu('drawer__menu'); ?>
            <div class="drawer__group">
                <a class="btn btn--primary drawer__account" href="<?php echo adaptgo_link('account'); ?>"><?php echo adaptgo_icon('user'); ?><?php echo esc_html($adaptgo_account); ?></a>
                <a class="drawer__phone" href="<?php echo esc_attr($adaptgo_phone_href); ?>"><?php echo esc_html($adaptgo_phone); ?></a>
                <?php if ($adaptgo_msg = adaptgo_option('messengers')) : ?><p class="drawer__note"><?php echo esc_html($adaptgo_msg); ?></p><?php endif; ?>
                <div class="drawer__links">
                    <a class="btn btn--light btn--sm" href="<?php echo adaptgo_link('favorites'); ?>">Избранное</a>
                    <a class="btn btn--light btn--sm" href="<?php echo adaptgo_link('compare'); ?>">Сравнение</a>
                    <a class="btn btn--light btn--sm" href="<?php echo adaptgo_link('payment'); ?>">Оплата</a>
                    <a class="btn btn--light btn--sm" href="<?php echo adaptgo_link('home', '#faq'); ?>">Вопросы и ответы</a>
                </div>
            </div>
        </nav>
    </div>
</div>
<main class="page__main" id="main">

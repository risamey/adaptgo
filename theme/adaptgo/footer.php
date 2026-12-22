<?php
defined('ABSPATH') || exit;
[$adaptgo_phone, $adaptgo_phone_href] = adaptgo_phone();
?>
</main>

<footer class="footer">
    <div class="container">
        <div class="footer__grid">
            <div class="footer__brand">
                <a class="footer__logo" href="<?php echo adaptgo_link('home'); ?>" aria-label="AdaptGo — на главную"><img src="<?php echo adaptgo_asset('img/brand/logo.png'); ?>" alt="AdaptGo" width="480" height="125" loading="lazy"></a>
                <p class="footer__about"><?php echo esc_html(adaptgo_option('footer_about', 'Интернет-магазин технических средств реабилитации.')); ?></p>
                <a class="footer__phone" href="<?php echo esc_attr($adaptgo_phone_href); ?>"><?php echo esc_html($adaptgo_phone); ?></a>
            </div>
            <nav class="footer__col" aria-label="Каталог">
                <p class="footer__title">Каталог</p>
                <ul class="footer__list">
                    <li><a class="footer__link" href="<?php echo adaptgo_link('catalog'); ?>">Все категории</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('home', '#popular'); ?>">Популярные товары</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('home', '#assistant'); ?>">Помощь в поиске</a></li>
                </ul>
            </nav>
            <nav class="footer__col" aria-label="Покупателям">
                <p class="footer__title">Покупателям</p>
                <ul class="footer__list">
                    <li><a class="footer__link" href="<?php echo adaptgo_link('cert'); ?>">Электронный сертификат</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('delivery'); ?>">Доставка</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('payment'); ?>">Оплата</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('home', '#faq'); ?>">Частые вопросы</a></li>
                </ul>
            </nav>
            <nav class="footer__col" aria-label="Магазин">
                <p class="footer__title">Магазин</p>
                <ul class="footer__list">
                    <li><a class="footer__link" href="<?php echo adaptgo_link('about'); ?>">О нас</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('articles'); ?>">Полезные материалы</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('contacts'); ?>">Контакты</a></li>
                    <li><a class="footer__link" href="<?php echo adaptgo_link('contacts', '#requisites'); ?>">Документы и реквизиты</a></li>
                </ul>
            </nav>
        </div>
        <div class="footer__bottom">
            <p>© <?php echo esc_html(wp_date('Y')); ?> AdaptGo</p>
            <p>Технические средства реабилитации</p>
        </div>
    </div>
</footer>
<a class="help-fab" href="<?php echo adaptgo_link('home', '#assistant'); ?>" data-help-fab aria-label="Помощь с выбором"><?php echo adaptgo_icon('chat'); ?><span class="help-fab__text">Помощь с выбором</span></a>
<?php
// Общая форма «Задать вопрос»: её открывают ссылки на #feedback. На «Контактах» такая форма есть прямо на странице
if (!is_page('contacts') && !is_singular('product') && !(function_exists('is_cart') && (is_cart() || is_checkout()))) {
    get_template_part('template-parts/modal-form', null, ['role' => 'general', 'title' => 'Задать вопрос', 'done' => 'Вопрос отправлен', 'product' => null]);
}
?>
<div class="toast" role="status" aria-live="polite" data-toast>
    <span data-toast-text>Товар добавлен в корзину</span>
    <a class="btn btn--white toast__link" href="<?php echo adaptgo_link('cart'); ?>">В корзину</a>
</div>
<?php wp_footer(); ?>
</body>
</html>

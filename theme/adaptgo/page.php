<?php
/**
 * Обычная страница, корзина, оформление, личный кабинет.
 */
defined('ABSPATH') || exit;
get_header();
the_post();

$wc = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
$title = get_the_title();
$crumbs = [];
if ($wc && is_checkout() && !is_order_received_page()) {
    $crumbs[] = ['Корзина', wc_get_cart_url()];
    $title = 'Оформление заказа';
} elseif ($wc && is_checkout()) {
    $title = 'Заказ принят';
} elseif ($wc && is_cart()) {
    $title = 'Корзина';
}
if (!$wc && ($parent = wp_get_post_parent_id(get_the_ID()))) {
    $crumbs[] = [get_the_title($parent), get_permalink($parent)];
}
if ($wc && is_account_page()) {
    [$title, $crumbs] = adaptgo_account_heading();
}
$crumbs[] = [$title, ''];
?>
<div class="container page-head">
  <?php adaptgo_breadcrumbs($crumbs); ?>
  <div class="page-head__row"><h1 class="page-head__title"><?php echo esc_html($title); ?></h1></div>
</div>
<?php if ($wc && is_cart()) : ?>
  <div class="container page-body"><?php echo do_shortcode('[woocommerce_cart]'); ?></div>
<?php elseif ($wc && is_checkout()) : ?>
  <div class="container page-body"><?php echo do_shortcode('[woocommerce_checkout]'); ?></div>
<?php elseif ($wc) : ?>
  <div class="container page-body"><?php the_content(); ?></div>
<?php else : ?>
  <div class="container text-layout">
    <nav class="side-nav" aria-label="Раздел «Покупателям»">
      <?php foreach (['about', 'delivery', 'payment', 'contacts'] as $slug) :
          if ($pg = get_page_by_path($slug)) : ?><a class="side-nav__link" href="<?php echo esc_url(get_permalink($pg)); ?>"><?php echo esc_html(get_the_title($pg)); ?></a><?php endif;
      endforeach; ?>
    </nav>
    <article class="content"><?php the_content(); ?></article>
  </div>
<?php endif;
get_footer();

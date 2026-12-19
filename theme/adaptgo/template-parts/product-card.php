<?php
/**
 * Карточка товара. Аргументы: product (ID или WC_Product), index (для задержки появления), variant ('inline' — главная).
 * Вариант для каталога (характеристики, наличие) — на этапе каталога.
 */
defined('ABSPATH') || exit;

$product = $args['product'] ?? null;
$product = is_numeric($product) ? wc_get_product((int) $product) : $product;
if (!$product instanceof WC_Product || !$product->is_visible()) {
    return;
}

$i     = (int) ($args['index'] ?? 0);
$url   = $product->get_permalink();
$name  = $product->get_name();
$cat   = $product->get_category_ids() ? get_term((int) $product->get_category_ids()[0], 'product_cat') : null;
$cert  = function_exists('get_field') && get_field('cert_eligible', $product->get_id());
$price = $product->get_price_html();
?>
<article class="product-card" data-reveal style="--reveal-delay: <?php echo esc_attr(($i % 4) * 0.06); ?>s">
  <div class="product-card__media">
    <?php echo $product->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'alt' => $name]); ?>
    <?php if ($product->is_on_sale() || $cert) : ?>
      <div class="product-card__badges">
        <?php if ($product->is_on_sale()) : ?><span class="badge badge--sale">Акция</span><?php endif; ?>
        <?php if ($cert) : ?>
          <span class="icon-btn icon-btn--sm product-card__cert" title="Можно купить по электронному сертификату" aria-label="Можно купить по электронному сертификату" role="img"><?php echo adaptgo_icon('cert'); ?></span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="product-card__tools">
      <button class="icon-btn icon-btn--white" type="button" aria-label="В избранное" aria-pressed="false" data-toggle><?php echo adaptgo_icon('heart'); ?></button>
    </div>
  </div>
  <div class="product-card__body">
    <?php if ($cat && !is_wp_error($cat)) : ?><p class="product-card__meta"><?php echo esc_html($cat->name); ?></p><?php endif; ?>
    <h3 class="product-card__title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($name); ?></a></h3>
    <?php if (!$product->is_in_stock()) : ?><p class="product-card__note">Наличие и параметры уточняйте</p><?php endif; ?>
  </div>
  <div class="product-card__footer product-card__footer--inline">
    <span class="product-card__price"><?php echo wp_kses_post($price); ?></span><?php
    if ($product->is_purchasable() && $product->is_in_stock() && $product->is_type('simple')) : ?><a
      class="icon-btn icon-btn--primary add_to_cart_button ajax_add_to_cart"
      href="<?php echo esc_url($product->add_to_cart_url()); ?>"
      data-product_id="<?php echo esc_attr($product->get_id()); ?>"
      data-quantity="1"
      rel="nofollow"
      aria-label="Добавить в корзину: <?php echo esc_attr($name); ?>"><?php echo adaptgo_icon('cart'); ?></a><?php
    else : ?><a class="icon-btn icon-btn--primary" href="<?php echo esc_url($url); ?>" aria-label="Подробнее: <?php echo esc_attr($name); ?>"><?php echo adaptgo_icon('arrow'); ?></a><?php
    endif; ?>
  </div>
</article>

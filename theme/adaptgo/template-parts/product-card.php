<?php
/**
 * Карточка товара. Аргументы: product (ID или WC_Product), index (задержка появления),
 * variant: 'inline' — главная, 'catalog' — каталог и «Похожие товары».
 */
defined('ABSPATH') || exit;

$product = $args['product'] ?? null;
$product = is_numeric($product) ? wc_get_product((int) $product) : $product;
if (!$product instanceof WC_Product || !$product->is_visible()) {
    return;
}

$i      = (int) ($args['index'] ?? 0);
$inline = ($args['variant'] ?? 'inline') === 'inline';
$url    = $product->get_permalink();
$name   = $product->get_name();
$price  = adaptgo_price($product);
$buy    = $price['value'] > 0 && $product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock();
$cat    = $inline ? adaptgo_main_term($product->get_id()) : null;
?>
<article class="product-card"<?php if ($inline) : ?> data-reveal style="--reveal-delay: <?php echo esc_attr(($i % 4) * 0.06); ?>s"<?php endif; ?>>
  <div class="product-card__media">
    <?php echo $product->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'alt' => $name]); ?>
    <div class="product-card__badges">
      <?php if ($product->is_on_sale()) : ?><span class="badge badge--sale">Акция</span><?php endif; ?>
      <?php if (adaptgo_is_cert($product->get_id())) : ?>
        <span class="icon-btn icon-btn--sm product-card__cert" title="Можно купить по электронному сертификату" aria-label="Можно купить по электронному сертификату" role="img"><?php echo adaptgo_icon('cert'); ?></span>
      <?php endif; ?>
    </div>
    <div class="product-card__tools">
      <?php if (!$inline) : ?><button class="icon-btn icon-btn--white" type="button" aria-label="Сравнить" aria-pressed="false" data-toggle="compare" data-id="<?php echo (int) $product->get_id(); ?>"><?php echo adaptgo_icon('compare'); ?></button><?php endif; ?>
      <button class="icon-btn icon-btn--white" type="button" aria-label="В избранное" aria-pressed="false" data-toggle="fav" data-id="<?php echo (int) $product->get_id(); ?>"><?php echo adaptgo_icon('heart'); ?></button>
    </div>
  </div>
  <div class="product-card__body">
    <?php if ($inline && $cat) : ?>
      <p class="product-card__meta"><?php echo esc_html($cat->name); ?></p>
    <?php elseif (!empty($args['meta'])) : ?>
      <p class="product-card__meta"><?php echo esc_html($args['meta']); ?></p>
    <?php elseif (!$inline && $product->get_sku()) : ?>
      <p class="product-card__meta">Код товара: <?php echo esc_html($product->get_sku()); ?></p>
    <?php endif; ?>
    <h3 class="product-card__title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($name); ?></a></h3>
    <?php if (!$inline) :
        if ($props = adaptgo_card_props($product)) : ?>
          <ul class="product-card__props"><?php foreach ($props as $pr) : ?><li><?php echo esc_html($pr); ?></li><?php endforeach; ?></ul>
        <?php endif;
        [$mod, $icon, $text] = adaptgo_stock($product); ?>
        <span class="stock stock--<?php echo esc_attr($mod); ?>"><?php echo adaptgo_icon($icon) . esc_html($text); ?></span>
    <?php elseif (!$product->is_in_stock()) : ?>
      <p class="product-card__note">Наличие и параметры уточняйте</p>
    <?php endif; ?>
  </div>
  <?php if ($inline) : ?>
    <div class="product-card__footer product-card__footer--inline">
      <span class="product-card__price"><?php echo esc_html($price['text']); ?></span>
      <?php if ($buy) : ?>
        <button class="icon-btn icon-btn--primary" type="button" data-add-to-cart="<?php echo (int) $product->get_id(); ?>" aria-label="Добавить в корзину: <?php echo esc_attr($name); ?>"><?php echo adaptgo_icon('cart'); ?></button>
      <?php else : ?>
        <a class="icon-btn icon-btn--primary" href="<?php echo esc_url($url); ?>" aria-label="Подробнее: <?php echo esc_attr($name); ?>"><?php echo adaptgo_icon('arrow'); ?></a>
      <?php endif; ?>
    </div>
  <?php else : ?>
    <div class="product-card__footer">
      <span class="product-card__price"><?php echo esc_html($price['text']); ?><?php if ($price['old']) : ?> <del class="product-card__old"><?php echo esc_html($price['old']); ?></del><?php endif; ?></span>
      <?php if ($buy) : ?>
        <button class="btn btn--primary btn--block product-card__btn" type="button" data-add-to-cart="<?php echo (int) $product->get_id(); ?>"><?php echo adaptgo_icon('cart'); ?>В корзину</button>
      <?php else : ?>
        <a class="btn btn--light btn--block product-card__btn" href="<?php echo esc_url($url); ?>"><?php echo $price['value'] > 0 && adaptgo_on_order($product) ? 'Под заказ' : ($product->is_type('variable') && $price['value'] > 0 ? 'Выбрать параметры' : 'Подробнее'); ?></a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</article>

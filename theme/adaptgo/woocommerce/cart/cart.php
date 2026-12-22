<?php
/**
 * Корзина.
 *
 * @version 10.8.0
 */
defined('ABSPATH') || exit;
$services = array_filter(adaptgo_services(), fn($s) => $s['where'] === 'cart');
?>
<form class="order" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post" data-cart>
  <div class="order__main">
    <?php wc_print_notices(); ?>
    <div class="cart-head">
      <span class="cart-head__count" data-cart-total="<?php echo (int) WC()->cart->get_cart_contents_count(); ?>"><?php echo esc_html(adaptgo_goods_count(WC()->cart->get_cart_contents_count())); ?></span>
      <button class="cart-head__clear" type="submit" name="ag_clear_cart" value="1" formnovalidate data-cart-clear>Очистить корзину</button>
    </div>
    <?php foreach (WC()->cart->get_cart() as $key => $item) :
        $p = $item['data'];
        if (!$p || !$p->exists() || $item['quantity'] <= 0) {
            continue;
        }
        $url  = $p->get_permalink($item);
        $name = $p->get_title();
        $term = adaptgo_main_term($item['product_id']);
        $qty  = (int) $item['quantity'];
        $max  = $p->get_max_purchase_quantity() > 0 ? min(99, $p->get_max_purchase_quantity()) : 99;
        $options = wc_get_formatted_cart_item_data($item, true); ?>
      <article class="cart-item" data-cart-item>
        <a class="cart-item__media" href="<?php echo esc_url($url); ?>"><?php echo $p->get_image('woocommerce_gallery_thumbnail', ['alt' => $name]); ?></a>
        <div class="cart-item__info">
          <?php if ($term) : ?><p class="cart-item__cat"><?php echo esc_html($term->name); ?></p><?php endif; ?>
          <h3><a class="cart-item__title" href="<?php echo esc_url($url); ?>"><?php echo esc_html($name); ?></a></h3>
          <?php if ($options) : ?><p class="cart-item__cat"><?php echo esc_html(implode(' · ', adaptgo_lines($options))); ?></p><?php endif; ?>
          <div class="cart-item__links">
            <button class="cart-item__action" type="button" aria-pressed="false" data-toggle="fav" data-id="<?php echo (int) $item['product_id']; ?>"><?php echo adaptgo_icon('heart'); ?>В избранное</button>
            <a class="cart-item__action" href="<?php echo esc_url(wc_get_cart_remove_url($key)); ?>" data-cart-remove aria-label="Удалить: <?php echo esc_attr($name); ?>"><?php echo adaptgo_icon('trash'); ?>Удалить</a>
          </div>
        </div>
        <div class="cart-item__qty">
          <div class="stepper" data-stepper>
            <button class="stepper__btn" type="button" aria-label="Уменьшить количество" data-step="-1"<?php disabled($qty <= 1); ?>><?php echo adaptgo_icon('minus'); ?></button><input class="stepper__value" type="number" min="1" max="<?php echo (int) $max; ?>" name="cart[<?php echo esc_attr($key); ?>][qty]" value="<?php echo $qty; ?>" aria-label="Количество: <?php echo esc_attr($name); ?>" inputmode="numeric"><button class="stepper__btn" type="button" aria-label="Увеличить количество" data-step="1"<?php disabled($qty >= $max); ?>><?php echo adaptgo_icon('plus'); ?></button>
          </div>
        </div>
        <div class="cart-item__price">
          <p class="cart-item__sum"><?php echo esc_html(adaptgo_rub((float) $item['line_subtotal'])); ?></p>
          <?php if ($qty > 1) : ?><p class="cart-item__unit"><?php echo esc_html(adaptgo_rub((float) $item['line_subtotal'] / $qty)); ?> / шт.</p><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>

    <?php if ($services) : ?>
      <section class="addons" aria-labelledby="addons-title">
        <div class="addons__head">
          <span class="icon-chip"><?php echo adaptgo_icon('tool'); ?></span>
          <div>
            <h2 class="addons__title" id="addons-title">Сборка и настройка</h2>
            <p class="addons__text">Соберём и настроим технику после доставки. Цены за 1 изделие</p>
          </div>
        </div>
        <?php adaptgo_services_html('cart'); ?>
        <a class="link" href="<?php echo adaptgo_link('delivery'); ?>">Все услуги по доставке и сборке<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a>
      </section>
    <?php endif; ?>
    <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
    <button class="visually-hidden" type="submit" name="update_cart" value="1">Обновить корзину</button>
  </div>
  <aside class="summary" aria-labelledby="summary-title">
    <h2 class="summary__title" id="summary-title">Ваш заказ</h2>
    <?php adaptgo_totals_html(false); ?>
    <a class="btn btn--primary btn--block" href="<?php echo esc_url(wc_get_checkout_url()); ?>">Перейти к оформлению<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a>
    <p class="note note--accent"><?php echo adaptgo_icon('cert'); ?><span>Можно оплатить электронным сертификатом. Подскажем, как это сделать</span></p>
  </aside>
</form>

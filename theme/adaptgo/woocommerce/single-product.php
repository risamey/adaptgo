<?php
/**
 * Страница товара.
 */
defined('ABSPATH') || exit;
get_header();
the_post();

global $product;
$product = wc_get_product(get_the_ID());
$id      = $product->get_id();
$name    = $product->get_name();
$h1      = get_post_meta($id, '_adaptgo_h1', true) ?: $name;
$price   = adaptgo_price($product);
$term    = adaptgo_main_term($id);
$brands  = taxonomy_exists('product_brand') ? get_the_terms($id, 'product_brand') : [];
$brand   = is_array($brands) && $brands ? $brands[0] : null;
$cert    = adaptgo_is_cert($id);
// Срок поставки — только у товаров под заказ: после обмена с 1С товар может появиться в наличии
$order   = adaptgo_on_order($product);
$note    = $order ? (string) get_post_meta($id, '_adaptgo_availability', true) : '';
$images  = array_values(array_unique(array_filter(array_merge([(int) $product->get_image_id()], array_map('intval', $product->get_gallery_image_ids())))));
$groups  = $product->is_type('variable') ? adaptgo_variation_data($product) : null;
$can_buy = $price['value'] > 0 && !$order && $product->is_in_stock() && ($product->is_type('simple') ? $product->is_purchasable() : (bool) $groups);
[$mod, $stock_icon, $stock_text] = adaptgo_stock($product);

$desc  = adaptgo_description((string) $product->get_description());
$specs = adaptgo_specs($product);
$kit   = function_exists('get_field') ? adaptgo_lines(get_field('kit', $id)) : [];
$docs  = function_exists('get_field') ? array_filter((array) (get_field('docs', $id) ?: []), fn($d) => !empty($d['file'])) : [];

$related = array_filter($product->get_upsell_ids());
if (!$related) {
    $related = wc_get_related_products($id, 8);
}
$related = array_slice(array_values(array_filter($related, fn($r) => ($rp = wc_get_product($r)) && $rp->is_visible())), 0, 8);

$ask = adaptgo_link('contacts') . '?product=' . $id . '#feedback';
$tabs = array_filter([
    'description' => $desc !== '' ? 'Описание' : '',
    'specs'       => $specs ? 'Характеристики' : '',
    'kit'         => $kit ? 'Комплектация' : '',
    'docs'        => $docs ? 'Документация' : '',
    'related'     => $related ? 'Похожие товары' : '',
]);
$crumbs = $term ? adaptgo_term_crumbs($term, true) : [['Каталог', adaptgo_shop_url()]];
$crumbs[] = [$name, ''];

WC()->structured_data->generate_product_data($product);
?>
<div class="container page-head"><?php adaptgo_breadcrumbs($crumbs); ?></div>
<?php if (wc_notice_count()) : ?><div class="container notices"><?php wc_print_notices(); ?></div><?php endif; ?>

<div class="container product" data-product>
  <section class="gallery" aria-label="Фотографии товара">
    <div class="gallery__top">
      <?php if ($product->is_on_sale()) : ?><span class="badge badge--sale">Акция</span><?php endif; ?>
      <?php if ($cert) : ?><a class="gallery__cert" href="#buy-cert">Электронный сертификат<?php echo adaptgo_icon('chevron-right'); ?></a><?php endif; ?>
    </div>
    <div class="gallery__main">
      <div class="swiper" data-gallery>
        <div class="swiper-wrapper">
          <?php if ($images) :
              foreach ($images as $i => $img) : ?>
                <div class="swiper-slide gallery__slide" role="group" aria-label="Фото <?php echo $i + 1; ?> из <?php echo count($images); ?>">
                  <?php echo wp_get_attachment_image($img, 'woocommerce_single', false, ['alt' => $name . ', фото ' . ($i + 1), 'loading' => $i ? 'lazy' : 'eager', 'fetchpriority' => $i ? 'auto' : 'high']); ?>
                </div>
              <?php endforeach;
          else : ?>
            <div class="swiper-slide gallery__slide gallery__slide--empty"><?php echo wc_placeholder_img('woocommerce_single'); ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($images) : ?><button class="icon-btn gallery__zoom" type="button" aria-label="Открыть фото на весь экран" data-lightbox-open><?php echo adaptgo_icon('zoom'); ?></button><?php endif; ?>
    </div>
    <?php if (count($images) > 1) : ?>
      <div class="swiper gallery__thumbs" data-gallery-thumbs>
        <div class="swiper-wrapper">
          <?php foreach ($images as $img) : ?><div class="swiper-slide gallery__thumb"><?php echo wp_get_attachment_image($img, 'woocommerce_gallery_thumbnail', false, ['alt' => '', 'loading' => 'lazy']); ?></div><?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <form class="buy" aria-labelledby="product-title" method="post" action="<?php echo esc_url($product->get_permalink()); ?>" data-buy>
    <div>
      <h1 class="buy__title" id="product-title"><?php echo esc_html($h1); ?></h1>
      <p class="buy__meta">
        <?php if ($brand) : ?><a href="<?php echo esc_url(get_term_link($brand)); ?>"><?php echo esc_html($brand->name); ?></a><?php endif; ?>
        <?php if ($product->get_sku()) : ?><span>Код товара: <?php echo esc_html($product->get_sku()); ?></span><?php endif; ?>
      </p>
    </div>
    <div>
      <p class="buy__price"><span class="buy__price-value" data-price><?php echo esc_html($price['text']); ?></span> <del class="buy__old" data-old-price<?php echo $price['old'] ? '' : ' hidden'; ?>><?php echo esc_html($price['old']); ?></del></p>
      <p class="buy__lead"><?php echo adaptgo_icon($stock_icon) . esc_html($note !== '' ? rtrim($note, '. ') : $stock_text); ?></p>
    </div>

    <?php if ($groups) : ?>
      <?php foreach ($groups['groups'] as $g) :
          $long = count($g['values']) > 8 || max(array_map('mb_strlen', $g['values'])) > 22; ?>
        <?php if ($long) : ?>
          <div class="buy__group">
            <label class="buy__label" for="v-<?php echo esc_attr($g['key']); ?>"><?php echo esc_html($g['name']); ?></label>
            <span class="select select--block select--field">
              <select class="select__control" id="v-<?php echo esc_attr($g['key']); ?>" name="attribute_<?php echo esc_attr($g['key']); ?>" required data-option>
                <?php foreach ($g['values'] as $n => $v) : ?><option value="<?php echo esc_attr($v); ?>"<?php selected($n, 0); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?>
              </select>
              <?php echo adaptgo_icon('chevron-down', 'icon select__icon'); ?>
            </span>
          </div>
        <?php else : ?>
          <fieldset class="buy__group">
            <legend class="buy__label"><?php echo esc_html($g['name']); ?></legend>
            <div class="segments">
              <?php foreach ($g['values'] as $n => $v) :
                  $extra = $g['extra'][$v] ?? 0; ?>
                <label class="segment"><input class="segment__input" type="radio" name="attribute_<?php echo esc_attr($g['key']); ?>" value="<?php echo esc_attr($v); ?>" data-option<?php checked($n, 0); ?>><span class="segment__label"><?php echo esc_html($v); ?><?php if ($extra > 0) : ?><span class="segment__extra">+<?php echo esc_html(adaptgo_rub($extra)); ?></span><?php endif; ?></span></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
        <?php endif; ?>
      <?php endforeach; ?>
      <input type="hidden" name="variation_id" value="" data-variation-id>
      <script type="application/json" data-variations><?php echo wp_json_encode($groups['variations'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
    <?php endif; ?>

    <?php if ($can_buy) : ?>
      <input type="hidden" name="add-to-cart" value="<?php echo (int) $id; ?>">
      <input type="hidden" name="product_id" value="<?php echo (int) $id; ?>">
      <input type="hidden" name="quantity" value="1">
    <?php endif; ?>
    <div class="buy__actions">
      <?php if ($can_buy) : ?>
        <button class="btn btn--primary" type="submit" data-add-to-cart="<?php echo $product->is_type('simple') ? (int) $id : 0; ?>"><?php echo adaptgo_icon('cart'); ?>В корзину</button>
      <?php elseif ($order && $price['value'] > 0) : ?>
        <a class="btn btn--primary" href="<?php echo esc_url($ask); ?>" data-modal-open="order"><?php echo adaptgo_icon('clock'); ?>Под заказ</a>
      <?php else : ?>
        <a class="btn btn--primary" href="<?php echo esc_url($ask); ?>" data-modal-open="<?php echo $price['value'] > 0 ? 'question' : 'quote'; ?>"><?php echo $price['value'] > 0 ? 'Уточнить наличие' : 'Узнать цену'; ?></a>
      <?php endif; ?>
      <button class="icon-btn icon-btn--lg" type="button" aria-label="В избранное" aria-pressed="false" data-toggle="fav" data-id="<?php echo (int) $id; ?>"><?php echo adaptgo_icon('heart'); ?></button>
      <button class="icon-btn icon-btn--lg" type="button" aria-label="Сравнить" aria-pressed="false" data-toggle="compare" data-id="<?php echo (int) $id; ?>"><?php echo adaptgo_icon('compare'); ?></button>
    </div>
    <a class="btn btn--outline btn--block btn--wrap" href="<?php echo esc_url($ask); ?>" data-modal-open="quote">Запросить индивидуальное ценовое предложение</a>
    <div class="buy__divider"></div>
    <?php if ($cert) :
        $code = preg_match('~\b(\d{1,2}-\d{2}-\d{2}(?:\.\d+)?)\b~', wp_strip_all_tags($product->get_description()), $m) ? $m[1] : ''; ?>
      <div class="buy__info buy__cert" id="buy-cert">
        <span class="icon-chip icon-chip--white"><?php echo adaptgo_icon('cert'); ?></span>
        <div>
          <p class="buy__info-title">Можно купить по электронному сертификату</p>
          <?php if ($code) : ?><p class="buy__info-text">Код ТСР: <?php echo esc_html($code); ?></p><?php endif; ?>
          <a class="link" href="<?php echo adaptgo_link('payment'); ?>">Условия приобретения<?php echo adaptgo_icon('arrow-up-right'); ?></a>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($places = function_exists('adaptgo_product_warehouses') ? adaptgo_product_warehouses($product) : []) : ?>
      <div class="buy__info">
        <span class="icon-chip"><?php echo adaptgo_icon('pin'); ?></span>
        <div>
          <p class="buy__info-title">Где в наличии</p>
          <?php foreach ($places as [$pn, $pa]) : ?><p class="buy__info-text"><?php echo esc_html($pn . ($pa !== '' ? ' — ' . $pa : '')); ?></p><?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
    <div class="buy__info">
      <span class="icon-chip"><?php echo adaptgo_icon('truck'); ?></span>
      <div>
        <p class="buy__info-title">Доставка</p>
        <p class="buy__info-text">Способы и стоимость — при оформлении заказа.</p>
      </div>
    </div>
    <a class="btn btn--outline btn--block" href="<?php echo esc_url($ask); ?>" data-modal-open="question"><?php echo adaptgo_icon('chat'); ?>Задать вопрос о товаре</a>
  </form>
</div>

<div class="container">
  <?php if (count($tabs) > 1) : ?>
    <nav class="tabs" aria-label="Разделы товара" data-tabs>
      <div class="tabs__list">
        <span class="tabs__indicator" aria-hidden="true" data-tabs-indicator></span>
        <?php foreach ($tabs as $k => $t) : ?><a class="tabs__link<?php echo $k === array_key_first($tabs) ? ' is-active' : ''; ?>" href="#<?php echo esc_attr($k); ?>" data-tab><?php echo esc_html($t); ?></a><?php endforeach; ?>
      </div>
    </nav>
  <?php endif; ?>

  <?php if ($desc !== '') : ?>
    <section class="panel" id="description" aria-labelledby="h-description">
      <h2 class="panel__title" id="h-description">Описание</h2>
      <div class="content content--product"><?php echo $desc; // очищено в adaptgo_description() ?></div>
    </section>
  <?php endif; ?>

  <?php if ($specs) : ?>
    <section class="panel" id="specs" aria-labelledby="h-specs">
      <h2 class="panel__title" id="h-specs">Характеристики</h2>
      <dl class="props<?php echo count($specs) > 6 ? ' props--2' : ''; ?>">
        <?php foreach ($specs as [$k, $v]) : ?><div class="props__row"><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div><?php endforeach; ?>
      </dl>
    </section>
  <?php endif; ?>

  <?php if ($kit) : ?>
    <section class="panel" id="kit" aria-labelledby="h-kit">
      <h2 class="panel__title" id="h-kit">Комплектация</h2>
      <ul class="check-list check-list--3">
        <?php foreach ($kit as $k) : ?><li class="check-list__item"><?php echo adaptgo_icon('check'); ?><span><?php echo esc_html($k); ?></span></li><?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <?php if ($docs) : ?>
    <section class="panel" id="docs" aria-labelledby="h-docs">
      <h2 class="panel__title" id="h-docs">Документация</h2>
      <?php foreach ($docs as $d) : ?>
        <div class="doc-row">
          <p class="doc-row__title"><?php echo adaptgo_icon('doc') . esc_html($d['title'] ?: get_the_title($d['file'])); ?></p>
          <a class="btn btn--outline btn--sm" href="<?php echo esc_url(wp_get_attachment_url((int) $d['file'])); ?>" target="_blank" rel="noopener">Посмотреть</a>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</div>

<?php if ($related) : ?>
  <section class="section container" id="related" aria-labelledby="h-related">
    <div class="section__head">
      <h2 class="section__title" id="h-related">Похожие товары</h2>
      <div class="section__head-side">
        <a class="section__link" href="<?php echo esc_url($term ? get_term_link($term) : adaptgo_shop_url()); ?>">В каталог<?php echo adaptgo_icon('arrow-up-right'); ?></a>
        <div class="carousel__nav">
          <button class="icon-btn icon-btn--white" type="button" aria-label="Назад" data-related-prev><?php echo adaptgo_icon('arrow-left'); ?></button>
          <button class="icon-btn icon-btn--white" type="button" aria-label="Вперёд" data-related-next><?php echo adaptgo_icon('arrow'); ?></button>
        </div>
      </div>
    </div>
    <div class="carousel"><div class="swiper" data-related><div class="swiper-wrapper">
      <?php foreach ($related as $r) : ?><div class="swiper-slide"><?php get_template_part('template-parts/product-card', null, ['product' => $r, 'variant' => 'catalog']); ?></div><?php endforeach; ?>
    </div></div></div>
  </section>
<?php endif; ?>

<?php if ($images) : ?>
  <dialog class="lightbox" aria-label="Фотографии товара" data-lightbox>
    <div class="lightbox__frame">
      <button class="icon-btn lightbox__close" type="button" aria-label="Закрыть" data-lightbox-close><?php echo adaptgo_icon('close'); ?></button>
      <div class="swiper lightbox__swiper" data-lightbox-swiper><div class="swiper-wrapper">
        <?php foreach ($images as $i => $img) : ?>
          <div class="swiper-slide lightbox__slide"><div class="swiper-zoom-container"><?php echo wp_get_attachment_image($img, 'full', false, ['alt' => $name . ', фото ' . ($i + 1), 'loading' => 'lazy', 'srcset' => '', 'sizes' => '']); ?></div></div>
        <?php endforeach; ?>
      </div></div>
      <button class="icon-btn icon-btn--white lightbox__nav lightbox__nav--prev" type="button" aria-label="Предыдущее фото" data-lightbox-prev><?php echo adaptgo_icon('arrow-left'); ?></button>
      <button class="icon-btn icon-btn--white lightbox__nav lightbox__nav--next" type="button" aria-label="Следующее фото" data-lightbox-next><?php echo adaptgo_icon('arrow'); ?></button>
    </div>
  </dialog>
<?php endif;
if ($order) {
    get_template_part('template-parts/modal-form', null, ['role' => 'order', 'title' => 'Товар под заказ', 'done' => 'Заявка отправлена', 'product' => $product]);
}
get_template_part('template-parts/modal-form', null, ['role' => 'question', 'title' => 'Задать вопрос о товаре', 'done' => 'Вопрос отправлен', 'product' => $product]);
get_template_part('template-parts/modal-form', null, ['role' => 'quote', 'title' => 'Индивидуальное ценовое предложение', 'done' => 'Запрос отправлен', 'product' => $product]);
get_footer();

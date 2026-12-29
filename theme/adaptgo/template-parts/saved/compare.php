<?php
defined('ABSPATH') || exit;
$products = $args['products'] ?? [];
if (!$products) : ?>
  <div class="empty empty--big">
    <span class="empty__icon"><?php echo adaptgo_icon('compare'); ?></span>
    <p class="empty__title">Сравнивать пока нечего</p>
    <p class="empty__text">Нажмите на стрелки на карточке товара — он появится здесь рядом с другими, и будет видно, чем они отличаются.</p>
    <div class="empty__actions"><a class="btn btn--primary" href="<?php echo adaptgo_link('catalog'); ?>">Перейти в каталог<?php echo adaptgo_icon('arrow', 'icon btn__arrow'); ?></a><a class="btn btn--light" href="<?php echo adaptgo_link('home', '#assistant'); ?>">Помощь с выбором</a></div>
  </div>
  <?php return;
endif;
$groups = adaptgo_saved_groups($products);
$first = array_key_first($groups);
?>
<div class="compare-bar">
  <div class="pills" role="group" aria-label="Категории">
    <?php foreach ($groups as $id => $g) : ?><button class="pill" type="button" aria-pressed="<?php echo $id === $first ? 'true' : 'false'; ?>" data-saved-tab="<?php echo (int) $id; ?>"><?php echo esc_html($g['name']); ?> <span class="pill__n"><?php echo count($g['items']); ?></span></button><?php endforeach; ?>
  </div>
  <div class="compare-bar__side">
    <label class="switch"><input class="switch__input" type="checkbox" role="switch" data-compare-diff><span class="switch__track" aria-hidden="true"></span>Только различия</label>
    <button class="text-btn" type="button" data-saved-clear><?php echo adaptgo_icon('trash'); ?>Очистить список</button>
  </div>
</div>
<?php foreach ($groups as $id => $g) :
    $items = $g['items'];
    $n = count($items);
    $cols = max(4, $n);
    $term = $id ? get_term($id, 'product_cat') : null;
    $rows = adaptgo_compare_rows($items); ?>
  <div class="compare<?php echo $n > 4 ? ' compare--wide' : ''; ?>" data-group="<?php echo (int) $id; ?>" style="--n: <?php echo $cols; ?>; --m: <?php echo $n; ?>"<?php echo $id === $first ? '' : ' hidden'; ?>>
    <div class="compare__scroll" tabindex="0" role="table" aria-label="Сравнение: <?php echo esc_attr($g['name']); ?>">
      <div class="compare__row compare__row--head" role="row">
        <div class="compare__side" role="columnheader"><b><?php echo esc_html(adaptgo_goods_count($n)); ?></b><?php if ($n > 1) : ?><span>Одинаковые параметры приглушены</span><?php endif; ?></div>
        <?php foreach ($items as $p) :
            $price = adaptgo_price($p);
            $buy = $price['value'] > 0 && $p->is_type('simple') && $p->is_purchasable() && $p->is_in_stock(); ?>
          <div class="compare__card" role="columnheader">
            <a class="compare__media" href="<?php echo esc_url($p->get_permalink()); ?>" tabindex="-1" aria-hidden="true"><?php echo $p->get_image('woocommerce_thumbnail', ['alt' => '', 'loading' => 'eager']); ?></a>
            <button class="icon-btn icon-btn--white icon-btn--sm compare__remove" type="button" aria-label="Убрать из сравнения: <?php echo esc_attr($p->get_name()); ?>" data-saved-remove="<?php echo (int) $p->get_id(); ?>"><?php echo adaptgo_icon('close'); ?></button>
            <a class="compare__name" href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo esc_html($p->get_name()); ?></a>
            <span class="compare__price"><?php echo esc_html($price['text']); ?></span>
            <?php if ($buy) : ?><button class="btn btn--primary btn--sm btn--block" type="button" data-add-to-cart="<?php echo (int) $p->get_id(); ?>"><?php echo adaptgo_icon('cart'); ?>В корзину</button>
            <?php else : ?><a class="btn btn--light btn--sm btn--block" href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo $price['value'] > 0 && adaptgo_on_order($p) ? 'Под заказ' : ($p->is_type('variable') && $price['value'] > 0 ? 'Выбрать параметры' : 'Подробнее'); ?></a><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if ($n < 4) : ?><a class="compare__add" href="<?php echo esc_url($term instanceof WP_Term ? get_term_link($term) : adaptgo_shop_url()); ?>"><span class="icon-chip"><?php echo adaptgo_icon('plus'); ?></span>Добавить товар<br>из каталога</a><?php endif; ?>
      </div>
      <?php foreach ($rows as $title => $list) : ?>
        <div class="compare__group" role="rowgroup">
          <p class="compare__label"><?php echo esc_html($title); ?></p>
          <?php foreach ($list as $r) : ?>
            <div class="compare__row<?php echo $r['same'] ? ' is-same' : ''; ?>" role="row">
              <div class="compare__param" role="rowheader"><span><?php echo esc_html($r['name']); ?><?php if ($r['same']) : ?> <small>одинаково</small><?php endif; ?></span></div>
              <?php foreach ($r['values'] as $i => $v) : ?><div class="compare__cell<?php echo $i === $r['best'] ? ' is-best' : ''; ?>" role="cell"><?php echo $v['html']; // собрано и экранировано в adaptgo_compare_rows() ?><?php if ($i === $r['best']) : ?> <span class="compare__best"><?php echo esc_html($r['label']); ?></span><?php endif; ?></div><?php endforeach; ?>
              <?php for ($k = $n; $k < $cols; $k++) : ?><div class="compare__cell compare__cell--void" aria-hidden="true"></div><?php endfor; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endforeach;

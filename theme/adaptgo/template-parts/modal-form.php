<?php
/**
 * Модалка с формой Contact Form 7. Аргументы: role (question|quote|order|general), title, done (заголовок успеха), product (или null).
 */
defined('ABSPATH') || exit;
$id = adaptgo_cf7_id($args['role']);
$product = $args['product'];
if (!$id || !function_exists('wpcf7_contact_form')) {
    return;
}
$card = function (string $class = '') use ($product) {
    if (!$product) {
        return;
    } ?>
  <div class="modal__product<?php echo $class; ?>">
    <span class="modal__thumb"><?php echo $product->get_image('woocommerce_gallery_thumbnail', ['alt' => '', 'loading' => 'lazy']); ?></span>
    <span><b><?php echo esc_html($product->get_name()); ?></b><?php if ($product->get_sku()) : ?><small>Код товара: <?php echo esc_html($product->get_sku()); ?></small><?php endif; ?></span>
  </div>
<?php }; ?>
<dialog class="modal" id="modal-<?php echo esc_attr($args['role']); ?>" aria-labelledby="modal-<?php echo esc_attr($args['role']); ?>-t" data-modal>
  <div class="modal__frame" data-modal-frame>
    <button class="modal__handle" type="button" tabindex="-1" aria-hidden="true" data-modal-handle></button>
    <button class="icon-btn modal__close" type="button" aria-label="Закрыть" data-modal-close><?php echo adaptgo_icon('close'); ?></button>
    <div class="modal__view" data-modal-form data-product="<?php echo $product ? (int) $product->get_id() : 0; ?>">
      <h2 class="modal__title" id="modal-<?php echo esc_attr($args['role']); ?>-t"><?php echo esc_html($args['title']); ?></h2>
      <?php $card(); ?>
      <?php echo do_shortcode('[contact-form-7 id="' . $id . '"]'); ?>
    </div>
    <div class="modal__view modal__view--done" data-modal-done hidden>
      <span class="modal__ok"><?php echo adaptgo_icon('check'); ?></span>
      <h2 class="modal__title" tabindex="-1" data-modal-done-title><?php echo esc_html($args['done']); ?></h2>
      <p class="modal__text">Мы ответим по телефону <b data-modal-phone></b></p>
      <?php $card(' modal__product--done'); ?>
      <button class="btn btn--primary btn--block" type="button" data-modal-close><?php echo $product ? 'Вернуться к товару' : 'Закрыть'; ?></button>
    </div>
  </div>
</dialog>

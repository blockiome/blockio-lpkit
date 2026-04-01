<?php
/** LPKit Sticky Cart - idêntico ao WCX sticky mas para landing pages */
global $post;

if (!$post) return;
if (!class_exists('WooCommerce') || !class_exists('\BlockIO_WCX_LPKIT_Post_Meta')) return;

$products_data = \BlockIO_WCX_LPKIT_Post_Meta::get_post_products($post->ID);
$primary_attribute = \BlockIO_WCX_LPKIT_Post_Meta::get_primary_attribute($post->ID);
$primary_product_id = \BlockIO_WCX_LPKIT_Post_Meta::get_primary_product($post->ID);

if (empty($products_data) || empty($primary_attribute)) return;

$grouped_by_attribute = [];
foreach ($products_data as $product_data) {
    $product_info = \BlockIO_WCX_LPKIT_Product_Mapper::get_product_data($product_data['product_id']);
    if (!$product_info) continue;
    $av = $product_data['attribute_value'];
    if (!isset($grouped_by_attribute[$av])) $grouped_by_attribute[$av] = [];
    $grouped_by_attribute[$av][] = $product_info;
}

$first_attribute_value = array_key_first($grouped_by_attribute);
$first_product = $grouped_by_attribute[$first_attribute_value][0];
if ($primary_product_id) {
    foreach ($grouped_by_attribute as $attr_value => $products) {
        foreach ($products as $product) {
            if ($product['id'] == $primary_product_id) {
                $first_attribute_value = $attr_value;
                $first_product = $product;
                break 2;
            }
        }
    }
}

$is_variable = !empty($first_product['variations']);
$cart_count = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
$show_add_to_cart = isset($props['show_add_to_cart']) ? (bool) $props['show_add_to_cart'] : true;
$add_to_cart_text = isset($props['add_to_cart_text']) && $props['add_to_cart_text'] ? esc_html($props['add_to_cart_text']) : __('Adicionar ao carrinho', 'blockio-lpkit');

if (!$show_add_to_cart) return;

$img_url = !empty($first_product['images'][0]['url']) ? $first_product['images'][0]['url'] : wc_placeholder_img_src('woocommerce_thumbnail');
$price = $first_product['sale_price'] ?: $first_product['price'] ?: $first_product['regular_price'];
$price_html = '<span class="woocommerce-Price-amount">R$ ' . number_format((float) $price, 2, ',', '.') . '</span>';
$short_desc = !empty($first_product['short_description']) ? wp_kses_post($first_product['short_description']) : '';

$el = $this->el('div', [
    'class' => ['blockio-lp-sticky-cart', 'el-element'],
    'data-post-id' => $post->ID,
    'data-product-id' => $first_product['id'],
    'data-is-variable' => $is_variable ? '1' : '0',
    'data-ajax-url' => esc_url(admin_url('admin-ajax.php')),
    'data-nonce' => wp_create_nonce('blockio_wcx_add_to_cart'),
]);
?>
<?= $el($props, $attrs ?? []) ?>
    <div class="blockio-lp-sticky-cart__container">
        <button type="button" class="blockio-lp-sticky-cart__btn blockio-lp-sticky-cart__btn--add-to-cart" data-action="add-to-cart">
            <?php echo $add_to_cart_text; ?>
        </button>
        <button type="button" class="blockio-lp-sticky-cart__btn blockio-lp-sticky-cart__btn--cart" data-blockio-open-sidecart aria-label="<?php esc_attr_e('Abrir carrinho', 'blockio-lpkit'); ?>">
            <span class="blockio-lp-sticky-cart__cart-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            </span>
            <span class="blockio-lp-sticky-cart__cart-count"><?php echo (int) $cart_count; ?></span>
        </button>
    </div>
    <?php if ($is_variable) : ?>
    <div id="blockio-lp-sticky-variation-modal" class="blockio-lp-sticky-modal" uk-modal>
        <div class="uk-modal-dialog blockio-lp-sticky-modal__dialog">
            <button class="uk-modal-close-default" type="button" uk-close></button>
            <div class="uk-modal-body blockio-lp-sticky-modal__body">
                <div class="blockio-lp-sticky-modal__grid">
                    <div class="blockio-lp-sticky-modal__row blockio-lp-sticky-modal__row--top">
                        <div class="blockio-lp-sticky-modal__col blockio-lp-sticky-modal__col--img">
                            <div class="blockio-lp-sticky-modal__image">
                                <img id="blockio-lp-sticky-modal-image" src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($first_product['name']); ?>" />
                            </div>
                        </div>
                        <div class="blockio-lp-sticky-modal__col blockio-lp-sticky-modal__col--info">
                            <h2 class="blockio-lp-sticky-modal__title"><?php echo esc_html($first_product['name']); ?></h2>
                            <div class="blockio-lp-sticky-modal__price" id="blockio-lp-sticky-modal-price"><?php echo $price_html; ?></div>
                            <?php if ($short_desc) : ?><div class="blockio-lp-sticky-modal__desc"><?php echo $short_desc; ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="blockio-lp-sticky-modal__row blockio-lp-sticky-modal__row--vars">
                        <div id="blockio-lp-sticky-modal-variations"><p class="uk-text-center" style="padding:20px;">Carregando opções...</p></div>
                    </div>
                    <div class="blockio-lp-sticky-modal__row blockio-lp-sticky-modal__row--btn">
                        <button type="button" class="blockio-lp-sticky-modal__add-to-cart blockio-lp-sticky-cart__btn blockio-lp-sticky-cart__btn--add-to-cart" disabled data-action="add-to-cart"><?php echo $add_to_cart_text; ?></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?= $el->end() ?>

<style>
.blockio-lp-sticky-cart { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000; background: #fff; border-top: 1px solid rgba(0,0,0,0.1); box-shadow: 0 -2px 10px rgba(0,0,0,0.1); padding: 12px 16px; padding-bottom: calc(12px + env(safe-area-inset-bottom)); }
.blockio-lp-sticky-cart__container { display: flex; flex-wrap: nowrap; gap: 12px; max-width: 1200px; margin: 0 auto; justify-content: flex-end; align-items: center; }
.blockio-lp-sticky-cart__btn { padding: 14px 24px; border-radius: 8px; font-size: 16px; font-weight: 600; background: #692234; color: #fff; border: none; cursor: pointer; }
.blockio-lp-sticky-cart__btn:hover:not(:disabled) { background: #5a1d2a; }
.blockio-lp-sticky-cart__btn:disabled { opacity: 0.6; cursor: not-allowed; }
.blockio-lp-sticky-cart__btn--cart { display: flex; align-items: center; gap: 8px; padding: 10px 16px; }
.blockio-lp-sticky-modal.uk-modal.uk-open { display: flex !important; align-items: flex-end !important; justify-content: center !important; padding: 0 0 env(safe-area-inset-bottom) 0 !important; }
.blockio-lp-sticky-modal.uk-open .uk-modal-dialog { margin: 0 !important; max-height: 85vh; }
.blockio-lp-sticky-modal__dialog { width: 100%; max-width: 100%; border-radius: 16px 16px 0 0; margin: 0; overflow: hidden; }
.blockio-lp-sticky-modal__body { overflow-y: auto; max-height: 85vh; padding: 20px; }
.blockio-lp-sticky-modal__row--top { display: grid; grid-template-columns: 1fr 2fr; gap: 16px; align-items: start; }
.blockio-lp-sticky-modal__image img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 8px; }
.blockio-lp-sticky-modal__title { font-size: 16px; margin: 0 0 8px 0; }
.blockio-lp-sticky-modal .color-option { cursor: pointer; }
.blockio-lp-sticky-modal .size-option { cursor: pointer; padding: 8px 12px; border: 2px solid #ddd; border-radius: 6px; }
.blockio-lp-sticky-modal .size-option.active, .blockio-lp-sticky-modal .color-option.active .color-circle { border-color: #692234; }
.blockio-lp-sticky-modal .size-option.disabled { opacity: 0.4; pointer-events: none; }
</style>

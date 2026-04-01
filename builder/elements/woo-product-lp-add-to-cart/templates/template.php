<?php
/** LPKit: classes carregadas pelo plugin blockio-lpkit */
global $post;

if (!$post) {
    return;
}

$products_data = \BlockIO_WCX_LPKIT_Post_Meta::get_post_products($post->ID);
$primary_attribute = \BlockIO_WCX_LPKIT_Post_Meta::get_primary_attribute($post->ID);
$primary_product_id = \BlockIO_WCX_LPKIT_Post_Meta::get_primary_product($post->ID);

if (empty($products_data) || empty($primary_attribute)) {
    return;
}

$grouped_by_attribute = array();

foreach ($products_data as $product_data) {
    $product_id = $product_data['product_id'];
    $attribute_value = $product_data['attribute_value'];
    
    $product_info = \BlockIO_WCX_LPKIT_Product_Mapper::get_product_data($product_id);
    if (!$product_info) {
        continue;
    }
    
    if (!isset($grouped_by_attribute[$attribute_value])) {
        $grouped_by_attribute[$attribute_value] = array();
    }
    $grouped_by_attribute[$attribute_value][] = $product_info;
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

$button_classes = array(
    'uk-button',
    'blockio-woo-product-lp-add-to-cart',
    'el-element',
);

if ($props['button_style'] !== 'default') {
    $button_classes[] = 'uk-button-' . $props['button_style'];
}

if ($props['button_size'] !== 'default') {
    $button_classes[] = 'uk-button-' . $props['button_size'];
}

if ($props['button_width'] === '1-1') {
    $button_classes[] = 'uk-width-1-1';
}

$button_text = $props['button_text'] ?: 'Adicionar ao Carrinho';
$show_buy_now = !empty($props['show_buy_now']);
$buy_now_text = isset($props['buy_now_text']) && $props['buy_now_text'] !== '' ? $props['buy_now_text'] : __('Comprar agora', 'blockio-lpkit');

$btn_style = $props['button_style'] === 'primary' ? 'background-color: rgba(105, 34, 52, 1)!important; border-color: rgba(105, 34, 52, 1)!important;' : '';
$btn_class = implode(' ', $button_classes);

$el = $this->el('div', [
    'class' => ['blockio-woo-product-lp-add-to-cart-wrap', 'el-element'],
    'data-post-id' => $post->ID,
]);
?>

<?= $el($props, $attrs) ?>
    <button type="button" class="<?php echo esc_attr($btn_class); ?> blockio-woo-product-lp-add-to-cart" data-post-id="<?php echo esc_attr($post->ID); ?>" data-product-id="<?php echo esc_attr($first_product['id']); ?>" data-action="add-to-cart"<?php echo $btn_style ? ' style="' . esc_attr($btn_style) . '"' : ''; ?>><?php echo esc_html($button_text); ?></button>
    <?php if ($show_buy_now) : ?>
    <button type="button" class="<?php echo esc_attr($btn_class); ?> blockio-woo-product-lp-buy-now" data-post-id="<?php echo esc_attr($post->ID); ?>" data-product-id="<?php echo esc_attr($first_product['id']); ?>" data-action="buy-now"<?php echo $btn_style ? ' style="' . esc_attr($btn_style) . '"' : ''; ?>><?php echo esc_html($buy_now_text); ?></button>
    <?php endif; ?>
<?= $el->end() ?>

<style>
.blockio-woo-product-lp-add-to-cart-wrap { display: flex; flex-wrap: wrap; gap: 10px; }
.blockio-woo-product-lp-add-to-cart-wrap .uk-width-1-1 { flex: 1 1 100%; }
</style>
<script>
(function() {
    const wrap = document.querySelector('.blockio-woo-product-lp-add-to-cart-wrap[data-post-id="<?php echo esc_js($post->ID); ?>"]') || document.querySelector('.blockio-woo-product-lp-add-to-cart-wrap');
    if (!wrap) return;
    
    const buttons = wrap.querySelectorAll('.blockio-woo-product-lp-add-to-cart, .blockio-woo-product-lp-buy-now');
    const addBtn = wrap.querySelector('.blockio-woo-product-lp-add-to-cart');
    let isAdding = false;
    
    function setButtonsProductData(productId, variationId, variationAttributes) {
        buttons.forEach(function(btn) {
            btn.dataset.productId = productId || '';
            btn.dataset.variationId = variationId || '';
            btn.dataset.variationAttributes = variationAttributes ? JSON.stringify(variationAttributes) : '';
            btn.disabled = !productId;
            if (productId) btn.classList.remove('uk-disabled'); else btn.classList.add('uk-disabled');
        });
    }
    
    document.addEventListener('blockio:product:changed', function(e) {
        if (e.detail.postId !== <?php echo (int) $post->ID; ?>) return;
        if (e.detail.productId) {
            setButtonsProductData(e.detail.productId, e.detail.variationId || null, e.detail.variationAttributes || {});
        } else {
            setButtonsProductData('', '', {});
        }
    });
    
    function doAddToCart(btn, redirectToCart) {
        if (btn.classList.contains('uk-disabled') || isAdding) return;
        
        const productId = parseInt(btn.dataset.productId);
        const variationId = btn.dataset.variationId ? parseInt(btn.dataset.variationId) : null;
        const variationAttributes = btn.dataset.variationAttributes ? JSON.parse(btn.dataset.variationAttributes) : {};
        
        if (!productId) {
            alert('<?php echo esc_js(__('Produto não selecionado. Por favor, selecione uma opção.', 'blockio-lpkit')); ?>');
            return;
        }
        
        isAdding = true;
        buttons.forEach(function(b) { b.disabled = true; b.classList.add('uk-disabled'); });
        const originalText = btn.textContent;
        btn.textContent = '<?php echo esc_js(__('Adicionando...', 'blockio-woo-lpkit')); ?>';
        
        const ajaxData = {
            action: 'blockio_lpkit_add_to_cart',
            nonce: '<?php echo wp_create_nonce('blockio_lpkit_add_to_cart'); ?>',
            product_id: productId,
            quantity: 1
        };
        if (variationId) ajaxData.variation_id = variationId;
        Object.keys(variationAttributes).forEach(function(key) { ajaxData[key] = variationAttributes[key]; });
        
        fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(ajaxData)
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                btn.textContent = '<?php echo esc_js(__('Adicionado!', 'blockio-woo-lpkit')); ?>';
                btn.classList.add('uk-button-success');
                if (typeof jQuery !== 'undefined') {
                    jQuery('body').trigger('added_to_cart', [data.data.fragments, data.data.cart_hash, jQuery(btn)]);
                }
                try {
                    document.dispatchEvent(new CustomEvent('blockio_wcx_added_to_cart', { detail: { fragments: data.data.fragments } }));
                } catch (err) {}
                if (redirectToCart) {
                    window.location.href = data.data.cart_url || '<?php echo esc_url(wc_get_cart_url()); ?>';
                } else {
                    setTimeout(function() {
                        btn.textContent = originalText;
                        btn.classList.remove('uk-button-success');
                        buttons.forEach(function(b) { b.disabled = false; b.classList.remove('uk-disabled'); });
                        isAdding = false;
                    }, 1500);
                }
            } else {
                btn.textContent = (data.data && data.data.message) || '<?php echo esc_js(__('Erro ao adicionar', 'blockio-woo-lpkit')); ?>';
                btn.classList.add('uk-button-danger');
                setTimeout(function() {
                    btn.textContent = originalText;
                    btn.classList.remove('uk-button-danger');
                    buttons.forEach(function(b) { b.disabled = false; b.classList.remove('uk-disabled'); });
                    isAdding = false;
                }, 2000);
            }
        })
        .catch(function() {
            btn.textContent = '<?php echo esc_js(__('Erro ao adicionar', 'blockio-woo-lpkit')); ?>';
            btn.classList.add('uk-button-danger');
            setTimeout(function() {
                btn.textContent = addBtn ? addBtn.textContent : '<?php echo esc_js(__('Adicionar ao Carrinho', 'blockio-lpkit')); ?>';
                btn.classList.remove('uk-button-danger');
                buttons.forEach(function(b) { b.disabled = false; b.classList.remove('uk-disabled'); });
                isAdding = false;
            }, 2000);
        });
    }
    
    buttons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            doAddToCart(this, this.getAttribute('data-action') === 'buy-now');
        });
    });
})();
</script>

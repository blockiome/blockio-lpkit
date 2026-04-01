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

$price = $first_product['sale_price'] ?: $first_product['price'] ?: $first_product['regular_price'];
$regular_price = $first_product['regular_price'];
$has_sale = $first_product['sale_price'] && $first_product['sale_price'] < $regular_price;

$el = $this->el('div', [
    'class' => [
        'blockio-woo-product-lp-price',
        'el-element',
    ],
    'data-post-id' => $post->ID,
    'data-price' => $price,
    'data-regular-price' => $regular_price,
    'data-sale-price' => $first_product['sale_price'] ?: '',
]);

?>

<?= $el($props, $attrs) ?>
    <div class="blockio-price-content">
        <?php if ($has_sale && $props['show_sale_price']) : ?>
            <del class="blockio-regular-price">
                <span class="woocommerce-Price-amount">
                    <?php 
                    $format = $props['price_format'] ?: 'R$ {price}';
                    echo str_replace('{price}', number_format($regular_price, 2, ',', '.'), $format);
                    ?>
                </span>
            </del>
            <ins class="blockio-sale-price">
                <span class="woocommerce-Price-amount">
                    <?php 
                    $format = $props['price_format'] ?: 'R$ {price}';
                    echo str_replace('{price}', number_format($first_product['sale_price'], 2, ',', '.'), $format);
                    ?>
                </span>
            </ins>
        <?php else : ?>
            <span class="woocommerce-Price-amount blockio-current-price">
                <?php 
                $format = $props['price_format'] ?: 'R$ {price}';
                echo str_replace('{price}', number_format($price, 2, ',', '.'), $format);
                ?>
            </span>
        <?php endif; ?>
    </div>
<?= $el->end() ?>

<script>
(function() {
    const priceEl = document.querySelector('.blockio-woo-product-lp-price[data-post-id="<?php echo esc_js($post->ID); ?>"]');
    if (!priceEl) return;
    
    // Listen for product changes
    document.addEventListener('blockio:product:changed', function(e) {
        if (e.detail.postId !== <?php echo $post->ID; ?>) return;
        
        if (e.detail.product) {
            const product = e.detail.product;
            const price = product.sale_price || product.price || product.regular_price;
            const regularPrice = product.regular_price;
            const salePrice = product.sale_price;
            const hasSale = salePrice && salePrice < regularPrice;
            
            priceEl.dataset.price = price;
            priceEl.dataset.regularPrice = regularPrice;
            priceEl.dataset.salePrice = salePrice || '';
            
            const contentEl = priceEl.querySelector('.blockio-price-content');
            if (!contentEl) return;
            
            let priceHtml = '';
            const format = '<?php echo esc_js($props['price_format'] ?: 'R$ {price}'); ?>';
            
            if (hasSale && <?php echo $props['show_sale_price'] ? 'true' : 'false'; ?>) {
                priceHtml = '<del class="blockio-regular-price">' +
                    '<span class="woocommerce-Price-amount">' +
                    format.replace('{price}', parseFloat(regularPrice).toFixed(2).replace('.', ',')) +
                    '</span></del> ' +
                    '<ins class="blockio-sale-price">' +
                    '<span class="woocommerce-Price-amount">' +
                    format.replace('{price}', parseFloat(salePrice).toFixed(2).replace('.', ',')) +
                    '</span></ins>';
            } else {
                priceHtml = '<span class="woocommerce-Price-amount blockio-current-price">' +
                    format.replace('{price}', parseFloat(price).toFixed(2).replace('.', ',')) +
                    '</span>';
            }
            
            contentEl.innerHTML = priceHtml;
        }
    });
})();
</script>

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

$title_element = $props['title_element'] ?? 'h1';

$el = $this->el($title_element, [
    'class' => [
        'blockio-woo-product-lp-title',
        'el-element',
    ],
    'data-post-id' => $post->ID,
    'data-product-name' => $first_product['name'],
]);

?>

<?= $el($props, $attrs) ?>
    <?php echo esc_html($first_product['name']); ?>
<?= $el->end() ?>

<script>
(function() {
    const titleEl = document.querySelector('.blockio-woo-product-lp-title[data-post-id="<?php echo esc_js($post->ID); ?>"]');
    if (!titleEl) return;
    
    // Listen for product changes
    document.addEventListener('blockio:product:changed', function(e) {
        if (e.detail.postId !== <?php echo $post->ID; ?>) return;
        
        if (e.detail.product && e.detail.product.name) {
            titleEl.textContent = e.detail.product.name;
            titleEl.dataset.productName = e.detail.product.name;
        }
    });
})();
</script>

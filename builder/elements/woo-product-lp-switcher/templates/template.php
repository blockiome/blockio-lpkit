<?php
/** LPKit: classes BlockIO_WCX_LPKIT_* carregadas pelo plugin blockio-lpkit. */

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

// Layout do atributo principal: "Cores com título" vs "Cores sem título" (respeita configuração do atributo no WooCommerce)
$show_primary_label = true;
if (class_exists('BlockIO_WCX_Variation_UI')) {
    $primary_taxonomy = (strpos($primary_attribute, 'pa_') === 0)
        ? $primary_attribute
        : (function_exists('wc_attribute_taxonomy_name') ? wc_attribute_taxonomy_name($primary_attribute) : $primary_attribute);
    $primary_layout = BlockIO_WCX_Variation_UI::get_layout_for_attribute($primary_taxonomy);
    $show_primary_label = ($primary_layout !== 'color-without-label');
}

$product_map = array();
$grouped_by_attribute = array();
$all_variation_attributes = array();

foreach ($products_data as $product_data) {
    $product_id = $product_data['product_id'];
    $attribute_value = $product_data['attribute_value'];
    $color_hex = isset($product_data['color_hex']) ? $product_data['color_hex'] : '#000000';
    
    $product_info = \BlockIO_WCX_LPKIT_Product_Mapper::get_product_data($product_id);
    if (!$product_info) {
        continue;
    }
    
    if (!isset($grouped_by_attribute[$attribute_value])) {
        $grouped_by_attribute[$attribute_value] = array();
    }
    $grouped_by_attribute[$attribute_value][] = $product_info;
    
    $key = $attribute_value . '_' . $product_id;
    $product_map[$key] = array(
        'id' => $product_id,
        'variation_id' => null,
        'attribute_value' => $attribute_value,
        'color_hex' => $color_hex,
        'name' => $product_info['name'],
        'price' => $product_info['price'],
        'regular_price' => $product_info['regular_price'],
        'sale_price' => $product_info['sale_price'],
        'images' => $product_info['images'],
        'variations' => $product_info['variations'],
        'attributes' => $product_info['attributes'],
        'variation_attributes' => array(),
        'variation_attributes_normalized' => array(),
    );
    
    if (!empty($product_info['variations'])) {
        foreach ($product_info['variations'] as $variation) {
            $variation_attrs = $variation['attributes'];
            $variation_key_parts = array($attribute_value, $product_id);
            $normalized_attrs = array();
            foreach ($variation_attrs as $attr_key => $attr_val) {
                $clean_key = str_replace('attribute_', '', $attr_key);
                $clean_key = str_replace('pa_', '', $clean_key);
                if (!empty($attr_val) && $clean_key !== $primary_attribute) {
                    $variation_key_parts[] = $attr_val;
                    $normalized_attrs[$clean_key] = $attr_val;
                }
            }
            $variation_key = implode('_', $variation_key_parts);
            $variation_images = $product_info['images'];
            if ($variation['image'] && !empty($variation['image']['url'])) {
                $variation_image_data = array(
                    'id' => isset($variation['image']['id']) ? $variation['image']['id'] : 0,
                    'url' => $variation['image']['url'],
                    'thumbnail' => isset($variation['image']['src']) ? $variation['image']['src'] : $variation['image']['url'],
                    'medium' => isset($variation['image']['src']) ? $variation['image']['src'] : $variation['image']['url'],
                    'large' => $variation['image']['url'],
                );
                array_unshift($variation_images, $variation_image_data);
            }
            $stock_status = isset($variation['stock_status']) ? $variation['stock_status'] : 'instock';
            $in_stock = ($stock_status !== 'outofstock');
            $product_map[$variation_key] = array(
                'id' => $product_id,
                'variation_id' => $variation['id'],
                'attribute_value' => $attribute_value,
                'color_hex' => $color_hex,
                'name' => $product_info['name'],
                'price' => $variation['price'] ?: $variation['regular_price'],
                'regular_price' => $variation['regular_price'],
                'sale_price' => $variation['sale_price'],
                'images' => $variation_images,
                'variations' => array($variation),
                'attributes' => $product_info['attributes'],
                'variation_attributes' => $variation_attrs,
                'variation_attributes_normalized' => $normalized_attrs,
                'stock_status' => $stock_status,
                'in_stock' => $in_stock,
            );
        }
    }
    
    foreach ($product_info['attributes'] as $attr_name => $attr_data) {
        $attr_normalized = str_replace('pa_', '', $attr_name);
        if ($attr_data['variation'] && $attr_normalized !== $primary_attribute && $attr_name !== $primary_attribute) {
            if (!isset($all_variation_attributes[$attr_name])) {
                $all_variation_attributes[$attr_name] = array('name' => $attr_data['name'], 'options' => array());
            }
            $current = $all_variation_attributes[$attr_name]['options'];
            $by_val = array();
            foreach ($current as $opt) {
                $o = is_array($opt) ? $opt : array('value' => $opt, 'label' => $opt);
                $by_val[$o['value']] = $o['label'];
            }
            foreach ($attr_data['options'] as $option) {
                $v = is_array($option) ? $option['value'] : $option;
                $l = is_array($option) ? (isset($option['label']) ? $option['label'] : $option['value']) : $option;
                if ($v !== '' && $v !== null) {
                    $by_val[$v] = $l;
                }
            }
            $all_variation_attributes[$attr_name]['options'] = array_map(function ($v) use ($by_val) {
                return array('value' => $v, 'label' => $by_val[$v]);
            }, array_keys($by_val));
        }
    }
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

$el = $this->el('div', [
    'class' => ['blockio-woo-product-lp-switcher', 'el-element'],
    'data-post-id' => $post->ID,
    'data-primary-attribute' => $primary_attribute,
    'data-product-map' => json_encode($product_map),
    'data-current-product' => $first_product['id'],
]);
?>
<?= $el($props, $attrs) ?>
    <div class="blockio-variations-selector">
        <?php if ($props['show_primary'] && !empty($grouped_by_attribute)) : ?>
        <div class="uk-margin">
            <?php if ($show_primary_label) : ?>
            <label class="uk-form-label"><?php echo esc_html(wc_attribute_label($primary_attribute)); ?></label>
            <?php endif; ?>
            <div class="blockio-primary-selector uk-flex uk-flex-left uk-flex-wrap uk-grid-small uk-grid" uk-grid="">
                <?php
                $i = 0;
                foreach ($grouped_by_attribute as $attr_value => $products_in_group) :
                    $color_hex = '#000000';
                    foreach ($products_data as $pd) {
                        if ($pd['attribute_value'] === $attr_value && isset($pd['color_hex']) && !empty($pd['color_hex'])) {
                            $color_hex = $pd['color_hex'];
                            break;
                        }
                    }
                ?>
                <div class="<?php echo $i === 0 ? 'uk-first-column' : ''; ?>">
                    <div class="blockio-attribute-option color-option <?php echo ($attr_value === $first_attribute_value) ? 'active' : ''; ?>"
                         data-attribute="<?php echo esc_attr($primary_attribute); ?>"
                         data-value="<?php echo esc_attr($attr_value); ?>"
                         data-color="<?php echo esc_attr($attr_value); ?>"
                         <?php if (!$show_primary_label) : ?>title="<?php echo esc_attr($attr_value); ?>"<?php endif; ?>>
                        <div class="color-circle blockio-attribute-circle" style="background:<?php echo esc_attr($color_hex); ?>;"></div>
                        <?php if ($show_primary_label) : ?>
                        <div class="color-label blockio-attribute-label"><?php echo esc_html($attr_value); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                $i++;
                endforeach;
                ?>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($props['show_variations']) : ?>
        <?php foreach ($all_variation_attributes as $attr_name => $attr_data) : ?>
        <div class="uk-margin blockio-variation-attribute" data-attribute="<?php echo esc_attr($attr_name); ?>">
            <label class="uk-form-label"><?php echo esc_html($attr_data['name']); ?></label>
            <div class="uk-flex uk-flex-left uk-flex-wrap uk-grid-small uk-grid" uk-grid="">
                <?php foreach ($attr_data['options'] as $j => $option) :
                    $opt_val = is_array($option) ? $option['value'] : $option;
                    $opt_label = is_array($option) ? $option['label'] : $option;
                ?>
                <div class="<?php echo $j === 0 ? 'uk-first-column' : ''; ?>">
                    <div class="size-option blockio-variation-option <?php echo $j === 0 ? 'active' : ''; ?>"
                         data-attribute="<?php echo esc_attr($attr_name); ?>"
                         data-value="<?php echo esc_attr($opt_val); ?>"
                         data-size="<?php echo esc_attr($opt_val); ?>">
                        <?php echo esc_html($opt_label); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        
        <div class="blockio-message-box uk-alert-danger uk-hidden uk-alert" uk-alert=""></div>
    </div>
<?= $el->end() ?>

<style>
.blockio-woo-product-lp-switcher .color-option { cursor: pointer; }
.blockio-woo-product-lp-switcher .color-circle {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: 2px solid #ddd;
    margin: auto;
    transition: .2s;
}
.blockio-woo-product-lp-switcher .color-label {
    margin-top: 6px;
    font-size: 12px;
    color: #444;
    text-align: center;
}
.blockio-woo-product-lp-switcher .size-option {
    width: 48px;
    height: 48px;
    border: 2px solid #ddd;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
    color: #444;
    cursor: pointer;
    transition: .2s;
}
.blockio-woo-product-lp-switcher .color-option.active .color-circle,
.blockio-woo-product-lp-switcher .size-option.active {
    border-color: #692234;
    box-shadow: 0 0 0 2px rgba(105, 34, 52, .15);
}
.blockio-woo-product-lp-switcher .size-option.disabled {
    opacity: .4;
    pointer-events: none;
    background: #f3f3f3;
}
</style>

<script>
(function() {
    const switcherEl = document.querySelector('.blockio-woo-product-lp-switcher[data-post-id="<?php echo esc_js($post->ID); ?>"]');
    if (!switcherEl) return;
    
    const productMap = JSON.parse(switcherEl.dataset.productMap || '{}');
    const primaryAttribute = switcherEl.dataset.primaryAttribute;
    let currentProductId = parseInt(switcherEl.dataset.currentProduct) || 0;
    let selectedPrimaryValue = '<?php echo esc_js($first_attribute_value); ?>';
    let selectedVariations = {};
    
    switcherEl.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
        const attrName = attrEl.dataset.attribute;
        const firstOption = attrEl.querySelector('.size-option');
        if (firstOption) selectedVariations[attrName] = firstOption.dataset.value;
    });
    
    function computeAvailableFromProductMap(primaryValue) {
        const avail = {};
        const primaryNorm = (primaryAttribute || '').replace(/^pa_/, '');
        for (const key in productMap) {
            const p = productMap[key];
            if (String(p.attribute_value) !== String(primaryValue) || !p.variation_id) continue;
            if (p.in_stock === false || p.stock_status === 'outofstock') continue;
            const norm = p.variation_attributes_normalized || {};
            for (const attrName in norm) {
                const optVal = norm[attrName];
                if (!optVal) continue;
                const an = (attrName || '').replace(/^pa_/, '');
                if (an === primaryNorm) continue;
                const pa = attrName.indexOf('pa_') === 0 ? attrName : 'pa_' + attrName;
                if (!avail[attrName]) avail[attrName] = {};
                avail[attrName][optVal] = true;
                if (!avail[pa]) avail[pa] = {};
                avail[pa][optVal] = true;
            }
        }
        return avail;
    }
    
    function updateVariationOptionsState() {
        const avail = computeAvailableFromProductMap(selectedPrimaryValue);
        switcherEl.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
            const attrName = attrEl.dataset.attribute;
            const attrAvail = avail[attrName] || avail['pa_' + attrName] || avail[attrName.replace(/^pa_/, '')] || {};
            attrEl.querySelectorAll('.size-option').forEach(opt => {
                opt.classList.toggle('disabled', !attrAvail[opt.dataset.value]);
                opt.setAttribute('aria-disabled', !attrAvail[opt.dataset.value]);
            });
        });
    }
    
    function ensureActiveIsAvailable() {
        switcherEl.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
            const attrName = attrEl.dataset.attribute;
            const activeOpt = attrEl.querySelector('.size-option.active');
            if (activeOpt && activeOpt.classList.contains('disabled')) {
                const firstAvailable = attrEl.querySelector('.size-option:not(.disabled)');
                if (firstAvailable) {
                    activeOpt.classList.remove('active');
                    firstAvailable.classList.add('active');
                    selectedVariations[attrName] = firstAvailable.dataset.value;
                }
            }
        });
    }
    
    const colorOptions = switcherEl.querySelectorAll('.color-option');
    colorOptions.forEach(option => {
        option.addEventListener('click', function() {
            colorOptions.forEach(o => o.classList.remove('active'));
            this.classList.add('active');
            selectedPrimaryValue = this.dataset.value;
            updateVariationOptionsState();
            switcherEl.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
                const attrName = attrEl.dataset.attribute;
                const firstAvailable = attrEl.querySelector('.size-option:not(.disabled)');
                attrEl.querySelectorAll('.size-option').forEach(o => o.classList.remove('active'));
                if (firstAvailable) {
                    firstAvailable.classList.add('active');
                    selectedVariations[attrName] = firstAvailable.dataset.value;
                } else {
                    selectedVariations[attrName] = '';
                }
            });
            resolveProduct();
        });
    });
    
    const sizeOptions = switcherEl.querySelectorAll('.size-option');
    sizeOptions.forEach(option => {
        option.addEventListener('click', function() {
            if (this.classList.contains('disabled')) return;
            const attrName = this.dataset.attribute;
            sizeOptions.forEach(o => { if (o.dataset.attribute === attrName) o.classList.remove('active'); });
            this.classList.add('active');
            selectedVariations[attrName] = this.dataset.value;
            resolveProduct();
        });
    });
    
    function resolveProduct() {
        let productId = null, variationId = null, variationAttributes = {}, matchingProduct = null;
        const variationValues = Object.values(selectedVariations).filter(v => v);
        const hasVariations = variationValues.length > 0;
        
        if (hasVariations) {
            let baseProductId = null;
            for (const key in productMap) {
                const product = productMap[key];
                if (product.attribute_value === selectedPrimaryValue && !product.variation_id) {
                    baseProductId = product.id;
                    break;
                }
            }
            if (baseProductId) {
                const searchKeyParts = [selectedPrimaryValue, baseProductId];
                Object.keys(selectedVariations).forEach(attrName => {
                    if (selectedVariations[attrName]) searchKeyParts.push(selectedVariations[attrName]);
                });
                const fullKey = searchKeyParts.join('_');
                if (productMap[fullKey] && productMap[fullKey].variation_id) {
                    matchingProduct = productMap[fullKey];
                    productId = matchingProduct.id;
                    variationId = matchingProduct.variation_id;
                    variationAttributes = matchingProduct.variation_attributes || {};
                } else {
                    for (const key in productMap) {
                        const product = productMap[key];
                        if (product.attribute_value === selectedPrimaryValue && product.variation_id) {
                            let allMatch = true;
                            const normalizedAttrs = product.variation_attributes_normalized || {};
                            Object.keys(selectedVariations).forEach(attrName => {
                                const selectedVal = selectedVariations[attrName];
                                if (selectedVal) {
                                    const attrVal = normalizedAttrs[attrName] || normalizedAttrs['pa_' + attrName] || product.variation_attributes['attribute_' + attrName] || product.variation_attributes['attribute_pa_' + attrName];
                                    if (!attrVal || attrVal !== selectedVal) allMatch = false;
                                }
                            });
                            if (allMatch) {
                                matchingProduct = product;
                                productId = matchingProduct.id;
                                variationId = matchingProduct.variation_id;
                                variationAttributes = matchingProduct.variation_attributes || {};
                                break;
                            }
                        }
                    }
                }
            }
        }
        
        if (!matchingProduct) {
            for (const key in productMap) {
                const product = productMap[key];
                if (product.attribute_value === selectedPrimaryValue && !product.variation_id) {
                    matchingProduct = product;
                    productId = product.id;
                    variationId = null;
                    variationAttributes = {};
                    break;
                }
            }
        }
        
        if (matchingProduct) {
            currentProductId = matchingProduct.id;
            const productKey = selectedPrimaryValue + '_' + productId + (variationValues.length ? '_' + variationValues.join('_') : '');
            document.dispatchEvent(new CustomEvent('blockio:product:changed', {
                detail: {
                    postId: <?php echo (int) $post->ID; ?>,
                    productId: productId,
                    variationId: variationId,
                    variationAttributes: variationAttributes,
                    productKey: productKey,
                    product: matchingProduct,
                    primaryValue: selectedPrimaryValue,
                    variations: selectedVariations
                }
            }));
        }
    }
    
    updateVariationOptionsState();
    ensureActiveIsAvailable();
    resolveProduct();
})();
</script>

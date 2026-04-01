<?php
/** LPKit: classes carregadas pelo plugin blockio-lpkit */
global $post;

if (!$post) {
    return;
}

// Get products attached to this post
$products_data = \BlockIO_WCX_LPKIT_Post_Meta::get_post_products($post->ID);
$primary_attribute = \BlockIO_WCX_LPKIT_Post_Meta::get_primary_attribute($post->ID);
$primary_product_id = \BlockIO_WCX_LPKIT_Post_Meta::get_primary_product($post->ID);

if (empty($products_data) || empty($primary_attribute)) {
    return;
}

// Build product map with full data INCLUDING variations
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
    
    // Group by attribute value
    if (!isset($grouped_by_attribute[$attribute_value])) {
        $grouped_by_attribute[$attribute_value] = array();
    }
    $grouped_by_attribute[$attribute_value][] = $product_info;
    
    // Build product map key - base product
    $key = $attribute_value . '_' . $product_id;
    $product_map[$key] = array(
        'id' => $product_id,
        'variation_id' => null, // Will be set if variation found
        'attribute_value' => $attribute_value,
        'color_hex' => $color_hex,
        'name' => $product_info['name'],
        'price' => $product_info['price'],
        'regular_price' => $product_info['regular_price'],
        'sale_price' => $product_info['sale_price'],
        'images' => $product_info['images'],
        'variations' => $product_info['variations'],
        'attributes' => $product_info['attributes'],
        'variation_attributes' => array(), // Will be populated for matching
    );
    
    // If product has variations, add them to the map
    if (!empty($product_info['variations'])) {
        foreach ($product_info['variations'] as $variation) {
            // Build variation key with all attributes
            $variation_attrs = $variation['attributes'];
            $variation_key_parts = array($attribute_value);
            
            // Normalize variation attributes (WooCommerce uses 'attribute_pa_xxx' format)
            $normalized_attrs = array();
            foreach ($variation_attrs as $attr_key => $attr_val) {
                // Remove 'attribute_' prefix and normalize
                $clean_key = str_replace('attribute_', '', $attr_key);
                $clean_key = str_replace('pa_', '', $clean_key);
                if (!empty($attr_val) && $clean_key !== $primary_attribute) {
                    $variation_key_parts[] = $attr_val;
                    $normalized_attrs[$clean_key] = $attr_val;
                }
            }
            
            $variation_key = $attribute_value . '_' . $product_id . '_' . implode('_', $variation_key_parts);
            
            // Get images for variation - use product images (variations usually don't have separate image galleries)
            // Only use variation image if it's specifically set and different
            $variation_images = $product_info['images'];
            if ($variation['image'] && !empty($variation['image']['url'])) {
                // Variation has its own image - prepend it to product images
                $variation_image_data = array(
                    'id' => isset($variation['image']['id']) ? $variation['image']['id'] : 0,
                    'url' => $variation['image']['url'],
                    'thumbnail' => isset($variation['image']['src']) ? $variation['image']['src'] : $variation['image']['url'],
                    'medium' => isset($variation['image']['src']) ? $variation['image']['src'] : $variation['image']['url'],
                    'large' => $variation['image']['url'],
                );
                // Prepend variation image to product images
                array_unshift($variation_images, $variation_image_data);
            }
            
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
                'variation_attributes' => $variation_attrs, // Keep original format for WooCommerce
                'variation_attributes_normalized' => $normalized_attrs, // Normalized for matching
            );
        }
    }
    
    // Collect variation attributes (options são ['value'=>slug, 'label'=>nome] para exibir título)
    foreach ($product_info['attributes'] as $attr_name => $attr_data) {
        if ($attr_data['variation'] && $attr_name !== $primary_attribute) {
            if (!isset($all_variation_attributes[$attr_name])) {
                $all_variation_attributes[$attr_name] = array(
                    'name' => $attr_data['name'],
                    'options' => array(),
                );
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

// Get first product for initial display
$first_attribute_value = array_key_first($grouped_by_attribute);
$first_product = $grouped_by_attribute[$first_attribute_value][0];

// If primary product is set, use it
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

// Container
$el = $this->el('div', [
    'class' => [
        'blockio-woo-product-lp',
        'el-element',
    ],
    'data-post-id' => $post->ID,
    'data-primary-attribute' => $primary_attribute,
    'data-product-map' => json_encode($product_map),
    'data-current-product' => $first_product['id'],
]);

// Grid container
$grid = $this->el('div', [
    'class' => [
        'uk-grid-margin',
        'uk-grid',
        'tm-grid-expand',
    ],
    'uk-grid' => '',
]);

// Gallery column
$gallery_col = $this->el('div', [
    'class' => [
        'uk-width-1-2@m',
    ],
]);

// Content column
$content_col = $this->el('div', [
    'class' => [
        'uk-width-1-2@m',
    ],
]);

// Slideshow
$slideshow = $this->el('div', [
    'class' => [
        'uk-flex',
        'uk-flex-nowrap',
        'blockio-slideshow-lateral',
        'uk-slideshow',
    ],
    'data-slideshow-lateral' => 'true',
    'uk-slideshow' => $this->expr([
        'ratio: {0};' => $props['gallery_ratio'],
        'minHeight: {gallery_min_height};',
    ], $props) ?: true,
    'role' => 'region',
    'aria-roledescription' => 'carousel',
]);

// Thumbnail navigation
$thumbnav = $this->el('div', [
    'class' => [
        'uk-width-1-6',
        'uk-padding-small',
        'uk-padding-remove-vertical',
        'blockio-thumbnav-lateral',
        'uk-dark',
    ],
    'uk-inverse' => '',
    'data-thumbnav-lateral' => 'true',
    'style' => [
        'height: 725px; max-height: 725px; overflow: hidden auto;',
    ],
]);

// Main slideshow area
$slideshow_main = $this->el('div', [
    'class' => [
        'uk-position-relative',
        'blockio-slideshow-main',
        'uk-width-5-6',
    ],
    'data-slideshow-main' => 'true',
]);

// Slideshow items
$slideshow_items = $this->el('div', [
    'class' => [
        'uk-slideshow-items',
    ],
    'aria-live' => 'polite',
    'style' => [
        'aspect-ratio: ' . str_replace(':', ' / ', $props['gallery_ratio']) . ';',
        'min-height: ' . $props['gallery_min_height'] . 'px;',
        'width: 100%;',
    ],
]);

?>

<?= $el($props, $attrs) ?>
    <div class="uk-container">
        <?= $grid($props) ?>
            
            <?php if ($props['show_gallery']) : ?>
            <?= $gallery_col($props) ?>
                <?= $slideshow($props) ?>
                    
                    <?php if ($props['gallery_nav'] === 'thumbnav') : ?>
                    <?= $thumbnav($props) ?>
                        <ul class="el-nav uk-slideshow-nav uk-thumbnav uk-thumbnav-vertical" role="tablist">
                            <?php foreach ($first_product['images'] as $i => $image) : ?>
                            <li uk-slideshow-item="<?php echo $i; ?>" role="presentation" class="<?php echo $i === 0 ? 'uk-active' : ''; ?>">
                                <a href="#" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>" tabindex="<?php echo $i === 0 ? '0' : '-1'; ?>" role="tab" aria-label="Slide <?php echo $i + 1; ?>">
                                    <img decoding="async" style="aspect-ratio: 90 / 135;" src="<?php echo esc_url($image['thumbnail']); ?>" alt="" loading="lazy" width="90" height="135">
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?= $thumbnav->end() ?>
                    <?php endif; ?>
                    
                    <?= $slideshow_main($props) ?>
                        <?= $slideshow_items($props) ?>
                            <?php foreach ($first_product['images'] as $i => $image) : ?>
                            <div class="el-item <?php echo $i === 0 ? 'uk-slide-active uk-active uk-transition-active' : ''; ?>" id="uk-slideshow-<?php echo $i; ?>" role="tabpanel" aria-label="<?php echo ($i + 1) . ' of ' . count($first_product['images']); ?>" tabindex="-1">
                                <img decoding="async" class="el-image" src="<?php echo esc_url($image['url']); ?>" alt="" width="<?php echo esc_attr($image['width'] ?? 867); ?>" height="<?php echo esc_attr($image['height'] ?? 1300); ?>" uk-cover="">
                            </div>
                            <?php endforeach; ?>
                        <?= $slideshow_items->end() ?>
                        
                        <div class="uk-visible@s uk-position-medium uk-position-center-left uk-dark" uk-inverse="">
                            <a class="el-slidenav uk-icon uk-slidenav-previous uk-slidenav" href="#" uk-slidenav-previous="" uk-slideshow-item="previous" role="button" aria-label="Previous slide"></a>
                        </div>
                        <div class="uk-visible@s uk-position-medium uk-position-center-right uk-dark" uk-inverse="">
                            <a class="el-slidenav uk-icon uk-slidenav-next uk-slidenav" href="#" uk-slidenav-next="" uk-slideshow-item="next" role="button" aria-label="Next slide"></a>
                        </div>
                    <?= $slideshow_main->end() ?>
                    
                <?= $slideshow->end() ?>
            <?= $gallery_col->end() ?>
            <?php endif; ?>
            
            <?= $content_col($props) ?>
                <?php if ($props['show_title']) : ?>
                <h1><?php echo esc_html($first_product['name']); ?></h1>
                <?php endif; ?>
                
                <?php if ($props['show_description'] && !empty($first_product['short_description'])) : ?>
                <ul class="uk-list">
                    <li class="el-item">
                        <div class="el-content uk-panel"><?php echo wp_kses_post($first_product['short_description']); ?></div>
                    </li>
                </ul>
                <?php endif; ?>
                
                <?php if ($props['show_variations']) : ?>
                <div class="blockio-variations-selector">
                    <!-- Primary Attribute Selector (Switcher Master) -->
                    <?php if (!empty($grouped_by_attribute)) : ?>
                    <div class="uk-margin">
                        <label class="uk-form-label"><?php echo esc_html(wc_attribute_label($primary_attribute)); ?></label>
                        <div id="primary-attribute-selector" class="uk-flex uk-flex-left uk-flex-wrap uk-grid-small uk-grid" uk-grid="">
                            <?php 
                            $i = 0;
                            foreach ($grouped_by_attribute as $attr_value => $products_in_group) : 
                                // Get color hex from first product in group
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
                                     data-color="<?php echo esc_attr($attr_value); ?>">
                                    <div class="color-circle blockio-attribute-circle" style="background:<?php echo esc_attr($color_hex); ?>;"></div>
                                    <div class="color-label blockio-attribute-label"><?php echo esc_html($attr_value); ?></div>
                                </div>
                            </div>
                            <?php 
                            $i++;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Variation Attributes Selectors -->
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
                    
                    <!-- Message Box -->
                    <div id="message-box" class="uk-alert-danger uk-hidden uk-alert" uk-alert=""></div>
                </div>
                <?php endif; ?>
                
                <?php if ($props['show_price']) : ?>
                <div class="blockio-price" id="blockio-product-price">
                    <?php 
                    $price = $first_product['sale_price'] ?: $first_product['price'] ?: $first_product['regular_price'];
                    $regular_price = $first_product['regular_price'];
                    if ($first_product['sale_price'] && $first_product['sale_price'] < $regular_price) {
                        echo '<del><span class="woocommerce-Price-amount">R$ ' . number_format($regular_price, 2, ',', '.') . '</span></del> ';
                        echo '<ins><span class="woocommerce-Price-amount">R$ ' . number_format($first_product['sale_price'], 2, ',', '.') . '</span></ins>';
                    } else {
                        echo '<span class="woocommerce-Price-amount">R$ ' . number_format($price, 2, ',', '.') . '</span>';
                    }
                    ?>
                </div>
                <?php endif; ?>
                
                <?php if ($props['show_add_to_cart']) : ?>
                <div class="uk-margin-top">
                    <button id="buy-button" 
                            type="button"
                            class="uk-button uk-button-primary uk-width-1-1 blockio-add-to-cart-btn" 
                            data-post-id="<?php echo esc_attr($post->ID); ?>"
                            data-product-id="<?php echo esc_attr($first_product['id']); ?>"
                            style="background-color: rgba(105, 34, 52, 1)!important; border-color: rgba(105, 34, 52, 1)!important;">
                        <?php esc_html_e('Adicionar ao Carrinho', 'blockio-woo-lpkit'); ?>
                    </button>
                </div>
                <?php endif; ?>
                
            <?= $content_col->end() ?>
            
        <?= $grid->end() ?>
    </div>
<?= $el->end() ?>

<style>
.color-option { cursor: pointer; }
.color-circle {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: 2px solid #ddd;
    margin: auto;
    transition: .2s;
}
.color-label {
    margin-top: 6px;
    font-size: 12px;
    color: #444;
    text-align: center;
}

.size-option {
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

.color-option.active .color-circle,
.size-option.active {
    border-color: #692234;
    box-shadow: 0 0 0 2px rgba(105, 34, 52, .15);
}

.size-option.disabled {
    opacity: .4;
    pointer-events: none;
    background: #f3f3f3;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const productLp = document.querySelector('.blockio-woo-product-lp[data-post-id="<?php echo esc_js($post->ID); ?>"]');
    if (!productLp) return;
    
    const productMap = JSON.parse(productLp.dataset.productMap || '{}');
    const primaryAttribute = productLp.dataset.primaryAttribute;
    let currentProductId = parseInt(productLp.dataset.currentProduct) || 0;
    let selectedPrimaryValue = '<?php echo esc_js($first_attribute_value); ?>';
    let selectedVariations = {};
    
    // Initialize variation selectors
    document.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
        const attrName = attrEl.dataset.attribute;
        const firstOption = attrEl.querySelector('.size-option');
        if (firstOption) {
            selectedVariations[attrName] = firstOption.dataset.value;
        }
    });
    
    // Initialize product ID
    let productId = currentProductId;
    
    // Primary attribute selector (Master Switcher) - Color Options
    const colorOptions = document.querySelectorAll('.color-option');
    colorOptions.forEach(option => {
        option.addEventListener('click', function() {
            colorOptions.forEach(o => o.classList.remove('active'));
            this.classList.add('active');
            selectedPrimaryValue = this.dataset.value;
            handleAvailability();
            resolveProduct();
        });
    });
    
    // Variation attribute selectors - Size Options
    const sizeOptions = document.querySelectorAll('.size-option');
    sizeOptions.forEach(option => {
        option.addEventListener('click', function() {
            if (this.classList.contains('disabled')) {
                showMessage('Tamanho ' + this.dataset.size + ' não disponível para esta cor.');
                return;
            }
            
            sizeOptions.forEach(o => o.classList.remove('active'));
            this.classList.add('active');
            const attrName = this.dataset.attribute;
            selectedVariations[attrName] = this.dataset.value;
            handleAvailability();
            resolveProduct();
        });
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
        productLp.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
            const attrName = attrEl.dataset.attribute;
            const attrAvail = avail[attrName] || avail['pa_' + attrName] || avail[(attrName || '').replace(/^pa_/, '')] || {};
            attrEl.querySelectorAll('.size-option').forEach(opt => {
                opt.classList.toggle('disabled', !attrAvail[opt.dataset.value]);
                opt.setAttribute('aria-disabled', !attrAvail[opt.dataset.value]);
            });
        });
    }
    
    function ensureActiveIsAvailable() {
        productLp.querySelectorAll('.blockio-variation-attribute').forEach(attrEl => {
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
    
    function handleAvailability() {
        updateVariationOptionsState();
        ensureActiveIsAvailable();
    }
    
    function resolveProduct() {
        hideMessage();
        productId = null;
        let variationId = null;
        let variationAttributes = {};
        
        // Find matching product - prioritize variation match
        let matchingProduct = null;
        
        // Build search key with all selected variations
        const variationValues = Object.values(selectedVariations).filter(v => v);
        const hasVariations = variationValues.length > 0;
        
        if (hasVariations) {
            // Try to find exact variation match
            // Build key: primaryValue_productId_variation1_variation2...
            const searchKeyParts = [selectedPrimaryValue];
            let baseProductId = null;
            
            // First, find base product ID
            for (const key in productMap) {
                const product = productMap[key];
                if (product.attribute_value === selectedPrimaryValue && !product.variation_id) {
                    baseProductId = product.id;
                    break;
                }
            }
            
            if (baseProductId) {
                // Build full search key
                searchKeyParts.push(baseProductId);
                Object.keys(selectedVariations).forEach(attrName => {
                    if (selectedVariations[attrName]) {
                        searchKeyParts.push(selectedVariations[attrName]);
                    }
                });
                
                const fullKey = searchKeyParts.join('_');
                
                // Try exact key match first
                if (productMap[fullKey] && productMap[fullKey].variation_id) {
                    matchingProduct = productMap[fullKey];
                    productId = matchingProduct.id;
                    variationId = matchingProduct.variation_id;
                    variationAttributes = matchingProduct.variation_attributes || {};
                } else {
                    // Try to find by matching all variation attributes
                    for (const key in productMap) {
                        const product = productMap[key];
                        if (product.attribute_value === selectedPrimaryValue && product.variation_id) {
                            // Check if all selected variations match
                            let allMatch = true;
                            const normalizedAttrs = product.variation_attributes_normalized || {};
                            
                            Object.keys(selectedVariations).forEach(attrName => {
                                const selectedVal = selectedVariations[attrName];
                                if (selectedVal) {
                                    // Try different key formats
                                    const attrVal = normalizedAttrs[attrName] || 
                                                   normalizedAttrs['pa_' + attrName] ||
                                                   product.variation_attributes['attribute_' + attrName] ||
                                                   product.variation_attributes['attribute_pa_' + attrName];
                                    
                                    if (!attrVal || attrVal !== selectedVal) {
                                        allMatch = false;
                                    }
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
        
        // Fallback to base product if no variation match found
        // IMPORTANT: when only primary attribute changes (color), use base product
        // This ensures images come from the base product, not a specific variation
        if (!matchingProduct) {
            for (const key in productMap) {
                const product = productMap[key];
                if (product.attribute_value === selectedPrimaryValue && !product.variation_id) {
                    matchingProduct = product;
                    productId = product.id;
                    // Reset variation info when using base product
                    variationId = null;
                    variationAttributes = {};
                    break;
                }
            }
        }
        
        // Atualizar productId global para uso no botão
        if (matchingProduct) {
            currentProductId = matchingProduct.id;
            productId = matchingProduct.id;
            currentVariationId = variationId;
            currentVariationAttributes = variationAttributes;
        } else {
            currentVariationId = null;
            currentVariationAttributes = {};
        }
        
        updateButton(variationId, variationAttributes);
        
        if (matchingProduct) {
            // Update gallery
            updateGallery(matchingProduct.images);
            
            // Update title
            if (document.querySelector('.blockio-woo-product-lp h1')) {
                document.querySelector('.blockio-woo-product-lp h1').textContent = matchingProduct.name;
            }
            
            // Update price
            updatePrice(matchingProduct);
            
            // Dispatch event para outros elementos
            const productKey = selectedPrimaryValue + '_' + productId + (variationValues.length ? '_' + variationValues.join('_') : '');
            document.dispatchEvent(new CustomEvent('blockio:product:changed', {
                detail: {
                    postId: <?php echo $post->ID; ?>,
                    productId: matchingProduct.id,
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
    
    // Variáveis globais para variation info
    let currentVariationId = null;
    let currentVariationAttributes = {};
    
    function updateButton(variationId, variationAttrs) {
        // Allow passing variation info directly
        if (variationId !== undefined) {
            currentVariationId = variationId;
        }
        if (variationAttrs !== undefined) {
            currentVariationAttributes = variationAttrs;
        }
        const buyButton = document.getElementById('buy-button');
        if (!buyButton) return;
        
        if (!productId) {
            buyButton.dataset.productId = '';
            buyButton.dataset.variationId = '';
            buyButton.dataset.variationAttributes = '';
            buyButton.disabled = true;
            buyButton.classList.add('uk-disabled');
        } else {
            buyButton.dataset.productId = productId;
            if (currentVariationId) {
                buyButton.dataset.variationId = currentVariationId;
                buyButton.dataset.variationAttributes = JSON.stringify(currentVariationAttributes);
            } else {
                buyButton.dataset.variationId = '';
                buyButton.dataset.variationAttributes = '';
            }
            buyButton.disabled = false;
            buyButton.classList.remove('uk-disabled');
        }
    }
    
    function showMessage(msg) {
        const messageBox = document.getElementById('message-box');
        if (messageBox) {
            messageBox.innerText = msg;
            messageBox.classList.remove('uk-hidden');
        }
    }
    
    function hideMessage() {
        const messageBox = document.getElementById('message-box');
        if (messageBox) {
            messageBox.classList.add('uk-hidden');
        }
    }
    
    function updateGallery(images) {
        if (!images || images.length === 0) return;
        
        // Update slideshow items
        const slideshowItems = productLp.querySelector('.uk-slideshow-items');
        if (slideshowItems) {
            let itemsHtml = '';
            images.forEach((img, i) => {
                const activeClass = i === 0 ? 'uk-slide-active uk-active uk-transition-active' : '';
                itemsHtml += '<div class="el-item ' + activeClass + '" id="uk-slideshow-' + i + '" role="tabpanel" aria-label="' + (i + 1) + ' of ' + images.length + '" tabindex="-1">' +
                    '<img decoding="async" class="el-image" src="' + img.url + '" alt="" uk-cover="">' +
                    '</div>';
            });
            slideshowItems.innerHTML = itemsHtml;
        }
        
        // Update thumbnails
        const thumbnav = productLp.querySelector('.uk-thumbnav');
        if (thumbnav) {
            let thumbHtml = '';
            images.forEach((img, i) => {
                const activeClass = i === 0 ? 'uk-active' : '';
                thumbHtml += '<li uk-slideshow-item="' + i + '" role="presentation" class="' + activeClass + '">' +
                    '<a href="#" aria-selected="' + (i === 0 ? 'true' : 'false') + '" tabindex="' + (i === 0 ? '0' : '-1') + '" role="tab" aria-label="Slide ' + (i + 1) + '">' +
                    '<img decoding="async" style="aspect-ratio: 90 / 135;" src="' + img.thumbnail + '" alt="" loading="lazy" width="90" height="135">' +
                    '</a>' +
                    '</li>';
            });
            thumbnav.innerHTML = thumbHtml;
        }
        
        // Reinitialize UIkit slideshow
        if (typeof UIkit !== 'undefined') {
            UIkit.update(productLp);
        }
    }
    
    function updatePrice(product) {
        const priceEl = document.getElementById('blockio-product-price');
        if (!priceEl) return;
        
        let priceHtml = '';
        if (product.sale_price && product.sale_price < product.regular_price) {
            priceHtml = '<del><span class="woocommerce-Price-amount">R$ ' + 
                parseFloat(product.regular_price).toFixed(2).replace('.', ',') + 
                '</span></del> ' +
                '<ins><span class="woocommerce-Price-amount">R$ ' + 
                parseFloat(product.sale_price).toFixed(2).replace('.', ',') + 
                '</span></ins>';
        } else {
            priceHtml = '<span class="woocommerce-Price-amount">R$ ' + 
                parseFloat(product.price || product.regular_price).toFixed(2).replace('.', ',') + 
                '</span>';
        }
        
        priceEl.innerHTML = priceHtml;
    }
    
    // Initialize
    handleAvailability();
    resolveProduct();
    
    // Click handler for buy button - usar API do WooCommerce
    const buyButton = document.getElementById('buy-button');
    if (buyButton) {
        let isAdding = false;
        const originalText = buyButton.textContent;
        
        // Listen for product changes from standalone switcher
        document.addEventListener('blockio:product:changed', function(e) {
            if (e.detail.postId !== <?php echo $post->ID; ?>) return;
            
            if (e.detail.productId) {
                buyButton.dataset.productId = e.detail.productId;
                if (e.detail.variationId) {
                    buyButton.dataset.variationId = e.detail.variationId;
                    buyButton.dataset.variationAttributes = JSON.stringify(e.detail.variationAttributes || {});
                } else {
                    buyButton.dataset.variationId = '';
                    buyButton.dataset.variationAttributes = '';
                }
                buyButton.disabled = false;
                buyButton.classList.remove('uk-disabled');
                productId = e.detail.productId; // Atualizar variável global também
            } else {
                buyButton.dataset.productId = '';
                buyButton.dataset.variationId = '';
                buyButton.dataset.variationAttributes = '';
                buyButton.disabled = true;
                buyButton.classList.add('uk-disabled');
                productId = null;
            }
        });
        
        buyButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Sempre usar o productId atualizado do data attribute
            const currentProductId = parseInt(this.dataset.productId);
            const variationId = this.dataset.variationId ? parseInt(this.dataset.variationId) : null;
            const variationAttributes = this.dataset.variationAttributes ? JSON.parse(this.dataset.variationAttributes) : {};
            
            if (!currentProductId || this.classList.contains('uk-disabled') || isAdding) {
                if (!currentProductId) {
                    showMessage('Tamanho / cor selecionados não disponíveis.');
                }
                return false;
            }
            
            // Desabilitar botão e mostrar loading
            isAdding = true;
            this.disabled = true;
            this.classList.add('uk-disabled');
            this.textContent = 'Adicionando...';
            
            // Preparar dados para AJAX
            const ajaxData = {
                action: 'blockio_lpkit_add_to_cart',
                nonce: '<?php echo wp_create_nonce('blockio_lpkit_add_to_cart'); ?>',
                product_id: currentProductId,
                quantity: 1
            };
            
            // Se temos variation_id, usar ele (é mais direto)
            if (variationId) {
                ajaxData.variation_id = variationId;
            } else if (Object.keys(variationAttributes).length > 0) {
                // Se não temos variation_id mas temos attributes, passar os attributes
                Object.keys(variationAttributes).forEach(key => {
                    ajaxData[key] = variationAttributes[key];
                });
            }
            
            // Fazer requisição AJAX
            fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(ajaxData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Sucesso
                    this.textContent = 'Adicionado!';
                    this.classList.add('uk-button-success');
                    
                    // Trigger evento do WooCommerce para atualizar fragments
                    if (typeof jQuery !== 'undefined' && jQuery.fn.wc_fragment_refresh) {
                        jQuery('body').trigger('added_to_cart', [data.data.fragments, data.data.cart_hash, jQuery(buyButton)]);
                    }
                    
                    // Redirecionar para carrinho após 1 segundo
                    setTimeout(() => {
                        window.location.href = data.data.cart_url;
                    }, 1000);
                } else {
                    // Erro
                    this.textContent = data.data?.message || 'Erro ao adicionar';
                    this.classList.add('uk-button-danger');
                    showMessage(data.data?.message || 'Erro ao adicionar ao carrinho.');
                    
                    setTimeout(() => {
                        this.textContent = originalText;
                        this.classList.remove('uk-button-danger');
                        this.disabled = false;
                        this.classList.remove('uk-disabled');
                        isAdding = false;
                    }, 2000);
                }
            })
            .catch(error => {
                console.error('Erro ao adicionar ao carrinho:', error);
                this.textContent = 'Erro ao adicionar';
                this.classList.add('uk-button-danger');
                showMessage('Erro ao adicionar ao carrinho.');
                
                setTimeout(() => {
                    this.textContent = originalText;
                    this.classList.remove('uk-button-danger');
                    this.disabled = false;
                    this.classList.remove('uk-disabled');
                    isAdding = false;
                }, 2000);
            });
        });
    }
});
</script>

<?php
/**
 * Post Meta – metabox "BlockIO LPKit - Produtos" (mesma classe BlockIO_WCX_LPKIT_Post_Meta para compatibilidade com elementos do builder)
 */
if (!defined('ABSPATH')) {
    exit;
}

class BlockIO_WCX_LPKIT_Post_Meta {

    const META_KEY_PRODUCTS = '_blockio_lpkit_products';
    const META_KEY_PRIMARY_ATTRIBUTE = '_blockio_lpkit_primary_attribute';
    const META_KEY_PRIMARY_PRODUCT = '_blockio_lpkit_primary_product';
    const TEXT_DOMAIN = 'blockio-lpkit';

    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_box'], 10, 2);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_action('wp_ajax_blockio_lpkit_search_products', [$this, 'ajax_search_products']);
    }

    public function add_meta_boxes() {
        $post_types = $this->get_allowed_post_types();
        foreach ($post_types as $post_type) {
            add_meta_box(
                'blockio_lpkit_products',
                __('BlockIO LPKit - Produtos', self::TEXT_DOMAIN),
                [$this, 'render_meta_box'],
                $post_type,
                'normal',
                'high'
            );
        }
    }

    private function get_allowed_post_types(): array {
        if (!class_exists('BlockIO_Lpkit_Settings', false)) {
            return ['page'];
        }
        return BlockIO_Lpkit_Settings::get_metabox_post_types();
    }

    public function enqueue_admin_scripts($hook) {
        global $post_type;
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $allowed = $this->get_allowed_post_types();
        if (empty($post_type) || !in_array($post_type, $allowed, true)) {
            return;
        }
        wp_enqueue_script(
            'blockio-lpkit-post-meta',
            BLOCKIO_LPKIT_URL . 'assets/js/post-meta.js',
            ['jquery', 'select2'],
            BLOCKIO_LPKIT_VERSION,
            true
        );
        wp_enqueue_style(
            'blockio-lpkit-post-meta',
            BLOCKIO_LPKIT_URL . 'assets/css/post-meta.css',
            [],
            BLOCKIO_LPKIT_VERSION
        );
        wp_enqueue_style('select2');
        wp_localize_script('blockio-lpkit-post-meta', 'blockioLpkitPostMeta', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('blockio_lpkit_post_meta_nonce'),
            'strings'  => [
                'select_products' => __('Selecione produtos...', self::TEXT_DOMAIN),
                'select_attribute' => __('Selecione atributo...', self::TEXT_DOMAIN),
                'add_product' => __('Adicionar Produto', self::TEXT_DOMAIN),
                'remove' => __('Remover', self::TEXT_DOMAIN),
                'set_primary' => __('Definir como Principal', self::TEXT_DOMAIN),
                'primary' => __('Principal', self::TEXT_DOMAIN),
            ],
        ]);
    }

    public function render_meta_box($post) {
        wp_nonce_field('blockio_lpkit_meta_box', 'blockio_lpkit_meta_box_nonce');
        $products = get_post_meta($post->ID, self::META_KEY_PRODUCTS, true);
        $primary_attribute = get_post_meta($post->ID, self::META_KEY_PRIMARY_ATTRIBUTE, true);
        $primary_product = get_post_meta($post->ID, self::META_KEY_PRIMARY_PRODUCT, true);
        if (!is_array($products)) {
            $products = [];
        }
        $attribute_options = ['' => __('Selecione um atributo...', self::TEXT_DOMAIN)];
        $attribute_taxonomies = wc_get_attribute_taxonomies();
        foreach ($attribute_taxonomies as $attribute) {
            $attribute_options[$attribute->attribute_name] = $attribute->attribute_label;
        }
        ?>
        <div class="blockio-lpkit-meta-box">
            <p class="description"><?php esc_html_e('Selecione os produtos WooCommerce que serão exibidos nesta página. Defina um atributo principal para agrupar os produtos e escolha qual será o produto principal (orquestrador).', self::TEXT_DOMAIN); ?></p>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="blockio_primary_attribute"><?php esc_html_e('Atributo Principal', self::TEXT_DOMAIN); ?></label></th>
                    <td>
                        <select name="blockio_primary_attribute" id="blockio_primary_attribute" class="regular-text">
                            <?php foreach ($attribute_options as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($primary_attribute, $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('Atributo que será usado como seletor principal (ex: cor, tamanho).', self::TEXT_DOMAIN); ?></p>
                    </td>
                </tr>
            </table>
            <h3><?php esc_html_e('Produtos', self::TEXT_DOMAIN); ?></h3>
            <div id="blockio-products-list">
                <?php foreach ($products as $index => $product_data) :
                    $product_id = isset($product_data['product_id']) ? (int) $product_data['product_id'] : 0;
                    $attribute_value = isset($product_data['attribute_value']) ? $product_data['attribute_value'] : '';
                    $color_hex = isset($product_data['color_hex']) ? $product_data['color_hex'] : '';
                    $is_primary = ((int) $primary_product === $product_id);
                    $product = $product_id ? wc_get_product($product_id) : null;
                ?>
                    <div class="blockio-product-item" data-index="<?php echo esc_attr($index); ?>">
                        <div class="blockio-product-select-wrapper">
                            <select name="blockio_products[<?php echo esc_attr($index); ?>][product_id]" class="blockio-product-select" style="width: 100%;">
                                <?php if ($product) : ?>
                                    <option value="<?php echo esc_attr($product_id); ?>" selected><?php echo esc_html($product->get_name() . ' (ID: ' . $product_id . ')'); ?></option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="blockio-product-attribute-value">
                            <input type="text" name="blockio_products[<?php echo esc_attr($index); ?>][attribute_value]" value="<?php echo esc_attr($attribute_value); ?>" placeholder="<?php esc_attr_e('Valor do atributo (ex: Preto, Branco)', self::TEXT_DOMAIN); ?>" class="regular-text" />
                        </div>
                        <div class="blockio-product-color">
                            <input type="text" name="blockio_products[<?php echo esc_attr($index); ?>][color_hex]" value="<?php echo esc_attr($color_hex); ?>" placeholder="#000000" class="blockio-color-input regular-text" pattern="#[0-9A-Fa-f]{6}" />
                            <input type="color" class="blockio-color-picker" value="<?php echo esc_attr($color_hex ?: '#000000'); ?>" />
                        </div>
                        <div class="blockio-product-actions">
                            <button type="button" class="button blockio-set-primary <?php echo $is_primary ? 'is-primary' : ''; ?>" data-product-id="<?php echo esc_attr($product_id); ?>"><?php echo $is_primary ? esc_html__('Principal', self::TEXT_DOMAIN) : esc_html__('Definir como Principal', self::TEXT_DOMAIN); ?></button>
                            <button type="button" class="button blockio-remove-product"><?php esc_html_e('Remover', self::TEXT_DOMAIN); ?></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="blockio_primary_product" id="blockio_primary_product" value="<?php echo esc_attr($primary_product); ?>" />
            <p><button type="button" class="button button-secondary" id="blockio-add-product"><?php esc_html_e('Adicionar Produto', self::TEXT_DOMAIN); ?></button></p>
        </div>
        <?php
    }

    public function save_meta_box($post_id, $post) {
        if (!isset($_POST['blockio_lpkit_meta_box_nonce']) || !wp_verify_nonce($_POST['blockio_lpkit_meta_box_nonce'], 'blockio_lpkit_meta_box')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        if (isset($_POST['blockio_primary_attribute'])) {
            update_post_meta($post_id, self::META_KEY_PRIMARY_ATTRIBUTE, sanitize_text_field(wp_unslash($_POST['blockio_primary_attribute'])));
        }
        if (isset($_POST['blockio_primary_product'])) {
            update_post_meta($post_id, self::META_KEY_PRIMARY_PRODUCT, absint($_POST['blockio_primary_product']));
        }
        if (isset($_POST['blockio_products']) && is_array($_POST['blockio_products'])) {
            $products = [];
            foreach ($_POST['blockio_products'] as $product_data) {
                $product_id = isset($product_data['product_id']) ? absint($product_data['product_id']) : 0;
                $attribute_value = isset($product_data['attribute_value']) ? sanitize_text_field(wp_unslash($product_data['attribute_value'])) : '';
                $color_hex = isset($product_data['color_hex']) ? sanitize_hex_color($product_data['color_hex']) : '';
                if ($product_id > 0) {
                    $products[] = ['product_id' => $product_id, 'attribute_value' => $attribute_value, 'color_hex' => $color_hex];
                }
            }
            update_post_meta($post_id, self::META_KEY_PRODUCTS, $products);
        } else {
            delete_post_meta($post_id, self::META_KEY_PRODUCTS);
        }
    }

    public function ajax_search_products() {
        check_ajax_referer('blockio_lpkit_post_meta_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Permissão negada', self::TEXT_DOMAIN)]);
        }
        $term = isset($_GET['term']) ? sanitize_text_field(wp_unslash($_GET['term'])) : '';
        if (empty($term)) {
            wp_send_json_success([]);
        }
        if (function_exists('wc_get_products')) {
            $products = wc_get_products(['status' => 'publish', 'limit' => 20, 's' => $term]);
            $results = [];
            foreach ($products as $product) {
                $results[] = ['id' => $product->get_id(), 'text' => $product->get_name() . ' (ID: ' . $product->get_id() . ')'];
            }
            wp_send_json(['success' => true, 'data' => $results]);
        }
        $query = new WP_Query(['post_type' => 'product', 'posts_per_page' => 20, 's' => $term, 'post_status' => 'publish']);
        $results = [];
        foreach ($query->posts as $p) {
            $results[] = ['id' => $p->ID, 'text' => $p->post_title . ' (ID: ' . $p->ID . ')'];
        }
        wp_send_json(['success' => true, 'data' => $results]);
    }

    public static function get_post_products($post_id) {
        return get_post_meta($post_id, self::META_KEY_PRODUCTS, true) ?: [];
    }

    public static function get_primary_attribute($post_id) {
        return get_post_meta($post_id, self::META_KEY_PRIMARY_ATTRIBUTE, true);
    }

    public static function get_primary_product($post_id) {
        return get_post_meta($post_id, self::META_KEY_PRIMARY_PRODUCT, true);
    }
}

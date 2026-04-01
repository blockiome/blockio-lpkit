<?php
/**
 * AJAX handlers do LPKit: add_to_cart, get_product_data, save_mapping, delete_mapping
 */
if (!defined('ABSPATH')) {
    exit;
}

final class BlockIO_Lpkit_Ajax {

    const TEXT_DOMAIN = 'blockio-lpkit';

    public static function init(): void {
        add_action('wp_ajax_blockio_lpkit_add_to_cart', [__CLASS__, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_blockio_lpkit_add_to_cart', [__CLASS__, 'ajax_add_to_cart']);
        add_action('wp_ajax_blockio_lpkit_get_product_data', [__CLASS__, 'ajax_get_product_data']);
        add_action('wp_ajax_blockio_lpkit_save_mapping', [__CLASS__, 'ajax_save_mapping']);
        add_action('wp_ajax_blockio_lpkit_delete_mapping', [__CLASS__, 'ajax_delete_mapping']);
    }

    public static function ajax_add_to_cart(): void {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'blockio_lpkit_add_to_cart')) {
            wp_send_json_error(['message' => __('Erro de segurança. Por favor, recarregue a página.', self::TEXT_DOMAIN)]);
        }
        if (!class_exists('WooCommerce') || !function_exists('WC')) {
            wp_send_json_error(['message' => __('WooCommerce não está disponível.', self::TEXT_DOMAIN)]);
        }
        if (!did_action('woocommerce_init')) {
            do_action('woocommerce_init');
        }
        if (!WC()->cart) {
            wc_load_cart();
        }
        if (!WC()->cart) {
            wp_send_json_error(['message' => __('Erro ao inicializar carrinho.', self::TEXT_DOMAIN)]);
        }

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
        $quantity = isset($_POST['quantity']) ? absint($_POST['quantity']) : 1;
        $variation_attributes = [];
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'attribute_') === 0) {
                $variation_attributes[$key] = sanitize_text_field(wp_unslash($value));
            }
        }

        if (!$product_id) {
            wp_send_json_error(['message' => __('ID do produto não fornecido.', self::TEXT_DOMAIN)]);
        }
        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => __('Produto não encontrado.', self::TEXT_DOMAIN)]);
        }

        $cart_item_key = false;
        if ($variation_id) {
            $variation = wc_get_product($variation_id);
            if (!$variation || (int) $variation->get_parent_id() !== $product_id) {
                wp_send_json_error(['message' => __('Variação não encontrada.', self::TEXT_DOMAIN)]);
            }
            if (!$variation->is_in_stock()) {
                wp_send_json_error(['message' => __('Variação fora de estoque.', self::TEXT_DOMAIN)]);
            }
            if (!$variation->is_purchasable()) {
                wp_send_json_error(['message' => __('Variação não pode ser comprada.', self::TEXT_DOMAIN)]);
            }
            $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variation_attributes);
        } else {
            if (!$product->is_in_stock()) {
                wp_send_json_error(['message' => __('Produto fora de estoque.', self::TEXT_DOMAIN)]);
            }
            if (!$product->is_purchasable()) {
                wp_send_json_error(['message' => __('Produto não pode ser comprado.', self::TEXT_DOMAIN)]);
            }
            if (!empty($variation_attributes) && $product->is_type('variable')) {
                $data_store = \WC_Data_Store::load('product');
                $found_id = $data_store->find_matching_product_variation($product, $variation_attributes);
                if ($found_id) {
                    $variation = wc_get_product($found_id);
                    if ($variation && $variation->is_in_stock() && $variation->is_purchasable()) {
                        $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $found_id, $variation_attributes);
                    } else {
                        wp_send_json_error(['message' => __('Variação não disponível com os atributos selecionados.', self::TEXT_DOMAIN)]);
                    }
                } else {
                    wp_send_json_error(['message' => __('Não foi possível encontrar a variação com os atributos selecionados.', self::TEXT_DOMAIN)]);
                }
            } else {
                $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity);
            }
        }

        if ($cart_item_key) {
            do_action('woocommerce_ajax_added_to_cart', $product_id);
            $fragments = apply_filters('woocommerce_add_to_cart_fragments', []);
            wp_send_json_success([
                'message'   => __('Produto adicionado ao carrinho!', self::TEXT_DOMAIN),
                'cart_url'  => wc_get_cart_url(),
                'cart_count'=> WC()->cart->get_cart_contents_count(),
                'cart_total'=> WC()->cart->get_cart_total(),
                'fragments' => $fragments,
                'cart_hash' => WC()->cart->get_cart_hash(),
            ]);
        }
        wp_send_json_error(['message' => __('Não foi possível adicionar ao carrinho.', self::TEXT_DOMAIN)]);
    }

    public static function ajax_get_product_data(): void {
        check_ajax_referer('blockio_lpkit_post_meta_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Permissão negada', self::TEXT_DOMAIN)]);
        }
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (!$product_id || !class_exists('BlockIO_WCX_LPKIT_Product_Mapper')) {
            wp_send_json_error(['message' => __('Produto inválido.', self::TEXT_DOMAIN)]);
        }
        $data = BlockIO_WCX_LPKIT_Product_Mapper::get_product_data($product_id);
        if (!$data) {
            wp_send_json_error(['message' => __('Produto não encontrado.', self::TEXT_DOMAIN)]);
        }
        wp_send_json_success($data);
    }

    public static function ajax_save_mapping(): void {
        check_ajax_referer('blockio_lpkit_post_meta_nonce', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => __('Permissão negada', self::TEXT_DOMAIN)]);
        }
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $attribute_name = isset($_POST['attribute_name']) ? sanitize_text_field(wp_unslash($_POST['attribute_name'])) : '';
        $attribute_value = isset($_POST['attribute_value']) ? sanitize_text_field(wp_unslash($_POST['attribute_value'])) : '';
        if (!$product_id || !class_exists('BlockIO_WCX_LPKIT_Product_Mapper')) {
            wp_send_json_error(['message' => __('Dados inválidos.', self::TEXT_DOMAIN)]);
        }
        BlockIO_WCX_LPKIT_Product_Mapper::save_mapping($product_id, [
            'attribute' => $attribute_name,
            'attribute_value' => $attribute_value,
        ]);
        wp_send_json_success(['message' => __('Mapeamento salvo.', self::TEXT_DOMAIN)]);
    }

    public static function ajax_delete_mapping(): void {
        check_ajax_referer('blockio_lpkit_post_meta_nonce', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => __('Permissão negada', self::TEXT_DOMAIN)]);
        }
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (!$product_id || !class_exists('BlockIO_WCX_LPKIT_Product_Mapper')) {
            wp_send_json_error(['message' => __('Dados inválidos.', self::TEXT_DOMAIN)]);
        }
        BlockIO_WCX_LPKIT_Product_Mapper::delete_mapping($product_id);
        wp_send_json_success(['message' => __('Mapeamento removido.', self::TEXT_DOMAIN)]);
    }
}

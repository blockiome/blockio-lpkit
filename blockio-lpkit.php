<?php
/**
 * Plugin Name: BlockIO LPKit
 * Plugin URI: https://blockio.me
 * Description: Produtos em páginas (landing pages) – metabox para vincular produtos WooCommerce a páginas e seletor de variações. Funciona com BlockIO WooCommerce Extended (elementos do builder).
 * Version: 1.0.10
 * Author: BlockIO
 * Text Domain: blockio-lpkit
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('BLOCKIO_LPKIT_VERSION', '1.0.10');
define('BLOCKIO_LPKIT_FILE', __FILE__);
define('BLOCKIO_LPKIT_DIR', plugin_dir_path(__FILE__));
define('BLOCKIO_LPKIT_URL', plugin_dir_url(__FILE__));

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce') || !function_exists('WC')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-warning"><p>' . esc_html__('BlockIO LPKit requer WooCommerce ativo.', 'blockio-lpkit') . '</p></div>';
        });
        return;
    }

    require_once BLOCKIO_LPKIT_DIR . 'includes/class-lpkit-settings.php';
    require_once BLOCKIO_LPKIT_DIR . 'includes/class-lpkit-product-mapper.php';
    require_once BLOCKIO_LPKIT_DIR . 'includes/class-lpkit-post-meta.php';
    require_once BLOCKIO_LPKIT_DIR . 'includes/class-lpkit-ajax.php';

    BlockIO_Lpkit_Settings::init();
    BlockIO_WCX_LPKIT_Product_Mapper::init();
    new BlockIO_WCX_LPKIT_Post_Meta();
    BlockIO_Lpkit_Ajax::init();
    add_action('wp_enqueue_scripts', function () {
        if (is_admin() || !function_exists('wc_get_cart_url')) return;
        wp_enqueue_script(
            'blockio-lp-sticky-cart',
            BLOCKIO_LPKIT_URL . 'assets/js/sticky-cart-lp.js',
            ['blockio-wcx-sidecart'],
            BLOCKIO_LPKIT_VERSION,
            true
        );
        wp_localize_script('blockio-lp-sticky-cart', 'blockioLPKitStickyCart', [
            'ajax_url'          => admin_url('admin-ajax.php'),
            'add_to_cart_nonce' => wp_create_nonce('blockio_lpkit_add_to_cart'),
        ]);
    }, 30);

    // Integração YOOtheme: carregar sempre e registrar em hooks tardios (after_setup_theme, init, etc.),
    // pois em plugins_loaded o tema ainda não carregou e YOOtheme\app pode não existir.
    require_once BLOCKIO_LPKIT_DIR . 'includes/class-lpkit-yootheme-integration.php';
    BlockIO_Lpkit_Yootheme_Integration::init();
}, 20);

if (!defined('BLOCKIO_ADMIN_LOADED')) {
    require_once BLOCKIO_LPKIT_DIR . 'includes/blockio-admin.php';
}

add_filter('blockio_admin_plugins', static function (array $plugins): array {
    $plugins['blockio-lpkit'] = [
        'title'       => __('LPKit', 'blockio-lpkit'),
        'description' => __('Produtos em páginas – vincule produtos WooCommerce a páginas e defina o seletor de variações.', 'blockio-lpkit'),
        'url'         => admin_url('admin.php?page=blockio-lpkit'),
        'link_text'   => __('Configurar LPKit', 'blockio-lpkit'),
    ];
    return $plugins;
});

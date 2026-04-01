<?php
namespace YOOtheme;

$icon_url = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL : '';

return [
    'name' => 'woo_sticky_cart_lp',
    'title' => 'LP Sticky Cart - Menu Inferior Fixo',
    'group' => 'blockio - woocommerce',
    'icon' => $icon_url ? $icon_url . 'assets/images/icon.svg' : 'shopping_cart',
    'iconSmall' => $icon_url ? $icon_url . 'assets/images/icon-small.svg' : 'shopping_cart',
    'element' => true,
    'container' => false,
    'width' => 500,
    'defaults' => [
        'show_add_to_cart' => true,
        'add_to_cart_text' => 'Adicionar ao carrinho',
    ],
    'transforms' => [
        'render' => function ($node, $params) {
            $context = $params['context'] ?? null;
            if ($context !== 'render') return true;
            if (!class_exists('WooCommerce')) return false;
            global $post;
            if (!$post) return false;
            if (!class_exists('\BlockIO_WCX_LPKIT_Post_Meta')) return false;
            $products = \BlockIO_WCX_LPKIT_Post_Meta::get_post_products($post->ID);
            return !empty($products);
        },
    ],
    'fields' => [
        'show_add_to_cart' => ['label' => 'Mostrar botão "Adicionar ao carrinho"', 'type' => 'checkbox', 'default' => true],
        'add_to_cart_text' => ['label' => 'Texto do botão', 'type' => 'text', 'default' => 'Adicionar ao carrinho', 'show' => 'show_add_to_cart'],
    ],
    'fieldset' => [
        'default' => [
            'type' => 'tabs',
            'fields' => [
                ['title' => 'Settings', 'fields' => [['label' => 'Botões', 'type' => 'group', 'divider' => true, 'fields' => ['show_add_to_cart', 'add_to_cart_text']]]],
            ],
        ],
    ],
    'templates' => ['render' => __DIR__ . '/templates/template.php'],
];

<?php
namespace YOOtheme;

$icon_url = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL : '';

return [
    'name' => 'woo_product_lp_add_to_cart',
    'title' => 'Product LP - Botão Compra',
    'group' => 'blockio - woocommerce',
    'icon' => $icon_url ? $icon_url . 'assets/images/icon.svg' : '',
    'iconSmall' => $icon_url ? $icon_url . 'assets/images/icon-small.svg' : '',
    'element' => true,
    'container' => false,
    'width' => 500,
    'defaults' => [
        'button_text' => 'Adicionar ao Carrinho',
        'show_buy_now' => false,
        'buy_now_text' => 'Comprar agora',
        'button_style' => 'primary',
        'button_size' => 'default',
        'button_width' => 'default',
        'margin_top' => 'default',
        'margin_bottom' => 'default',
    ],
    'transforms' => [
        'render' => function ($node, $params) {
            $context = $params['context'] ?? null;
            if ($context === 'render') {
                global $post;
                if (!$post) return false;
                if (class_exists('\BlockIO_WCX_LPKIT_Post_Meta')) {
                    $products = \BlockIO_WCX_LPKIT_Post_Meta::get_post_products($post->ID);
                    return !empty($products);
                }
            }
            return true;
        },
    ],
    'fields' => [
        'button_text' => ['label' => 'Texto Adicionar ao Carrinho', 'type' => 'text', 'default' => 'Adicionar ao Carrinho'],
        'show_buy_now' => ['label' => 'Exibir', 'type' => 'checkbox', 'text' => 'Mostrar botão "Comprar agora"', 'default' => false],
        'buy_now_text' => ['label' => 'Texto Comprar agora', 'type' => 'text', 'default' => 'Comprar agora', 'show' => 'show_buy_now == true'],
        'button_style' => ['label' => 'Estilo', 'type' => 'select', 'options' => ['Primary' => 'primary', 'Secondary' => 'secondary', 'Default' => 'default', 'Text' => 'text']],
        'button_size' => ['label' => 'Tamanho', 'type' => 'select', 'options' => ['Small' => 'small', 'Default' => 'default', 'Large' => 'large']],
        'button_width' => ['label' => 'Largura', 'type' => 'select', 'options' => ['Auto' => 'default', 'Full Width' => '1-1']],
        'margin_top' => '${builder.margin_top}',
        'margin_bottom' => '${builder.margin_bottom}',
        'maxwidth' => '${builder.maxwidth}',
        'maxwidth_breakpoint' => '${builder.maxwidth_breakpoint}',
        'block_align' => '${builder.block_align}',
        'block_align_breakpoint' => '${builder.block_align_breakpoint}',
        'block_align_fallback' => '${builder.block_align_fallback}',
        'text_align' => '${builder.text_align_justify}',
        'text_align_breakpoint' => '${builder.text_align_breakpoint}',
        'text_align_fallback' => '${builder.text_align_justify_fallback}',
        'animation' => '${builder.animation}',
        '_parallax_button' => '${builder._parallax_button}',
        'visibility' => '${builder.visibility}',
        'name' => '${builder.name}',
        'status' => '${builder.status}',
        'id' => '${builder.id}',
        'class' => '${builder.cls}',
        'attributes' => '${builder.attrs}',
        'css' => ['label' => 'CSS', 'type' => 'editor', 'editor' => 'code', 'mode' => 'css', 'attrs' => ['debounce' => 500, 'hints' => ['.el-element']], 'source' => true],
    ],
    'fieldset' => [
        'default' => [
            'type' => 'tabs',
            'fields' => [
                [
                    'title' => 'Settings',
                    'fields' => [
                        ['label' => 'Button', 'type' => 'group', 'divider' => true, 'fields' => ['button_text', 'show_buy_now', 'buy_now_text', 'button_style', 'button_size', 'button_width']],
                        ['label' => 'General', 'type' => 'group', 'fields' => ['margin_top', 'margin_bottom', 'maxwidth', 'maxwidth_breakpoint', 'block_align', 'block_align_breakpoint', 'block_align_fallback', 'text_align', 'text_align_breakpoint', 'text_align_fallback', 'animation', '_parallax_button', 'visibility']],
                    ],
                ],
                '${builder.advanced}',
            ],
        ],
    ],
    'templates' => ['render' => __DIR__ . '/templates/template.php'],
];

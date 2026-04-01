<?php
namespace YOOtheme;

$icon_url = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL : '';

return [
    'name' => 'woo_product_lp_switcher',
    'title' => 'Product LP - Switcher',
    'group' => 'blockio - woocommerce',
    'icon' => $icon_url ? $icon_url . 'assets/images/icon.svg' : '',
    'iconSmall' => $icon_url ? $icon_url . 'assets/images/icon-small.svg' : '',
    'element' => true,
    'container' => false,
    'width' => 500,
    'defaults' => [
        'show_primary' => true,
        'show_variations' => true,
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
        'show_primary' => [
            'label' => 'Exibir',
            'type' => 'checkbox',
            'text' => 'Mostrar seletor principal (cor)',
            'default' => true,
        ],
        'show_variations' => [
            'label' => 'Exibir',
            'type' => 'checkbox',
            'text' => 'Mostrar seletores de variações (tamanho, etc)',
            'default' => true,
        ],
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
        'css' => [
            'label' => 'CSS',
            'type' => 'editor',
            'editor' => 'code',
            'mode' => 'css',
            'attrs' => ['debounce' => 500, 'hints' => ['.el-element']],
            'source' => true,
        ],
    ],
    'fieldset' => [
        'default' => [
            'type' => 'tabs',
            'fields' => [
                [
                    'title' => 'Settings',
                    'fields' => [
                        ['label' => 'Switcher', 'type' => 'group', 'divider' => true, 'fields' => ['show_primary', 'show_variations']],
                        ['label' => 'General', 'type' => 'group', 'fields' => ['margin_top', 'margin_bottom', 'maxwidth', 'maxwidth_breakpoint', 'block_align', 'block_align_breakpoint', 'block_align_fallback', 'text_align', 'text_align_breakpoint', 'text_align_fallback', 'animation', '_parallax_button', 'visibility']],
                    ],
                ],
                '${builder.advanced}',
            ],
        ],
    ],
    'templates' => ['render' => __DIR__ . '/templates/template.php'],
];

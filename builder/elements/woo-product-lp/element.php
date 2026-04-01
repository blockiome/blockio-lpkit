<?php
namespace YOOtheme;

$icon_url = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL : '';

return [
    'name' => 'woo_product_lp',
    'title' => 'WooCommerce Product LP',
    'group' => 'blockio - woocommerce',
    'icon' => $icon_url ? $icon_url . 'assets/images/icon.svg' : '',
    'iconSmall' => $icon_url ? $icon_url . 'assets/images/icon-small.svg' : '',
    'element' => true,
    'container' => false,
    'width' => 500,
    'placeholder' => [
        'props' => [
            'show_gallery' => true,
            'show_title' => true,
            'show_price' => true,
        ],
    ],
    'defaults' => [
        'show_gallery' => true,
        'show_title' => true,
        'show_description' => true,
        'show_price' => true,
        'show_variations' => true,
        'show_add_to_cart' => true,
        'gallery_ratio' => '2:3',
        'gallery_min_height' => 300,
        'gallery_nav' => 'thumbnav',
        'gallery_nav_position' => 'left',
        'margin_top' => 'default',
        'margin_bottom' => 'default',
    ],
    'templates' => [
        'render' => __DIR__ . '/templates/template.php',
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
        'show_gallery' => [
            'label' => 'Exibir',
            'type' => 'checkbox',
            'text' => 'Mostrar galeria de imagens',
            'default' => true,
        ],
        'show_title' => ['type' => 'checkbox', 'text' => 'Mostrar título', 'default' => true],
        'show_description' => ['type' => 'checkbox', 'text' => 'Mostrar descrição', 'default' => true],
        'show_price' => ['type' => 'checkbox', 'text' => 'Mostrar preço', 'default' => true],
        'show_variations' => ['type' => 'checkbox', 'text' => 'Mostrar seletor de variações', 'default' => true],
        'show_add_to_cart' => ['type' => 'checkbox', 'text' => 'Mostrar botão adicionar ao carrinho', 'default' => true],
        'gallery_ratio' => [
            'label' => 'Proporção da Galeria',
            'type' => 'select',
            'options' => ['1:1' => '1:1', '2:3' => '2:3', '3:4' => '3:4', '4:3' => '4:3', '16:9' => '16:9'],
            'enable' => 'show_gallery',
        ],
        'gallery_min_height' => ['label' => 'Altura Mínima', 'type' => 'number', 'default' => 300, 'enable' => 'show_gallery'],
        'gallery_nav' => [
            'label' => 'Navegação',
            'type' => 'select',
            'options' => ['Thumbnails' => 'thumbnav', 'Dots' => 'dotnav', 'None' => ''],
            'enable' => 'show_gallery',
        ],
        'gallery_nav_position' => [
            'label' => 'Posição da Navegação',
            'type' => 'select',
            'options' => ['Left' => 'left', 'Right' => 'right', 'Bottom' => 'bottom', 'Top' => 'top'],
            'enable' => 'show_gallery && gallery_nav',
        ],
        'position' => '${builder.position}',
        'position_left' => '${builder.position_left}',
        'position_right' => '${builder.position_right}',
        'position_top' => '${builder.position_top}',
        'position_bottom' => '${builder.position_bottom}',
        'position_z_index' => '${builder.position_z_index}',
        'margin_top' => '${builder.margin_top}',
        'margin_bottom' => '${builder.margin_bottom}',
        'maxwidth' => '${builder.maxwidth}',
        'maxwidth_breakpoint' => '${builder.maxwidth_breakpoint}',
        'text_align' => '${builder.text_align}',
        'text_align_breakpoint' => '${builder.text_align_breakpoint}',
        'text_align_fallback' => '${builder.text_align_fallback}',
        'animation' => '${builder.animation}',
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
                ['title' => 'Content', 'fields' => ['show_gallery', 'show_title', 'show_description', 'show_price', 'show_variations', 'show_add_to_cart']],
                [
                    'title' => 'Settings',
                    'fields' => [
                        ['label' => 'Gallery', 'type' => 'group', 'divider' => true, 'fields' => ['gallery_ratio', 'gallery_min_height', 'gallery_nav', 'gallery_nav_position']],
                        ['label' => 'General', 'type' => 'group', 'fields' => ['position', 'position_left', 'position_right', 'position_top', 'position_bottom', 'position_z_index', 'margin_top', 'margin_bottom', 'maxwidth', 'maxwidth_breakpoint', 'text_align', 'text_align_breakpoint', 'text_align_fallback', 'animation', 'visibility']],
                    ],
                ],
                '${builder.advanced}',
            ],
        ],
    ],
];

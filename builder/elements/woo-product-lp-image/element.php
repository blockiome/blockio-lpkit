<?php
namespace YOOtheme;

$icon_url = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL : '';

return [
    'name' => 'woo_product_lp_image',
    'title' => 'Product LP - Imagem',
    'group' => 'blockio - woocommerce',
    'icon' => $icon_url ? $icon_url . 'assets/images/icon.svg' : '',
    'iconSmall' => $icon_url ? $icon_url . 'assets/images/icon-small.svg' : '',
    'element' => true,
    'container' => false,
    'width' => 500,
    'defaults' => [
        'gallery_ratio' => '2:3',
        'gallery_min_height' => 300,
        'nav' => 'thumbnav',
        'nav_below' => false,
        'nav_hover' => false,
        'nav_vertical' => false,
        'nav_position' => 'bottom-center',
        'nav_align' => 'center',
        'nav_position_margin' => 'medium',
        'nav_margin' => '',
        'nav_breakpoint' => '',
        'thumbnav_position' => 'left',
        'thumbnav_width_side' => '1-5',
        'thumbnav_nowrap' => false,
        'slidenav' => 'default',
        'slidenav_hover' => false,
        'slidenav_large' => false,
        'slidenav_margin' => 'medium',
        'slidenav_breakpoint' => 's',
        'slidenav_outside_breakpoint' => 'xl',
        'slideshow_animation' => '',
        'slideshow_velocity' => 1,
        'text_color' => 'dark',
        'gallery_click_modal' => true,
        'gallery_zoom' => true,
        'gallery_zoom_level' => 2,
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
        // ——— Slideshow ———
        'gallery_ratio' => [
            'label' => 'Proporção',
            'description' => 'Recomenda-se usar a mesma proporção das imagens do produto (ex.: 2:3).',
            'type' => 'select',
            'options' => ['1:1' => '1:1', '2:3' => '2:3', '3:4' => '3:4', '4:3' => '4:3', '16:9' => '16:9'],
        ],
        'gallery_min_height' => [
            'label' => 'Altura mínima',
            'type' => 'number',
            'default' => 300,
            'attrs' => ['min' => 200, 'max' => 800, 'step' => 50, 'class' => 'uk-form-width-small'],
        ],
        'slideshow_animation' => [
            'label' => 'Transição',
            'type' => 'select',
            'options' => [
                'Slide' => '',
                'Pull' => 'pull',
                'Push' => 'push',
                'Fade' => 'fade',
                'Scale' => 'scale',
            ],
        ],
        'slideshow_velocity' => [
            'label' => 'Velocidade',
            'description' => 'Velocidade da transição em pixels por milissegundo.',
            'type' => 'number',
            'default' => 1,
            'attrs' => ['min' => 0.2, 'max' => 3, 'step' => 0.1, 'class' => 'uk-form-width-small'],
        ],
        'text_color' => [
            'label' => 'Cor do texto',
            'description' => 'Modo claro ou escuro para controles e setas.',
            'type' => 'select',
            'options' => ['Nenhum' => '', 'Claro' => 'light', 'Escuro' => 'dark'],
        ],
        // ——— Navigation ———
        'nav' => [
            'label' => 'Navegação',
            'description' => 'Tipo de navegação da galeria.',
            'type' => 'select',
            'options' => ['Nenhuma' => '', 'Dotnav' => 'dotnav', 'Thumbnav' => 'thumbnav'],
        ],
        'nav_below' => [
            'type' => 'checkbox',
            'text' => 'Exibir abaixo do slideshow',
            'enable' => 'nav',
        ],
        'nav_hover' => [
            'type' => 'checkbox',
            'text' => 'Exibir só ao passar o mouse',
            'enable' => 'nav && !nav_below',
        ],
        'nav_vertical' => [
            'type' => 'checkbox',
            'text' => 'Navegação vertical',
            'enable' => 'nav && !nav_below',
        ],
        'nav_position' => [
            'label' => 'Posição',
            'type' => 'select',
            'options' => [
                'Top Left' => 'top-left',
                'Top Right' => 'top-right',
                'Center Left' => 'center-left',
                'Center Right' => 'center-right',
                'Bottom Left' => 'bottom-left',
                'Bottom Center' => 'bottom-center',
                'Bottom Right' => 'bottom-right',
            ],
            'enable' => 'nav && !nav_below',
        ],
        'nav_align' => [
            'label' => 'Alinhamento (abaixo)',
            'type' => 'select',
            'options' => ['Esquerda' => 'left', 'Centro' => 'center', 'Direita' => 'right'],
            'enable' => 'nav && nav_below',
        ],
        'nav_position_margin' => [
            'label' => 'Margem',
            'type' => 'select',
            'options' => ['Nenhuma' => '', 'Pequena' => 'small', 'Média' => 'medium', 'Grande' => 'large'],
            'enable' => 'nav && !nav_below',
        ],
        'nav_margin' => [
            'label' => 'Margem vertical (abaixo)',
            'type' => 'select',
            'options' => ['Pequena' => 'small', 'Padrão' => '', 'Média' => 'medium', 'Grande' => 'large'],
            'enable' => 'nav && nav_below',
        ],
        'nav_breakpoint' => [
            'label' => 'Breakpoint',
            'description' => 'Exibir navegação só a partir desta largura.',
            'type' => 'select',
            'options' => [
                'Sempre' => '',
                'Small (Phone Landscape)' => 's',
                'Medium (Tablet)' => 'm',
                'Large (Desktop)' => 'l',
                'X-Large' => 'xl',
            ],
            'enable' => 'nav',
        ],
        // ——— Thumbnav ———
        'thumbnav_position' => [
            'label' => 'Posição do Thumbnav',
            'description' => 'Inferior, ou lateral esquerda/direita.',
            'type' => 'select',
            'options' => ['Inferior' => '', 'Lateral esquerda' => 'left', 'Lateral direita' => 'right'],
            'enable' => 'nav == "thumbnav"',
        ],
        'thumbnav_width_side' => [
            'label' => 'Largura do Thumbnav (lateral)',
            'type' => 'select',
            'options' => ['1/6' => '1-6', '1/5' => '1-5', '1/4' => '1-4', '1/3' => '1-3'],
            'enable' => 'nav == "thumbnav" && thumbnav_position',
        ],
        'thumbnav_nowrap' => [
            'type' => 'checkbox',
            'text' => 'Não quebrar em múltiplas linhas',
            'enable' => 'nav == "thumbnav"',
        ],
        // ——— Slidenav (setas) ———
        'slidenav' => [
            'label' => 'Slidenav (setas)',
            'description' => 'Posição das setas anterior/próximo.',
            'type' => 'select',
            'options' => [
                'Nenhuma' => '',
                'Padrão' => 'default',
                'Fora' => 'outside',
                'Top Left' => 'top-left',
                'Top Right' => 'top-right',
                'Center Left' => 'center-left',
                'Center Right' => 'center-right',
                'Bottom Left' => 'bottom-left',
                'Bottom Center' => 'bottom-center',
                'Bottom Right' => 'bottom-right',
            ],
        ],
        'slidenav_hover' => [
            'type' => 'checkbox',
            'text' => 'Exibir só ao passar o mouse',
            'enable' => 'slidenav',
        ],
        'slidenav_large' => [
            'type' => 'checkbox',
            'text' => 'Estilo maior',
            'enable' => 'slidenav',
        ],
        'slidenav_margin' => [
            'label' => 'Margem do Slidenav',
            'type' => 'select',
            'options' => ['Nenhuma' => '', 'Pequena' => 'small', 'Média' => 'medium', 'Grande' => 'large'],
            'enable' => 'slidenav',
        ],
        'slidenav_breakpoint' => [
            'label' => 'Breakpoint do Slidenav',
            'type' => 'select',
            'options' => [
                'Sempre' => '',
                'Small' => 's',
                'Medium' => 'm',
                'Large' => 'l',
                'X-Large' => 'xl',
            ],
            'enable' => 'slidenav',
        ],
        'slidenav_outside_breakpoint' => [
            'label' => 'Breakpoint (fora)',
            'description' => 'Quando Slidenav está "Fora", exibir fora só a partir desta largura.',
            'type' => 'select',
            'options' => ['Small' => 's', 'Medium' => 'm', 'Large' => 'l', 'X-Large' => 'xl'],
            'enable' => 'slidenav == "outside"',
        ],
        // ——— Galeria / E-commerce ———
        'gallery_click_modal' => [
            'label' => 'Galeria',
            'type' => 'checkbox',
            'text' => 'Abrir galeria em modal ao clicar na imagem',
            'description' => 'Lightbox com todas as fotos; no mobile permite zoom por pinça.',
            'default' => true,
        ],
        'gallery_zoom' => [
            'type' => 'checkbox',
            'text' => 'Zoom com o mouse',
            'description' => 'Lente de zoom ao passar o mouse (desktop).',
            'default' => true,
        ],
        'gallery_zoom_level' => [
            'label' => 'Nível do zoom',
            'type' => 'number',
            'default' => 2,
            'attrs' => ['min' => 1.5, 'max' => 5, 'step' => 0.25, 'class' => 'uk-form-width-small'],
            'enable' => 'gallery_zoom',
        ],
        // ——— Builder ———
        'margin_top' => '${builder.margin_top}',
        'margin_bottom' => '${builder.margin_bottom}',
        'maxwidth' => '${builder.maxwidth}',
        'maxwidth_breakpoint' => '${builder.maxwidth_breakpoint}',
        'block_align' => '${builder.block_align}',
        'block_align_breakpoint' => '${builder.block_align_breakpoint}',
        'block_align_fallback' => '${builder.block_align_fallback}',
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
                        [
                            'label' => 'Slideshow',
                            'type' => 'group',
                            'divider' => true,
                            'fields' => ['gallery_ratio', 'gallery_min_height', 'slideshow_animation', 'slideshow_velocity', 'text_color'],
                        ],
                        [
                            'label' => 'Navigation',
                            'type' => 'group',
                            'divider' => true,
                            'fields' => [
                                'nav',
                                'nav_below',
                                'nav_hover',
                                'nav_vertical',
                                'nav_position',
                                'nav_align',
                                'nav_position_margin',
                                'nav_margin',
                                'nav_breakpoint',
                                'thumbnav_position',
                                'thumbnav_width_side',
                                'thumbnav_nowrap',
                            ],
                        ],
                        [
                            'label' => 'Slidenav',
                            'type' => 'group',
                            'divider' => true,
                            'fields' => [
                                'slidenav',
                                'slidenav_hover',
                                'slidenav_large',
                                'slidenav_margin',
                                'slidenav_breakpoint',
                                'slidenav_outside_breakpoint',
                            ],
                        ],
                        [
                            'label' => 'Galeria / E-commerce',
                            'type' => 'group',
                            'divider' => true,
                            'fields' => ['gallery_click_modal', 'gallery_zoom', 'gallery_zoom_level'],
                        ],
                        [
                            'label' => 'General',
                            'type' => 'group',
                            'fields' => [
                                'margin_top',
                                'margin_bottom',
                                'maxwidth',
                                'maxwidth_breakpoint',
                                'block_align',
                                'block_align_breakpoint',
                                'block_align_fallback',
                                'animation',
                                '_parallax_button',
                                'visibility',
                            ],
                        ],
                    ],
                ],
                '${builder.advanced}',
            ],
        ],
    ],
    'templates' => ['render' => __DIR__ . '/templates/template.php'],
];

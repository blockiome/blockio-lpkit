<?php
/**
 * Product LP - Imagem
 * Delega ao Slideshow Lateral (blockio-yoo) com dados do LPKit.
 * Requer blockio-yoo e LPKit ativos. Reutiliza o template do Slideshow Lateral.
 */
if (!defined('BLOCKIO_YOO_PLUGIN_DIR') || !class_exists('\BlockIO_WCX_LPKIT_Post_Meta')) {
    echo '<!-- Product LP - Imagem: requer blockio-yoo e LPKit -->';
    return;
}

$el_props = $props ?? [];
$props = array_merge([
    'slideshow_ratio' => '2:3',
    'slideshow_min_height' => 300,
    'slideshow_max_height' => '',
    'slideshow_height' => '',
    'height_expand' => '',
    'slideshow_animation' => '',
    'slideshow_velocity' => 1,
    'slideshow_parallax' => false,
    'slideshow_autoplay' => false,
    'slideshow_autoplay_pause' => true,
    'slideshow_autoplay_interval' => 7,
    'slideshow_box_shadow' => '',
    'slideshow_box_decoration' => '',
    'slideshow_box_decoration_inverse' => false,
    'overlay_link' => false,
    'link' => '',
    'show_thumbnail' => true,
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
    'thumbnav_svg_inline' => false,
    'thumbnav_svg_color' => '',
    'slidenav' => 'default',
    'slidenav_hover' => false,
    'slidenav_large' => false,
    'slidenav_margin' => 'medium',
    'slidenav_breakpoint' => 's',
    'slidenav_outside_breakpoint' => 'xl',
    'text_color' => 'dark',
    'data_source_lpkit' => true,
    'slideshow_click_modal' => true,
    'slideshow_zoom' => true,
    'slideshow_zoom_level' => 2,
], $el_props);

$props['slideshow_ratio'] = $el_props['gallery_ratio'] ?? $props['slideshow_ratio'];
$props['slideshow_min_height'] = $el_props['gallery_min_height'] ?? $props['slideshow_min_height'];
$props['slideshow_click_modal'] = $el_props['gallery_click_modal'] ?? $props['slideshow_click_modal'];
$props['slideshow_zoom'] = $el_props['gallery_zoom'] ?? $props['slideshow_zoom'];
$props['slideshow_zoom_level'] = $el_props['gallery_zoom_level'] ?? $props['slideshow_zoom_level'];

$children = [];
$__dir = BLOCKIO_YOO_PLUGIN_DIR . 'elements/slideshow-lateral/templates';
require BLOCKIO_YOO_PLUGIN_DIR . 'elements/slideshow-lateral/templates/template.php';

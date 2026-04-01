<?php
/**
 * Product Mapper – dados de produtos para LPKit (mesma API que WCX para compatibilidade com elementos do builder)
 */
if (!defined('ABSPATH')) {
    exit;
}

class BlockIO_WCX_LPKIT_Product_Mapper {

    const OPTION_NAME = 'blockio_lpkit_product_mappings';

    public static function init(): void {
        // Nada a registrar; classe estática
    }

    public static function get_mappings() {
        return get_option(self::OPTION_NAME, []);
    }

    public static function get_mapping($product_id) {
        $mappings = self::get_mappings();
        return isset($mappings[$product_id]) ? $mappings[$product_id] : null;
    }

    public static function save_mapping($product_id, $mapping_data) {
        $mappings = self::get_mappings();
        $mappings[$product_id] = $mapping_data;
        return update_option(self::OPTION_NAME, $mappings);
    }

    public static function delete_mapping($product_id) {
        $mappings = self::get_mappings();
        if (isset($mappings[$product_id])) {
            unset($mappings[$product_id]);
            return update_option(self::OPTION_NAME, $mappings);
        }
        return false;
    }

    public static function get_product_data($product_id) {
        $product = wc_get_product($product_id);
        if (!$product) {
            return null;
        }
        $data = [
            'id'               => $product->get_id(),
            'name'             => $product->get_name(),
            'description'      => $product->get_description(),
            'short_description'=> $product->get_short_description(),
            'price'            => $product->get_price(),
            'regular_price'    => $product->get_regular_price(),
            'sale_price'       => $product->get_sale_price(),
            'sku'              => $product->get_sku(),
            'stock_status'     => $product->get_stock_status(),
            'stock_quantity'   => $product->get_stock_quantity(),
            'images'           => [],
            'attributes'       => [],
            'variations'       => [],
        ];
        $image_ids = $product->get_gallery_image_ids();
        if ($product->get_image_id()) {
            array_unshift($image_ids, $product->get_image_id());
        }
        foreach ($image_ids as $image_id) {
            $data['images'][] = [
                'id'        => $image_id,
                'url'       => wp_get_attachment_image_url($image_id, 'full'),
                'thumbnail' => wp_get_attachment_image_url($image_id, 'thumbnail'),
                'medium'    => wp_get_attachment_image_url($image_id, 'medium'),
                'large'     => wp_get_attachment_image_url($image_id, 'large'),
            ];
        }
        $attributes = $product->get_attributes();
        foreach ($attributes as $attribute_name => $attribute) {
            $options = $attribute->get_options();
            // Para atributos de taxonomia (pa_*), get_options() retorna IDs; usar slug (value) e nome (label) do termo
            if (taxonomy_exists($attribute_name)) {
                $terms = $attribute->get_terms();
                $option_list = array_map(function ($term) {
                    return ['value' => $term->slug, 'label' => $term->name];
                }, $terms ?: []);
            } else {
                $option_list = array_map(function ($opt) {
                    $val = is_scalar($opt) ? (string) $opt : '';
                    return ['value' => $val, 'label' => $val];
                }, $options);
            }
            $data['attributes'][$attribute_name] = [
                'name'      => wc_attribute_label($attribute_name),
                'options'   => $option_list,
                'variation' => $attribute->get_variation(),
            ];
        }
        if ($product->is_type('variable')) {
            $variations = $product->get_available_variations();
            foreach ($variations as $variation) {
                $variation_obj = wc_get_product($variation['variation_id']);
                if ($variation_obj) {
                    $data['variations'][] = [
                        'id'         => $variation['variation_id'],
                        'attributes'=> $variation['attributes'],
                        'price'      => $variation_obj->get_price(),
                        'regular_price' => $variation_obj->get_regular_price(),
                        'sale_price' => $variation_obj->get_sale_price(),
                        'sku'        => $variation_obj->get_sku(),
                        'stock_status' => $variation_obj->get_stock_status(),
                        'stock_quantity' => $variation_obj->get_stock_quantity(),
                        'image'      => $variation['image'] ? ['url' => $variation['image']['url'], 'src' => $variation['image']['src']] : null,
                    ];
                }
            }
        }
        return $data;
    }

    public static function get_products_by_attribute($attribute_name) {
        $mappings = self::get_mappings();
        $grouped = [];
        foreach ($mappings as $product_id => $mapping) {
            if (isset($mapping['attribute']) && $mapping['attribute'] === $attribute_name) {
                $product_data = self::get_product_data($product_id);
                if ($product_data) {
                    $attribute_value = isset($mapping['attribute_value']) ? $mapping['attribute_value'] : '';
                    if (!isset($grouped[$attribute_value])) {
                        $grouped[$attribute_value] = [];
                    }
                    $grouped[$attribute_value][] = $product_data;
                }
            }
        }
        return $grouped;
    }
}

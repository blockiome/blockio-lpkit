<?php
/**
 * Registra os elementos do builder YOOtheme (Product LP, Switcher, etc.) quando o builder está disponível.
 */
if (!defined('ABSPATH')) {
    exit;
}

final class BlockIO_Lpkit_Yootheme_Integration {

    private static $registered = false;

    public static function init(): void {
        // Registrar em vários hooks tardios (tema carrega depois dos plugins)
        add_action('after_setup_theme', [__CLASS__, 'register_with_application'], 1);
        add_action('after_setup_theme', [__CLASS__, 'register_element_direct'], 15);
        add_action('init', [__CLASS__, 'register_with_application'], 1);
        add_action('init', [__CLASS__, 'register_element_direct'], 15);
        add_action('wp_loaded', [__CLASS__, 'register_element_direct'], 1);
        add_action('admin_init', [__CLASS__, 'register_element_direct'], 1);
        add_action('customizer.init', [__CLASS__, 'register_element_direct'], 1);
        add_action('after_setup_theme', [__CLASS__, 'register_builder_config_fallback'], 20);
    }

    /** Fallback: registrar quando BuilderConfig for construído */
    public static function register_builder_config_fallback(): void {
        if (self::$registered) {
            return;
        }
        if (!function_exists('YOOtheme\app')) {
            return;
        }
        try {
            $app = \YOOtheme\app();
            if (!$app) return;
            $app->extend(\YOOtheme\Builder\BuilderConfig::class, function ($config, $app) {
                if (!self::$registered) {
                    try {
                        $builder = $app(\YOOtheme\Builder::class);
                        if ($builder) {
                            self::register_element_on_builder($builder);
                        }
                    } catch (Throwable $e) {
                    }
                }
                return $config;
            });
        } catch (Throwable $e) {
        }
    }

    public static function register_with_application(): void {
        if (self::$registered) {
            return;
        }
        if (!function_exists('YOOtheme\app')) {
            return;
        }
        try {
            $app = \YOOtheme\app();
            if (!$app) {
                return;
            }
            $app->extend(\YOOtheme\Builder::class, function (\YOOtheme\Builder $builder) {
                self::register_element_on_builder($builder);
                return $builder;
            });
        } catch (Exception $e) {
        } catch (Error $e) {
        }
    }

    public static function register_element_direct(): void {
        if (self::$registered) {
            return;
        }
        if (!function_exists('YOOtheme\app')) {
            return;
        }
        try {
            $app = \YOOtheme\app();
            $builder = $app(\YOOtheme\Builder::class);
            if ($builder) {
                self::register_element_on_builder($builder);
            }
        } catch (Exception $e) {
        } catch (Error $e) {
        }
    }

    private static function register_element_on_builder($builder): void {
        if (!$builder || !method_exists($builder, 'addType')) {
            return;
        }
        $base = BLOCKIO_LPKIT_DIR . 'builder/elements/';
        $elements = [
            'woo_product_lp' => 'woo-product-lp/element.php',
            'woo_product_lp_image' => 'woo-product-lp-image/element.php',
            'woo_product_lp_switcher' => 'woo-product-lp-switcher/element.php',
            'woo_product_lp_title' => 'woo-product-lp-title/element.php',
            'woo_product_lp_price' => 'woo-product-lp-price/element.php',
            'woo_product_lp_add_to_cart' => 'woo-product-lp-add-to-cart/element.php',
            'woo_sticky_cart_lp' => 'woo-sticky-cart-lp/element.php',
        ];
        $icon_url = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL . 'assets/images/icon.svg' : '';
        $icon_small = defined('BLOCKIO_WCX_PLUGIN_URL') ? BLOCKIO_WCX_PLUGIN_URL . 'assets/images/icon-small.svg' : '';
        foreach ($elements as $element_name => $rel_path) {
            $full_path = $base . $rel_path;
            if (!file_exists($full_path)) {
                continue;
            }
            try {
                $types = method_exists($builder, 'getTypes') ? $builder->getTypes() : [];
                if (isset($types[$element_name])) {
                    self::$registered = true;
                    continue;
                }
                $builder->addType($element_name, $full_path);
                self::$registered = true;
            } catch (Exception $e) {
            }
        }
    }
}

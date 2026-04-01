<?php
/**
 * Configurações do BlockIO LPKit – metabox em quais CPTs
 */
if (!defined('ABSPATH')) {
    exit;
}

final class BlockIO_Lpkit_Settings {

    const OPTION_METABOX = 'blockio_wcx_lpkit_metabox_post_types';
    const PAGE_SLUG = 'blockio-lpkit';

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'register_menu'], 45);
        add_action('admin_init', [__CLASS__, 'register_settings']);
    }

    public static function get_metabox_post_types(): array {
        $saved = get_option(self::OPTION_METABOX, null);
        if (is_array($saved) && !empty($saved)) {
            $allowed = get_post_types(['public' => true], 'names');
            return array_values(array_intersect(array_map('sanitize_key', $saved), array_keys($allowed)));
        }
        return ['page'];
    }

    public static function register_menu(): void {
        add_submenu_page(
            'blockio',
            __('BlockIO LPKit – Configuração', 'blockio-lpkit'),
            __('LPKit (Produtos em páginas)', 'blockio-lpkit'),
            'manage_options',
            self::PAGE_SLUG,
            [__CLASS__, 'render_page']
        );
    }

    public static function register_settings(): void {
        register_setting('blockio_lpkit', self::OPTION_METABOX, [
            'type'              => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize_metabox_post_types'],
        ]);
        add_settings_section(
            'blockio_lpkit_metabox',
            __('Metabox "BlockIO LPKit - Produtos"', 'blockio-lpkit'),
            [__CLASS__, 'section_cb'],
            self::PAGE_SLUG
        );
        add_settings_field(
            'lpkit_metabox_post_types',
            __('Exibir em quais tipos de conteúdo', 'blockio-lpkit'),
            [__CLASS__, 'field_metabox_post_types_cb'],
            self::PAGE_SLUG,
            'blockio_lpkit_metabox',
            ['label_for' => 'lpkit_metabox_pt']
        );
    }

    public static function sanitize_metabox_post_types($input): array {
        $allowed = get_post_types(['public' => true], 'names');
        $out = [];
        if (isset($input) && is_array($input)) {
            foreach ($input as $pt) {
                $pt = sanitize_key((string) $pt);
                if ($pt !== '' && array_key_exists($pt, $allowed)) {
                    $out[] = $pt;
                }
            }
        }
        return array_values(array_unique($out));
    }

    public static function section_cb(): void {
        echo '<p class="description">';
        esc_html_e('Marque os tipos de conteúdo (CPT) em que a metabox "BlockIO LPKit - Produtos" deve aparecer na edição.', 'blockio-lpkit');
        echo '</p>';
    }

    public static function field_metabox_post_types_cb(array $args): void {
        $selected = get_option(self::OPTION_METABOX, null);
        if (!is_array($selected) || empty($selected)) {
            $selected = ['page'];
        }
        $post_types = get_post_types(['public' => true], 'objects');
        foreach ($post_types as $pt) {
            if (in_array($pt->name, ['attachment'], true)) {
                continue;
            }
            $id = 'lpkit_pt_' . esc_attr($pt->name);
            $checked = in_array($pt->name, $selected, true);
            ?>
            <label style="display: block; margin: 4px 0;">
                <input type="checkbox" name="<?php echo esc_attr(self::OPTION_METABOX); ?>[]" value="<?php echo esc_attr($pt->name); ?>" id="<?php echo $id; ?>" <?php checked($checked); ?> />
                <?php echo esc_html($pt->label); ?> <code><?php echo esc_html($pt->name); ?></code>
            </label>
            <?php
        }
        echo '<p class="description">' . esc_html__('Se nenhum for marcado, a metabox não aparecerá em nenhum tipo.', 'blockio-lpkit') . '</p>';
    }

    public static function render_page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('BlockIO LPKit – Configuração', 'blockio-lpkit'); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('blockio_lpkit');
                do_settings_sections(self::PAGE_SLUG);
                submit_button(__('Salvar', 'blockio-lpkit'));
                ?>
            </form>
        </div>
        <?php
    }
}

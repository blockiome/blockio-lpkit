<?php
/**
 * BlockIO – Painel administrativo compartilhado (cópia mínima para LPKit standalone)
 */
if (!defined('ABSPATH')) {
    exit;
}
if (defined('BLOCKIO_ADMIN_LOADED')) {
    return;
}
define('BLOCKIO_ADMIN_LOADED', true);

if (!function_exists('blockio_register_main_admin_menu')) :
function blockio_register_main_admin_menu(): void {
    add_menu_page(
        __('BlockIO', 'blockio'),
        __('BlockIO', 'blockio'),
        'manage_options',
        'blockio',
        'blockio_render_dashboard_page',
        'dashicons-admin-generic',
        30
    );
}
endif;

if (!function_exists('blockio_render_dashboard_page')) :
function blockio_render_dashboard_page(): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    $plugins = apply_filters('blockio_admin_plugins', []);
    ?>
    <div class="wrap blockio-dashboard">
        <h1><?php esc_html_e('BlockIO', 'blockio'); ?></h1>
        <p class="description"><?php esc_html_e('Configurações e ferramentas dos plugins BlockIO.', 'blockio'); ?></p>
        <div class="blockio-dashboard-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;margin-top:24px;">
            <?php foreach ($plugins as $slug => $plugin) : ?>
                <div class="blockio-dashboard-card" style="border:1px solid #c3c4c7;border-radius:4px;padding:20px;background:#fff;box-shadow:0 1px 1px rgb(0 0 0 / 4%);">
                    <h2 style="margin-top:0;font-size:1.1em;"><?php echo esc_html($plugin['title'] ?? $slug); ?></h2>
                    <?php if (!empty($plugin['description'])) : ?>
                        <p style="color:#646970;font-size:13px;"><?php echo esc_html($plugin['description']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($plugin['url'])) : ?>
                        <p><a href="<?php echo esc_url($plugin['url']); ?>" class="button button-primary"><?php echo esc_html($plugin['link_text'] ?? __('Configurar', 'blockio')); ?></a></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (empty($plugins)) : ?>
            <p><?php esc_html_e('Nenhum plugin BlockIO ativo com configurações disponíveis.', 'blockio'); ?></p>
        <?php endif; ?>
    </div>
    <?php
}
endif;

if (!function_exists('blockio_admin_init')) :
function blockio_admin_init(): void {
    add_action('admin_menu', 'blockio_register_main_admin_menu', 5);
}
endif;
add_action('init', 'blockio_admin_init', 1);

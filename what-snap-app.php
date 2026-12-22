<?php

/**
 * Plugin Name:       What Snap App
 * Description:       A high-performance hybrid WhatsApp button plugin for WordPress, enabling seamless one-click visitor communication for both Gutenberg and Elementor users.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Najubudeen
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       what-snap-app
 *
 * @package CreateBlock
 */

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

require_once __DIR__ . '/includes/license/public-key.php';
require_once __DIR__ . '/includes/license/class-what-snap-app-license.php';

if (is_admin()) {
    require_once __DIR__ . '/includes/license/class-what-snap-app-license-admin.php';
    What_Snap_App_License_Admin::instance();
}

/**
 * Check whether What Snap App has a valid offline Ed25519 license.
 *
 * @return bool
 */
function what_snap_app_is_licensed(): bool
{
    return What_Snap_App_License::is_valid();
}

/**
 * Return the Gutenberg block names owned by What Snap App.
 *
 * @return array
 */
function what_snap_app_get_block_names(): array
{
    return ['create-block/what-snap-app'];
}

/**
 * Suppress already-saved Gutenberg block output on the front-end when unlicensed.
 */
add_filter('render_block', function ($block_content, $block) {
    if (! what_snap_app_is_licensed() && isset($block['blockName']) && in_array($block['blockName'], what_snap_app_get_block_names(), true)) {
        return '';
    }
    return $block_content;
}, 10, 2);

/**
 * Lock existing Gutenberg block instances in the block editor when unlicensed.
 */
add_action('enqueue_block_editor_assets', function () {
    if (what_snap_app_is_licensed()) {
        return;
    }

    wp_register_script(
        'what-snap-app-editor-lock',
        false,
        ['wp-hooks', 'wp-element', 'wp-i18n'],
        '1.0.0',
        true
    );
    wp_enqueue_script('what-snap-app-editor-lock');

    $license_url = admin_url('options-general.php?page=' . What_Snap_App_License_Admin::MENU_SLUG);
    $block_names = wp_json_encode(what_snap_app_get_block_names());

    $lock_js = sprintf(
        '(function(wp){
            if (!wp || !wp.hooks || !wp.element) return;
            var el = wp.element.createElement;
            var lockedBlocks = %s;
            var licenseUrl = %s;
            wp.hooks.addFilter("editor.BlockEdit", "what-snap-app/license-lock", function(BlockEdit) {
                return function(props) {
                    if (lockedBlocks.indexOf(props.name) === -1) {
                        return el(BlockEdit, props);
                    }
                    return el("div", {
                        style: {
                            border: "1px dashed #d63638",
                            background: "#fcf0f1",
                            color: "#1d2327",
                            padding: "16px",
                            borderRadius: "6px",
                            textAlign: "center",
                            fontFamily: "sans-serif"
                        }
                    },
                        el("p", { style: { margin: "0 0 10px", fontWeight: "600" } }, "🔒 What Snap App is locked - license is not active"),
                        el("a", {
                            href: licenseUrl,
                            target: "_top",
                            className: "button button-primary"
                        }, "Activate License →")
                    );
                };
            });
        })(window.wp);',
        $block_names,
        wp_json_encode($license_url)
    );

    wp_add_inline_script('what-snap-app-editor-lock', $lock_js);
});

function create_block_what_snap_app_block_init()
{
    if (! what_snap_app_is_licensed()) {
        return;
    }
    register_block_type(__DIR__ . '/build/what-snap-app');
}
add_action('init', 'create_block_what_snap_app_block_init');

function what_snap_app_plugin_init()
{
    if (! what_snap_app_is_licensed() || ! did_action('elementor/loaded')) {
        return;
    }
    require_once(__DIR__ . '/includes/plugin.php');
    \What_Snap_App_Addon\Plugin::instance();
}

function wsa_enqueue_scripts()
{
    if (! what_snap_app_is_licensed()) {
        return;
    }
    // Make sure jQuery is loaded
    wp_enqueue_script('jquery');

    // Enqueue our custom script
    wp_enqueue_style(
        'wsa-style',
        plugin_dir_url(__FILE__) . 'assets/css/wsa-elementor-widget-style.css',
        array(),
        '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'wsa_enqueue_scripts', 20);

add_action('plugins_loaded', 'what_snap_app_plugin_init');

// Settings Page Setup
add_action('admin_menu', 'wsa_add_admin_menu');
function wsa_add_admin_menu()
{
    add_menu_page('What Snap App', 'What Snap App', 'manage_options', 'what-snap-app', 'wsa_options_page', 'dashicons-whatsapp', 90);
}

function wsa_get_default_options()
{
    return [
        // Main Button (Gutenberg & Elementor)
        'wsa_phone_number'                   => '1234567890',
        'wsa_button_text'                    => 'Chat on WhatsApp',
        'wsa_padding_y'                      => '8',
        'wsa_padding_x'                      => '20',
        'wsa_border_radius'                  => '0',
        'wsa_box_shadow_enabled'             => '1',
        'wsa_box_shadow_x'                   => '10',
        'wsa_box_shadow_y'                   => '6',
        'wsa_box_shadow_color'               => '#000000',
        'wsa_hover_box_shadow_enabled'       => '1',
        'wsa_hover_box_shadow_x'             => '12',
        'wsa_hover_box_shadow_y'             => '12',
        'wsa_hover_box_shadow_color'         => '#000000',
        'wsa_font_family'                    => 'sans-serif',
        'wsa_font_weight'                    => '400',
        'wsa_font_size'                      => '16',
        'wsa_bg_color'                       => '#25D366',
        'wsa_text_color'                     => '#ffffff',
        'wsa_icon_bg_color'                  => '#ffffff',
        'wsa_icon_size'                      => '30',

        // Floating Side Button
        'wsa_float_enabled'                  => '0',
        'wsa_float_phone_number'             => '',
        'wsa_float_message'                  => '',
        'wsa_float_button_text'              => '',
        'wsa_float_position'                 => 'right',
        'wsa_float_offset_x'                 => '20',
        'wsa_float_offset_y'                 => '20',
        'wsa_float_z_index'                  => '9999',
        'wsa_float_padding_y'                => '12',
        'wsa_float_padding_x'                => '12',
        'wsa_float_border_radius'            => '50',
        'wsa_float_box_shadow_enabled'       => '1',
        'wsa_float_box_shadow_x'             => '0',
        'wsa_float_box_shadow_y'             => '8',
        'wsa_float_box_shadow_color'         => '#000000',
        'wsa_float_hover_box_shadow_enabled' => '1',
        'wsa_float_hover_box_shadow_x'       => '0',
        'wsa_float_hover_box_shadow_y'       => '14',
        'wsa_float_hover_box_shadow_color'   => '#000000',
        'wsa_float_font_family'              => 'sans-serif',
        'wsa_float_font_weight'              => '400',
        'wsa_float_font_size'                => '16',
        'wsa_float_bg_color'                 => '#25D366',
        'wsa_float_text_color'               => '#ffffff',
        'wsa_float_icon_bg_color'            => '#ffffff',
        'wsa_float_icon_size'                => '30',
        'wsa_float_ripple_enabled'           => '1',
        'wsa_float_ripple_color'             => '#25D366',
    ];
}

function wsa_get_allowed_fonts()
{
    return ['sans-serif', 'serif', 'monospace', 'Arial', 'Helvetica', 'Roboto', 'Open Sans'];
}

function wsa_get_allowed_weights()
{
    return ['300', '400', '500', '600', '700', '800', '900'];
}

function wsa_get_allowed_positions()
{
    return [
        'right'        => 'Right (Center)',
        'left'         => 'Left (Center)',
        'top'          => 'Top (Center)',
        'bottom'       => 'Bottom (Center)',
        'bottom-right' => 'Bottom Right',
        'bottom-left'  => 'Bottom Left',
        'top-right'    => 'Top Right',
        'top-left'     => 'Top Left',
    ];
}

function wsa_sanitize_phone($value)
{
    return preg_replace('/[^0-9]/', '', (string) $value);
}

function wsa_sanitize_checkbox($value)
{
    return ($value === '1' || $value === 1 || $value === true || $value === 'true') ? '1' : '0';
}

function wsa_sanitize_hex_with_default($value, $default = '#000000')
{
    $sanitized = sanitize_hex_color((string) $value);
    return $sanitized ? $sanitized : $default;
}

function wsa_sanitize_enum($value, $allowed, $default)
{
    $value = (string) $value;
    return in_array($value, $allowed, true) ? $value : $default;
}

function wsa_sanitize_int_clamped($value, $min, $max)
{
    $num = intval($value);
    if ($num < $min) {
        return (string) $min;
    }
    if ($num > $max) {
        return (string) $max;
    }
    return (string) $num;
}

function wsa_get_sanitize_callback($key, $default)
{
    switch ($key) {
        case 'wsa_phone_number':
        case 'wsa_float_phone_number':
            return 'wsa_sanitize_phone';

        case 'wsa_button_text':
        case 'wsa_float_button_text':
        case 'wsa_float_message':
            return 'sanitize_text_field';

        case 'wsa_box_shadow_enabled':
        case 'wsa_hover_box_shadow_enabled':
        case 'wsa_float_enabled':
        case 'wsa_float_box_shadow_enabled':
        case 'wsa_float_hover_box_shadow_enabled':
        case 'wsa_float_ripple_enabled':
            return 'wsa_sanitize_checkbox';

        case 'wsa_bg_color':
        case 'wsa_text_color':
        case 'wsa_icon_bg_color':
        case 'wsa_box_shadow_color':
        case 'wsa_hover_box_shadow_color':
        case 'wsa_float_bg_color':
        case 'wsa_float_text_color':
        case 'wsa_float_icon_bg_color':
        case 'wsa_float_box_shadow_color':
        case 'wsa_float_hover_box_shadow_color':
        case 'wsa_float_ripple_color':
            return function ($val) use ($default) {
                return wsa_sanitize_hex_with_default($val, $default);
            };

        case 'wsa_font_family':
        case 'wsa_float_font_family':
            return function ($val) use ($default) {
                return wsa_sanitize_enum($val, wsa_get_allowed_fonts(), $default);
            };

        case 'wsa_font_weight':
        case 'wsa_float_font_weight':
            return function ($val) use ($default) {
                return wsa_sanitize_enum($val, wsa_get_allowed_weights(), $default);
            };

        case 'wsa_float_position':
            return function ($val) use ($default) {
                return wsa_sanitize_enum($val, array_keys(wsa_get_allowed_positions()), $default);
            };

        case 'wsa_box_shadow_x':
        case 'wsa_box_shadow_y':
        case 'wsa_hover_box_shadow_x':
        case 'wsa_hover_box_shadow_y':
        case 'wsa_float_box_shadow_x':
        case 'wsa_float_box_shadow_y':
        case 'wsa_float_hover_box_shadow_x':
        case 'wsa_float_hover_box_shadow_y':
            return function ($val) {
                return wsa_sanitize_int_clamped($val, -100, 100);
            };

        case 'wsa_icon_size':
        case 'wsa_float_icon_size':
            return function ($val) {
                return wsa_sanitize_int_clamped($val, 10, 200);
            };

        case 'wsa_font_size':
        case 'wsa_float_font_size':
            return function ($val) {
                return wsa_sanitize_int_clamped($val, 8, 100);
            };

        case 'wsa_float_z_index':
            return function ($val) {
                return wsa_sanitize_int_clamped($val, 1, 2147483647);
            };

        default:
            return function ($val) {
                return wsa_sanitize_int_clamped($val, 0, 500);
            };
    }
}

function wsa_reset_all_settings()
{
    foreach (wsa_get_default_options() as $key => $value) {
        update_option($key, $value);
    }
}

add_action('admin_init', 'wsa_register_settings');
function wsa_register_settings()
{
    $defaults = wsa_get_default_options();
    foreach ($defaults as $key => $val) {
        register_setting('wsa_options_group', $key, [
            'default'           => $val,
            'sanitize_callback' => wsa_get_sanitize_callback($key, $val),
        ]);
        if (get_option($key) === false) {
            add_option($key, $val);
        }
    }
}

function wsa_get_whatsapp_svg_path()
{
    return 'M29.9913 0C13.4528 0 0 13.4566 0 29.9997C0 36.5605 2.1158 42.645 5.71251 47.5837L1.97449 58.7297L13.5056 55.0444C18.2482 58.1837 23.908 60 30.0087 60C46.5472 60 60 46.5429 60 30.0003C60 13.4571 46.5472 0.000495911 30.0087 0.000495911L29.9913 0ZM21.6161 15.2385C21.0344 13.8453 20.5935 13.7926 19.7122 13.7568C19.4122 13.7393 19.0778 13.7219 18.707 13.7219C17.5606 13.7219 16.3618 14.0569 15.6388 14.7976C14.7575 15.697 12.571 17.7955 12.571 22.099C12.571 26.4025 15.7095 30.5647 16.1324 31.147C16.5733 31.7284 22.251 40.6879 31.0666 44.3394C37.9604 47.1964 40.0061 46.9316 41.5751 46.5966C43.8671 46.1029 46.7413 44.4091 47.4643 42.3638C48.1873 40.3176 48.1873 38.5715 47.9753 38.2011C47.7638 37.8308 47.1816 37.6198 46.3004 37.1783C45.4191 36.7373 41.1342 34.6208 40.3231 34.3386C39.5294 34.039 38.7716 34.145 38.1725 34.9916C37.326 36.1733 36.4975 37.3729 35.8273 38.0956C35.2983 38.6601 34.4339 38.7307 33.7114 38.4306C32.7416 38.0254 30.0266 37.0722 26.6763 34.0917C24.0842 31.7817 22.3212 28.9072 21.8102 28.0431C21.2986 27.1616 21.7573 26.6494 22.1624 26.1736C22.6033 25.6265 23.0263 25.2388 23.4672 24.7271C23.9081 24.2159 24.1549 23.9511 24.437 23.3513C24.7371 22.7695 24.5251 22.1697 24.3136 21.7287C24.1021 21.2877 22.3391 16.9841 21.6161 15.2385Z';
}

function wsa_options_page()
{
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'what-snap-app'));
    }

    if (isset($_POST['wsa_reset_settings'])) {
        check_admin_referer('wsa_options_group-options');
        wsa_reset_all_settings();
        echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>Settings reset to default values fresh from scratch.</strong></p></div>';
    }

    $fonts     = wsa_get_allowed_fonts();
    $weights   = wsa_get_allowed_weights();
    $positions = wsa_get_allowed_positions();
    $svg_path  = wsa_get_whatsapp_svg_path();

    $main_text = get_option('wsa_button_text', 'Chat on WhatsApp');
    $main_is_icon_only = trim((string) $main_text) === '';

    $float_text = get_option('wsa_float_button_text', '');
    $float_is_icon_only = trim((string) $float_text) === '';
?>
    <style>
        .wsa-admin-wrap .wsa-tabs {
            display: flex;
            gap: 8px;
            margin: 20px 0 0;
            border-bottom: 1px solid #c3c4c7;
        }
        .wsa-admin-wrap .wsa-tab-btn {
            background: #f0f0f1;
            border: 1px solid #c3c4c7;
            border-bottom: none;
            border-radius: 6px 6px 0 0;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            color: #50575e;
            margin-bottom: -1px;
        }
        .wsa-admin-wrap .wsa-tab-btn.is-active {
            background: #fff;
            color: #1d2327;
            border-bottom: 1px solid #fff;
        }
        .wsa-admin-wrap .wsa-tab-panel {
            display: none;
            margin-top: 20px;
        }
        .wsa-admin-wrap .wsa-tab-panel.is-active {
            display: flex;
            gap: 40px;
            align-items: flex-start;
        }
        .wsa-admin-wrap .wsa-settings-card {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #ccc;
            width: 100%;
            max-width: 520px;
        }
        .wsa-admin-wrap .wsa-preview-card {
            background: #f9f9f9;
            padding: 30px;
            border: 1px solid #ddd;
            border-radius: 8px;
            flex: 1;
            text-align: center;
            position: sticky;
            top: 42px;
            align-self: flex-start;
            min-height: 220px;
        }
        .wsa-admin-wrap .wsa-viewport-mock {
            position: relative;
            width: 100%;
            height: 360px;
            background: #ffffff;
            border: 2px dashed #c3c4c7;
            border-radius: 10px;
            margin-top: 15px;
            overflow: hidden;
            box-sizing: border-box;
        }
        .wsa-admin-wrap .wsa-viewport-hint {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #a7aaad;
            font-size: 13px;
            pointer-events: none;
            user-select: none;
        }
        .wsa-admin-wrap .wsa-table th {
            width: 190px;
            padding: 10px 10px 10px 0;
        }
        .wsa-admin-wrap .wsa-table td {
            padding: 8px 0;
        }
        .wsa-admin-wrap .wsa-field-note {
            display: block;
            font-size: 12px;
            color: #646970;
            margin-top: 4px;
        }
        .wsa-admin-wrap .wsa-section-heading {
            margin: 0 0 12px;
            font-size: 16px;
            border-bottom: 1px solid #f0f0f1;
            padding-bottom: 8px;
        }
        @keyframes wsa-admin-ripple-ring {
            0% {
                transform: scale(1);
                opacity: 0.65;
            }
            75% {
                transform: scale(1.38);
                opacity: 0;
            }
            100% {
                transform: scale(1.38);
                opacity: 0;
            }
        }
        #live-float-btn.wsa-floating-btn--ripple {
            overflow: visible;
        }
        #live-float-btn.wsa-floating-btn--ripple::before,
        #live-float-btn.wsa-floating-btn--ripple::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            border: 2px solid var(--wsa-ripple-color, #25D366);
            box-shadow: 0 0 8px var(--wsa-ripple-glow, rgba(37, 211, 102, 0.35));
            pointer-events: none;
            z-index: -1;
            animation: wsa-admin-ripple-ring 2.4s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        }
        #live-float-btn.wsa-floating-btn--ripple::after {
            animation-delay: 1.2s;
        }
    </style>

    <div class="wrap wsa-admin-wrap">
        <h1>What Snap App Settings</h1>
        <?php $is_licensed = what_snap_app_is_licensed(); ?>

        <div class="wsa-tabs" role="tablist">
            <button type="button" class="wsa-tab-btn<?php echo $is_licensed ? ' is-active' : ''; ?>" data-wsa-tab="main" role="tab" aria-selected="<?php echo $is_licensed ? 'true' : 'false'; ?>">
                <?php echo $is_licensed ? 'Button Settings (Block / Elementor)' : '🔒 Button Settings (Block / Elementor)'; ?>
            </button>
            <button type="button" class="wsa-tab-btn<?php echo $is_licensed ? '' : ' is-active'; ?>" data-wsa-tab="floating" role="tab" aria-selected="<?php echo $is_licensed ? 'false' : 'true'; ?>">
                Floating Side Button (Free)
            </button>
        </div>

        <form method="post" action="options.php">
            <?php settings_fields('wsa_options_group'); ?>

            <!-- TAB 1: Main Button Settings -->
            <div class="wsa-tab-panel<?php echo $is_licensed ? ' is-active' : ''; ?>" data-wsa-panel="main">
                <?php if (! $is_licensed) : ?>
                    <div class="wsa-settings-card" style="max-width: 620px;">
                        <h2 class="wsa-section-heading">🔒 Gutenberg &amp; Elementor Button Settings Locked</h2>
                        <p style="margin: 12px 0 16px; color: #50575e;">
                            Activate a valid license to unlock the Gutenberg Block, Elementor Widget, and their button styling controls. The <strong>Floating Side Button</strong> is free to use without a license.
                        </p>
                        <a href="<?php echo esc_url(admin_url('options-general.php?page=' . What_Snap_App_License_Admin::MENU_SLUG)); ?>" class="button button-primary">
                            Activate License →
                        </a>
                        <?php
                        $main_keys = [
                            'wsa_phone_number',
                            'wsa_button_text',
                            'wsa_padding_y',
                            'wsa_padding_x',
                            'wsa_border_radius',
                            'wsa_box_shadow_enabled',
                            'wsa_box_shadow_x',
                            'wsa_box_shadow_y',
                            'wsa_box_shadow_color',
                            'wsa_hover_box_shadow_enabled',
                            'wsa_hover_box_shadow_x',
                            'wsa_hover_box_shadow_y',
                            'wsa_hover_box_shadow_color',
                            'wsa_font_family',
                            'wsa_font_weight',
                            'wsa_font_size',
                            'wsa_bg_color',
                            'wsa_text_color',
                            'wsa_icon_bg_color',
                            'wsa_icon_size',
                        ];
                        foreach ($main_keys as $main_key) :
                        ?>
                            <input type="hidden" name="<?php echo esc_attr($main_key); ?>" value="<?php echo esc_attr((string) get_option($main_key, '')); ?>" />
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                <div class="wsa-settings-card">
                    <h2 class="wsa-section-heading">Inline / Block Button Settings</h2>
                    <table class="form-table wsa-table">
                        <tr>
                            <th>Phone Number</th>
                            <td><input type="text" name="wsa_phone_number" value="<?php echo esc_attr(get_option('wsa_phone_number', '1234567890')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Button Text</th>
                            <td>
                                <input type="text" id="wsa_text_input" name="wsa_button_text" value="<?php echo esc_attr($main_text); ?>" />
                                <span class="wsa-field-note">Leave empty to display the icon only with a perfect square/circle shape.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Vertical Padding (px)</th>
                            <td>
                                <input type="number" min="0" step="1" id="wsa_padding_y" name="wsa_padding_y" value="<?php echo esc_attr(get_option('wsa_padding_y', '8')); ?>" />
                                <span class="wsa-field-note">Also used equally on all sides when Button Text is empty.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Horizontal Padding (px)</th>
                            <td><input type="number" min="0" step="1" id="wsa_padding_x" name="wsa_padding_x" value="<?php echo esc_attr(get_option('wsa_padding_x', '20')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Border Radius (px)</th>
                            <td><input type="number" min="0" step="1" name="wsa_border_radius" value="<?php echo esc_attr(get_option('wsa_border_radius', '0')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Enable Box Shadow</th>
                            <td>
                                <input type="hidden" name="wsa_box_shadow_enabled" value="0" />
                                <input type="checkbox" name="wsa_box_shadow_enabled" value="1" <?php checked('1', get_option('wsa_box_shadow_enabled', '1'), true); ?> />
                            </td>
                        </tr>
                        <tr>
                            <th>Shadow X (px)</th>
                            <td><input type="number" step="1" id="wsa_box_shadow_x" name="wsa_box_shadow_x" value="<?php echo esc_attr(get_option('wsa_box_shadow_x', '10')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Shadow Y (px)</th>
                            <td><input type="number" step="1" id="wsa_box_shadow_y" name="wsa_box_shadow_y" value="<?php echo esc_attr(get_option('wsa_box_shadow_y', '6')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Shadow Color</th>
                            <td><input type="color" id="wsa_box_shadow_color" name="wsa_box_shadow_color" value="<?php echo esc_attr(get_option('wsa_box_shadow_color', '#000000')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Enable Hover Shadow</th>
                            <td>
                                <input type="hidden" name="wsa_hover_box_shadow_enabled" value="0" />
                                <input type="checkbox" name="wsa_hover_box_shadow_enabled" value="1" <?php checked('1', get_option('wsa_hover_box_shadow_enabled', '1'), true); ?> />
                            </td>
                        </tr>
                        <tr>
                            <th>Hover Shadow X (px)</th>
                            <td><input type="number" step="1" id="wsa_hover_box_shadow_x" name="wsa_hover_box_shadow_x" value="<?php echo esc_attr(get_option('wsa_hover_box_shadow_x', '12')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Hover Shadow Y (px)</th>
                            <td><input type="number" step="1" id="wsa_hover_box_shadow_y" name="wsa_hover_box_shadow_y" value="<?php echo esc_attr(get_option('wsa_hover_box_shadow_y', '12')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Hover Shadow Color</th>
                            <td><input type="color" id="wsa_hover_box_shadow_color" name="wsa_hover_box_shadow_color" value="<?php echo esc_attr(get_option('wsa_hover_box_shadow_color', '#000000')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Font Family</th>
                            <td>
                                <select name="wsa_font_family" id="wsa_font_family_select">
                                    <?php foreach ($fonts as $font): ?>
                                        <option value="<?php echo esc_attr($font); ?>" <?php selected(get_option('wsa_font_family', 'sans-serif'), $font); ?>><?php echo esc_html($font); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Font Weight</th>
                            <td>
                                <select name="wsa_font_weight" id="wsa_font_weight_select">
                                    <?php
                                    $current = get_option('wsa_font_weight', '400');
                                    foreach ($weights as $w) {
                                        echo '<option value="' . esc_attr($w) . '" ' . selected($current, $w, false) . '>' . esc_html($w) . '</option>';
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Button Text Size (px)</th>
                            <td><input type="number" min="8" step="1" id="wsa_font_size" name="wsa_font_size" value="<?php echo esc_attr(get_option('wsa_font_size', '16')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>BG Color</th>
                            <td><input type="color" id="wsa_bg" name="wsa_bg_color" value="<?php echo esc_attr(get_option('wsa_bg_color', '#25D366')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Text Color</th>
                            <td><input type="color" id="wsa_text" name="wsa_text_color" value="<?php echo esc_attr(get_option('wsa_text_color', '#ffffff')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Icon Color</th>
                            <td><input type="color" id="wsa_icon_bg" name="wsa_icon_bg_color" value="<?php echo esc_attr(get_option('wsa_icon_bg_color', '#ffffff')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Icon Size (px)</th>
                            <td><input type="number" min="10" step="1" id="wsa_size" name="wsa_icon_size" value="<?php echo esc_attr(get_option('wsa_icon_size', '30')); ?>" /></td>
                        </tr>
                    </table>
                </div>

                <div class="wsa-preview-card">
                    <h3>Live Preview</h3>
                    <div style="padding: 40px 10px;">
                        <a href="#" id="live-whatsapp-btn" class="whatsapp-btn<?php echo $main_is_icon_only ? ' whatsapp-btn--icon-only' : ''; ?>" style="
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            gap: <?php echo $main_is_icon_only ? '0' : '10px'; ?>;
                            padding: <?php echo $main_is_icon_only ? esc_attr(get_option('wsa_padding_y', '8')) . 'px' : esc_attr(get_option('wsa_padding_y', '8')) . 'px ' . esc_attr(get_option('wsa_padding_x', '20')) . 'px'; ?>;
                            border-radius: <?php echo esc_attr(get_option('wsa_border_radius', '0')); ?>px;
                            text-decoration: none;
                            background-color: <?php echo esc_attr(get_option('wsa_bg_color', '#25D366')); ?>;
                            color: <?php echo esc_attr(get_option('wsa_text_color', '#ffffff')); ?>;
                            border: none;
                            box-sizing: border-box;
                            line-height: <?php echo $main_is_icon_only ? '0' : 'normal'; ?>;
                            <?php echo $main_is_icon_only ? 'aspect-ratio: 1 / 1;' : ''; ?>
                            transition: transform 0.2s ease, box-shadow 0.2s ease;
                        ">
                            <span id="live-icon-wrapper" class="whatsapp-icon-wrapper" style="display: flex; align-items: center; justify-content: center;">
                                <svg id="live-whatsapp-icon" class="whatsapp-icon" style="
                                    width: <?php echo esc_attr(get_option('wsa_icon_size', '30')); ?>px;
                                    height: <?php echo esc_attr(get_option('wsa_icon_size', '30')); ?>px;
                                    display: block;
                                " viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="<?php echo esc_attr($svg_path); ?>" fill="<?php echo esc_attr(get_option('wsa_icon_bg_color', '#ffffff')); ?>" />
                                </svg>
                            </span>
                            <span id="live-button-text" style="<?php echo $main_is_icon_only ? 'display:none;' : ''; ?>"><?php echo esc_html($main_text); ?></span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- TAB 2: Floating Side Button Settings -->
            <div class="wsa-tab-panel<?php echo $is_licensed ? '' : ' is-active'; ?>" data-wsa-panel="floating">
                <div class="wsa-settings-card">
                    <h2 class="wsa-section-heading">Floating Side Button Settings</h2>
                    <table class="form-table wsa-table">
                        <tr>
                            <th>Enable Floating Button</th>
                            <td>
                                <input type="hidden" name="wsa_float_enabled" value="0" />
                                <input type="checkbox" id="wsa_float_enabled" name="wsa_float_enabled" value="1" <?php checked('1', get_option('wsa_float_enabled', '0'), true); ?> />
                                <span class="wsa-field-note">Display a fixed WhatsApp button on every front-end page.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Screen Position</th>
                            <td>
                                <select id="wsa_float_position" name="wsa_float_position">
                                    <?php
                                    $current_pos = get_option('wsa_float_position', 'right');
                                    foreach ($positions as $pos_val => $pos_label) {
                                        echo '<option value="' . esc_attr($pos_val) . '" ' . selected($current_pos, $pos_val, false) . '>' . esc_html($pos_label) . '</option>';
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Horizontal Offset (px)</th>
                            <td><input type="number" min="0" step="1" id="wsa_float_offset_x" name="wsa_float_offset_x" value="<?php echo esc_attr(get_option('wsa_float_offset_x', '20')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Vertical Offset (px)</th>
                            <td><input type="number" min="0" step="1" id="wsa_float_offset_y" name="wsa_float_offset_y" value="<?php echo esc_attr(get_option('wsa_float_offset_y', '20')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Z-Index</th>
                            <td><input type="number" step="1" id="wsa_float_z_index" name="wsa_float_z_index" value="<?php echo esc_attr(get_option('wsa_float_z_index', '9999')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Phone Number</th>
                            <td>
                                <input type="text" name="wsa_float_phone_number" value="<?php echo esc_attr(get_option('wsa_float_phone_number', '')); ?>" placeholder="<?php echo esc_attr(get_option('wsa_phone_number', '1234567890')); ?>" />
                                <span class="wsa-field-note">Leave empty to use the main Button Settings phone number.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Default Message</th>
                            <td><input type="text" name="wsa_float_message" value="<?php echo esc_attr(get_option('wsa_float_message', '')); ?>" placeholder="Hi, I have a question!" /></td>
                        </tr>
                        <tr>
                            <th>Button Text</th>
                            <td>
                                <input type="text" id="wsa_float_text_input" name="wsa_float_button_text" value="<?php echo esc_attr($float_text); ?>" />
                                <span class="wsa-field-note">Leave empty to display the icon only with a perfect square/circle shape.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Vertical Padding (px)</th>
                            <td>
                                <input type="number" min="0" step="1" id="wsa_float_padding_y" name="wsa_float_padding_y" value="<?php echo esc_attr(get_option('wsa_float_padding_y', '12')); ?>" />
                                <span class="wsa-field-note">Also used equally on all sides when Button Text is empty.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Horizontal Padding (px)</th>
                            <td><input type="number" min="0" step="1" id="wsa_float_padding_x" name="wsa_float_padding_x" value="<?php echo esc_attr(get_option('wsa_float_padding_x', '12')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Border Radius (px)</th>
                            <td><input type="number" min="0" step="1" id="wsa_float_border_radius" name="wsa_float_border_radius" value="<?php echo esc_attr(get_option('wsa_float_border_radius', '50')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Enable Box Shadow</th>
                            <td>
                                <input type="hidden" name="wsa_float_box_shadow_enabled" value="0" />
                                <input type="checkbox" id="wsa_float_box_shadow_enabled" name="wsa_float_box_shadow_enabled" value="1" <?php checked('1', get_option('wsa_float_box_shadow_enabled', '1'), true); ?> />
                            </td>
                        </tr>
                        <tr>
                            <th>Shadow X (px)</th>
                            <td><input type="number" step="1" id="wsa_float_box_shadow_x" name="wsa_float_box_shadow_x" value="<?php echo esc_attr(get_option('wsa_float_box_shadow_x', '0')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Shadow Y (px)</th>
                            <td><input type="number" step="1" id="wsa_float_box_shadow_y" name="wsa_float_box_shadow_y" value="<?php echo esc_attr(get_option('wsa_float_box_shadow_y', '8')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Shadow Color</th>
                            <td><input type="color" id="wsa_float_box_shadow_color" name="wsa_float_box_shadow_color" value="<?php echo esc_attr(get_option('wsa_float_box_shadow_color', '#000000')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Enable Hover Shadow</th>
                            <td>
                                <input type="hidden" name="wsa_float_hover_box_shadow_enabled" value="0" />
                                <input type="checkbox" id="wsa_float_hover_box_shadow_enabled" name="wsa_float_hover_box_shadow_enabled" value="1" <?php checked('1', get_option('wsa_float_hover_box_shadow_enabled', '1'), true); ?> />
                            </td>
                        </tr>
                        <tr>
                            <th>Hover Shadow X (px)</th>
                            <td><input type="number" step="1" id="wsa_float_hover_box_shadow_x" name="wsa_float_hover_box_shadow_x" value="<?php echo esc_attr(get_option('wsa_float_hover_box_shadow_x', '0')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Hover Shadow Y (px)</th>
                            <td><input type="number" step="1" id="wsa_float_hover_box_shadow_y" name="wsa_float_hover_box_shadow_y" value="<?php echo esc_attr(get_option('wsa_float_hover_box_shadow_y', '14')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Hover Shadow Color</th>
                            <td><input type="color" id="wsa_float_hover_box_shadow_color" name="wsa_float_hover_box_shadow_color" value="<?php echo esc_attr(get_option('wsa_float_hover_box_shadow_color', '#000000')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Font Family</th>
                            <td>
                                <select name="wsa_float_font_family" id="wsa_float_font_family_select">
                                    <?php foreach ($fonts as $font): ?>
                                        <option value="<?php echo esc_attr($font); ?>" <?php selected(get_option('wsa_float_font_family', 'sans-serif'), $font); ?>><?php echo esc_html($font); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Font Weight</th>
                            <td>
                                <select name="wsa_float_font_weight" id="wsa_float_font_weight_select">
                                    <?php
                                    $current_fw = get_option('wsa_float_font_weight', '400');
                                    foreach ($weights as $w) {
                                        echo '<option value="' . esc_attr($w) . '" ' . selected($current_fw, $w, false) . '>' . esc_html($w) . '</option>';
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Button Text Size (px)</th>
                            <td><input type="number" min="8" step="1" id="wsa_float_font_size" name="wsa_float_font_size" value="<?php echo esc_attr(get_option('wsa_float_font_size', '16')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>BG Color</th>
                            <td><input type="color" id="wsa_float_bg" name="wsa_float_bg_color" value="<?php echo esc_attr(get_option('wsa_float_bg_color', '#25D366')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Text Color</th>
                            <td><input type="color" id="wsa_float_text" name="wsa_float_text_color" value="<?php echo esc_attr(get_option('wsa_float_text_color', '#ffffff')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Icon Color</th>
                            <td><input type="color" id="wsa_float_icon_bg" name="wsa_float_icon_bg_color" value="<?php echo esc_attr(get_option('wsa_float_icon_bg_color', '#ffffff')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Icon Size (px)</th>
                            <td><input type="number" min="10" step="1" id="wsa_float_size" name="wsa_float_icon_size" value="<?php echo esc_attr(get_option('wsa_float_icon_size', '30')); ?>" /></td>
                        </tr>
                        <tr>
                            <th>Enable Ripple Border</th>
                            <td>
                                <input type="hidden" name="wsa_float_ripple_enabled" value="0" />
                                <input type="checkbox" id="wsa_float_ripple_enabled" name="wsa_float_ripple_enabled" value="1" <?php checked('1', get_option('wsa_float_ripple_enabled', '1'), true); ?> />
                                <span class="wsa-field-note">Adds a subtle animated ripple border ring around the floating button.</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Ripple Border Color</th>
                            <td><input type="color" id="wsa_float_ripple_color" name="wsa_float_ripple_color" value="<?php echo esc_attr(get_option('wsa_float_ripple_color', '#25D366')); ?>" /></td>
                        </tr>
                    </table>
                </div>

                <div class="wsa-preview-card">
                    <h3>Floating Button Live Preview</h3>
                    <div class="wsa-viewport-mock">
                        <span class="wsa-viewport-hint">Screen Viewport Preview</span>
                        <a href="#" id="live-float-btn" style="
                            position: absolute;
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            text-decoration: none;
                            border: none;
                            box-sizing: border-box;
                            transition: transform 0.2s ease, box-shadow 0.2s ease;
                        ">
                            <span id="live-float-icon-wrapper" style="display: flex; align-items: center; justify-content: center;">
                                <svg id="live-float-icon" style="display: block;" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="<?php echo esc_attr($svg_path); ?>" fill="<?php echo esc_attr(get_option('wsa_float_icon_bg_color', '#ffffff')); ?>" />
                                </svg>
                            </span>
                            <span id="live-float-text" style="<?php echo $float_is_icon_only ? 'display:none;' : ''; ?>"><?php echo esc_html($float_text); ?></span>
                        </a>
                    </div>
                    <p id="wsa-float-status-note" class="wsa-field-note" style="margin-top: 10px;"></p>
                </div>
            </div>

            <div id="wsa-form-actions" style="display: flex; gap: 10px; align-items: center; margin-top: 20px;">
                <?php submit_button('Save Changes', 'primary', 'submit', false); ?>
                <?php submit_button('Reset Settings', 'secondary', 'wsa_reset_settings', false, [
                    'formaction' => esc_url(admin_url('admin.php?page=what-snap-app')),
                    'onclick'    => "return confirm('Are you sure you want to reset all settings fresh from scratch?');"
                ]); ?>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tabs
            const tabButtons = document.querySelectorAll('.wsa-tab-btn');
            const tabPanels = document.querySelectorAll('.wsa-tab-panel');
            const formActions = document.getElementById('wsa-form-actions');
            const isLicensed = <?php echo $is_licensed ? 'true' : 'false'; ?>;

            function syncFormActions(activeTab) {
                if (!formActions) return;
                if (!isLicensed && activeTab === 'main') {
                    formActions.style.display = 'none';
                } else {
                    formActions.style.display = 'flex';
                }
            }

            syncFormActions(isLicensed ? 'main' : 'floating');

            tabButtons.forEach(function(tabBtn) {
                tabBtn.addEventListener('click', function() {
                    const target = tabBtn.getAttribute('data-wsa-tab');
                    tabButtons.forEach(function(b) {
                        const active = b.getAttribute('data-wsa-tab') === target;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    tabPanels.forEach(function(p) {
                        p.classList.toggle('is-active', p.getAttribute('data-wsa-panel') === target);
                    });
                    syncFormActions(target);
                });
            });

            function hexToRgb(hex) {
                const cleaned = (hex || '#000000').replace('#', '');
                const normalized = cleaned.length === 3 ? cleaned.split('').map(ch => ch + ch).join('') : cleaned;
                return {
                    r: parseInt(normalized.slice(0, 2), 16),
                    g: parseInt(normalized.slice(2, 4), 16),
                    b: parseInt(normalized.slice(4, 6), 16)
                };
            }

            function buildShadow(x, y, blur, color, alpha) {
                if (!color) return 'none';
                const rgb = hexToRgb(color);
                return `${x}px ${y}px ${blur}px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${alpha})`;
            }

            function bindButtonPreview(cfg) {
                const btn = document.getElementById(cfg.btnId);
                const icon = document.getElementById(cfg.iconId);
                const btnText = document.getElementById(cfg.textElId);
                if (!btn || !icon || !btnText) return;

                let currentBaseShadow = 'none';
                let currentHoverShadow = 'none';
                let baseTransform = 'none';
                let hoverTransform = 'translateY(-2px)';

                function updatePosition() {
                    if (!cfg.isFloating) return;
                    const pos = cfg.posInput ? cfg.posInput.value : 'right';
                    const ox = Math.max(0, Number(cfg.offsetXInput ? cfg.offsetXInput.value : 20)) + 'px';
                    const oy = Math.max(0, Number(cfg.offsetYInput ? cfg.offsetYInput.value : 20)) + 'px';

                    btn.style.top = 'auto';
                    btn.style.right = 'auto';
                    btn.style.bottom = 'auto';
                    btn.style.left = 'auto';
                    baseTransform = 'none';
                    hoverTransform = 'translateY(-2px)';

                    if (pos === 'left') {
                        btn.style.left = ox;
                        btn.style.top = '50%';
                        baseTransform = 'translateY(-50%)';
                        hoverTransform = 'translateY(calc(-50% - 2px))';
                    } else if (pos === 'right') {
                        btn.style.right = ox;
                        btn.style.top = '50%';
                        baseTransform = 'translateY(-50%)';
                        hoverTransform = 'translateY(calc(-50% - 2px))';
                    } else if (pos === 'top') {
                        btn.style.top = oy;
                        btn.style.left = '50%';
                        baseTransform = 'translateX(-50%)';
                        hoverTransform = 'translateX(-50%) translateY(-2px)';
                    } else if (pos === 'bottom') {
                        btn.style.bottom = oy;
                        btn.style.left = '50%';
                        baseTransform = 'translateX(-50%)';
                        hoverTransform = 'translateX(-50%) translateY(-2px)';
                    } else if (pos === 'top-left') {
                        btn.style.top = oy;
                        btn.style.left = ox;
                    } else if (pos === 'top-right') {
                        btn.style.top = oy;
                        btn.style.right = ox;
                    } else if (pos === 'bottom-left') {
                        btn.style.bottom = oy;
                        btn.style.left = ox;
                    } else {
                        btn.style.bottom = oy;
                        btn.style.right = ox;
                    }

                    btn.style.transform = baseTransform;

                    if (cfg.statusNote && cfg.enabledInput) {
                        cfg.statusNote.textContent = cfg.enabledInput.checked
                            ? 'Floating button is ENABLED on the front-end.'
                            : 'Floating button is currently DISABLED (check "Enable Floating Button" to show it on your site).';
                    }
                }

                function updatePreview() {
                    const textVal = cfg.labelInput ? cfg.labelInput.value : '';
                    const isIconOnly = textVal.trim() === '';
                    const padY = Math.max(0, Number(cfg.padYInput ? cfg.padYInput.value : 8));
                    const padX = Math.max(0, Number(cfg.padXInput ? cfg.padXInput.value : 20));
                    const br = Math.max(0, Number(cfg.borderRadiusInput ? cfg.borderRadiusInput.value : 50));
                    const size = Math.max(10, Number(cfg.sizeInput ? cfg.sizeInput.value : 30));

                    const baseX = Number(cfg.shadowXInput ? cfg.shadowXInput.value : 0);
                    const baseY = Number(cfg.shadowYInput ? cfg.shadowYInput.value : 8);
                    const baseColor = cfg.shadowColorInput ? cfg.shadowColorInput.value : '#000000';
                    const hoverX = Number(cfg.hoverXInput ? cfg.hoverXInput.value : 0);
                    const hoverY = Number(cfg.hoverYInput ? cfg.hoverYInput.value : 14);
                    const hoverColor = cfg.hoverColorInput ? cfg.hoverColorInput.value : '#000000';

                    currentBaseShadow = cfg.shadowEnabled && cfg.shadowEnabled.checked
                        ? buildShadow(baseX, baseY, 18, baseColor, 0.18)
                        : 'none';
                    currentHoverShadow = cfg.hoverEnabled && cfg.hoverEnabled.checked
                        ? buildShadow(hoverX, hoverY, 24, hoverColor, 0.25)
                        : currentBaseShadow;

                    btn.style.borderRadius = br + 'px';
                    btn.style.boxShadow = currentBaseShadow;
                    btn.style.border = 'none';
                    btn.style.boxSizing = 'border-box';
                    btn.style.backgroundColor = cfg.bgInput ? cfg.bgInput.value : '#25D366';
                    btn.style.color = cfg.textInput ? cfg.textInput.value : '#ffffff';
                    btn.style.fontFamily = cfg.fontSelect ? cfg.fontSelect.value : 'sans-serif';
                    btn.style.fontWeight = cfg.weightSelect ? cfg.weightSelect.value : '400';
                    btn.style.fontSize = Math.max(8, Number(cfg.fontSizeInput ? cfg.fontSizeInput.value : 16)) + 'px';

                    if (isIconOnly) {
                        btn.classList.add('whatsapp-btn--icon-only');
                        btn.style.padding = padY + 'px';
                        btn.style.gap = '0px';
                        btn.style.aspectRatio = '1 / 1';
                        btn.style.lineHeight = '0';
                        btnText.style.display = 'none';
                        btnText.textContent = '';
                    } else {
                        btn.classList.remove('whatsapp-btn--icon-only');
                        btn.style.padding = `${padY}px ${padX}px`;
                        btn.style.gap = '10px';
                        btn.style.aspectRatio = 'auto';
                        btn.style.lineHeight = 'normal';
                        btnText.style.display = 'inline';
                        btnText.textContent = textVal;
                    }

                    icon.style.width = size + 'px';
                    icon.style.height = size + 'px';
                    const path = icon.querySelector('path');
                    if (path && cfg.iconBgInput) {
                        path.setAttribute('fill', cfg.iconBgInput.value);
                    }

                    if (cfg.isFloating && cfg.rippleEnabled) {
                        const rippleOn = cfg.rippleEnabled.checked;
                        const rippleColor = cfg.rippleColorInput ? cfg.rippleColorInput.value : '#25D366';
                        const rRgb = hexToRgb(rippleColor);
                        btn.classList.toggle('wsa-floating-btn--ripple', rippleOn);
                        btn.style.setProperty('--wsa-ripple-color', rippleColor);
                        btn.style.setProperty('--wsa-ripple-glow', `rgba(${rRgb.r}, ${rRgb.g}, ${rRgb.b}, 0.35)`);
                    }

                    updatePosition();
                }

                const inputs = [
                    cfg.bgInput,
                    cfg.iconBgInput,
                    cfg.textInput,
                    cfg.sizeInput,
                    cfg.labelInput,
                    cfg.padYInput,
                    cfg.padXInput,
                    cfg.borderRadiusInput,
                    cfg.shadowEnabled,
                    cfg.shadowXInput,
                    cfg.shadowYInput,
                    cfg.shadowColorInput,
                    cfg.hoverEnabled,
                    cfg.hoverXInput,
                    cfg.hoverYInput,
                    cfg.hoverColorInput,
                    cfg.fontSelect,
                    cfg.weightSelect,
                    cfg.fontSizeInput,
                    cfg.enabledInput,
                    cfg.posInput,
                    cfg.offsetXInput,
                    cfg.offsetYInput,
                    cfg.rippleEnabled,
                    cfg.rippleColorInput
                ].filter(Boolean);

                inputs.forEach(function(input) {
                    const eventType = input.type === 'checkbox' || input.tagName === 'SELECT' ? 'change' : 'input';
                    input.addEventListener(eventType, updatePreview);
                    input.addEventListener('change', updatePreview);
                });

                btn.addEventListener('mouseenter', function() {
                    if (cfg.hoverEnabled && cfg.hoverEnabled.checked) {
                        btn.style.boxShadow = currentHoverShadow;
                        btn.style.transform = hoverTransform;
                    }
                });
                btn.addEventListener('mouseleave', function() {
                    btn.style.boxShadow = currentBaseShadow;
                    btn.style.transform = baseTransform;
                });

                updatePreview();
            }

            // Main button live preview
            bindButtonPreview({
                isFloating: false,
                btnId: 'live-whatsapp-btn',
                iconId: 'live-whatsapp-icon',
                textElId: 'live-button-text',
                bgInput: document.getElementById('wsa_bg'),
                iconBgInput: document.getElementById('wsa_icon_bg'),
                textInput: document.getElementById('wsa_text'),
                sizeInput: document.getElementById('wsa_size'),
                labelInput: document.getElementById('wsa_text_input'),
                padYInput: document.getElementById('wsa_padding_y'),
                padXInput: document.getElementById('wsa_padding_x'),
                borderRadiusInput: document.querySelector('[name="wsa_border_radius"]'),
                shadowEnabled: document.querySelector('[name="wsa_box_shadow_enabled"][type="checkbox"]'),
                shadowXInput: document.getElementById('wsa_box_shadow_x'),
                shadowYInput: document.getElementById('wsa_box_shadow_y'),
                shadowColorInput: document.getElementById('wsa_box_shadow_color'),
                hoverEnabled: document.querySelector('[name="wsa_hover_box_shadow_enabled"][type="checkbox"]'),
                hoverXInput: document.getElementById('wsa_hover_box_shadow_x'),
                hoverYInput: document.getElementById('wsa_hover_box_shadow_y'),
                hoverColorInput: document.getElementById('wsa_hover_box_shadow_color'),
                fontSelect: document.getElementById('wsa_font_family_select'),
                weightSelect: document.getElementById('wsa_font_weight_select'),
                fontSizeInput: document.getElementById('wsa_font_size')
            });

            // Floating button live preview
            bindButtonPreview({
                isFloating: true,
                btnId: 'live-float-btn',
                iconId: 'live-float-icon',
                textElId: 'live-float-text',
                enabledInput: document.getElementById('wsa_float_enabled'),
                posInput: document.getElementById('wsa_float_position'),
                offsetXInput: document.getElementById('wsa_float_offset_x'),
                offsetYInput: document.getElementById('wsa_float_offset_y'),
                statusNote: document.getElementById('wsa-float-status-note'),
                bgInput: document.getElementById('wsa_float_bg'),
                iconBgInput: document.getElementById('wsa_float_icon_bg'),
                textInput: document.getElementById('wsa_float_text'),
                sizeInput: document.getElementById('wsa_float_size'),
                labelInput: document.getElementById('wsa_float_text_input'),
                padYInput: document.getElementById('wsa_float_padding_y'),
                padXInput: document.getElementById('wsa_float_padding_x'),
                borderRadiusInput: document.getElementById('wsa_float_border_radius'),
                shadowEnabled: document.getElementById('wsa_float_box_shadow_enabled'),
                shadowXInput: document.getElementById('wsa_float_box_shadow_x'),
                shadowYInput: document.getElementById('wsa_float_box_shadow_y'),
                shadowColorInput: document.getElementById('wsa_float_box_shadow_color'),
                hoverEnabled: document.getElementById('wsa_float_hover_box_shadow_enabled'),
                hoverXInput: document.getElementById('wsa_float_hover_box_shadow_x'),
                hoverYInput: document.getElementById('wsa_float_hover_box_shadow_y'),
                hoverColorInput: document.getElementById('wsa_float_hover_box_shadow_color'),
                fontSelect: document.getElementById('wsa_float_font_family_select'),
                weightSelect: document.getElementById('wsa_float_font_weight_select'),
                fontSizeInput: document.getElementById('wsa_float_font_size'),
                rippleEnabled: document.getElementById('wsa_float_ripple_enabled'),
                rippleColorInput: document.getElementById('wsa_float_ripple_color')
            });
        });
    </script>
<?php
}

function wsa_hex_to_rgba($hex, $alpha = 1)
{
    $sanitized = sanitize_hex_color((string) $hex);
    if (! $sanitized) {
        $sanitized = '#000000';
    }

    $hex = ltrim($sanitized, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }

    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    return sprintf('rgba(%d, %d, %d, %.2f)', $r, $g, $b, floatval($alpha));
}

// Inject Dynamic CSS to Front-End
add_action('wp_head', 'wsa_inject_dynamic_css');
function wsa_inject_dynamic_css()
{
    $is_licensed = what_snap_app_is_licensed();

    $bg    = wsa_sanitize_hex_with_default(get_option('wsa_bg_color', '#25D366'), '#25D366');
    $text  = wsa_sanitize_hex_with_default(get_option('wsa_text_color', '#ffffff'), '#ffffff');
    $size  = intval(wsa_sanitize_int_clamped(get_option('wsa_icon_size', '30'), 10, 200));
    $pad_y = intval(wsa_sanitize_int_clamped(get_option('wsa_padding_y', '8'), 0, 500));
    $pad_x = intval(wsa_sanitize_int_clamped(get_option('wsa_padding_x', '20'), 0, 500));
    $br    = intval(wsa_sanitize_int_clamped(get_option('wsa_border_radius', '0'), 0, 500));

    $shadow_enabled = get_option('wsa_box_shadow_enabled', '1');
    $shadow_x       = intval(wsa_sanitize_int_clamped(get_option('wsa_box_shadow_x', '10'), -100, 100));
    $shadow_y       = intval(wsa_sanitize_int_clamped(get_option('wsa_box_shadow_y', '6'), -100, 100));
    $shadow_color   = wsa_sanitize_hex_with_default(get_option('wsa_box_shadow_color', '#000000'), '#000000');

    $hover_enabled = get_option('wsa_hover_box_shadow_enabled', '1');
    $hover_x       = intval(wsa_sanitize_int_clamped(get_option('wsa_hover_box_shadow_x', '12'), -100, 100));
    $hover_y       = intval(wsa_sanitize_int_clamped(get_option('wsa_hover_box_shadow_y', '12'), -100, 100));
    $hover_color   = wsa_sanitize_hex_with_default(get_option('wsa_hover_box_shadow_color', '#000000'), '#000000');

    $ff = wsa_sanitize_enum(get_option('wsa_font_family', 'sans-serif'), wsa_get_allowed_fonts(), 'sans-serif');
    $fw = wsa_sanitize_enum(get_option('wsa_font_weight', '400'), wsa_get_allowed_weights(), '400');
    $fs = intval(wsa_sanitize_int_clamped(get_option('wsa_font_size', '16'), 8, 100));

    $is_shadow_on       = ($shadow_enabled === '1' || $shadow_enabled === 1 || $shadow_enabled === true || $shadow_enabled === 'true');
    $is_hover_shadow_on = ($hover_enabled === '1' || $hover_enabled === 1 || $hover_enabled === true || $hover_enabled === 'true');

    $base_shadow = $is_shadow_on
        ? sprintf('%dpx %dpx 18px %s', $shadow_x, $shadow_y, wsa_hex_to_rgba($shadow_color, 0.18))
        : 'none';

    $hover_shadow = $is_hover_shadow_on
        ? sprintf('%dpx %dpx 24px %s', $hover_x, $hover_y, wsa_hex_to_rgba($hover_color, 0.25))
        : $base_shadow;

    // Floating button CSS
    $f_bg     = wsa_sanitize_hex_with_default(get_option('wsa_float_bg_color', '#25D366'), '#25D366');
    $f_text   = wsa_sanitize_hex_with_default(get_option('wsa_float_text_color', '#ffffff'), '#ffffff');
    $f_size   = intval(wsa_sanitize_int_clamped(get_option('wsa_float_icon_size', '30'), 10, 200));
    $f_pad_y  = intval(wsa_sanitize_int_clamped(get_option('wsa_float_padding_y', '12'), 0, 500));
    $f_pad_x  = intval(wsa_sanitize_int_clamped(get_option('wsa_float_padding_x', '12'), 0, 500));
    $f_br     = intval(wsa_sanitize_int_clamped(get_option('wsa_float_border_radius', '50'), 0, 500));
    $f_ff     = wsa_sanitize_enum(get_option('wsa_float_font_family', 'sans-serif'), wsa_get_allowed_fonts(), 'sans-serif');
    $f_fw     = wsa_sanitize_enum(get_option('wsa_float_font_weight', '400'), wsa_get_allowed_weights(), '400');
    $f_fs     = intval(wsa_sanitize_int_clamped(get_option('wsa_float_font_size', '16'), 8, 100));
    $f_pos    = wsa_sanitize_enum(get_option('wsa_float_position', 'right'), array_keys(wsa_get_allowed_positions()), 'right');
    $f_ox     = intval(wsa_sanitize_int_clamped(get_option('wsa_float_offset_x', '20'), 0, 500));
    $f_oy     = intval(wsa_sanitize_int_clamped(get_option('wsa_float_offset_y', '20'), 0, 500));
    $f_z      = intval(wsa_sanitize_int_clamped(get_option('wsa_float_z_index', '9999'), 1, 2147483647));

    $f_ripple_color = wsa_sanitize_hex_with_default(get_option('wsa_float_ripple_color', '#25D366'), '#25D366');
    $f_ripple_glow  = wsa_hex_to_rgba($f_ripple_color, 0.35);

    $f_shadow_enabled = get_option('wsa_float_box_shadow_enabled', '1');
    $f_shadow_x       = intval(wsa_sanitize_int_clamped(get_option('wsa_float_box_shadow_x', '0'), -100, 100));
    $f_shadow_y       = intval(wsa_sanitize_int_clamped(get_option('wsa_float_box_shadow_y', '8'), -100, 100));
    $f_shadow_color   = wsa_sanitize_hex_with_default(get_option('wsa_float_box_shadow_color', '#000000'), '#000000');

    $f_hover_enabled = get_option('wsa_float_hover_box_shadow_enabled', '1');
    $f_hover_x       = intval(wsa_sanitize_int_clamped(get_option('wsa_float_hover_box_shadow_x', '0'), -100, 100));
    $f_hover_y       = intval(wsa_sanitize_int_clamped(get_option('wsa_float_hover_box_shadow_y', '14'), -100, 100));
    $f_hover_color   = wsa_sanitize_hex_with_default(get_option('wsa_float_hover_box_shadow_color', '#000000'), '#000000');

    $f_is_shadow_on = ($f_shadow_enabled === '1' || $f_shadow_enabled === 1 || $f_shadow_enabled === true || $f_shadow_enabled === 'true');
    $f_is_hover_on  = ($f_hover_enabled === '1' || $f_hover_enabled === 1 || $f_hover_enabled === true || $f_hover_enabled === 'true');

    $f_base_shadow = $f_is_shadow_on
        ? sprintf('%dpx %dpx 18px %s', $f_shadow_x, $f_shadow_y, wsa_hex_to_rgba($f_shadow_color, 0.18))
        : 'none';

    $f_hover_shadow = $f_is_hover_on
        ? sprintf('%dpx %dpx 24px %s', $f_hover_x, $f_hover_y, wsa_hex_to_rgba($f_hover_color, 0.25))
        : $f_base_shadow;

    $f_base_transform  = 'none';
    $f_hover_transform = $f_is_hover_on ? 'translateY(-2px)' : 'none';

    switch ($f_pos) {
        case 'left':
            $f_pos_css         = "left: {$f_ox}px; top: 50%; right: auto; bottom: auto;";
            $f_base_transform  = 'translateY(-50%)';
            $f_hover_transform = $f_is_hover_on ? 'translateY(calc(-50% - 2px))' : 'translateY(-50%)';
            break;
        case 'right':
            $f_pos_css         = "right: {$f_ox}px; top: 50%; left: auto; bottom: auto;";
            $f_base_transform  = 'translateY(-50%)';
            $f_hover_transform = $f_is_hover_on ? 'translateY(calc(-50% - 2px))' : 'translateY(-50%)';
            break;
        case 'top':
            $f_pos_css         = "top: {$f_oy}px; left: 50%; right: auto; bottom: auto;";
            $f_base_transform  = 'translateX(-50%)';
            $f_hover_transform = $f_is_hover_on ? 'translateX(-50%) translateY(-2px)' : 'translateX(-50%)';
            break;
        case 'bottom':
            $f_pos_css         = "bottom: {$f_oy}px; left: 50%; right: auto; top: auto;";
            $f_base_transform  = 'translateX(-50%)';
            $f_hover_transform = $f_is_hover_on ? 'translateX(-50%) translateY(-2px)' : 'translateX(-50%)';
            break;
        case 'top-left':
            $f_pos_css = "top: {$f_oy}px; left: {$f_ox}px; right: auto; bottom: auto;";
            break;
        case 'top-right':
            $f_pos_css = "top: {$f_oy}px; right: {$f_ox}px; left: auto; bottom: auto;";
            break;
        case 'bottom-left':
            $f_pos_css = "bottom: {$f_oy}px; left: {$f_ox}px; right: auto; top: auto;";
            break;
        case 'bottom-right':
        default:
            $f_pos_css = "bottom: {$f_oy}px; right: {$f_ox}px; left: auto; top: auto;";
            break;
    }

    echo "<style>\n";
    if ($is_licensed) {
        echo "    .whatsapp-btn {
        background-color: {$bg} !important;
        color: {$text} !important;
        padding: {$pad_y}px {$pad_x}px !important;
        border-radius: {$br}px !important;
        box-shadow: {$base_shadow} !important;
        border: none !important;
        font-family: {$ff} !important;
        font-weight: {$fw} !important;
        font-size: {$fs}px !important;
        box-sizing: border-box !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        text-decoration: none !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .whatsapp-btn.whatsapp-btn--icon-only {
        padding: {$pad_y}px !important;
        gap: 0 !important;
        aspect-ratio: 1 / 1;
        line-height: 0 !important;
    }
    .whatsapp-btn:hover {
        box-shadow: {$hover_shadow} !important;
    }
    .whatsapp-icon-wrapper {
        border-radius: {$br}px !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }
    .whatsapp-icon {
        width: {$size}px !important;
        height: {$size}px !important;
        display: block;
    }\n";
    }
    echo "
    .wsa-floating-btn {
        position: fixed !important;
        {$f_pos_css}
        z-index: {$f_z} !important;
        background-color: {$f_bg} !important;
        color: {$f_text} !important;
        padding: {$f_pad_y}px {$f_pad_x}px !important;
        border-radius: {$f_br}px !important;
        box-shadow: {$f_base_shadow} !important;
        border: none !important;
        font-family: {$f_ff} !important;
        font-weight: {$f_fw} !important;
        font-size: {$f_fs}px !important;
        box-sizing: border-box !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 10px;
        text-decoration: none !important;
        transform: {$f_base_transform};
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .wsa-floating-btn.wsa-floating-btn--icon-only {
        padding: {$f_pad_y}px !important;
        gap: 0 !important;
        aspect-ratio: 1 / 1;
        line-height: 0 !important;
    }
    .wsa-floating-btn:hover {
        box-shadow: {$f_hover_shadow} !important;
        transform: {$f_hover_transform};
    }
    .wsa-floating-icon-wrapper {
        border-radius: {$f_br}px !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }
    .wsa-floating-icon {
        width: {$f_size}px !important;
        height: {$f_size}px !important;
        display: block;
    }
    @keyframes wsa-ripple-ring {
        0% {
            transform: scale(1);
            opacity: 0.65;
        }
        75% {
            transform: scale(1.38);
            opacity: 0;
        }
        100% {
            transform: scale(1.38);
            opacity: 0;
        }
    }
    .wsa-floating-btn.wsa-floating-btn--ripple {
        overflow: visible !important;
    }
    .wsa-floating-btn.wsa-floating-btn--ripple::before,
    .wsa-floating-btn.wsa-floating-btn--ripple::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        border: 2px solid {$f_ripple_color};
        box-shadow: 0 0 8px {$f_ripple_glow};
        pointer-events: none;
        z-index: -1;
        animation: wsa-ripple-ring 2.4s cubic-bezier(0.22, 1, 0.36, 1) infinite;
    }
    .wsa-floating-btn.wsa-floating-btn--ripple::after {
        animation-delay: 1.2s;
    }
    @media (prefers-reduced-motion: reduce) {
        .wsa-floating-btn.wsa-floating-btn--ripple::before,
        .wsa-floating-btn.wsa-floating-btn--ripple::after {
            animation: none;
            display: none;
        }
    }
</style>";
}

// Render Floating Side Button on Front-End
add_action('wp_footer', 'wsa_render_floating_button');
function wsa_render_floating_button()
{
    $enabled = get_option('wsa_float_enabled', '0');
    if ($enabled !== '1' && $enabled !== 1 && $enabled !== true) {
        return;
    }

    $phone = wsa_sanitize_phone(get_option('wsa_float_phone_number', ''));
    if ($phone === '') {
        $phone = wsa_sanitize_phone(get_option('wsa_phone_number', '1234567890'));
    }

    $message        = sanitize_text_field((string) get_option('wsa_float_message', ''));
    $button_text    = sanitize_text_field((string) get_option('wsa_float_button_text', ''));
    $is_icon_only   = trim($button_text) === '';
    $ripple_enabled = get_option('wsa_float_ripple_enabled', '1') === '1';
    $icon_bg_color  = wsa_sanitize_hex_with_default(get_option('wsa_float_icon_bg_color', '#ffffff'), '#ffffff');
    $whatsapp_url   = 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    $unique_id      = uniqid('wsa_float_');
    $btn_classes    = 'wsa-floating-btn'
        . ($is_icon_only ? ' wsa-floating-btn--icon-only' : '')
        . ($ripple_enabled ? ' wsa-floating-btn--ripple' : '');
    $aria_label     = $is_icon_only ? 'Chat on WhatsApp' : $button_text;
    ?>
    <a href="<?php echo esc_url($whatsapp_url); ?>" class="<?php echo esc_attr($btn_classes); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($aria_label); ?>">
        <span class="wsa-floating-icon-wrapper">
            <svg class="wsa-floating-icon" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#<?php echo esc_attr($unique_id); ?>_clip)">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="<?php echo esc_attr(wsa_get_whatsapp_svg_path()); ?>" fill="<?php echo esc_attr($icon_bg_color); ?>" />
                </g>
                <defs>
                    <clipPath id="<?php echo esc_attr($unique_id); ?>_clip">
                        <rect width="60" height="60" fill="white" />
                    </clipPath>
                </defs>
            </svg>
        </span>
        <?php if (! $is_icon_only): ?>
            <span><?php echo esc_html($button_text); ?></span>
        <?php endif; ?>
    </a>
    <?php
}

// Pass settings to the block editor
add_action('enqueue_block_editor_assets', 'wsa_enqueue_block_editor_assets');
function wsa_enqueue_block_editor_assets()
{
    if (! what_snap_app_is_licensed()) {
        return;
    }
    $settings = [
        'bg_color'   => wsa_sanitize_hex_with_default(get_option('wsa_bg_color', '#25D366'), '#25D366'),
        'text_color' => wsa_sanitize_hex_with_default(get_option('wsa_text_color', '#ffffff'), '#ffffff'),
        'icon_size'  => intval(get_option('wsa_icon_size', '30')) . 'px',
        'padding_y'  => intval(get_option('wsa_padding_y', '8')),
        'padding_x'  => intval(get_option('wsa_padding_x', '20')),
        'font_size'  => intval(get_option('wsa_font_size', '16')),
    ];
    wp_add_inline_script(
        'what-snap-app-editor-script',
        'window.wsaGlobalSettings = ' . wp_json_encode($settings) . ';'
    );
}

// Register a REST API route to fetch settings
add_action('rest_api_init', function () {
    register_rest_route('wsa/v1', '/settings', [
        'methods' => 'GET',
        'callback' => function () {
            return [
                'bg_color'               => wsa_sanitize_hex_with_default(get_option('wsa_bg_color', '#25D366'), '#25D366'),
                'text_color'             => wsa_sanitize_hex_with_default(get_option('wsa_text_color', '#ffffff'), '#ffffff'),
                'icon_size'              => intval(get_option('wsa_icon_size', '30')),
                'button_text'            => sanitize_text_field((string) get_option('wsa_button_text', 'Chat on WhatsApp')),
                'padding_y'              => intval(get_option('wsa_padding_y', '8')),
                'padding_x'              => intval(get_option('wsa_padding_x', '20')),
                'icon_bg_color'          => wsa_sanitize_hex_with_default(get_option('wsa_icon_bg_color', '#ffffff'), '#ffffff'),
                'border_radius'          => intval(get_option('wsa_border_radius', '0')),
                'box_shadow'             => get_option('wsa_box_shadow_enabled', '1'),
                'box_shadow_x'           => intval(get_option('wsa_box_shadow_x', '10')),
                'box_shadow_y'           => intval(get_option('wsa_box_shadow_y', '6')),
                'box_shadow_color'       => wsa_sanitize_hex_with_default(get_option('wsa_box_shadow_color', '#000000'), '#000000'),
                'hover_box_shadow'       => get_option('wsa_hover_box_shadow_enabled', '1'),
                'hover_box_shadow_x'     => intval(get_option('wsa_hover_box_shadow_x', '12')),
                'hover_box_shadow_y'     => intval(get_option('wsa_hover_box_shadow_y', '12')),
                'hover_box_shadow_color' => wsa_sanitize_hex_with_default(get_option('wsa_hover_box_shadow_color', '#000000'), '#000000'),
                'font_family'            => wsa_sanitize_enum(get_option('wsa_font_family', 'sans-serif'), wsa_get_allowed_fonts(), 'sans-serif'),
                'font_weight'            => wsa_sanitize_enum(get_option('wsa_font_weight', '400'), wsa_get_allowed_weights(), '400'),
                'font_size'              => intval(get_option('wsa_font_size', '16')),
                'font_weights'           => wsa_get_allowed_weights(),
            ];
        },
        'permission_callback' => function () {
            return what_snap_app_is_licensed() && current_user_can('edit_posts');
        },
    ]);
});

<?php

namespace What_Snap_App_Addon_Widgets;

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Widget_Base;

class What_Snap_App_Widget extends Widget_Base
{
    public function __construct($data = [], $args = null)
    {
        parent::__construct($data, $args);
    }

    public function get_script_depends()
    {
        return ['jquery'];
    }
    public function get_style_depends()
    {
        return ['wsa-style'];
    }

    public function get_name()
    {
        return 'what-snap-app-widget';
    }

    public function get_title()
    {
        return \esc_html__('What Snap App' );
    }

    public function get_icon()
    {
        return 'eicon-commenting-o';
    }

    public function get_keywords(): array
    {
        return ['what snap app', 'what snap app widget','chat button'];
    }

    public function get_categories()
    {
        return ['general'];
    }

    protected function register_controls()
    {
        $this->start_controls_section(
            'content_section',
            [
                'label' => esc_html__( 'Settings', 'what-snap-app' ),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'wsa_message',
            [
                'label' => esc_html__( 'Message', 'what-snap-app' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
            ]
        );
        

        $this->end_controls_section();

    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        // Get plugin options
        $phone = preg_replace('/[^0-9]/', '', (string) get_option('wsa_phone_number', '1234567890'));
        $button_text = sanitize_text_field((string) get_option('wsa_button_text', 'Chat on WhatsApp'));
        $is_icon_only = trim($button_text) === '';
        $icon_bg_color = sanitize_hex_color((string) get_option('wsa_icon_bg_color', '#ffffff'));
        if (! $icon_bg_color) {
            $icon_bg_color = '#ffffff';
        }
        $btn_classes = 'whatsapp-btn' . ($is_icon_only ? ' whatsapp-btn--icon-only' : '');
        $aria_label = $is_icon_only ? 'Chat on WhatsApp' : $button_text;
        
        // Build WhatsApp URL
        $message = isset($settings['wsa_message']) ? sanitize_text_field((string) $settings['wsa_message']) : '';
        $encoded_message = rawurlencode($message);
        $whatsapp_url = "https://wa.me/" . $phone . "?text=" . $encoded_message;
        
        // Generate unique ID for SVG
        $unique_id = uniqid('whatsapp_');
        ?>
        <div>
            <a href="<?php echo esc_url($whatsapp_url); ?>" class="<?php echo esc_attr($btn_classes); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($aria_label); ?>">
                <span class="whatsapp-icon-wrapper">
                    <svg class="whatsapp-icon" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                        <g clip-path="url(#<?php echo esc_attr($unique_id); ?>_clip)">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M29.9913 0C13.4528 0 0 13.4566 0 29.9997C0 36.5605 2.1158 42.645 5.71251 47.5837L1.97449 58.7297L13.5056 55.0444C18.2482 58.1837 23.908 60 30.0087 60C46.5472 60 60 46.5429 60 30.0003C60 13.4571 46.5472 0.000495911 30.0087 0.000495911L29.9913 0ZM21.6161 15.2385C21.0344 13.8453 20.5935 13.7926 19.7122 13.7568C19.4122 13.7393 19.0778 13.7219 18.707 13.7219C17.5606 13.7219 16.3618 14.0569 15.6388 14.7976C14.7575 15.697 12.571 17.7955 12.571 22.099C12.571 26.4025 15.7095 30.5647 16.1324 31.147C16.5733 31.7284 22.251 40.6879 31.0666 44.3394C37.9604 47.1964 40.0061 46.9316 41.5751 46.5966C43.8671 46.1029 46.7413 44.4091 47.4643 42.3638C48.1873 40.3176 48.1873 38.5715 47.9753 38.2011C47.7638 37.8308 47.1816 37.6198 46.3004 37.1783C45.4191 36.7373 41.1342 34.6208 40.3231 34.3386C39.5294 34.039 38.7716 34.145 38.1725 34.9916C37.326 36.1733 36.4975 37.3729 35.8273 38.0956C35.2983 38.6601 34.4339 38.7307 33.7114 38.4306C32.7416 38.0254 30.0266 37.0722 26.6763 34.0917C24.0842 31.7817 22.3212 28.9072 21.8102 28.0431C21.2986 27.1616 21.7573 26.6494 22.1624 26.1736C22.6033 25.6265 23.0263 25.2388 23.4672 24.7271C23.9081 24.2159 24.1549 23.9511 24.437 23.3513C24.7371 22.7695 24.5251 22.1697 24.3136 21.7287C24.1021 21.2877 22.3391 16.9841 21.6161 15.2385Z" fill="<?php echo esc_attr($icon_bg_color); ?>" />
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
        </div>
        <?php
    }

}

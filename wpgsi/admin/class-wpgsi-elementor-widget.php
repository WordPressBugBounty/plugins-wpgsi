<?php

/**
 * Elementor widget "Google Sheet Table". Renders the [wpgsi] shortcode.
 * Only loaded when Elementor is active (see Wpgsi_Show::wpgsi_register_elementor_widget).
 * @since      3.9.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Wpgsi_Elementor_Widget extends \Elementor\Widget_Base {
    public function get_name() {
        return 'wpgsi-sheet-table';
    }

    public function get_title() {
        return __( 'Google Sheet Table', 'wpgsi' );
    }

    public function get_icon() {
        return 'eicon-table';
    }

    public function get_categories() {
        return array('general');
    }

    public function get_keywords() {
        return array(
            'google',
            'sheet',
            'spreadsheet',
            'table',
            'wpgsi'
        );
    }

    protected function register_controls() {
        $shows = array(
            '0' => __( 'Select a sheet table…', 'wpgsi' ),
        );
        foreach ( get_posts( array(
            'post_type'      => 'wpgsiShow',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ) ) as $show ) {
            $shows[(string) $show->ID] = Wpgsi_Show::wpgsi_show_name( $show ) . ' (#' . $show->ID . ')';
        }
        $this->start_controls_section( 'wpgsi_content', array(
            'label' => __( 'Sheet table', 'wpgsi' ),
        ) );
        $this->add_control( 'wpgsi_id', array(
            'label'   => __( 'Sheet table', 'wpgsi' ),
            'type'    => \Elementor\Controls_Manager::SELECT,
            'options' => $shows,
            'default' => '0',
        ) );
        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $id = ( isset( $settings['wpgsi_id'] ) ? absint( $settings['wpgsi_id'] ) : 0 );
        if ( !$id ) {
            if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
                echo '<p>' . esc_html__( 'Select a sheet table in the widget settings.', 'wpgsi' ) . '</p>';
            }
            return;
        }
        $atts = 'id="' . $id . '"';
        foreach ( array(
            'layout'  => 'wpgsi_layout',
            'columns' => 'wpgsi_columns',
            'filter'  => 'wpgsi_filter',
        ) as $attribute => $setting ) {
            if ( !empty( $settings[$setting] ) ) {
                $atts .= ' ' . $attribute . '="' . esc_attr( $settings[$setting] ) . '"';
            }
        }
        echo do_shortcode( '[wpgsi ' . $atts . ']' );
    }

}

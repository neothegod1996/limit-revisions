<?php
/**
 * Plugin Name: Limit Revisions
 * Plugin URI: https://carlosmr.com/plugin/limitar-las-revisiones-en-wordpress/
 * Description: Leave empty to use the WordPress default. Zero disables ordinary revisions; autosaves are managed separately.
 * Version: 1.0.1
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: limit-revisions
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'init', 'cmr_lwr_load_textdomain', 0 );
add_action( 'admin_init', 'cmr_lwr_init' );
add_action( 'plugins_loaded', 'cmr_lwr_execute', 10 );

function cmr_lwr_load_textdomain() {
    load_plugin_textdomain( 'limit-revisions', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

function cmr_lwr_init() {
    register_setting( 'general', 'cmr_lwr_settings', 'cmr_lwr_sanitize_validate_settings' );
    add_settings_field( 'cmr_lwr_field_one', esc_html__( 'Limit of revisions', 'limit-revisions' ), 'cmr_lwr_fields_callback', 'general', 'default', array( 'label_for' => 'cmr_lwr_one' ) );
}

function cmr_lwr_parse_integer( $value ) {
    if ( ! is_int( $value ) && ! is_string( $value ) ) {
        return false;
    }
    $digits = trim( (string) $value );
    if ( ! preg_match( '/^[0-9]+$/D', $digits ) ) {
        return false;
    }
    $digits = ltrim( $digits, '0' );
    $digits = '' === $digits ? '0' : $digits;
    $maximum = (string) PHP_INT_MAX;
    if ( strlen( $digits ) > strlen( $maximum ) || ( strlen( $digits ) === strlen( $maximum ) && strcmp( $digits, $maximum ) > 0 ) ) {
        return false;
    }
    $number = (int) $digits;
    return $number < 0 ? false : $number;
}

function cmr_lwr_get_settings() {
    $settings = get_option( 'cmr_lwr_settings', array() );
    $settings = is_array( $settings ) ? $settings : array();
    $value = isset( $settings['one'] ) ? cmr_lwr_parse_integer( $settings['one'] ) : false;
    $settings['one'] = false === $value ? '' : $value;
    return $settings;
}

function cmr_lwr_sanitize_validate_settings( $input ) {
    $settings = cmr_lwr_get_settings();
    if ( ! empty( $GLOBALS['cmr_lwr_locked'] ) ) {
        return $settings;
    }
    if ( is_array( $input ) && isset( $input['one'] ) && is_string( $input['one'] ) && '' === trim( $input['one'] ) ) {
        $settings['one'] = '';
        return $settings;
    }
    $value = is_array( $input ) && isset( $input['one'] ) ? cmr_lwr_parse_integer( $input['one'] ) : false;
    if ( false === $value ) {
        add_settings_error( 'cmr_lwr_settings', 'cmr_lwr_invalid', __( 'Enter a valid whole number. The previous setting has been kept.', 'limit-revisions' ) );
        return $settings;
    }

    $settings['one'] = $value;
    return $settings;
}

function cmr_lwr_execute() {
    $GLOBALS['cmr_lwr_locked'] = defined( 'WP_POST_REVISIONS' );
    if ( $GLOBALS['cmr_lwr_locked'] ) {
        return;
    }
    $stored = get_option( 'cmr_lwr_settings', array() );
    if ( ! is_array( $stored ) || ! isset( $stored['one'] ) ) {
        return;
    }
    $value = cmr_lwr_parse_integer( $stored['one'] );
    if ( false !== $value ) {
        define( 'WP_POST_REVISIONS', $value );
    }
}

function cmr_lwr_fields_callback( $args ) {
    $settings = cmr_lwr_get_settings();
    $locked = ! empty( $GLOBALS['cmr_lwr_locked'] );
    echo '<input id="cmr_lwr_one" type="number" step="1" min="0" name="cmr_lwr_settings[one]" value="' . esc_attr( $settings['one'] ) . '" aria-describedby="cmr_lwr_help"' . disabled( $locked, true, false ) . ' />';
    echo '<p id="cmr_lwr_help" class="description">' . esc_html__( 'Leave empty to use the WordPress default. Zero disables ordinary revisions; autosaves are managed separately.', 'limit-revisions' ) . '</p>';
    if ( $locked ) {
        /* translators: %s: Current effective limit of post revisions. */
        echo '<p class="description">' . esc_html( sprintf( __( 'This setting is controlled by wp-config.php or another plugin. Effective value: %s.', 'limit-revisions' ), (string) constant( 'WP_POST_REVISIONS' ) ) ) . '</p>';
    }

}

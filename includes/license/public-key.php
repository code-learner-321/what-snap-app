<?php
/**
 * Ed25519 Public Key Configuration for What Snap App.
 *
 * Keep your secret key outside the plugin directory. Only the Base64-encoded
 * 32-byte Ed25519 public key belongs here.
 *
 * @package What_Snap_App
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WHAT_SNAP_APP_PUBLIC_KEY_B64' ) ) {
	define( 'WHAT_SNAP_APP_PUBLIC_KEY_B64', 'iwh5qYiDXhFWuLCWjXl85K1DUraJR8rDR1HomXJkRps=' );
}

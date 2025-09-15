<?php
/**
 * Plugin Name: Panacea MU Security Headers
 * Description: Cabeceras de seguridad y endurecimiento para WP.
 */
if (!defined('ABSPATH')) exit;

add_action('send_headers', function () {
  header('X-Frame-Options: SAMEORIGIN');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
  header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
  header_remove('x-powered-by');
});


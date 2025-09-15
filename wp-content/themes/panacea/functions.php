<?php
add_action('after_setup_theme', function () {
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
  add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','script','style']);
  add_theme_support('custom-logo', ['height'=>60,'width'=>200,'flex-height'=>true,'flex-width'=>true]);
  add_theme_support('woocommerce');
  add_theme_support('wc-product-gallery-zoom');
  add_theme_support('wc-product-gallery-lightbox');
  add_theme_support('wc-product-gallery-slider');
  register_nav_menus(['primary'=>'Menú principal','footer'=>'Menú pie de página']);
});

add_action('init', function () {
  remove_action('wp_head','print_emoji_detection_script',7);
  remove_action('wp_print_styles','print_emoji_styles');
  remove_action('wp_head','wp_generator');
  remove_action('wp_head','rsd_link');
  remove_action('wp_head','wlwmanifest_link');
});

add_action('wp_enqueue_scripts', function () {
  $ver='1.0.0';
  wp_enqueue_style('panacea-main', get_template_directory_uri().'/assets/css/main.css', [], $ver);
  wp_enqueue_script('panacea-main', get_template_directory_uri().'/assets/js/main.js', [], $ver, true);
});

/**
 * Encuentra medios (imágenes/videos/gifs) en la raíz del sitio (fuera de wp-content)
 * para reutilizarlos en el tema como banners o logos sin duplicar.
 */
function panacea_find_media_in_root(array $extensions = ['jpg','jpeg','png','gif','mp4','webm']) {
  $root = ABSPATH;
  $results = [];
  if (!is_dir($root) || !is_readable($root)) return $results;
  $entries = @scandir($root);
  if (!$entries) return $results;
  foreach ($entries as $name) {
    if ($name === '.' || $name === '..') continue;
    // ignorar contenido de WordPress
    if (strpos($name, 'wp-') === 0) continue;
    $path = $root . $name;
    if (is_file($path)) {
      $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
      if (in_array($ext, $extensions, true)) {
        $results[] = [
          'name' => $name,
          'url'  => home_url('/' . rawurlencode($name)),
          'ext'  => $ext,
        ];
      }
    }
  }
  return $results;
}


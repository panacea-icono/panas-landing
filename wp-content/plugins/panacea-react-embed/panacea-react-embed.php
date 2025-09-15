<?php
/*
Plugin Name: Panacea React Embed
Description: Inserta apps React alojadas en Heroku (o cualquier URL) mediante shortcode o bloque simple.
Version: 1.0.0
Author: Panacea Icono S.A.
*/
if (!defined('ABSPATH')) exit;

class Panacea_React_Embed_Plugin {
  const OPT_GROUP = 'panacea_react';
  const OPT_ALLOW_LIST = 'panacea_react_allowlist';

  public function __construct() {
    add_shortcode('react_embed', [$this,'shortcode']);
    add_action('admin_menu', [$this,'menu']);
    add_action('admin_init', [$this,'register_settings']);
  }

  public function menu() { add_options_page('Panacea React Embed','Panacea React','manage_options','panacea-react',[$this,'admin']); }
  public function register_settings() { register_setting(self::OPT_GROUP, self::OPT_ALLOW_LIST); }

  private function is_allowed($url) {
    $allow = get_option(self::OPT_ALLOW_LIST, "https://*.herokuapp.com\nhttps://*.vercel.app");
    $lines = array_filter(array_map('trim', preg_split('/\r?\n/', (string)$allow)));
    foreach ($lines as $pattern) {
      $regex = '#^' . str_replace(['*','.'], ['[^.]+','\.'], $pattern) . '$#i';
      if (preg_match($regex, parse_url($url, PHP_URL_HOST) ?: '')) return true;
    }
    return false;
  }

  public function shortcode($atts) {
    $url = $atts['url'] ?? '';
    $height = $atts['height'] ?? '700px';
    if (!$url) return '';
    if (!$this->is_allowed($url)) return '<!-- react embed blocked -->';
    $safe = esc_url($url);
    $h = esc_attr($height);
    return '<iframe src="'.$safe.'" style="width:100%;height:'.$h.';border:0;border-radius:12px" loading="lazy" referrerpolicy="no-referrer" allow="clipboard-read; clipboard-write; encrypted-media; fullscreen; picture-in-picture"></iframe>';
  }

  public function admin() { ?>
    <div class="wrap"><h1>Panacea React Embed</h1>
      <form method="post" action="options.php">
        <?php settings_fields(self::OPT_GROUP); ?>
        <table class="form-table">
          <tr><th>Allowlist de hosts (uno por línea, wildcards con *)</th>
            <td><textarea name="<?php echo self::OPT_ALLOW_LIST; ?>" rows="6" class="large-text"><?php echo esc_textarea( get_option(self::OPT_ALLOW_LIST, "https://*.herokuapp.com\nhttps://*.vercel.app") ); ?></textarea></td></tr>
        </table>
        <?php submit_button('Guardar'); ?>
      </form>
      <hr>
      <p>Shortcode: <code>[react_embed url="https://miapp.herokuapp.com" height="800px"]</code></p>
    </div>
  <?php }
}

new Panacea_React_Embed_Plugin();


<?php
/*
Plugin Name: Panacea Deploy
Description: Utilidades de despliegue: health checks, triggers Heroku y hooks Docker.
Version: 1.0.0
Author: Panacea Icono S.A.
*/
if (!defined('ABSPATH')) exit;

class Panacea_Deploy_Plugin {
  const OPT_GROUP = 'panacea_deploy';
  const OPT_HEROKU_KEY = 'panacea_heroku_key';
  const OPT_HEROKU_APP = 'panacea_heroku_app';
  const OPT_DOCKER_WEBHOOK = 'panacea_docker_webhook';
  const NS = 'panacea/v1';

  public function __construct() {
    add_action('rest_api_init', [$this,'routes']);
    add_action('admin_menu', [$this,'menu']);
    add_action('admin_init', [$this,'register_settings']);
  }

  private function heroku_key() { return getenv('HEROKU_API_KEY') ?: get_option(self::OPT_HEROKU_KEY,''); }
  private function heroku_app() { return getenv('HEROKU_APP_NAME') ?: get_option(self::OPT_HEROKU_APP,''); }
  private function docker_webhook() { return getenv('DOCKER_DEPLOY_HOOK') ?: get_option(self::OPT_DOCKER_WEBHOOK,''); }

  public function routes() {
    register_rest_route(self::NS, '/deploy/health', [
      'methods'=>'GET', 'callback'=>[$this,'health'], 'permission_callback'=>'__return_true']);
    register_rest_route(self::NS, '/deploy/heroku/release', [
      'methods'=>'POST', 'callback'=>[$this,'heroku_release'], 'permission_callback'=>[$this,'can_manage']]);
    register_rest_route(self::NS, '/deploy/docker/hook', [
      'methods'=>'POST', 'callback'=>[$this,'docker_hook'], 'permission_callback'=>[$this,'can_manage']]);
  }

  public function can_manage() {
    return current_user_can('manage_options') || wp_verify_nonce($_REQUEST['_wpnonce'] ?? '', 'wp_rest');
  }

  public function health() {
    global $wpdb;
    $db_ok = true;
    try { $wpdb->get_var('SELECT 1'); } catch (Throwable $e) { $db_ok = false; }
    return ['ok'=>true,'php'=>PHP_VERSION,'wp'=>get_bloginfo('version'),'db'=>$db_ok,'time'=>current_time('mysql')];
  }

  public function heroku_release(WP_REST_Request $req) {
    $key = $this->heroku_key(); $app = $this->heroku_app();
    if (!$key || !$app) return new WP_REST_Response(['ok'=>false,'reason'=>'conf'], 400);
    $res = wp_remote_post("https://api.heroku.com/apps/{$app}/dynos", [
      'headers'=>[
        'Accept'=>'application/vnd.heroku+json; version=3',
        'Authorization'=>"Bearer {$key}", 'Content-Type'=>'application/json'],
      'body'=>wp_json_encode(['command'=>'restart']), 'timeout'=>20]);
    if (is_wp_error($res)) return $res;
    return ['ok'=>true,'status'=>wp_remote_retrieve_response_code($res)];
  }

  public function docker_hook(WP_REST_Request $req) {
    $hook = $this->docker_webhook(); if (!$hook) return new WP_REST_Response(['ok'=>false,'reason'=>'no_hook'], 400);
    $res = wp_remote_post($hook, ['timeout'=>20]); if (is_wp_error($res)) return $res;
    return ['ok'=>true,'status'=>wp_remote_retrieve_response_code($res)];
  }

  public function menu() { add_menu_page('Panacea Deploy','Panacea Deploy','manage_options','panacea-deploy',[$this,'admin'],'dashicons-cloud',60); }
  public function register_settings() {
    register_setting(self::OPT_GROUP, self::OPT_HEROKU_KEY);
    register_setting(self::OPT_GROUP, self::OPT_HEROKU_APP);
    register_setting(self::OPT_GROUP, self::OPT_DOCKER_WEBHOOK);
  }
  public function admin() { ?>
    <div class="wrap">
      <h1>Panacea Deploy</h1>
      <form method="post" action="options.php">
        <?php settings_fields(self::OPT_GROUP); ?>
        <table class="form-table">
          <tr><th>Heroku API Key (opcional)</th>
            <td><input type="password" name="<?php echo self::OPT_HEROKU_KEY; ?>" value="<?php echo esc_attr(get_option(self::OPT_HEROKU_KEY,'')); ?>" class="regular-text"></td></tr>
          <tr><th>Heroku App Name</th>
            <td><input type="text" name="<?php echo self::OPT_HEROKU_APP; ?>" value="<?php echo esc_attr(get_option(self::OPT_HEROKU_APP,'')); ?>" class="regular-text"></td></tr>
          <tr><th>Docker Deploy Webhook</th>
            <td><input type="url" name="<?php echo self::OPT_DOCKER_WEBHOOK; ?>" value="<?php echo esc_attr(get_option(self::OPT_DOCKER_WEBHOOK,'')); ?>" class="regular-text"></td></tr>
        </table>
        <?php submit_button('Guardar'); ?>
      </form>
      <hr>
      <h2>Acciones</h2>
      <p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( rest_url(self::NS.'/deploy/heroku/release'), 'wp_rest') ); ?>" target="_blank">Reiniciar Heroku</a></p>
      <p><a class="button" href="<?php echo esc_url( wp_nonce_url( rest_url(self::NS.'/deploy/docker/hook'), 'wp_rest') ); ?>" target="_blank">Ejecutar Docker Hook</a></p>
      <p><a class="button" href="<?php echo esc_url( rest_url(self::NS.'/deploy/health') ); ?>" target="_blank">Health Check</a></p>
    </div>
  <?php }
}

new Panacea_Deploy_Plugin();


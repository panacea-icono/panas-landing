<?php
/*
Plugin Name: Panacea Telegram Bots
Description: Webhooks y utilidades para bots de Telegram (envío/recepción).
Version: 1.0.0
Author: Panacea Icono S.A.
*/
if (!defined('ABSPATH')) exit;

class Panacea_Telegram_Bots_Plugin {
  const OPT_GROUP = 'panacea_tg';
  const OPT_TOKEN = 'panacea_tg_token';
  const OPT_CHAT  = 'panacea_tg_default_chat';
  const NS = 'panacea/v1';

  public function __construct() {
    add_action('rest_api_init', [$this,'routes']);
    add_action('admin_menu', [$this,'menu']);
    add_action('admin_init', [$this,'register_settings']);
  }

  private function get_token() {
    $env = getenv('TELEGRAM_BOT_TOKEN');
    if (!empty($env)) return $env;
    return get_option(self::OPT_TOKEN, '');
  }

  private function api($method, $params=[]) {
    $token = $this->get_token();
    if (!$token) return new WP_Error('no_token','Token no configurado');
    $url = "https://api.telegram.org/bot{$token}/{$method}";
    $res = wp_remote_post($url, ['timeout'=>15,'body'=>$params]);
    if (is_wp_error($res)) return $res;
    return json_decode(wp_remote_retrieve_body($res), true);
  }

  public function routes() {
    register_rest_route(self::NS, '/telegram/webhook', [
      'methods' => 'POST',
      'callback' => [$this,'webhook'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route(self::NS, '/telegram/send', [
      'methods' => 'POST',
      'callback' => [$this,'send'],
      'permission_callback' => function(){return current_user_can('manage_options');},
    ]);
  }

  public function webhook(WP_REST_Request $req) {
    $update = $req->get_json_params();
    if (!$update) return new WP_REST_Response(['ok'=>false,'reason'=>'no_json'], 400);
    if (!empty($update['message']['text'])) {
      $chat_id = $update['message']['chat']['id'];
      $text = trim($update['message']['text']);
      if ($text === '/start') {
        $this->api('sendMessage', ['chat_id'=>$chat_id, 'text'=>"Bienvenido a Panacea Icono S.A."]); 
      } else {
        $this->api('sendMessage', ['chat_id'=>$chat_id, 'text'=>"Recibido: {$text}"]); 
      }
    }
    return ['ok'=>true];
  }

  public function send(WP_REST_Request $req) {
    $chat = $req->get_param('chat_id') ?: get_option(self::OPT_CHAT, '');
    $text = $req->get_param('text');
    if (!$chat || !$text) return new WP_REST_Response(['ok'=>false,'reason'=>'params'], 400);
    $res = $this->api('sendMessage', ['chat_id'=>$chat,'text'=>$text]);
    return ['ok'=>!empty($res['ok']), 'res'=>$res];
  }

  public function menu() {
    add_menu_page('Telegram Bots','Telegram Bots','manage_options','panacea-tg',[$this,'admin'],'dashicons-buddicons-replies',58);
  }

  public function register_settings() {
    register_setting(self::OPT_GROUP, self::OPT_TOKEN);
    register_setting(self::OPT_GROUP, self::OPT_CHAT);
  }

  public function admin() {
    $token_env = getenv('TELEGRAM_BOT_TOKEN') ? 'Cargado desde entorno' : '—';
    ?>
    <div class="wrap">
      <h1>Panacea Telegram Bots</h1>
      <p>Token por entorno: <?php echo esc_html($token_env); ?></p>
      <form method="post" action="options.php">
        <?php settings_fields(self::OPT_GROUP); ?>
        <table class="form-table">
          <tr><th>Bot Token (opcional)</th>
            <td><input type="text" name="<?php echo self::OPT_TOKEN; ?>" value="<?php echo esc_attr(get_option(self::OPT_TOKEN,'')); ?>" class="regular-text"></td></tr>
          <tr><th>Chat ID por defecto</th>
            <td><input type="text" name="<?php echo self::OPT_CHAT; ?>" value="<?php echo esc_attr(get_option(self::OPT_CHAT,'')); ?>" class="regular-text"></td></tr>
        </table>
        <?php submit_button('Guardar'); ?>
      </form>
      <hr>
      <h2>Webhook</h2>
      <p>Endpoint: <code><?php echo esc_html( rest_url(self::NS.'/telegram/webhook') ); ?></code></p>
    </div>
    <?php
  }
}

new Panacea_Telegram_Bots_Plugin();


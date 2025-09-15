<?php
/*
Plugin Name: Panacea WooCommerce Bridge
Description: Notifica pedidos a Telegram y prepara integración con IA.
Version: 1.0.0
Author: Panacea Icono S.A.
*/
if (!defined('ABSPATH')) exit;

class Panacea_WC_Bridge_Plugin {
  const OPT_GROUP = 'panacea_wc_bridge';
  const OPT_TG_CHAT = 'panacea_wc_tg_chat';

  public function __construct() {
    add_action('admin_menu', [$this,'menu']);
    add_action('admin_init', [$this,'register_settings']);
    add_action('woocommerce_thankyou', [$this,'notify_new_order'], 10, 1);
  }

  public function menu() { add_options_page('Panacea WC Bridge','Panacea WC Bridge','manage_options','panacea-wc-bridge',[$this,'admin']); }
  public function register_settings() { register_setting(self::OPT_GROUP, self::OPT_TG_CHAT); }

  public function admin() { ?>
    <div class="wrap"><h1>Panacea WooCommerce Bridge</h1>
      <form method="post" action="options.php">
        <?php settings_fields(self::OPT_GROUP); ?>
        <table class="form-table">
          <tr><th>Telegram Chat ID por defecto</th>
          <td><input type="text" name="<?php echo self::OPT_TG_CHAT; ?>" value="<?php echo esc_attr(get_option(self::OPT_TG_CHAT,'')); ?>" class="regular-text"></td></tr>
        </table>
        <?php submit_button('Guardar'); ?>
      </form>
      <p>Usa TELEGRAM_BOT_TOKEN en entorno o configura token en el plugin “Panacea Telegram Bots”.</p>
    </div>
  <?php }

  private function tg_token() { return getenv('TELEGRAM_BOT_TOKEN') ?: get_option('panacea_tg_token',''); }
  private function tg_chat() { return get_option(self::OPT_TG_CHAT,'') ?: get_option('panacea_tg_default_chat',''); }
  private function tg_send($text) {
    $token = $this->tg_token(); $chat  = $this->tg_chat(); if (!$token || !$chat) return false;
    $url = "https://api.telegram.org/bot{$token}/sendMessage";
    wp_remote_post($url, ['timeout'=>15,'body'=>['chat_id'=>$chat,'text'=>$text]]);
    return true;
  }

  public function notify_new_order($order_id) {
    if (!$order_id) return; $order = wc_get_order($order_id); if (!$order) return;
    $total = $order->get_formatted_order_total(); $email = $order->get_billing_email(); $items = [];
    foreach ($order->get_items() as $item) { $items[] = $item->get_name().' x'.$item->get_quantity(); }
    $msg = "🧾 Nuevo pedido #{$order_id}\nCliente: {$email}\nTotal: {$total}\nItems:\n - ".implode("\n - ", $items);
    $this->tg_send($msg);
  }
}

new Panacea_WC_Bridge_Plugin();


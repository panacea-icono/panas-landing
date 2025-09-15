<?php
/*
Plugin Name: Panacea AI
Description: Integración con OpenAI y HuggingFace (texto e imágenes) para WordPress.
Version: 1.1.0
Author: Panacea Icono S.A.
*/

if (!defined('ABSPATH')) exit;

class Panacea_AI_Plugin {
  const OPT_GROUP = 'panacea_ai';
  const OPT_OPENAI = 'panacea_openai_key';
  const OPT_HF = 'panacea_hf_key';
  const NS = 'panacea/v1';

  public function __construct() {
    add_action('rest_api_init', [$this, 'routes']);
    add_action('admin_menu', [$this, 'menu']);
    add_action('admin_init', [$this, 'register_settings']);
    add_shortcode('panacea_ai_prompt', [$this, 'shortcode_text']);
    add_shortcode('panacea_ai_image', [$this, 'shortcode_image']);
  }

  private function key_openai() {
    return getenv('OPENAI_API_KEY') ?: get_option(self::OPT_OPENAI, '');
  }

  private function key_hf() {
    return getenv('HUGGINGFACE_API_KEY') ?: get_option(self::OPT_HF, '');
  }

  public function routes() {
    register_rest_route(self::NS, '/ai/generate', [
      'methods' => 'POST',
      'callback' => [$this, 'generate_text'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route(self::NS, '/ai/image', [
      'methods' => 'POST',
      'callback' => [$this, 'generate_image'],
      'permission_callback' => '__return_true',
    ]);
  }

  public function generate_text(WP_REST_Request $req) {
    $provider = $req->get_param('provider') ?: 'openai';
    $prompt = trim((string)$req->get_param('prompt'));
    if (!$prompt) return new WP_REST_Response(['ok'=>false,'reason'=>'prompt'], 400);

    if ($provider === 'hf') {
      $key = $this->key_hf();
      if (!$key) return new WP_REST_Response(['ok'=>false,'reason'=>'hf_key'], 400);
      $res = wp_remote_post('https://api-inference.huggingface.co/models/gpt2', [
        'headers' => [
          'Authorization' => "Bearer {$key}",
          'Content-Type' => 'application/json'
        ],
        'body' => wp_json_encode(['inputs' => $prompt]),
        'timeout' => 30
      ]);
      if (is_wp_error($res)) return $res;
      return ['ok'=>true, 'data'=> json_decode(wp_remote_retrieve_body($res), true)];
    }

    $key = $this->key_openai();
    if (!$key) return new WP_REST_Response(['ok'=>false,'reason'=>'openai_key'], 400);
    $res = wp_remote_post('https://api.openai.com/v1/chat/completions', [
      'headers' => [
        'Authorization' => "Bearer {$key}",
        'Content-Type' => 'application/json'
      ],
      'body' => wp_json_encode([
        'model' => 'gpt-4o-mini',
        'messages' => [['role' => 'user', 'content' => $prompt]],
        'temperature' => 0.7
      ]),
      'timeout' => 30
    ]);
    if (is_wp_error($res)) return $res;
    $body = json_decode(wp_remote_retrieve_body($res), true);
    $text = $body['choices'][0]['message']['content'] ?? '';
    return ['ok'=>true,'text'=>$text,'raw'=>$body];
  }

  public function generate_image(WP_REST_Request $req) {
    $prompt = trim((string)$req->get_param('prompt'));
    $model = $req->get_param('model') ?: 'stabilityai/stable-diffusion-2';
    $fmt = $req->get_param('format') ?: 'png';
    if (!$prompt) return new WP_REST_Response(['ok'=>false,'reason'=>'prompt'], 400);
    $key = $this->key_hf();
    if (!$key) return new WP_REST_Response(['ok'=>false,'reason'=>'hf_key'], 400);

    $url = 'https://api-inference.huggingface.co/models/' . rawurlencode($model);
    $res = wp_remote_post($url, [
      'headers' => [
        'Authorization' => "Bearer {$key}",
        'Accept' => 'image/png',
        'Content-Type' => 'application/json'
      ],
      'body' => wp_json_encode(['inputs' => $prompt]),
      'timeout' => 120
    ]);
    if (is_wp_error($res)) return $res;

    $code = wp_remote_retrieve_response_code($res);
    $body = wp_remote_retrieve_body($res);
    if ($code !== 200 || empty($body)) {
      return new WP_REST_Response(['ok'=>false,'reason'=>'hf_error','status'=>$code], 502);
    }

    // Guardar en la librería de medios
    $filename = 'panacea-ai-' . wp_generate_password(8, false) . '.' . $fmt;
    $upload = wp_upload_bits($filename, null, $body);
    if (!empty($upload['error'])) {
      return new WP_REST_Response(['ok'=>false,'reason'=>'upload_error','error'=>$upload['error']], 500);
    }

    $wp_filetype = wp_check_filetype($upload['file'], null);
    $attachment = [
      'post_mime_type' => $wp_filetype['type'] ?? 'image/png',
      'post_title' => sanitize_file_name($filename),
      'post_content' => '',
      'post_status' => 'inherit'
    ];
    $attach_id = wp_insert_attachment($attachment, $upload['file']);
    if (!is_wp_error($attach_id)) {
      require_once ABSPATH . 'wp-admin/includes/image.php';
      $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
      wp_update_attachment_metadata($attach_id, $attach_data);
    }

    return [
      'ok' => true,
      'id' => $attach_id,
      'url' => $upload['url'],
      'file' => $upload['file']
    ];
  }

  public function shortcode_text($atts, $content = '') {
    $prompt = $content ?: ($atts['prompt'] ?? '');
    if (!$prompt) return '';
    $resp = $this->generate_text(new WP_REST_Request('POST', '/dummy'));
    if (is_wp_error($resp)) return '';
    return '';
  }

  public function shortcode_image($atts) {
    $prompt = $atts['prompt'] ?? '';
    $model = $atts['model'] ?? 'stabilityai/stable-diffusion-2';
    if (!$prompt) return '';
    $req = new WP_REST_Request('POST', '/dummy');
    $req->set_param('prompt', $prompt);
    $req->set_param('model', $model);
    $resp = $this->generate_image($req);
    if (is_wp_error($resp)) return '';
    if (is_array($resp) && !empty($resp['url'])) {
      $alt = esc_attr($prompt);
      $url = esc_url($resp['url']);
      return '<img src="'.$url.'" alt="'.$alt.'" loading="lazy" />';
    }
    return '';
  }

  public function menu() {
    add_menu_page('Panacea AI','Panacea AI','manage_options','panacea-ai',[$this,'admin'],'dashicons-art',59);
  }

  public function register_settings() {
    register_setting(self::OPT_GROUP, self::OPT_OPENAI);
    register_setting(self::OPT_GROUP, self::OPT_HF);
  }

  public function admin() {
    $openai_env = getenv('OPENAI_API_KEY') ? 'Cargada desde entorno' : '—';
    $hf_env = getenv('HUGGINGFACE_API_KEY') ? 'Cargada desde entorno' : '—';
    ?>
    <div class="wrap">
      <h1>Panacea AI</h1>
      <p>OpenAI (env): <?php echo esc_html($openai_env); ?> | HuggingFace (env): <?php echo esc_html($hf_env); ?></p>
      <form method="post" action="options.php">
        <?php settings_fields(self::OPT_GROUP); ?>
        <table class="form-table">
          <tr><th>OpenAI API Key (opcional)</th>
            <td><input type="password" name="<?php echo self::OPT_OPENAI; ?>" value="<?php echo esc_attr(get_option(self::OPT_OPENAI,'')); ?>" class="regular-text"></td></tr>
          <tr><th>HuggingFace API Key (opcional)</th>
            <td><input type="password" name="<?php echo self::OPT_HF; ?>" value="<?php echo esc_attr(get_option(self::OPT_HF,'')); ?>" class="regular-text"></td></tr>
        </table>
        <?php submit_button('Guardar'); ?>
      </form>
      <hr>
      <h2>Uso rápido</h2>
      <p>Shortcode imagen (HF): <code>[panacea_ai_image prompt="logo estilo minimalista de Panacea Icono" model="stabilityai/stable-diffusion-2"]</code></p>
      <p>API REST: <code>POST <?php echo esc_html( rest_url(self::NS . '/ai/image') ); ?></code> con JSON <code>{"prompt":"...","model":"stabilityai/stable-diffusion-2"}</code></p>
    </div>
    <?php
  }
}

new Panacea_AI_Plugin();


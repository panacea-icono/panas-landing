<?php ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Panacea Icono S.A. - Soluciones Blockchain, Web3 e IA para empresas y salud.">
<meta property="og:title" content="Panacea Icono S.A.">
<meta property="og:description" content="Ecosistema Web3 con Panas Token, Panas Pay y Panas Shop.">
<meta property="og:type" content="website">
<meta property="og:url" content="<?php echo esc_url(home_url('/')); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<header class="site-header">
  <div class="container header-grid">
    <a class="site-logo" href="<?php echo esc_url(home_url('/')); ?>">
      <?php
      // Mostrar logo personalizado si existe; si no, usar imagen provista o texto
      if (function_exists('the_custom_logo') && has_custom_logo()) {
        the_custom_logo();
      } else {
        $logo_fs = ABSPATH . 'ChatGPT Image 9 sept 2025, 07_28_47.png';
        if (file_exists($logo_fs)) {
          $logo_url = home_url('/ChatGPT Image 9 sept 2025, 07_28_47.png');
          echo '<img src="' . esc_url($logo_url) . '" alt="Panacea Icono S.A." style="height:40px;width:auto;" />';
        } else {
          echo '<strong>Panacea Icono S.A.</strong>';
        }
      }
      ?>
    </a>
    <nav class="site-nav"><?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'menu_class'=>'nav-list','fallback_cb'=>false]); ?></nav>
  </div>
</header>
<main class="site-main">


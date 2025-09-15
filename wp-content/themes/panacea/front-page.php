<?php
get_header();
?>
<?php
$root_media = function_exists('panacea_find_media_in_root') ? panacea_find_media_in_root(['jpg','jpeg','png','gif','mp4','webm']) : [];
$hero_media = $root_media[0]['url'] ?? '';
?>
<section class="hero">
  <div class="container hero-grid">
    <div>
      <h1 class="hero-title">Panacea Icono S.A.</h1>
      <p class="hero-subtitle">Soluciones Blockchain, Web3 e IA para empresas y salud.</p>
      <div class="hero-actions">
        <a class="btn" href="<?php echo esc_url( home_url('/servicios') ); ?>">Nuestros servicios</a>
        <a class="btn outline" href="<?php echo esc_url( home_url('/contacto') ); ?>">Contáctanos</a>
      </div>
    </div>
    <div aria-hidden="true">
      <?php if ($hero_media): $ext = strtolower(pathinfo($hero_media, PATHINFO_EXTENSION));
        if (in_array($ext, ['mp4','webm'], true)) { ?>
          <video src="<?php echo esc_url($hero_media); ?>" autoplay muted loop playsinline style="max-width:100%;border-radius:16px;border:1px solid #1f2a44"></video>
        <?php } else { ?>
          <img src="<?php echo esc_url($hero_media); ?>" alt="Panacea media" style="max-width:100%;border-radius:16px;border:1px solid #1f2a44" />
        <?php } endif; ?>
    </div>
  </div>
</section>

<section class="section container">
  <h2 class="section-title">Quiénes Somos</h2>
  <div class="grid-2">
    <div>
      <p>Panacea Icono S.A. es una empresa de base tecnológica especializada en Blockchain, Web3 e Inteligencia Artificial. Diseñamos e implementamos soluciones seguras y escalables para ecosistemas digitales, con foco en salud, finanzas y comercio electrónico.</p>
      <p>Integramos tokenización, pagos P2P sin custodia, automatización con IA y analítica avanzada para acelerar la transformación digital.</p>
      <ul class="checklist">
        <li>Arquitecturas Web3 listas para producción</li>
        <li>Integración multi‑chain (Algorand, Ethereum, Solana, TON)</li>
        <li>IA aplicada a operaciones y canales digitales</li>
        <li>Seguridad, cumplimiento y observabilidad</li>
      </ul>
    </div>
    <div class="card">
      <h3>Nuestro Propósito</h3>
      <p>Conectar personas, servicios y valor en el mundo digital con soluciones confiables y de alto impacto.</p>
      <h4>Valores</h4>
      <ul class="checklist">
        <li>Innovación responsable</li>
        <li>Transparencia y seguridad</li>
        <li>Excelencia técnica</li>
        <li>Orientación a resultados</li>
      </ul>
    </div>
  </div>
</section>

<section class="section container">
  <h2 class="section-title">Ecosistema Panacea</h2>
  <div class="cards">
    <article class="card">
      <h3>Panas Token</h3>
      <p>Activo ASA (Algorand) para gobernanza, membresías y recompensas.</p>
    </article>
    <article class="card">
      <h3>Panas Pay</h3>
      <p>Pagos P2P sin custodia con reputación y conciliación en tiempo real.</p>
    </article>
    <article class="card">
      <h3>Panas Shop</h3>
      <p>Tokenización de servicios y productos médicos con trazabilidad.</p>
    </article>
  </div>
</section>

<section class="section cta">
  <div class="container cta-box">
    <div>
      <h2>¿Listo para comenzar?</h2>
      <p>Agendemos una reunión para aterrizar tu caso de uso Web3 e IA.</p>
    </div>
    <div>
      <a class="btn" href="<?php echo esc_url( home_url('/contacto') ); ?>">Contactar ahora</a>
    </div>
  </div>
</section>
<?php
get_footer();


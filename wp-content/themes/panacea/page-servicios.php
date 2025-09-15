<?php
/* Template Name: Servicios */
get_header(); ?>
<section class="section container">
  <h1>Servicios</h1>
  <p>Diseñamos e implementamos soluciones confiables basadas en Blockchain, Web3 e Inteligencia Artificial.</p>

  <div class="grid-3">
    <div class="card">
      <h3>Consultoría Web3</h3>
      <ul class="checklist">
        <li>Estrategia y roadmap</li>
        <li>Arquitectura y PoC</li>
        <li>Gobernanza y riesgos</li>
      </ul>
    </div>
    <div class="card">
      <h3>Integraciones</h3>
      <ul class="checklist">
        <li>Wallets y pagos</li>
        <li>Oráculos y APIs</li>
        <li>Bots (Telegram/Discord)</li>
      </ul>
    </div>
    <div class="card">
      <h3>IA Aplicada</h3>
      <ul class="checklist">
        <li>Asistentes y flujos</li>
        <li>Clasificación/extracción</li>
        <li>Generación de contenido</li>
      </ul>
    </div>
  </div>
</section>

<section class="section container">
  <h2 class="section-title">Planes</h2>
  <div class="grid-3">
    <div class="card">
      <h4>Starter</h4>
      <p>Ideal para validación de caso de uso.</p>
      <ul class="checklist">
        <li>PoC Web3/IA</li>
        <li>1 integración</li>
        <li>Soporte básico</li>
      </ul>
      <a class="btn" href="<?php echo esc_url( home_url('/contacto') ); ?>">Solicitar</a>
    </div>
    <div class="card">
      <h4>Pro</h4>
      <p>Para despliegues con operación inicial.</p>
      <ul class="checklist">
        <li>Múltiples integraciones</li>
        <li>Monitoreo y CI/CD</li>
        <li>Soporte prioritario</li>
      </ul>
      <a class="btn" href="<?php echo esc_url( home_url('/contacto') ); ?>">Solicitar</a>
    </div>
    <div class="card">
      <h4>Enterprise</h4>
      <p>Arquitecturas a medida con cumplimiento.</p>
      <ul class="checklist">
        <li>Arquitectura dedicada</li>
        <li>Hardening y auditorías</li>
        <li>SLA y continuidad</li>
      </ul>
      <a class="btn" href="<?php echo esc_url( home_url('/contacto') ); ?>">Solicitar</a>
    </div>
  </div>
</section>

<section class="section container">
  <h2 class="section-title">Preguntas frecuentes</h2>
  <div class="grid-2">
    <div class="card">
      <h4>¿Pueden integrar pagos P2P sin custodia?</h4>
      <p>Sí. Panas Pay prioriza reputación y conciliación sin custodiar fondos.</p>
    </div>
    <div class="card">
      <h4>¿Trabajan con Algorand/Ethereum/Solana/TON?</h4>
      <p>Sí. Integramos multi‑chain según los requisitos y costos del caso.</p>
    </div>
  </div>
</section>

<section class="section cta">
  <div class="container cta-box">
    <div>
      <h2>¿Listo para comenzar?</h2>
      <p>Agendemos una reunión para definir tu plan.</p>
    </div>
    <div>
      <a class="btn" href="<?php echo esc_url( home_url('/contacto') ); ?>">Contactar ahora</a>
    </div>
  </div>
</section>
<?php get_footer();


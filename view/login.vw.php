<script type="text/javascript" src="web/custom-js/login.js"></script>
<main class="container-fluid login-layout">
<div class="row login-columns">
<div class="col-sm-5 login-form-column">
<div class="signin" aria-labelledby="signin-title">
    <a class="signin-brand" href="./?View=Login" aria-label="HBS TPV, inicio de sesión"><img src="web/assets/images/logo_easypos.png" alt="HBS" class="signin-logo"></a>
    <section class="signin-card">
        <header class="signin-heading">
            <h1 id="signin-title">Bienvenido</h1>
            <p>Ingresa tus datos para continuar.</p>
        </header>
        <form action="" method="post" class="form-validate">
            <div class="form-group">
                <label for="username">Usuario</label>
                <input type="text" class="form-control" id="username" name="username" placeholder="Tu usuario" autocomplete="username" autocapitalize="none" spellcheck="false" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Tu contraseña" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Iniciar sesión <span aria-hidden="true">&rarr;</span></button>
        </form>
    </section>
    <p class="signin-footer">HBS TPV &middot; Tu negocio, en orden.</p>
</div>
</div>
<aside class="col-sm-7 login-promo" aria-labelledby="promo-title">
    <div class="promo-eyebrow"><span aria-hidden="true"></span> SOLUCIONES HBS</div>
    <h2 id="promo-title">Tu próximo paso.<br><em>Nuestro software.</em></h2>
    <p class="promo-intro">De la primera venta a los procesos más complejos: desarrollamos
        tecnología que conecta a tu equipo y mueve tu negocio.</p>

    <div class="promo-services">
        <section class="promo-service">
            <i class="icon-cart" aria-hidden="true"></i>
            <div><h3>Puntos de venta</h3><p>Ventas, caja e inventario al ritmo de tu comercio.</p></div>
        </section>
        <section class="promo-service">
            <i class="icon-users" aria-hidden="true"></i>
            <div><h3>Recursos humanos</h3><p>Personas, nómina y procesos en un mismo lugar.</p></div>
        </section>
        <section class="promo-service">
            <i class="icon-bubbles4" aria-hidden="true"></i>
            <div><h3>Comunicación</h3><p>Conecta equipos, clientes y canales de atención.</p></div>
        </section>
        <section class="promo-service">
            <i class="icon-office" aria-hidden="true"></i>
            <div><h3>Bancos y cooperativas</h3><p>Soluciones a medida para tus procesos y servicios financieros.</p></div>
        </section>
    </div>

    <section class="promo-ai">
        <span class="promo-ai-tag">IA</span>
        <div><h3>Menos tareas repetitivas. Más posibilidades.</h3>
            <p>Asistentes inteligentes, automatización y análisis de información
                aplicados a los retos de tu organización.</p></div>
    </section>

    <section class="promo-legacy">
        <h3>Tu sistema tiene historia. También tiene futuro.</h3>
        <p>Damos soporte a software legacy, integramos nuevas funciones y modernizamos
            tus aplicaciones paso a paso.</p>
        <ul class="promo-stack" aria-label="Tecnologías con las que trabajamos">
            <li>PHP</li><li>Laravel</li><li>CodeIgniter</li><li>C# / Entity Framework</li><li>Node.js</li>
        </ul>
    </section>
    <p class="promo-closing">Desarrollo a medida. Integración. Soporte.<strong> Hablemos de lo que sigue.</strong></p>
</aside>
</div>
</main>

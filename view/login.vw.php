<script type="text/javascript" src="web/custom-js/login.js"></script>
<main class="signin" aria-labelledby="signin-title">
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
</main>

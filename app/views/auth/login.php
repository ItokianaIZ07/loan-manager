<section class="auth-card">
    <div class="auth-heading"><span class="eyebrow">ESPACE PERSONNEL</span><h1>Content de vous revoir</h1><p>Connectez-vous pour accéder à vos demandes et emprunts.</p></div>
    <form action="/login" method="post">
        <label class="field"><span>Adresse e-mail</span><input type="email" name="email" placeholder="nom@universite.mg" value="admin@universite.mg" required autocomplete="username"></label>
        <label class="field"><span>Mot de passe</span><input type="password" name="password" placeholder="Votre mot de passe" value="password123" required autocomplete="current-password"></label>
        <button class="btn btn-primary btn-block" type="submit">Se connecter <span>→</span></button>
    </form>
    <p class="auth-switch">Vous n'avez pas encore de compte ? <a href="/register">Créer un compte</a></p>
    <p class="demo-note">Prototype d'interface · L'authentification réelle reste à connecter à SQLite.</p>
</section>

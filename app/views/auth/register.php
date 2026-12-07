<section class="auth-card">
    <div class="auth-heading"><span class="eyebrow">NOUVEAU COMPTE</span><h1>Créer un compte</h1><p>Renseignez vos informations universitaires.</p></div>
    <form action="/register" method="post">
        <div class="form-grid">
            <label class="field"><span>Prénom</span><input name="first_name" required></label>
            <label class="field"><span>Nom</span><input name="last_name" required></label>
        </div>
        <label class="field"><span>Adresse e-mail</span><input type="email" name="email" required></label>
        <label class="field"><span>Numéro étudiant (si applicable)</span><input name="student_number"></label>
        <label class="field"><span>Mot de passe</span><input type="password" name="password" minlength="8" required></label>
        <button class="btn btn-primary btn-block" type="submit">Créer mon compte →</button>
    </form>
    <p class="auth-switch">Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
</section>

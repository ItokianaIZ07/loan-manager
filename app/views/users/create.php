<section class="page-heading">
    <div>
        <p class="eyebrow">COMPTES ET ACCÈS</p>
        <h1>Créer un utilisateur</h1>
    </div>
</section>
<section class="panel form-panel">
    <form method="post" action="/users">
        <div class="form-grid">
            <label class="field"><span>Prénom</span><input name="first_name" required></label><label
                class="field"><span>Nom</span><input name="last_name" required></label>
            <label class="field"><span>E-mail</span><input type="email" name="email" required></label><label
                class="field"><span>Rôle</span><select name="id_role" required>
                    <option value="">Choisir</option>
                    <option value="1">Étudiant</option>
                    <option value="2">Enseignant</option>
                    <option value="3">Responsable matériel</option>
                    <option value="4">Administrateur</option>
                </select></label>
            <label class="field"><span>Numéro étudiant</span><input name="student_number"></label><label
                class="field"><span>Mot de passe provisoire</span><input type="password" name="password"
                    required></label>
        </div>
        <div class="form-actions"><a class="btn btn-secondary" href="/users">Annuler</a><button
                class="btn btn-primary">Créer le compte</button></div>
    </form>
</section>
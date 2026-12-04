{% extends 'layouts/base.php' %}

{% block title %}Modifier le compte{% endblock %}

{% block main %}
<h1>Modifier le compte</h1>

<form method="post" action="{{ base }}/user/edit" class="account-card">
    <fieldset class="account-fieldset">
        <legend class="account-fieldset_title">
            {% if session.user_role == 'owner' %}
                Compte propriétaire
            {% elseif session.user_role == 'admin' %}
                Compte administrateur
            {% else %}
                Compte client
            {% endif %}
        </legend>

        <div>
            <label for="email">Courriel</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ user.email }}"
                autocomplete="email"
                required
            >
            {% if errors.email is defined %}<p>{{ errors.email }}</p>{% endif %}
        </div>

        <div>
            <label for="first_name">Prénom</label>
            <input
                type="text"
                id="first_name"
                name="first_name"
                value="{{ user.first_name }}"
                autocomplete="given-name"
                required
            >
            {% if errors.first_name is defined %}<p>{{ errors.first_name }}</p>{% endif %}
        </div>

        <div>
            <label for="last_name">Nom</label>
            <input
                type="text"
                id="last_name"
                name="last_name"
                value="{{ user.last_name }}"
                autocomplete="family-name"
                required
            >
            {% if errors.last_name is defined %}<p>{{ errors.last_name }}</p>{% endif %}
        </div>

        <button type="submit" class="user-edit_submit">Enregistrer</button>
    </fieldset>
</form>

<div class="account-actions">
    <a href="{{ base }}/user/password" class="user-edit_btn">Modifier le mot de passe</a>
    <a href="{{ base }}/user/delete" class="user-edit_btn-delete">Désactiver le compte</a>
</div>
{% endblock %}
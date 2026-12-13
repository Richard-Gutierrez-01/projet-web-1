{% extends 'layouts/base.php' %}

{% block title %}Modifier le compte{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
{% endblock %}

{% block main %}
<h1>Modifier le compte</h1>

<form-validator>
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
                maxlength="100"
            >
            {% if errors.email is defined %}<p class="form-error" id="email-error">{{ errors.email }}</p>{% endif %}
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
                maxlength="50"
            >
            {% if errors.first_name is defined %}<p class="form-error" id="first_name-error">{{ errors.first_name }}</p>{% endif %}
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
                maxlength="50"
            >
            {% if errors.last_name is defined %}<p class="form-error" id="last_name-error">{{ errors.last_name }}</p>{% endif %}
        </div>

        <button type="submit" class="user-edit_submit">Enregistrer</button>
    </fieldset>
</form>
</form-validator>

<div class="account-actions">
    <a href="{{ base }}/user/password" class="user-edit_btn">Modifier le mot de passe</a>

    {# Le compte administrateur ne peut pas être désactivé  #}
    {% if session.user_role != 'admin' %}
    <a href="{{ base }}/user/delete" class="user-edit_btn-delete">Désactiver le compte</a>
    {% endif %}
</div>
{% endblock %}
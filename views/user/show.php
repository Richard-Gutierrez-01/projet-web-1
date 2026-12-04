{% extends 'layouts/base.php' %}

{% block title %}Détails du compte{% endblock %}

{% block main %}
<h1>Détails du compte</h1>

<div class="account-card">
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

        <dl class="description-list">
            <dt class="description-list_term">Courriel</dt>
            <dd class="description-list_detail">{{ user.email }}</dd>

            <dt class="description-list_term">Prénom</dt>
            <dd class="description-list_detail">{{ user.first_name }}</dd>

            <dt class="description-list_term">Nom</dt>
            <dd class="description-list_detail">{{ user.last_name }}</dd>
        </dl>
    </fieldset>
</div>

<a href="{{ base }}/user/edit" class="user-edit_btn">Modifier le compte</a>
{% endblock %}
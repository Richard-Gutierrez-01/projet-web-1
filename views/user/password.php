{% extends 'layouts/base.php' %}

{% block title %}Modifier le mot de passe{% endblock %}

{% block scripts %}
<script type="module" src="{{ asset }}/js/PasswordToggle.js"></script>
{% endblock %}

{% block main %}
<h1>Modifier le mot de passe</h1>

<form method="post" action="{{ base }}/user/password" class="register-form">

    <div class="register-form__field">
        <label for="old_password" class="register-form__label">
            Mot de passe actuel *
        </label>
        <password-toggle>
            <input
                type="password"
                id="old_password"
                name="old_password"
                autocomplete="current-password"
                required
                class="register-form__input"
            >
        </password-toggle>
        {% if errors.old_password is defined %}
            <p class="register-form__error">{{ errors.old_password }}</p>
        {% endif %}
    </div>

    <div class="register-form__field">
        <label for="new_password" class="register-form__label">
            Nouveau mot de passe *
            <span class="register-form__hint">
                (au moins 8 caractères, une lettre majuscule et un chiffre)
            </span>
        </label>
        <password-toggle>
            <input
                type="password"
                id="new_password"
                name="new_password"
                autocomplete="new-password"
                required
                class="register-form__input"
            >
        </password-toggle>
        {% if errors.new_password is defined %}
            <p class="register-form__error">{{ errors.new_password }}</p>
        {% endif %}
    </div>

    <div class="register-form__field">
        <label for="password_confirmation" class="register-form__label">
            Confirmer le nouveau mot de passe *
        </label>
        <password-toggle>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                required
                class="register-form__input"
            >
        </password-toggle>
        {% if errors.password_confirmation is defined %}
            <p class="register-form__error">{{ errors.password_confirmation }}</p>
        {% endif %}
    </div>

    <button type="submit" class="register-form__submit">
        Modifier le mot de passe
    </button>
</form>
{% endblock %}
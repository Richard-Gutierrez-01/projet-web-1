{% extends 'layouts/base.php' %}

{% block title %}Modifier le mot de passe{% endblock %}

{% block scripts %}
<script type="module" src="{{ asset }}/js/PasswordToggle.js"></script>
<script type="module" src="{{ asset }}/js/FormValidator.js"></script>
{% endblock %}

{% block main %}
<h1>Modifier le mot de passe</h1>

<form-validator>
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
                maxlength="64"
                class="register-form__input"
            >
        </password-toggle>
        {% if errors.old_password is defined %}
            <p class="register-form__error form-error" id="old_password-error">{{ errors.old_password }}</p>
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
                minlength="8"
                maxlength="64"
                pattern="(?=.*[A-Z])(?=.*[0-9]).+"
                data-pattern-message="Le mot de passe doit contenir au moins une majuscule et un chiffre."
                class="register-form__input"
            >
        </password-toggle>
        {% if errors.new_password is defined %}
            <p class="register-form__error form-error" id="new_password-error">{{ errors.new_password }}</p>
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
                maxlength="64"
                data-confirm="new_password"
                class="register-form__input"
            >
        </password-toggle>
        {% if errors.password_confirmation is defined %}
            <p class="register-form__error form-error" id="password_confirmation-error">{{ errors.password_confirmation }}</p>
        {% endif %}
    </div>

    <button type="submit" class="register-form__submit">
        Modifier le mot de passe
    </button>
</form>
</form-validator>
{% endblock %}
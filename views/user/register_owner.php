{% extends 'layouts/base.php' %}

{% block title %}Créer un compte propriétaire{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/PasswordToggle.js"></script>
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
    <script type="module" src="{{ asset }}/js/password.js"></script>
{% endblock %}

{% block main %}
<h1>Créer un compte propriétaire</h1>

<form-validator>
<form method="post" action="{{ base }}/register/owner" class="register-form">

    {% if errors.message is defined %}
        <ul><li>{{ errors.message }}</li></ul>
    {% endif %}

    <div class="register-form__field">
        <label for="email" class="register-form__label">Courriel *</label>
        <input type="email" id="email" name="email" value="{{ user.email }}"
               autocomplete="email" required maxlength="100" class="register-form__input">
        {% if errors.email is defined %}<p class="register-form__error form-error" id="email-error">{{ errors.email }}</p>{% endif %}
    </div>

    <div class="register-form__field">
        <label for="first_name" class="register-form__label">Prénom *</label>
        <input type="text" id="first_name" name="first_name" value="{{ user.first_name }}"
               autocomplete="given-name" required maxlength="50" class="register-form__input">
        {% if errors.first_name is defined %}<p class="register-form__error form-error" id="first_name-error">{{ errors.first_name }}</p>{% endif %}
    </div>

    <div class="register-form__field">
        <label for="last_name" class="register-form__label">Nom *</label>
        <input type="text" id="last_name" name="last_name" value="{{ user.last_name }}"
               autocomplete="family-name" required maxlength="50" class="register-form__input">
        {% if errors.last_name is defined %}<p class="register-form__error form-error" id="last_name-error">{{ errors.last_name }}</p>{% endif %}
    </div>

    <div class="register-form__field">
        <label for="password" class="register-form__label">
            Mot de passe *
            <span class="register-form__hint">(au moins 8 caractères, une lettre majuscule et un chiffre)</span>
        </label>
        <password-toggle>
            <input type="password" id="password" name="password"
                   autocomplete="new-password" required minlength="8" maxlength="64"
                   pattern="(?=.*[A-Z])(?=.*[0-9]).+"
                   data-pattern-message="Le mot de passe doit contenir au moins une majuscule et un chiffre."
                   data-check-url="{{ base }}/api/account/password/validate"
                   class="register-form__input">
        </password-toggle>
        {% if errors.password is defined %}<p class="register-form__error form-error" id="password-error">{{ errors.password }}</p>{% endif %}
    </div>

    <div class="register-form__field">
        <label for="password_confirmation" class="register-form__label">Confirmer le mot de passe *</label>
        <password-toggle>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   autocomplete="new-password" required data-confirm="password"
                   class="register-form__input">
        </password-toggle>
        {% if errors.password_confirmation is defined %}<p class="register-form__error form-error" id="password_confirmation-error">{{ errors.password_confirmation }}</p>{% endif %}
    </div>

    <button type="submit" class="register-form__submit">Créer le compte propriétaire</button>
</form>
</form-validator>
{% endblock %}
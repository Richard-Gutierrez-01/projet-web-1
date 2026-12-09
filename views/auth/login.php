{% extends 'layouts/base.php' %}

{% block title %}Se connecter{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/PasswordToggle.js"></script>
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
{% endblock %}

{% block main %}
<h1>Se connecter</h1>

<form-validator>
<form method="post" action="{{ base }}/login" class="login-form">

    {% if errors.message is defined %}
        <ul><li class="form-error">{{ errors.message }}</li></ul>
    {% endif %}

    <div class="login-form__field">
        <label for="email" class="login-form__label">Courriel *</label>
        <input
            type="email"
            id="email"
            name="email"
            value="{{ user.email }}"
            autocomplete="email"
            required
            class="login-form__input"
        >
        {% if errors.email is defined %}<p class="form-error" id="email-error">{{ errors.email }}</p>{% endif %}
    </div>

    <div class="login-form__field">
        <label for="password" class="login-form__label">Mot de passe *</label>
        <password-toggle>
        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
            class="login-form__input"
        >
        </password-toggle>
        {% if errors.password is defined %}<p class="form-error" id="password-error">{{ errors.password }}</p>{% endif %}
    </div>

    <button type="submit" class="login-form__submit">Se connecter</button>
</form>
</form-validator>
{% endblock %}
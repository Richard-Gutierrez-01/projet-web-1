{% extends 'layouts/base.php' %}

{% block title %}Écrire un avis - {{ shop.name }}{% endblock %}

{% block main %}
<h1>Écrire un avis sur {{ shop.name }}</h1>

<form method="post" action="{{ base }}/reviews/create" class="register-form">
    <input type="hidden" name="shop_id" value="{{ shop.id }}">

    {% if errors.message is defined %}
        <p class="register-form__error">{{ errors.message }}</p>
    {% endif %}

    <div class="register-form__field">
        <label for="rating" class="register-form__label">Note *</label>

        <select
            id="rating"
            name="rating"
            required
            class="register-form__input"
        >
            <option value="">Choisir une note</option>
            <option value="1" {% if form.rating == 1 %}selected{% endif %}>1/5</option>
            <option value="2" {% if form.rating == 2 %}selected{% endif %}>2/5</option>
            <option value="3" {% if form.rating == 3 %}selected{% endif %}>3/5</option>
            <option value="4" {% if form.rating == 4 %}selected{% endif %}>4/5</option>
            <option value="5" {% if form.rating == 5 %}selected{% endif %}>5/5</option>
        </select>

        {% if errors.rating is defined %}
            <p class="register-form__error">{{ errors.rating }}</p>
        {% endif %}
    </div>

    <div class="register-form__field">
        <label for="text" class="register-form__label">Ton avis *</label>

        <textarea
            id="text"
            name="text"
            maxlength="2000"
            required
            class="register-form__input"
        >{{ form.text }}</textarea>

        {% if errors.text is defined %}
            <p class="register-form__error">{{ errors.text }}</p>
        {% endif %}
    </div>

    <button type="submit" class="register-form__submit">
        Publier mon avis
    </button>
</form>
{% endblock %}
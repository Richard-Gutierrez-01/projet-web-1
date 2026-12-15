{% extends 'layouts/base.php' %}

{% block title %}Ajouter une crèmerie{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
    <script type="module" src="{{ asset }}/js/cities.js"></script>
    <script type="module" src="{{ asset }}/js/shop-images.js"></script>
{% endblock %}

{% block main %}
<h1 class="ajout_creme">Ajouter une crèmerie</h1>

<form-validator>
<form method="post" action="{{ base }}/shops/create" class="formulaire_creme" data-base-url="{{ base }}">

    {{ include('partials/shop_fields.php') }}

    <button type="submit" class="btn_form">Ajouter la crèmerie</button>
</form>
</form-validator>
{% endblock %}
{% extends 'layouts/base.php' %}

{% block title %}Ajouter une crèmerie{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
    {# À IMPLÉMENTER : villes selon la province  et images dynamiques  #}
{% endblock %}

{% block main %}
<h1 class="ajout_creme">Ajouter une crèmerie</h1>

<form-validator>
<form method="post" action="{{ base }}/shops/create" class="formulaire_creme">

    {{ include('partials/shop_fields.php') }}

    <button type="submit" class="btn_form">Ajouter la crèmerie</button>
</form>
</form-validator>
{% endblock %}
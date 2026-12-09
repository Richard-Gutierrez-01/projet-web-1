{% extends 'layouts/base.php' %}

{% block title %}Modifier {{ shop.name }}{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
    {# À IMPLÉMENTER (sprint 3) : villes selon la province et images dynamiques #}
{% endblock %}

{% block main %}
<h1 class="ajout_creme">Modifier la crèmerie</h1>

<form-validator>
<form method="post" action="{{ base }}/shops/edit?id={{ shop.id }}" class="formulaire_creme">

    {{ include('partials/shop_fields.php') }}

    <div class="form_buttons">
        <button type="submit" class="btn_form">Enregistrer les modifications</button>
        {# À IMPLÉMENTER: le bouton Désactiver la crèmerie #}
    </div>
</form>
</form-validator>
{% endblock %}
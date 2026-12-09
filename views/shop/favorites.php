{% extends 'layouts/base.php' %}

{% block title %}Mes favoris{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/favorite.js"></script>
{% endblock %}

{% block main %}
    <h1>Mes favoris</h1>

    {% include 'partials/shop_list.php' %}
{% endblock %}
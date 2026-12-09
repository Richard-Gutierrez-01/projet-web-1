{% extends 'layouts/base.php' %}

{% block title %}Mes crèmeries{% endblock %}

{% block main %}
<h1 class="titre_accueil">Mes crèmeries</h1>

{{ include('partials/shop_list.php') }}
{% endblock %}
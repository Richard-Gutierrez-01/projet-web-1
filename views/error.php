{% extends 'layouts/base.php' %}

{% block title %}Erreur{% endblock %}

{% block main %}
<img src="{{ asset }}/img/sad_ice_cream_v2.gif" alt="" class="error_image">
<div class="error_card">
    
    <h1 class="error_title">Oups !</h1>
    <p class="error_message">{{ message }}</p>

    <a href="{{ base }}/" class="error_btn">Retour à l'accueil</a>
</div>
{% endblock %}
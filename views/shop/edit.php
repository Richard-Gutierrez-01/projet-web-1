{% extends 'layouts/base.php' %}

{% block title %}Modifier {{ shop.name }}{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
    <script type="module" src="{{ asset }}/js/cities.js"></script>
    <script type="module" src="{{ asset }}/js/shop-images.js"></script>
{% endblock %}

{% block main %}
<h1 class="ajout_creme">Modifier la crèmerie</h1>

<form-validator>
<form method="post" action="{{ base }}/shops/edit?id={{ shop.id }}" class="formulaire_creme" data-base-url="{{ base }}">

    {{ include('partials/shop_fields.php') }}

    <div class="form_buttons">
        <button type="submit" class="btn_form">Enregistrer</button>
        {# Ouvre la fenêtre de confirmation (popover HTML, fonctionne sans JS) #}
        <button type="button" class="btn_delete" popovertarget="delete-confirm"> Désactiver</button>
    </div>
</form>
</form-validator>

{# Fenêtre de confirmation #}
<div id="delete-confirm" popover class="delete-popover">
    <p>La crèmerie ne sera plus visible sur le site. Seul l'administrateur pourra la réactiver.</p>
    <div class="delete-actions">
        {# form="delete-form" : ce bouton envoie le formulaire caché  #}
        <button type="submit" form="delete-form" class="btn_popover">Désactiver</button>
        <button type="button" popovertarget="delete-confirm" popovertargetaction="hide">Annuler</button>
    </div>
</div>

{# Formulaire caché : il est hors du formulaire principal, car on ne peut pas mettre un formulaire dans un autre #}
{# La route s'appelle « delete », mais la crèmerie est désactivée (is_active = 0) #}
<form method="post" action="{{ base }}/shops/delete?id={{ shop.id }}" id="delete-form" hidden></form>
{% endblock %}
{% extends 'layouts/base.php' %}

{% block title %}Supprimer le compte{% endblock %}

{% block main %}
<h1 class="account-delete_title">Supprimer le compte</h1>

<img
    src="{{ asset }}/img/sad_ice_cream_v2.gif"
    alt=""
    class="account-delete_image"
>

<div class="account-card account-delete_card">
    <p class="account-delete_warning">
        Cette action supprimera définitivement ton compte.
    </p>

    {% if errors.message is defined %}
        <p>{{ errors.message }}</p>
    {% endif %}

    <form method="post" action="{{ base }}/user/delete">
        <button type="submit" class="user-edit_btn-delete">
            Supprimer le compte
        </button>
    </form>
</div>
{% endblock %}
{% extends 'layouts/base.php' %}

{% block title %}Désactiver le compte{% endblock %}

{% block main %}
<h1 class="account-delete_title">Désactiver le compte</h1>

<img
    src="{{ asset }}/img/sad_ice_cream_v2.gif"
    alt=""
    class="account-delete_image"
>

<div class="account-card account-delete_card">
    {# le compte est désactivé, pas supprimé définitivement#}
    <p class="account-delete_warning">
        Ton compte sera désactivé et tu ne pourras plus te connecter. Pour le réactiver, tu devras contacter l'administrateur.
        {% if session.user_role == 'owner' %}
            Tes crèmeries seront aussi désactivées et ne seront plus visibles sur le site.
        {% endif %}
    </p>    

    {% if errors.message is defined %}
        <p>{{ errors.message }}</p>
    {% endif %}

    <form method="post" action="{{ base }}/user/delete">
        <button type="submit" class="user-edit_btn-delete">
            Désactiver le compte
        </button>
    </form>
</div>
{% endblock %}
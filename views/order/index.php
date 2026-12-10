{% extends 'layouts/base.php' %}

{% block title %}Mes commandes{% endblock %}

{% block main %}
<h1>Mes commandes</h1>

{% if orders is not empty %}
<ul class="orders">
    {% for order in orders %}
    <li>
        <article class="order-card">
            <div class="order-card__header">
                <h2 class="order-card__shop">{{ order.shop_name }}</h2>
                <p class="order-card__status">{{ order.status == 'annulee' ? 'Annulée' : 'Payée' }}</p>
            </div>

            <div class="order-card__body">
                {# dl = liste de paires « libellé : valeur » #}
                <dl class="order-card__info">
                    <div>
                        <dt>Commande</dt>
                        <dd>#{{ order.id }}</dd>
                    </div>
                    <div>
                        <dt>Date</dt>
                        <dd><time datetime="{{ order.created|date('Y-m-d') }}">{{ order.created|date('d/m/Y') }}</time></dd>
                    </div>
                    <div>
                        <dt>Total</dt>
                        <dd>{{ order.total|number_format(2, ',', ' ') }} $</dd>
                    </div>
                </dl>

                {# À IMPLÉMENTER : la page /user/orders/show #}
                <a href="{{ base }}/user/orders/show?id={{ order.id }}" class="order-card__btn">Voir le détail</a>
            </div>
        </article>
    </li>
    {% endfor %}
</ul>

{% else %}
<p class="orders__empty">Vous n'avez pas encore passé de commande.</p>
<a href="{{ base }}/" class="order-card__btn">Voir les crèmeries</a>
{% endif %}
{% endblock %}
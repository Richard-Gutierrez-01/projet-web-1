{% extends 'layouts/base.php' %}

{% block title %}Commande {{ order.order_number }}{% endblock %}

{% block main %}
<div class="order-detail">
    <h1>Détail de la commande</h1>

    {# En desktop sur une ligne ; en mobile, la crèmerie passe au-dessus et le tiret disparaît #}
    <p class="order-detail__meta">
        {# Une crèmerie désactivée garde son nom dans l'historique, mais sans lien (sa fiche n'existe plus) #}
        {% if order.shop_is_active %}
        <a href="{{ base }}/shops/show?id={{ order.shop_id }}" class="order-detail__shop">{{ order.shop_name }}</a>
        {% else %}
        <span class="order-detail__shop">{{ order.shop_name }}</span>
        {% endif %}
        <span class="order-detail__dash" aria-hidden="true">—</span>
        {{ order.order_number }} · <time datetime="{{ order.created|date('Y-m-d') }}">{{ order.created|date('d/m/Y') }}</time> · {{ order.status == 'annulee' ? 'Annulée' : 'Payée' }}
    </p>

    <table class="order-table">
        <thead>
            <tr>
                <th scope="col">Produits</th>
                <th scope="col" class="order-table__qty">Quantité</th>
                <th scope="col" class="order-table__price">Prix</th>
                <th scope="col">Sous-total</th>
            </tr>
        </thead>

        <tbody>
            {% for item in order.items %}
            <tr>
                <td>
                    {{ item.name }}
                    {# « quantite × prix » sous le nom : seulement en mobile, quand les colonnes Quantité et Prix sont cachées #}
                    <span class="order-table__unit">{{ item.quantity }} × {{ item.price|number_format(2, ',', ' ') }} $</span>
                </td>
                <td class="order-table__qty">{{ item.quantity }}</td>
                <td class="order-table__price">{{ item.price|number_format(2, ',', ' ') }} $</td>
                <td>{{ (item.price * item.quantity)|number_format(2, ',', ' ') }} $</td>
            </tr>
            {% endfor %}
        </tbody>

        <tfoot>
            <tr>
                <th scope="row" colspan="3">Total</th>
                <td>{{ order.total|number_format(2, ',', ' ') }} $</td>
            </tr>
        </tfoot>
    </table>

    <div class="order-detail__actions">
        <a href="{{ base }}/user/orders" class="order-detail__btn">Retour aux commandes</a>

        {# Annulation possible seulement si la commande est payée et a été passée il y a moins de 24 h #}
        {% if can_cancel %}
        <button type="button" class="order-detail__btn order-detail__btn--outline" popovertarget="cancel-confirm">Annuler la commande</button>
        {% endif %}
    </div>
</div>

{% if can_cancel %}
{# Fenêtre de confirmation (mêmes classes que celle de « Modifier la crèmerie », dans formulaire.css) #}
<div id="cancel-confirm" popover class="delete-popover delete-popover--wide">
    <p>Annuler la commande {{ order.order_number }} ? Cette action est définitive.</p>
    <div class="delete-actions">
        {# form="cancel-form" : ce bouton envoie le formulaire caché #}
        <button type="submit" form="cancel-form" class="btn_popover">Annuler la commande</button>
        <button type="button" popovertarget="cancel-confirm" popovertargetaction="hide">Garder la commande</button>
    </div>
</div>

{# Formulaire caché, envoyé par le bouton de la fenêtre de confirmation #}
<form method="post" action="{{ base }}/user/orders/cancel?id={{ order.id }}" id="cancel-form" hidden></form>
{% endif %}
{% endblock %}
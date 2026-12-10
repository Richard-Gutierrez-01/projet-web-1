{% extends 'layouts/base.php' %}

{% block title %}Mon panier{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/QuantityStepper.js"></script>
{% endblock %}

{% block main %}
<h1 class="cart__title">Mon panier</h1>

{% if cart.items is not empty %}

{# À IMPLÉMENTER (sprint 3) : la route /order/create et le recalcul des sous-totals #}
<form method="post" action="{{ base }}/order/create" class="cart">
    <input type="hidden" name="shop_id" value="{{ cart.shop.id }}">

    <table class="cart-table">
        {# Le titre du tableau : au-dessus en desktop, bandeau rose en mobile.  #}
        <caption class="cart-table__caption">
            <a href="{{ base }}/shops/show?id={{ cart.shop.id }}" class="cart-table__shop-link">{{ cart.shop.name }}</a>
        </caption>

        <thead>
            <tr>
                <th scope="col">Produits</th>
                <th scope="col">Quantité</th>
                <th scope="col">Prix</th>
                <th scope="col">Sous-total</th>
            </tr>
        </thead>

        <tbody>
            {% for item in cart.items %}
            <tr>
                <td class="cart-table__name">{{ item.name }}</td>
                <td class="cart-table__quantity">
                    {# Les boutons - et + fonctionnent grâce à QuantityStepper.js #}
                    <quantity-stepper class="cart-table__qty-group">
                        <button type="button" class="shop-menu__qty-btn" aria-label="Retirer un {{ item.name }}">-</button>
                        <input type="number" class="cart-table__qty"
                               name="quantities[{{ item.product_id }}]"
                               value="{{ item.quantity }}" min="0" max="99"
                               aria-label="Quantité de {{ item.name }}">
                        <button type="button" class="shop-menu__qty-btn shop-menu__qty-btn--plus" aria-label="Ajouter un {{ item.name }}">+</button>
                    </quantity-stepper>
                </td>
                {# « / unité » s'affiche seulement en mobile, quand il n'y a plus d'en-tête « Prix » #}
                <td class="cart-table__price">{{ item.price|number_format(2, ',', ' ') }} $<span class="cart-table__unit"> / unité</span></td>
                <td class="cart-table__subtotal">{{ (item.price * item.quantity)|number_format(2, ',', ' ') }} $</td>
            </tr>
            {% endfor %}
        </tbody>

        <tfoot>
            <tr>
                <th scope="row" colspan="3">Total</th>
                <td>{{ cart.total|number_format(2, ',', ' ') }} $</td>
            </tr>
        </tfoot>
    </table>

    <button type="submit" class="cart__order">Commander</button>
</form>

{% else %}
<p class="cart__empty">Votre panier est vide.</p>
<a href="{{ base }}/" class="cart__order">Voir les crèmeries</a>
{% endif %}
{% endblock %}
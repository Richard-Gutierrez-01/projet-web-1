{% extends 'layouts/base.php' %}

{% block title %}Mon panier{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/QuantityStepper.js"></script>
{% endblock %}

{% block main %}
<h1 class="cart__title">Mon panier</h1>

{% if cart.items is not empty %}

{# Par défaut, le formulaire met à jour les quantités (/cart/update).
   Le bouton Commander l'envoie plutôt à /order/create grâce à formaction. #}
<form method="post" action="{{ base }}/cart/update" class="cart">

    <table class="cart-table">
        {# Le titre du tableau : au-dessus en desktop, bandeau rose en mobile.  #}
        <caption class="cart-table__caption">
            <div class="cart-table__caption-row">
                <a href="{{ base }}/shops/show?id={{ cart.shop.id }}" class="cart-table__shop-link">{{ cart.shop.name }}</a>

                {# Ce bouton envoie le formulaire #cart-clear (plus bas) grâce à l'attribut form :
                   on ne peut pas mettre un formulaire dans un autre. #}
                <button type="submit" form="cart-clear" class="cart__clear">Vider le panier</button>
            </div>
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
                    {# Les boutons - et + fonctionnent grâce à QuantityStepper.js. 0 retire le produit. #}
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

    <div class="cart__actions">
        <button type="submit" class="cart__update">Mettre à jour le panier</button>
        {# À IMPLÉMENTER  : la route /order/create #}
        <button type="submit" class="cart__order" formaction="{{ base }}/order/create">Commander</button>
    </div>
</form>

{# Formulaire vide : envoyé par le bouton « Vider le panier » de la légende #}
<form method="post" action="{{ base }}/cart/delete" id="cart-clear"></form>

{% else %}
<p class="cart__empty">Votre panier est vide.</p>
<a href="{{ base }}/" class="cart__order">Voir les crèmeries</a>
{% endif %}
{% endblock %}
{% extends 'layouts/base.php' %}

{% block title %}Ajouter des produits{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/FormValidator.js"></script>
    <script type="module" src="{{ asset }}/js/ProductForm.js"></script>
{% endblock %}

{% block main %}
<h1 class="ajout_creme">Ajouter des produits</h1>

<form-validator>
<form method="post" action="{{ base }}/products/create" class="formulaire_creme product-form">
    <div class="product-form__shop">
        <label class="label_name" for="shop_id">Nom de la crèmerie *</label>
        <select class="select_province" name="shop_id" id="shop_id" required>
            <option value="">Sélectionnez une crèmerie</option>
            {% for shop in shops %}
                <option value="{{ shop.id }}" {% if shop_id == shop.id %}selected{% endif %}>
                    {{ shop.name }}
                </option>
            {% endfor %}
        </select>
        {% if errors.shop_id is defined %}
            <p class="form-error">{{ errors.shop_id }}</p>
        {% endif %}
    </div>

    <product-form min-items="1">
        <fieldset class="image-fields_creme product-fieldset">
            <legend class="legend_images">Produits</legend>

            <div class="product-fieldset__list">
                {% for item in items %}
                    {% set idx = loop.index0 %}
                    <div class="product-item">
                        <p class="product-item__title">Produit {{ loop.index }}{% if loop.first %} *{% endif %}</p>

                        <div class="product-item__row">
                            <label class="product-item__label" for="product-name-{{ idx }}">Nom du produit</label>
                            <input
                                type="text"
                                id="product-name-{{ idx }}"
                                name="products[{{ idx }}][name]"
                                maxlength="120"
                                value="{{ item.name }}"
                                {% if loop.first %}required{% endif %}
                            >
                            {% if errors.items[idx].name is defined %}
                                <p class="form-error">{{ errors.items[idx].name }}</p>
                            {% endif %}
                        </div>

                        <div class="product-item__row">
                            <label class="product-item__label" for="product-price-{{ idx }}">Prix</label>
                            <input
                                type="number"
                                id="product-price-{{ idx }}"
                                name="products[{{ idx }}][price]"
                                min="0"
                                max="999999.99"
                                step="0.01"
                                value="{{ item.price }}"
                                {% if loop.first %}required{% endif %}
                            >
                            {% if errors.items[idx].price is defined %}
                                <p class="form-error">{{ errors.items[idx].price }}</p>
                            {% endif %}
                        </div>

                        {% if not loop.first %}
                            <button type="button" class="btn-image_delete product-item__delete" data-remove-new>
                                Supprimer
                            </button>
                        {% endif %}
                    </div>
                {% endfor %}
            </div>

            <button type="submit" name="add_product" value="1" formnovalidate class="btn-image product-fieldset__add">
                Ajouter un autre produit
            </button>
        </fieldset>
    </product-form>

    <div class="form_buttons">
        <button type="submit" class="btn_form">Enregistrer</button>
    </div>
</form>
</form-validator>
{% endblock %}
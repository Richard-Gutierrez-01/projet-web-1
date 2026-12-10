{% extends 'layouts/base.php' %}

{% block title %}Ajouter des produits{% endblock %}

{% block main %}
<h1 class="ajout_creme">Ajouter des produits</h1>

<form method="post" action="{{ base }}/products/create" class="formulaire_creme product-form">
    <div class="product-form__shop">
        <label class="label_name" for="shop_id">Nom de la crèmerie *</label>
        <select id="shop_id" name="shop_id" class="select_province" required>
            <option value="">Choisir une de vos crèmeries</option>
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

    <fieldset class="image-fields_creme product-fieldset">
        <legend class="legend_images">Produits</legend>

        <div id="product-items" class="product-fieldset__list">
            {% for item in items %}
                {% set idx = loop.index0 %}
                <div class="product-item" data-index="{{ idx }}">
                    <p class="product-item__title">Produit {{ loop.index }}{% if loop.first %} *{% endif %}</p>

                    <div class="product-item__row">
                        <label class="product-item__label" for="product-name-{{ idx }}">Nom du produit</label>
                        <input
                            type="text"
                            id="product-name-{{ idx }}"
                            name="products[{{ idx }}][name]"
                            maxlength="120"
                            {% if loop.first %}required{% endif %}
                            value="{{ item.name }}"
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
                            {% if loop.first %}required{% endif %}
                            value="{{ item.price }}"
                        >
                        {% if errors.items[idx].price is defined %}
                            <p class="form-error">{{ errors.items[idx].price }}</p>
                        {% endif %}
                    </div>
                </div>
            {% endfor %}
        </div>

        <button type="button" class="btn-image product-fieldset__add" id="add-product-btn">
            Ajouter un autre produit
        </button>
    </fieldset>

    <div class="form_buttons">
        <button type="submit" class="btn_form">Enregistrer le menu</button>
    </div>
</form>

<script>
document.getElementById('add-product-btn')?.addEventListener('click', () => {
    const list = document.getElementById('product-items');
    if (!list) return;
    const index = list.querySelectorAll('.product-item').length;
    const num = index + 1;

    const item = document.createElement('div');
    item.className = 'product-item';
    item.dataset.index = String(index);
    item.innerHTML = `
        <p class="product-item__title">Produit ${num}</p>
        <div class="product-item__row">
            <label class="product-item__label" for="product-name-${index}">Nom du produit</label>
            <input type="text" id="product-name-${index}" name="products[${index}][name]" maxlength="120">
        </div>
        <div class="product-item__row">
            <label class="product-item__label" for="product-price-${index}">Prix</label>
            <input type="number" id="product-price-${index}" name="products[${index}][price]" min="0" max="999999.99" step="0.01">
        </div>
    `;
    list.appendChild(item);
});
</script>
{% endblock %}
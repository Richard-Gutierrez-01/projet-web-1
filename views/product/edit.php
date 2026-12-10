{% extends 'layouts/base.php' %}

{% block title %}Modifier les produits - {{ shop.name }}{% endblock %}

{% block main %}
<h1 class="ajout_creme">Modifier les produits</h1>

<form method="post" action="{{ base }}/products/edit?shop_id={{ shop.id }}" class="formulaire_creme product-form">
    <div class="product-form__shop">
        <label class="label_name" for="shop_selector">Nom de la crèmerie *</label>
        <select
            id="shop_selector"
            class="select_province"
            onchange="if (this.value) window.location.href = '{{ base }}/products/edit?shop_id=' + encodeURIComponent(this.value);"
        >
            {% for s in shops %}
                <option value="{{ s.id }}" {% if s.id == shop.id %}selected{% endif %}>
                    {{ s.name }}
                </option>
            {% endfor %}
        </select>
    </div>

    <fieldset class="image-fields_creme product-fieldset">
        <legend class="legend_images">Produits</legend>

        <div id="product-items" class="product-fieldset__list">
            {% if items is not empty %}
                {% for item in items %}
                    {% set idx = loop.index0 %}
                    <div class="product-item" data-index="{{ idx }}">
                        {% if item.id is defined and item.id %}
                            <input type="hidden" name="products[{{ idx }}][id]" value="{{ item.id }}">
                        {% endif %}

                        <p class="product-item__title">Produit {{ loop.index }}{% if loop.first %} *{% endif %}</p>

                        <div class="product-item__row">
                            <label class="product-item__label" for="product-name-{{ idx }}">Nom du produit</label>
                            <input
                                type="text"
                                id="product-name-{{ idx }}"
                                name="products[{{ idx }}][name]"
                                maxlength="120"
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
                                value="{{ item.price }}"
                            >
                            {% if errors.items[idx].price is defined %}
                                <p class="form-error">{{ errors.items[idx].price }}</p>
                            {% endif %}
                        </div>

                        {% if item.id is defined and item.id %}
                            <button
                                type="submit"
                                form="delete-product-form-{{ item.id }}"
                                class="btn-image_delete product-item__delete"
                            >
                                Supprimer
                            </button>
                        {% endif %}
                    </div>
                {% endfor %}
            {% else %}
                <p class="product-item__empty">Aucun produit actif dans ce menu.</p>
            {% endif %}
        </div>

        <button type="button" class="btn-image product-fieldset__add" id="add-product-btn">
            Ajouter un autre produit
        </button>
    </fieldset>

    <div class="form_buttons">
        <button type="submit" class="btn_form">Enregistrer</button>
        {% if items is not empty %}
            <button type="button" class="btn_delete" popovertarget="delete-menu-confirm">
                Supprimer le menu
            </button>
        {% endif %}
    </div>
</form>

{% for item in items %}
    {% if item.id is defined and item.id %}
        <form method="post" action="{{ base }}/products/delete" id="delete-product-form-{{ item.id }}" hidden>
            <input type="hidden" name="id" value="{{ item.id }}">
        </form>
    {% endif %}
{% endfor %}

<div id="delete-menu-confirm" popover class="delete-popover">
    <p>Voulez-vous supprimer tout le menu de {{ shop.name }}? Les produits liés à des commandes seront désactivés afin de préserver l'historique.</p>

    <div class="delete-actions">
        <button type="submit" form="delete-menu-form" class="btn_popover">
            Confirmer
        </button>
        <button type="button" popovertarget="delete-menu-confirm" popovertargetaction="hide">
            Annuler
        </button>
    </div>
</div>

<form method="post" action="{{ base }}/products/delete" id="delete-menu-form" hidden>
    <input type="hidden" name="shop_id" value="{{ shop.id }}">
</form>

<script>
document.getElementById('add-product-btn')?.addEventListener('click', () => {
    const list = document.getElementById('product-items');
    if (!list) return;
    const emptyMsg = list.querySelector('.product-item__empty');
    if (emptyMsg) emptyMsg.remove();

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
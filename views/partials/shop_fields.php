{# Champs du formulaire d'une crèmerie (ajout et modification) #}

{% if errors.message is defined %}
    <ul><li>{{ errors.message }}</li></ul>
{% endif %}

<div class="form_name">
    <label class="label_name" for="name">Nom *</label>
    <input type="text" id="name" name="name" class="input_name"
           value="{{ form.name }}" required maxlength="120">
    {% if errors.name is defined %}<p class="form-error" id="name-error">{{ errors.name }}</p>{% endif %}
</div>

<div class="form_description">
    <label class="label_description" for="description">Description</label>
    <textarea id="description" name="description" class="input_description"
              rows="8" maxlength="1000">{{ form.description }}</textarea>
    {% if errors.description is defined %}<p class="form-error" id="description-error">{{ errors.description }}</p>{% endif %}
</div>

<div class="form_address">
    <label class="label_address" for="street_address">Adresse *</label>
    <input type="text" id="street_address" name="street_address" class="input_address"
           value="{{ form.street_address }}" required maxlength="255">
    {% if errors.street_address is defined %}<p class="form-error" id="street_address-error">{{ errors.street_address }}</p>{% endif %}
</div>

<div class="form_province">
    <label class="label_province" for="province">Province *</label>
    <select id="province" name="province_id" class="select_province" required>
        <option value="">Choisir une province</option>
        {% for province in provinces %}
            <option value="{{ province.id }}" {% if form.province_id == province.id %}selected{% endif %}>
                {{ province.name }}
            </option>
        {% endfor %}
    </select>
    {% if errors.province_id is defined %}<p class="form-error" id="province-error">{{ errors.province_id }}</p>{% endif %}
</div>

{# Sans JS : toutes les villes, regroupées par province #}
<div class="form_city">
    <label class="label_city" for="city">Ville *</label>
    <select id="city" name="city_id" class="select_city" required>
        <option value="">Choisir une ville</option>
        {% for province in provinces %}
            <optgroup label="{{ province.name }}">
                {% for city in cities|filter(city => city.province_id == province.id) %}
                    <option value="{{ city.id }}" {% if form.city_id == city.id %}selected{% endif %}>
                        {{ city.name }}
                    </option>
                {% endfor %}
            </optgroup>
        {% endfor %}
    </select>
    {% if errors.city_id is defined %}<p class="form-error" id="city-error">{{ errors.city_id }}</p>{% endif %}
</div>

<div class="form_address">
    <label class="label_address" for="postal_code">Code postal *</label>
    <input type="text" id="postal_code" name="postal_code" class="input_address"
           value="{{ form.postal_code }}" required maxlength="7"
           pattern="[A-Za-z][0-9][A-Za-z] ?[0-9][A-Za-z][0-9]"
           data-pattern-message="Entrez un code postal valide (ex. : H1V 2S7)."
           placeholder="H1V 2S7">
    {% if errors.postal_code is defined %}<p class="form-error" id="postal_code-error">{{ errors.postal_code }}</p>{% endif %}
</div>

{# Sans JS : les trois champs d'image sont visibles #}
<fieldset class="image-fields_creme">
    <legend class="legend_images">Images</legend>

    <div class="obligatory_image">
        <h2 class="number_image">Image 1 *</h2>

        <label class="label_url" for="image1_url">URL</label>
        <input type="url" id="image1_url" name="image1_url" class="input_url"
               value="{{ form.image1_url }}" maxlength="500" required>
        {% if errors.image1_url is defined %}<p class="form-error" id="image1_url-error">{{ errors.image1_url }}</p>{% endif %}

        <label class="label_caption" for="image1_caption">Légende</label>
        <input type="text" id="image1_caption" name="image1_caption" class="input_caption"
               value="{{ form.image1_caption }}" maxlength="255" required>
        {% if errors.image1_caption is defined %}<p class="form-error" id="image1_caption-error">{{ errors.image1_caption }}</p>{% endif %}
    </div>

    <div class="not-obligatory_image">
        <h2 class="number_image">Image 2</h2>

        <label class="label_url" for="image2_url">URL</label>
        <input type="url" id="image2_url" name="image2_url" class="input_url"
               value="{{ form.image2_url }}" maxlength="500">
        {% if errors.image2_url is defined %}<p class="form-error" id="image2_url-error">{{ errors.image2_url }}</p>{% endif %}

        <label class="label_caption" for="image2_caption">Légende</label>
        <input type="text" id="image2_caption" name="image2_caption" class="input_caption"
               value="{{ form.image2_caption }}" maxlength="255">
        {% if errors.image2_caption is defined %}<p class="form-error" id="image2_caption-error">{{ errors.image2_caption }}</p>{% endif %}
    </div>

    <div class="not-obligatory_image">
        <h2 class="number_image">Image 3</h2>

        <label class="label_url" for="image3_url">URL</label>
        <input type="url" id="image3_url" name="image3_url" class="input_url"
               value="{{ form.image3_url }}" maxlength="500">
        {% if errors.image3_url is defined %}<p class="form-error" id="image3_url-error">{{ errors.image3_url }}</p>{% endif %}

        <label class="label_caption" for="image3_caption">Légende</label>
        <input type="text" id="image3_caption" name="image3_caption" class="input_caption"
               value="{{ form.image3_caption }}" maxlength="255">
        {% if errors.image3_caption is defined %}<p class="form-error" id="image3_caption-error">{{ errors.image3_caption }}</p>{% endif %}
    </div>
</fieldset>

<legend class="legend_categories">Catégories (au moins une)</legend>
<fieldset class="category-fields_creme">
    {% for category in categories %}
        <div>
            <input type="checkbox" id="category-{{ category.id }}" name="categories[]"
                   class="input_checkbox" value="{{ category.id }}"
                   {% if category.id in form.categories|default([]) %}checked{% endif %}>
            <label class="label_category" for="category-{{ category.id }}">{{ category.name }}</label>
        </div>
    {% endfor %}
</fieldset>
{% if errors.categories is defined %}<p class="form-error" id="categories-error">{{ errors.categories }}</p>{% endif %}
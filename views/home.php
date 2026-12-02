{% extends 'layouts/base.php' %}

{% block title %}Crèmeries{% endblock %}

{% block scripts %}
<script type="module" src="{{ asset }}/js/SearchHistory.js"></script>
    {# À IMPLÉMENTER PLUS TARD (sprint 2) : recherche en direct avec l'API <script type="module" src="{{ asset }}/js/live-search.js"></script> #}
{% endblock %}

{% block main %}
<live-search src="{{ base }}/api/shops">
    <form method="get" action="{{ base }}/" role="search">
        <div class="search-bar">
            <div class="search-field">
                <label for="search">Recherche</label>
                <search-history>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="{{ form.search }}"
                        placeholder="Rechercher une crèmerie"
                        autocomplete="off"
                    >
                </search-history>
                <button type="submit" class="search-submit" aria-label="Lancer la recherche">
                    <img src="{{ asset }}/img/search-icon.svg" alt="">
                </button>
            </div>
            <button type="button" popovertarget="filters">Filtres
                <img src="{{ asset }}/img/filtre-icon.svg" alt="">
            </button>
        </div>

        <div id="filters" popover>
            <div class="filters-header">
                <h2>Filtres</h2>
                <button type="button" popovertarget="filters" popovertargetaction="hide"
                    aria-label="Fermer les filtres">
                    <img src="{{ asset }}/img/close-icon.svg" alt="">
                </button>
            </div>

            <div>
                <label for="city">Ville</label>
                <select id="city" name="city_id">
                    <option value="">Toutes les villes</option>
                    {% for city in cities %}
                        <option
                            value="{{ city.id }}"
                            {% if form.city_id == city.id %}selected{% endif %}
                        >
                            {{ city.name }}
                        </option>
                    {% endfor %}
                </select>
            </div>

            <fieldset>
                <legend>Catégories</legend>
                <div class="filters-categories">
                {% for category in categories %}
                    <div>
                        <input
                            type="checkbox"
                            id="category-{{ category.id }}"
                            name="categories[]"
                            value="{{ category.id }}"
                            {% if category.id in form.categories %}checked{% endif %}
                        >
                        <label for="category-{{ category.id }}">{{ category.name }}</label>
                    </div>
                {% endfor %}
                </div>
            </fieldset>

            <div>
                <label for="sort">Trier par</label>
                <select id="sort" name="sort">
                    <option value="name" {% if form.sort == 'name' %}selected{% endif %}>
                        Nom (A à Z)
                    </option>
                    <option value="rating" {% if form.sort == 'rating' %}selected{% endif %}>
                        Note (plus élevée d'abord)
                    </option>
                    <option value="newest" {% if form.sort == 'newest' %}selected{% endif %}>
                        Date d'ajout (plus récente d'abord)
                    </option>
                </select>
            </div>

            <div class="filters-actions">
                <button type="submit">Appliquer</button>
                <a href="{{ base }}/">Effacer</a>
            </div>
        </div>
    </form>

    <h1 class="titre_accueil">Crèmeries</h1>

    <div id="shop-results">
        {{ include('partials/shop_list.php') }}
    </div>

    {# À IMPLÉMENTER PLUS TARD : modèle de carte pour la recherche en direct
       Équivalent de 
       {{ template "shop-card-template" }}
       {{ include('partials/shop_card_template.php') }} #}
</live-search>
{% endblock %}
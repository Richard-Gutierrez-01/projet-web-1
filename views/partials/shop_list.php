{% if shops is not empty %}
    <p class="nombre_cremerie">{{ shops|length }} crèmerie(s)</p>
    <ol class="liste_creme">
        {% for shop in shops %}
            <li>
                <article class="article_creme">
                    {% if shop.image_url %}
                        <figure class="image_creme">

{# À CRÉER PLUS TARD : la page détail d'une crèmerie #}

                            <a href="{{ base }}/shops/show?id={{ shop.id }}">
                                <img src="{{ shop.image_url }}" alt="{{ shop.image_caption }}" loading="lazy">
                            </a>
                            <figcaption>{{ shop.image_caption }}</figcaption>
                        </figure>
                    {% endif %}

                    <h2><a href="{{ base }}/shops/show?id={{ shop.id }}">{{ shop.name }}</a></h2>

                    {{ include('partials/shop_address.php') }}

                    {% if shop.average_rating > 0 %}
                        <p class="note">Note moyenne : {{ shop.average_rating|number_format(1) }}/5</p>
                    {% endif %}

                    {% if shop.categories is not empty %}
                        <ul class="categories_creme">
                            {% for category in shop.categories %}
                                <li class="type_creme">
                                    <svg class="icone_creme" aria-hidden="true"><use href="{{ asset }}/img/{{ category.icon }}#icone"></use></svg>
                                    {{ category.name }}
                                </li>
                            {% endfor %}
                        </ul>
                    {% endif %}

                    {% if shop.description %}
                        <p class="description">{{ shop.description }}</p>
                    {% endif %}
                </article>
            </li>
        {% endfor %}
    </ol>
{% else %}
    <p class="none_creme">Aucune crèmerie trouvée.</p>
{% endif %}
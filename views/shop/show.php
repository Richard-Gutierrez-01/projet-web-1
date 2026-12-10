{% extends 'layouts/base.php' %}

{% block title %}{{ shop.name }}{% endblock %}

{% block scripts %}
    <script type="module" src="{{ asset }}/js/reviews.js"></script>
    <script type="module" src="{{ asset }}/js/favorite.js"></script>
    <script type="module" src="{{ asset }}/js/QuantityStepper.js"></script>
{% endblock %}

{% block main %}
<favorite-toggle>
    <div class="container container__messages favorite-message"
         role="status"
         aria-live="polite"></div>

<article class="shop-page">
    <div class="shop-page__header">
        <h1>{{ shop.name }}</h1>
    </div>

    <div class="shop-page__side">
        <section class="shop-details">
            <h2 class="shop-details__title">Détails</h2>

            <div class="shop-details__item">
                <h3 class="shop-details__label">Adresse :</h3>
                {{ include('partials/shop_address.php') }}
            </div>

            {% if shop.description %}
            <div class="shop-details__item">
                <h3 class="shop-details__label">Description :</h3>
                <p>{{ shop.description }}</p>
            </div>
            {% endif %}

            {% if categories is not empty %}
            <div class="shop-details__item">
                <h3 class="shop-details__label">Catégories :</h3>
                <ul class="shop-details__categories">
                    {% for category in categories %}
                    <li class="shop-details__category">
                        <svg class="shop-details__icon" aria-hidden="true"><use href="{{ asset }}/img/{{ category.icon }}#icone"></use></svg>
                        {{ category.name }}
                    </li>
                    {% endfor %}
                </ul>
            </div>
            {% endif %}
        </section>

        
        {% if not guest %}
        <div class="shop-actions">
            {% if session.user_id == shop.owner_user_id %}
            <a href="{{ base }}/shops/edit?id={{ shop.id }}" class="shop-actions__btn">Modifier la crèmerie</a>
            {% endif %}

            {% if session.user_role == 'client' %}
            <form
                class="shop-actions__form"
                method="post"
                action="{{ base }}/api/favorites/{{ is_favorite ? 'delete' : 'store' }}"
                data-favorite-form
            >
                <input type="hidden" name="shop_id" value="{{ shop.id }}">
                <button type="submit" class="shop-actions__btn">
                    {{ is_favorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}
                </button>
            </form>
            {% endif %}
        </div>
        {% endif %}
    </div>

    <div class="shop-page__content">


        <section class="shop-menu">
            <div class="shop-menu__frame">
                <h2 class="shop-menu__title">Menu</h2>

                {% if products is not empty %}
                {# À IMPLÉMENTER (sprint 3) : la route /order/create #}
                <form method="post" action="{{ base }}/order/create">
                    <input type="hidden" name="shop_id" value="{{ shop.id }}">

                    <ul class="shop-menu__list">
                        {% for product in products %}
                        <li class="shop-menu__item">
                            <p class="shop-menu__name">{{ product.name }}</p>
                            <p class="shop-menu__price">{{ product.price|number_format(2, ',', ' ') }} $</p>

                            {% if session.user_role == 'client' %}
                            {# Les boutons - et + fonctionnent grâce à QuantityStepper.js #}
                            <quantity-stepper class="shop-menu__quantity">
                                <button type="button" class="shop-menu__qty-btn" aria-label="Retirer un {{ product.name }}">-</button>
                                <input type="number" class="shop-menu__qty"
                                       name="quantities[{{ product.id }}]"
                                       value="0" min="0" max="99"
                                       aria-label="Quantité de {{ product.name }}">
                                <button type="button" class="shop-menu__qty-btn shop-menu__qty-btn--plus" aria-label="Ajouter un {{ product.name }}">+</button>
                            </quantity-stepper>
                            {% endif %}
                        </li>
                        {% endfor %}
                    </ul>

                    {% if session.user_role == 'client' %}
                    <button type="submit" class="shop-menu__order">Commander</button>
                    {% endif %}

                </form>
                {% else %}
                <p>Aucun produit pour le moment.</p>
                {% endif %}

                {% if session.user_id == shop.owner_user_id %}
                <a href="{{ base }}/products/edit?shop_id={{ shop.id }}" class="shop-menu__order">
                    Modifier le menu
                </a>
                {% endif %}
            </div>
        </section>


        {% if images is not empty %}
        <section class="shop-photos">
            <div class="shop-photos__frame">
                <h2 class="shop-photos__title">Photos</h2>
                <ul class="shop-photos__list">
                    {% for image in images %}
                    <li>
                        <figure class="shop-photos__figure">
                            <img class="shop-photos__img" src="{{ image.url }}" alt="{{ image.caption }}" loading="lazy">
                            <figcaption class="shop-photos__caption">{{ image.caption }}</figcaption>
                        </figure>
                    </li>
                    {% endfor %}
                </ul>
            </div>
        </section>
        {% endif %}

        <div class="shop-page__reviews">
            <section class="section_review">
                <div class="frame-review">
                    <div class="info_review">
                        <h2 class="titre_review">Avis</h2>
                        {% if reviews is not empty %}
                        <p class="note note_review">Note moyenne : {{ shop.average_rating|number_format(1) }}/5</p>
                        {% endif %}
                    </div>

                    {% if reviews is not empty %}
                    <ol class="liste_review">
                        {% for review in reviews %}
                        <li>
                            <article class="article_review">
                                <div class="header_review">
                                    <p class="author_review">{{ review.author_first_name }}</p>
                                    <p class="author_note">{{ review.rating }}/5</p>
                                </div>
                                <time datetime="{{ review.created|date('Y-m-d') }}" class="time_review">
                                    {{ review.created|date('d/m/Y à H:i') }}
                                </time>
                                <p class="commentary_review">{{ review.text }}</p>
                            </article>
                        </li>
                        {% endfor %}
                    </ol>
                    {% else %}
                    <p class="no-review">Aucun avis pour le moment.</p>
                    {% endif %}

                    {% if session.user_role == 'client' %}
                    <a href="{{ base }}/reviews/create?shop_id={{ shop.id }}" class="btn_review">Écrire un avis</a>
                    {% endif %}
                </div>
            </section>
        </div>
    </div>
</article>
</favorite-toggle>
{% endblock %}
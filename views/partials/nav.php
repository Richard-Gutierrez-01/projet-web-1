{# Navigation principale (équivalent de nav.gotmpl)
   guest = true si personne n'est connecté (défini dans View.php) #}

{# ===== Navigation bureau ===== #}
<nav{% if not guest %} class="nav-authenticated"{% endif %}>
    {% if not guest %}
        {% if session.user_role == 'client' %}
            <ul class="nav-links">
                <li><a href="{{ base }}/shops/favorites">Mes favoris</a></li>
                <li><a href="{{ base }}/user/orders">Mes commandes</a></li>
            </ul>
        {%elseif session.user_role == 'owner' %}
            <ul class="nav-links">
                <li><a href="{{ base }}/shops/create">Ajouter une crèmerie</a></li>
                <li><a href="{{ base }}/products/create">Ajouter des produits</a></li>
                <li><a href="{{ base }}/shops/owned">Mes crèmeries</a></li>
            </ul>

        {% else %}
            {# Menu de l'administrateur #}
                <ul class="nav-links">
                    <li><a href="{{ base }}/admin/shops">Les crèmeries</a></li>
                    <li><a href="{{ base }}/admin/users">Les comptes</a></li>
                </ul>
        {% endif %}

        <a href="{{ base }}/" class="logo-light"><img src="{{ asset }}/img/logo-light.svg" alt="Cône"></a>
        <a href="{{ base }}/" class="logo-dark"><img src="{{ asset }}/img/logo-dark.svg" alt="Cône"></a>

        <ul class="nav-account theme-slot">
            <li class="btn">
                <a href="{{ base }}/user">
                    {% if session.user_role == 'owner' %}
                         Mon Compte propriétaire
                    {% elseif session.user_role == 'admin' %}
                        Mon Compte administrateur
                    {% else %}
                        Mon Compte client
                    {% endif %}
                </a>
            </li>
            <li class="btn">
                <form method="post" action="{{ base }}/logout">
                    <button type="submit">Se déconnecter</button>
                </form>
            </li>
            {# Panier : seulement pour les clients. nav.js ajoute le bouton du thème juste après #}
            {% if session.user_role == 'client' %}
                <li class="nav-cart">
                    <a href="{{ base }}/cart" class="theme-mode" aria-label="Panier">
                        <img src="{{ asset }}/img/cart-icon.svg" alt="" class="cart-light">
                        <img src="{{ asset }}/img/cart-icon-dark.svg" alt="" class="cart-dark">
                    </a>
                </li>
            {% endif %}
        </ul>
    {% else %}
        <a href="{{ base }}/" class="logo-light"><img src="{{ asset }}/img/logo-light.svg" alt="Cône"></a>
        <a href="{{ base }}/" class="logo-dark"><img src="{{ asset }}/img/logo-dark.svg" alt="Cône"></a>

        <ul class="nav-account theme-slot">
            <li class="btn"><a href="{{ base }}/login">Se connecter</a></li>
            <li class="btn"><a href="{{ base }}/register/client">Créer un compte client</a></li>
            <li class="btn"><a href="{{ base }}/register/owner">Créer un compte propriétaire</a></li>
        </ul>
    {% endif %}
</nav>

{# ===== Navigation mobile (menu en popover) ===== #}
<nav class="mobile{% if not guest %} nav-authenticated{% endif %}">
    <button type="button" class="nav-toggle" popovertarget="mobile-menu" aria-label="Menu">
        <img src="{{ asset }}/img/menu-burger-light.svg" alt="" class="menu-burger-light">
        <img src="{{ asset }}/img/menu-burger-dark.svg" alt="" class="menu-burger-dark">
        <img src="{{ asset }}/img/close-icon.svg" alt="" class="close-icon">
    </button>

    <a href="{{ base }}/" class="logo-light"><img src="{{ asset }}/img/logo-light.svg" alt="Cône"></a>
    <a href="{{ base }}/" class="logo-dark"><img src="{{ asset }}/img/logo-dark.svg" alt="Cône"></a>

    {# nav.js ajoute le bouton du thème à la fin de cette div, donc après le panier #}
    <div class="theme-slot">
        {% if not guest and session.user_role == 'client' %}
            <a href="{{ base }}/cart" class="theme-mode" aria-label="Panier">
                <img src="{{ asset }}/img/cart-icon.svg" alt="" class="cart-light">
                <img src="{{ asset }}/img/cart-icon-dark.svg" alt="" class="cart-dark">
            </a>
        {% endif %}
    </div>

    <div class="mobile-menu" id="mobile-menu" popover>
        {% if not guest %}
            {% if session.user_role == 'client' %}
                <ul class="nav-links">
                    <li><a href="{{ base }}/shops/favorites">Mes favoris</a></li>
                    <li><a href="{{ base }}/user/orders">Mes commandes</a></li>
                </ul>
            {%elseif session.user_role == 'owner' %}
                <ul class="nav-links">
                    <li><a href="{{ base }}/shops/create">Ajouter une crèmerie</a></li>
                    <li><a href="{{ base }}/products/create">Ajouter des produits</a></li>
                    <li><a href="{{ base }}/shops/owned">Mes crèmeries</a></li>
                </ul>

            {% else %}
                {# Menu de l'administrateur #}
                <ul class="nav-links">
                    <li><a href="{{ base }}/admin/shops">Les crèmeries</a></li>
                    <li><a href="{{ base }}/admin/users">Les comptes</a></li>
                </ul>
            {% endif %}
            
            <ul class="nav-account">
                <li class="btn">
                    <a href="{{ base }}/user">
                        {% if session.user_role == 'owner' %}
                            Mon Compte propriétaire
                        {% elseif session.user_role == 'admin' %}
                            Mon Compte administrateur
                        {% else %}
                            Mon Compte client
                        {% endif %}
                    </a>
                </li>
                <li class="btn">
                    <form method="post" action="{{ base }}/logout">
                        <button type="submit">Se déconnecter</button>
                    </form>
                </li>
            </ul>
        {% else %}
            <ul class="nav-account">
                <li class="btn"><a href="{{ base }}/login">Se connecter</a></li>
                <li class="btn"><a href="{{ base }}/register/client">Créer un compte client</a></li>
                <li class="btn"><a href="{{ base }}/register/owner">Créer un compte propriétaire</a></li>
            </ul>
        {% endif %}
    </div>
</nav>
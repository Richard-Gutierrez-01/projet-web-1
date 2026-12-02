{# Navigation principale (équivalent de nav.gotmpl)
   guest = true si personne n'est connecté (défini dans View.php) #}

{# ===== Navigation bureau ===== #}
<nav{% if not guest %} class="nav-authenticated"{% endif %}>
    {% if not guest %}
        {# À ADAPTER PLUS TARD : liens différents selon le rôle (client ou admin) #}
        <ul class="nav-links">
            <li><a href="{{ base }}/shops/favorites">Mes favoris</a></li>
            <li><a href="{{ base }}/shops/create">Ajouter une crèmerie</a></li>
            <li><a href="{{ base }}/shops/owned">Mes crèmeries</a></li>
        </ul>

        <a href="{{ base }}/" class="logo-light"><img src="{{ asset }}/img/logo-light.svg" alt="Cône"></a>
        <a href="{{ base }}/" class="logo-dark"><img src="{{ asset }}/img/logo-dark.svg" alt="Cône"></a>

        <ul class="nav-account theme-slot">
            <li class="btn"><a href="{{ base }}/user">Compte</a></li>
            <li class="btn">
                <form method="post" action="{{ base }}/logout">
                    <button type="submit">Se déconnecter</button>
                </form>
            </li>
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

    <div class="theme-slot"></div>

    <div class="mobile-menu" id="mobile-menu" popover>
        {% if not guest %}
            <ul class="nav-links">
                <li><a href="{{ base }}/shops/favorites">Mes favoris</a></li>
                <li><a href="{{ base }}/shops/create">Ajouter une crèmerie</a></li>
                <li><a href="{{ base }}/shops/owned">Mes crèmeries</a></li>
            </ul>
            <ul class="nav-account">
                <li class="btn"><a href="{{ base }}/user">Compte</a></li>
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
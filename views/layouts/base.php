<!DOCTYPE html>
<html lang="fr-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{% block title %}{% endblock %} - Cône</title>
    <script type="module" src="{{ asset }}/js/nav.js"></script>
    {% block scripts %}{% endblock %}
    <link rel="stylesheet" href="{{ asset }}/css/style.css">
</head>
<body>
    <header class="base_header">
        {{ include('partials/nav.php') }}
    </header>

    <main>
        {# À IMPLÉMENTER PLUS TARD : messages flash (succès, erreurs)
           avec la connexion et les formulaires.
           Équivalent de {{ template "messages" . }} dans base.gotmpl
           {{ include('layouts/messages.php') }} #}

        {% block main %}{% endblock %}
    </main>

    <footer>
        <p>&copy; Cône</p>
    </footer>
</body>
</html>
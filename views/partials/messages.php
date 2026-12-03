{# Message flash (équivalent de messages.gotmpl) La variable flash est envoyée à toutes les vues par View::render() #}
{% if flash %}
    <div role="status" class="container">
        <p class="container__messages">{{ flash }}</p>
    </div>
{% endif %}
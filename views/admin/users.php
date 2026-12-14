{% extends 'layouts/base.php' %}

{% block title %}Gestion des comptes{% endblock %}

{% block main %}
<h1>Gestion des comptes</h1>

{# Filtres : de simples liens (?filter=), ils fonctionnent sans JavaScript. #}
<div class="admin-filters" role="navigation" aria-label="Filtrer les comptes">
    <a href="{{ base }}/admin/users" class="admin-filters__link" {% if filter == '' %}aria-current="page"{% endif %}>Tous<span class="admin-filters__extra"> les comptes ({{ counts.total }})</span></a>
    <a href="{{ base }}/admin/users?filter=client" class="admin-filters__link" {% if filter == 'client' %}aria-current="page"{% endif %}>Clients<span class="admin-filters__extra"> ({{ counts.clients }})</span></a>
    <a href="{{ base }}/admin/users?filter=owner" class="admin-filters__link" {% if filter == 'owner' %}aria-current="page"{% endif %}>Propriétaires<span class="admin-filters__extra"> ({{ counts.owners }})</span></a>
    <a href="{{ base }}/admin/users?filter=inactive" class="admin-filters__link" {% if filter == 'inactive' %}aria-current="page"{% endif %}>Désactivés<span class="admin-filters__extra"> ({{ counts.inactive }})</span></a>
</div>

{% if users is not empty %}
<table class="admin-table admin-table--users">
    <thead>
        <tr>
            <th scope="col">Nom</th>
            <th scope="col">Courriel</th>
            <th scope="col" class="admin-table__role">Rôle</th>
            <th scope="col">Inscription</th>
            <th scope="col" class="admin-table__state">État</th>
            <th scope="col" class="admin-table__actions"><span>Actions</span></th>
        </tr>
    </thead>

    <tbody>
        {% for user in users %}
        {% set name = user.first_name ~ ' ' ~ user.last_name %}
        <tr>
            <td class="admin-table__name">{{ name }}</td>
            <td class="admin-table__email">{{ user.email }}</td>
            <td class="admin-table__role">
                <span class="admin-badge admin-badge--{{ user.role }}">{{ user.role == 'owner' ? 'Propriétaire' : 'Client' }}</span>
            </td>
            <td class="admin-table__date">
                {# « · depuis le » s'affiche seulement en mobile, quand il n'y a plus d'en-tête #}
                <span class="admin-table__label">· depuis le </span>
                <time datetime="{{ user.created|date('Y-m-d') }}">{{ user.created|date('d/m/Y') }}</time>
            </td>
            <td class="admin-table__state">
                <span class="admin-badge {{ user.is_active ? 'admin-badge--active' : 'admin-badge--inactive' }}">{{ user.is_active ? 'Actif' : 'Désactivé' }}</span>
            </td>
            <td class="admin-table__actions">
                {% if user.is_active %}
                {# Ouvre la fenêtre de confirmation (popover HTML, fonctionne sans JS) #}
                <button type="button" class="admin-btn" popovertarget="deactivate-{{ user.id }}">Désactiver</button>

                <div id="deactivate-{{ user.id }}" popover class="delete-popover delete-popover--wide">
                    <p>
                        Désactiver le compte de {{ name }} ? Cette personne ne pourra plus se connecter.
                        {% if user.role == 'owner' and user.shop_count > 0 %}
                        Ses {{ user.shop_count }} crèmerie{{ user.shop_count > 1 ? 's' }} seront aussi désactivée{{ user.shop_count > 1 ? 's' }} et ne seront plus visibles sur le site.
                        {% endif %}
                    </p>
                    <form method="post" action="{{ base }}/admin/users/deactivate?id={{ user.id }}" class="delete-actions">
                        {# Pour revenir à la liste avec le même filtre #}
                        <input type="hidden" name="filter" value="{{ filter }}">
                        <button type="submit" class="btn_popover">Désactiver</button>
                        <button type="button" popovertarget="deactivate-{{ user.id }}" popovertargetaction="hide">Annuler</button>
                    </form>
                </div>
                {% else %}
                <form method="post" action="{{ base }}/admin/users/reactivate?id={{ user.id }}">
                    <input type="hidden" name="filter" value="{{ filter }}">
                    <button type="submit" class="admin-btn admin-btn--fill">Réactiver</button>
                </form>
                {% endif %}
            </td>
        </tr>
        {% endfor %}
    </tbody>
</table>

{% else %}
<p class="admin__empty">Aucun compte à afficher.</p>
{% endif %}
{% endblock %}
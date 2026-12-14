{% extends 'layouts/base.php' %}

{% block title %}Gestion des crèmeries{% endblock %}

{% block main %}
<h1>Gestion des crèmeries</h1>

{# Filtres : de simples liens (?filter=), ils fonctionnent sans JavaScript.
   En mobile, les nombres sont cachés (admin-filters__extra) et « Toutes les crèmeries » prend toute la ligne. #}
<div class="admin-filters" role="navigation" aria-label="Filtrer les crèmeries">
    <a href="{{ base }}/admin/shops" class="admin-filters__link admin-filters__link--all" {% if filter == '' %}aria-current="page"{% endif %}>Toutes les crèmeries<span class="admin-filters__extra"> ({{ counts.total }})</span></a>
    <a href="{{ base }}/admin/shops?filter=active" class="admin-filters__link" {% if filter == 'active' %}aria-current="page"{% endif %}>Actives<span class="admin-filters__extra"> ({{ counts.active }})</span></a>
    <a href="{{ base }}/admin/shops?filter=inactive" class="admin-filters__link" {% if filter == 'inactive' %}aria-current="page"{% endif %}>Désactivées<span class="admin-filters__extra"> ({{ counts.inactive }})</span></a>
</div>

{% if shops is not empty %}
<table class="admin-table admin-table--shops">
    <thead>
        <tr>
            <th scope="col">Crèmeries</th>
            <th scope="col">Ville</th>
            <th scope="col">Propriétaire</th>
            <th scope="col">Commandes</th>
            <th scope="col" class="admin-table__state">État</th>
            <th scope="col" class="admin-table__actions"><span>Actions</span></th>
        </tr>
    </thead>

    <tbody>
        {% for shop in shops %}
        <tr>
            <td class="admin-table__name">{{ shop.name }}</td>
            <td class="admin-table__city">{{ shop.city_name }}</td>
            <td class="admin-table__owner">
                {# « · » entre la ville et le propriétaire : seulement en mobile #}
                <span class="admin-table__label">· </span>{{ shop.owner_first_name }} {{ shop.owner_last_name }}
            </td>
            <td class="admin-table__orders">
                {{ shop.order_count }}<span class="admin-table__label"> commande{{ shop.order_count > 1 ? 's' }}</span>
            </td>
            <td class="admin-table__state">
                <span class="admin-badge {{ shop.is_active ? 'admin-badge--active' : 'admin-badge--inactive' }}">{{ shop.is_active ? 'Active' : 'Désactivée' }}</span>
            </td>
            <td class="admin-table__actions">
                <div class="admin-actions">
                    {% if shop.is_active %}
                    {# Désactiver : fenêtre de confirmation (popover HTML, fonctionne sans JS) #}
                    <button type="button" class="admin-btn" popovertarget="deactivate-shop-{{ shop.id }}">Désactiver</button>

                    <div id="deactivate-shop-{{ shop.id }}" popover class="delete-popover delete-popover--wide">
                        <p>Désactiver la crèmerie {{ shop.name }} ? Elle ne sera plus visible sur le site.</p>
                        <form method="post" action="{{ base }}/admin/shops/deactivate?id={{ shop.id }}" class="delete-actions">
                            {# Pour revenir à la liste avec le même filtre #}
                            <input type="hidden" name="filter" value="{{ filter }}">
                            <button type="submit" class="btn_popover">Désactiver</button>
                            <button type="button" popovertarget="deactivate-shop-{{ shop.id }}" popovertargetaction="hide">Annuler</button>
                        </form>
                    </div>
                    {% else %}
                    <form method="post" action="{{ base }}/admin/shops/reactivate?id={{ shop.id }}">
                        <input type="hidden" name="filter" value="{{ filter }}">
                        <button type="submit" class="admin-btn admin-btn--fill">Réactiver</button>
                    </form>
                    {% endif %}

                    {# Supprimer : seulement si la crèmerie n'a aucune commande (aussi vérifié par le serveur) #}
                    {% if shop.order_count == 0 %}
                    <button type="button" class="admin-btn admin-btn--danger" popovertarget="delete-shop-{{ shop.id }}">Supprimer</button>

                    <div id="delete-shop-{{ shop.id }}" popover class="delete-popover delete-popover--wide">
                        <p>Supprimer définitivement la crèmerie {{ shop.name }} ? Ses produits, images et avis seront aussi supprimés.</p>
                        <form method="post" action="{{ base }}/admin/shops/delete?id={{ shop.id }}" class="delete-actions">
                            <input type="hidden" name="filter" value="{{ filter }}">
                            <button type="submit" class="btn_popover">Supprimer</button>
                            <button type="button" popovertarget="delete-shop-{{ shop.id }}" popovertargetaction="hide">Annuler</button>
                        </form>
                    </div>
                    {% endif %}
                </div>
            </td>
        </tr>
        {% endfor %}
    </tbody>
</table>

{% else %}
<p class="admin__empty">Aucune crèmerie à afficher.</p>
{% endif %}
{% endblock %}
{# Adresse d'une crèmerie (équivalent de shop_address.gotmpl) #}
<address>
    <svg class="icone_adresse" aria-hidden="true"><use href="{{ asset }}/img/location.svg#icone"></use></svg>
    {{ shop.street_address }}, {{ shop.city_name }}, {{ shop.province_name }}
</address>
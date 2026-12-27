<nav aria-label="Breadcrumbs">
    <a href="/store">Store</a>
    <a href="/store?type={{ $product['type']['value'] }}">{{ $product['type']['label'] }}</a>
</nav>
<h1>{{ $product['name'] }}</h1>
<p>{{ $product['description'] }}</p>
<dl>
    @foreach ($facts as $label => $value)
        <dt>{{ $label }}</dt>
        <dd>{{ $value }}</dd>
    @endforeach
</dl>
<h2>Offers from sellers</h2>
@if ($product['offers'])
    <ul>
        @foreach ($product['offers'] as $offer)
            <li>{{ $offer['seller']['name'] }}: {{ App\Support\Money::format($offer['price_cents']) }}</li>
        @endforeach
    </ul>
@else
    <p>Sold out. No seller has this product in stock right now.</p>
@endif
@if ($product['similar'])
    <h2>You may also like</h2>
    @include('pages.product-list', ['products' => $product['similar']])
@endif

<ul>
    @foreach ($products as $product)
        <li>
            <a href="/product/{{ $product['slug'] }}">{{ $product['name'] }}</a>,
            {{ $product['price_cents'] === null ? 'sold out' : 'from '.App\Support\Money::format($product['price_cents']) }}
        </li>
    @endforeach
</ul>

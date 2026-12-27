# All products on Raktas

Lowest price of all sellers in euros. This is a demo shop: payments are simulated and the keys do not activate anything.
@foreach ($types as $type => $products)

## {!! $type !!}

@foreach ($products as $product)
- [{!! $product->name !!}](/product/{{ $product->slug }}.md): {!! $product->lowest_price_cents === null ? 'sold out' : 'from '.App\Support\Money::format($product->lowest_price_cents) !!}
@endforeach
@endforeach

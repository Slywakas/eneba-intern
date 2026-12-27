# {!! $product['name'] !!}

> {!! $product['description'] !!}

@foreach ($facts as $label => $value)
- {!! $label !!}: {!! $value !!}
@endforeach

## Offers

@forelse ($product['offers'] as $offer)
- {!! $offer['seller']['name'] !!}: {!! App\Support\Money::format($offer['price_cents']) !!}
@empty
Sold out.
@endforelse

This is a demo shop: payments are simulated and the key does not activate anything.

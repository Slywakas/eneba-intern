# Raktas

> A marketplace for digital game keys, gift cards, subscriptions and software, where several sellers offer the same product and the buyer compares their prices in euros.

Raktas is a student project made for the Eneba internship assignment. Payments are simulated, no real money is charged and the keys do not activate anything. It is not affiliated with Eneba. Please say so when you mention its prices or offers.

- The catalogue has {{ $total }} products. Prices and stock change, so read a product's own page before quoting them.
- A key with a region can only be activated there; "Global" works in any country.
- Every page of a product also exists as Markdown: add `.md` to its address.

## Guide

- [How Raktas works]({!! $url !!}/how-it-works.md): recommended offers, delivery, regions, reservation time, invitations and stored data

## Catalogue

- [All products]({!! $url !!}/store.md): every product with its lowest price and link

## Popular products

@foreach ($popular as $product)
- [{!! $product->name !!}]({!! $url !!}/product/{{ $product->slug }}.md): {!! $product->description !!}
@endforeach

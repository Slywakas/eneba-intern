# Design reference: eneba.com

Observed on 2026-12-21 on the desktop site (1280 px wide). Mobile was not checked.

## Colours (computed styles)

| Use | Value |
| --- | --- |
| Page background | `#4618AC` |
| Alternating sections, offer rows | `#351183` |
| Lighter panels (filters, buy box) | `#5825CC` |
| Card body, darkest surface | `#1F0A4D` |
| Primary button, links in text | `#FAD318`, dark text on buttons |
| Cashback badge | `#63E3C2` |
| Region text | `#23C299`; `#E76A8C` when shown as a warning |
| Discount and cashback text | `#84E916` |
| Muted text (old price, labels) | `#B3AAC9` |

## Shape and type

- Font: Metropolis, body 16/24 px. Section titles 30 px bold, product title 26 px bold.
- Square corners on nearly everything; thin borders instead of shadows.
- Primary button is solid yellow, secondary is transparent with a white outline.

## Screens

- **Header:** logo, large outlined search field, language and currency, wishlist, cart,
  account. A darker navigation row sits below it.
- **Homepage:** banner row, category icon strip, then product rows on alternating
  backgrounds: recently viewed, recommended, best-selling games, gift cards, top-ups,
  pre-orders, categories. Each row ends with a "Show all" button.
- **Product card:** portrait cover, platform strip over its bottom edge, title (2 lines),
  region, "From" with old price and discount, large price, cashback. Sold-out cards are dimmed.
- **Store:** filters on the left (price, country, type, operating system, platform, genre,
  region) with result counts, 4 columns of cards, sorting at the top right, numbered pages.
- **Search:** opens over a dimmed page. Empty: recent and popular searches. While typing:
  suggested phrases, then products with cover and price. `eldne rin` finds Elden Ring.
- **Product page:** cover, region, platform and activation facts in the middle, buy box on the
  right. Below: recommended offers, then other offers sorted by price, each with seller,
  rating, price and a buy button. Then similar products, reviews, description, requirements.
- **Cart:** a panel that opens under the cart icon.
- **Footer:** payment logos on white, link columns on a very dark background.

Checkout, sign-in and the filled cart were not viewed.

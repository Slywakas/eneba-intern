# Project plan

Requirements: [ASSIGNMENT.md](ASSIGNMENT.md).

- **Received:** 2026-12-21 09:51
- **Deadline:** 2026-12-28 09:51

## Decisions

| Topic | Choice | Status |
| --- | --- | --- |
| Backend | PHP 8.3, REST | Decided |
| Database | SQLite | Decided |
| Hosting | One AWS EC2 server (free plan), SQLite on its disk | Decided |
| Backend framework | Laravel | Decided |
| Frontend | React + TypeScript + Vite | Decided |
| Payment | Simulated | Decided |
| Language | English | Decided |
| Brand | Own name and logo (Raktas), so the site is not mistaken for Eneba | Decided |
| Recommended offer | Cheapest from a seller rated 9 or higher, otherwise the cheapest | Decided |
| Sign-in | Session cookie that scripts cannot read, no token in the browser's storage | Decided |
| Unpaid order | Keys are reserved for 15 minutes, shown as a countdown; then the order is cancelled and the keys are on sale again. One unpaid order per buyer. Ordering again does not restart the clock, and after 2 missed payments within an hour the buyer has to wait | Decided |
| Referrals | Inviter earns 5% of a friend's first paid order as store credit, used by itself at the next order | Decided |
| Deleting an account | Name, email and password are erased, the row and its orders stay as sales records | Decided |
| Search engines | Laravel fills the first HTML of every page; only products, product types and the guide are indexed. Seller ratings are demo data, so they are not marked up as reviews | Decided |
| Covers | Generated from the title and two colours; real covers are copyrighted | Decided |

### Hosting constraint to remember

Accounts, orders and keys live in the SQLite file, so the host needs PHP and a disk that
survives restarts and redeploys. Many free tiers have a temporary disk, where that data
would be lost. When choosing a host, either find one with a persistent disk, use a hosted
SQLite-compatible database, or accept a reset to seed data and state it openly in the
README. Keep queries in the ORM or behind a small class so that the database can be swapped.

## Scope (proposed)

The assignment prefers a few features done extensively. All parts will work; the depth
goes into two of them:

1. **Search:** typo tolerance, partial names, suggestions while typing, sensible ranking.
2. **Offers and checkout:** several sellers per product, limited key stock, a key can never
   be sold twice, prices are always calculated on the server.

Out of scope: seller accounts, admin panel, reviews, real payments, multiple
languages, cashback, wishlist, sales pop-ups.

## Data model (draft)

- `users` (referral code, who invited them)
- `products` (name, slug, type, platform, region, description, image)
- `sellers` (name, rating)
- `offers` (product, seller, price in cents, old price)
- `product_keys` (offer, code, order item, reserved until, sold at)
- `orders` (status, total, store credit used, reward earned for the inviter, reservation end), `order_items` (price and names copied at purchase)
- The cart lives in the browser as offer ids and quantities, so guests have one too
- `home_blocks` (which blocks, order, titles), `banners`; the other blocks are filled from products

## Order of work

1. ✅ **Foundation:** backend and frontend projects, schema, seed data, tests running
2. ✅ **Catalog:** store with filters and sorting, product page with offers
3. ✅ **Homepage and search:** one endpoint and service per homepage block, typo-tolerant search
4. ✅ **Accounts and purchase:** sign up, sign in, cart, payment, key delivery, order history
5. ✅ **Account panel:** profile, password and signed-in devices, order history, invitations
6. **Styling:** compare every screen with eneba.com, mobile layout
7. **Deployment:** host chosen and a first version online by 2026-12-26 at the latest
8. **Submission:** README with justified scope, final chat logs, reply to the registration
   email by the evening of 2026-12-27

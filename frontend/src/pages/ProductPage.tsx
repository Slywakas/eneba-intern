import { Link, useNavigate, useParams } from 'react-router-dom'
import Cover from '../components/Cover'
import { GamepadIcon, GlobeIcon, KeyIcon } from '../components/icons'
import ProductCard from '../components/ProductCard'
import { ApiError, type Offer, type ProductDetails, useApi } from '../lib/api'
import { addToCart, MAX_ITEMS, useCart } from '../lib/cart'
import { useTitle } from '../lib/head'
import { formatDate, formatNumber, formatPrice } from '../lib/format'
import NotFoundPage from './NotFoundPage'
import styles from './ProductPage.module.css'

export default function ProductPage() {
  const { slug = '' } = useParams()
  const { data, error, loading } = useApi<{ data: ProductDetails }>(
    `/products/${encodeURIComponent(slug)}`,
  )

  useTitle(loading ? undefined : data?.data.name)

  if (loading) return <p role="status">Loading product…</p>
  if (error instanceof ApiError && error.status === 404) return <NotFoundPage />
  if (!data) {
    return (
      <section className="notice">
        <h1>The product could not be loaded</h1>
        <p>{error?.message}</p>
      </section>
    )
  }

  const product = data.data
  const recommended = product.offers.find((offer) => offer.id === product.recommended_offer_id)

  return (
    <>
      <nav className={styles.breadcrumbs} aria-label="Breadcrumbs">
        <Link to="/store">Store</Link>
        <Link to={`/store?type=${product.type.value}`}>{product.type.label}</Link>
        <Link to={`/store?type=${product.type.value}&platform=${product.platform.value}`}>
          {product.platform.label}
        </Link>
      </nav>
      <div className={styles.layout}>
        <div className={styles.cover}>
          <Cover product={product} />
        </div>
        <div className={styles.info}>
          <h1>{product.name}</h1>
          <Fact icon={<GlobeIcon />} title={product.region.label}>
            {product.region.value === 'global'
              ? 'Can be activated in any country'
              : `Can only be activated in this region: ${product.region.label}`}
          </Fact>
          <Fact icon={<GamepadIcon />} title={product.platform.label}>
            Activate it on your {product.platform.label} account
          </Fact>
          <Fact icon={<KeyIcon />} title="Digital key">
            Shown in your order right after payment
          </Fact>
        </div>
        <aside className={styles.buyBox}>
          {recommended ? (
            <>
              <p className={styles.label}>Recommended offer</p>
              <Price offer={recommended} retail={product.retail_price_cents} large />
              <Seller offer={recommended} />
              <BuyButtons offerId={recommended.id} />
            </>
          ) : (
            <>
              <strong className={styles.large}>Sold out</strong>
              <p>No seller has this product in stock right now.</p>
            </>
          )}
        </aside>
        <div className={styles.details}>
          {product.offers.length > 0 && (
            <section>
              <h2>
                {product.offers.length} {product.offers.length === 1 ? 'offer' : 'offers'} from
                sellers
              </h2>
              <ul className={styles.offers}>
                {product.offers.map((offer) => (
                  <li key={offer.id}>
                    <Seller offer={offer} />
                    <Price offer={offer} retail={product.retail_price_cents} />
                    <AddToCart offerId={offer.id} />
                  </li>
                ))}
              </ul>
            </section>
          )}
          <section>
            <h2>Product information</h2>
            <p>{product.description}</p>
            <dl className={styles.facts}>
              {product.genre && (
                <div>
                  <dt>Genre</dt>
                  <dd>
                    <Link to={`/store?genre=${encodeURIComponent(product.genre)}`}>{product.genre}</Link>
                  </dd>
                </div>
              )}
              {product.released_on && (
                <div>
                  <dt>Release date</dt>
                  <dd>{formatDate(product.released_on)}</dd>
                </div>
              )}
            </dl>
          </section>
        </div>
      </div>
      {product.similar.length > 0 && (
        <section className={styles.similar}>
          <h2>You may also like</h2>
          <div className="product-grid">
            {product.similar.map((item) => (
              <ProductCard key={item.slug} product={item} />
            ))}
          </div>
        </section>
      )}
    </>
  )
}

function Fact(props: { icon: React.ReactNode; title: string; children: React.ReactNode }) {
  return (
    <div className={styles.fact}>
      {props.icon}
      <div>
        <h2>{props.title}</h2>
        <p>{props.children}</p>
      </div>
    </div>
  )
}

function Seller({ offer }: { offer: Offer }) {
  const { name, rating, reviews_count } = offer.seller
  return (
    <div className={styles.seller}>
      <b>{name}</b>
      <p>
        <span aria-hidden="true">★</span> <b>{rating.toFixed(2)}</b> / 10 from{' '}
        {formatNumber(reviews_count)} ratings
      </p>
      {offer.stock <= 3 && <p className={styles.lowStock}>Only {offer.stock} left</p>}
    </div>
  )
}

function Price({ offer, retail, large }: { offer: Offer; retail: number; large?: boolean }) {
  return (
    <div>
      {offer.discount_percent !== null && (
        <p className={styles.retail}>
          <s>{formatPrice(retail)}</s> <b>-{offer.discount_percent}%</b>
        </p>
      )}
      <strong className={large ? styles.large : styles.price}>{formatPrice(offer.price_cents)}</strong>
    </div>
  )
}

function BuyButtons({ offerId }: { offerId: number }) {
  const navigate = useNavigate()

  function buyNow() {
    addToCart(offerId)
    navigate('/cart')
  }

  return (
    <>
      <button type="button" className="button" onClick={buyNow}>
        Buy now
      </button>
      <AddToCart offerId={offerId} />
    </>
  )
}

function AddToCart({ offerId }: { offerId: number }) {
  const cart = useCart()

  if (cart.some((item) => item.offerId === offerId)) {
    return (
      <Link to="/cart" className={`button-outline ${styles.inCart}`}>
        In cart ✓
      </Link>
    )
  }
  const full = cart.length >= MAX_ITEMS
  return (
    <button
      type="button"
      className="button-outline"
      disabled={full}
      onClick={() => addToCart(offerId)}
    >
      {full ? 'Cart is full' : 'Add to cart'}
    </button>
  )
}

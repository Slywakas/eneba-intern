import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Cover from '../components/Cover'
import { type CartQuote, type Order, send, useApi } from '../lib/api'
import { MAX_QUANTITY, removeFromCart, setQuantity, useCart } from '../lib/cart'
import { formatPrice } from '../lib/format'
import { session } from '../lib/session'
import styles from './CartPage.module.css'
import { useTitle } from '../lib/head'

export default function CartPage() {
  useTitle('Cart')
  const cart = useCart()
  const user = session.use()
  const navigate = useNavigate()
  const [failure, setFailure] = useState<string | null>(null)
  const [sending, setSending] = useState(false)

  const query = new URLSearchParams(
    cart.map((item) => [`items[${item.offerId}]`, String(item.quantity)]),
  )
  const { data: quote, error, loading, reload } = useApi<CartQuote>(
    cart.length > 0 ? `/cart?${query}` : null,
  )

  // Offers that no longer exist are missing from the answer, so they leave the cart.
  useEffect(() => {
    if (!quote || loading) return
    const known = quote.lines.map((line) => line.offer_id)
    const gone = cart.map((item) => item.offerId).filter((id) => !known.includes(id))
    if (gone.length > 0) removeFromCart(gone)
  }, [quote, loading, cart])

  if (cart.length === 0) {
    return (
      <section className="notice">
        <h1>Your cart is empty</h1>
        <Link to="/store" className="button">
          Browse the store
        </Link>
      </section>
    )
  }
  if (error) {
    return (
      <section className="notice">
        <h1>The cart could not be loaded</h1>
        <p>{error.message}</p>
        <button type="button" className="button-outline" onClick={reload}>
          Try again
        </button>
      </section>
    )
  }
  if (!quote) return <p role="status">Loading cart…</p>

  async function placeOrder({ lines, total_cents }: CartQuote) {
    setSending(true)
    setFailure(null)
    try {
      const items = Object.fromEntries(lines.map((line) => [line.offer_id, line.quantity]))
      const { data } = await send<{ data: Order }>('POST', '/orders', { items, total_cents })
      navigate(`/orders/${data.number}`)
    } catch (reason) {
      setFailure((reason as Error).message)
      setSending(false)
      reload() // shows the new price or stock that caused the refusal
    }
  }

  return (
    <>
      <h1>Cart</h1>
      <div className="with-panel">
        <ul className="rows" aria-busy={loading}>
          {quote.lines.map((line) => (
            <li key={line.offer_id} className={styles.line}>
              <div className={styles.cover}>
                <Cover product={line.product} />
              </div>
              <div className={styles.info}>
                <Link to={`/product/${line.product.slug}`}>{line.product.name}</Link>
                <p className="muted">Sold by {line.seller}</p>
                {line.stock < line.quantity && (
                  <p className={styles.warning}>
                    {line.stock === 0 ? 'Sold out. Please remove it.' : `Only ${line.stock} left`}
                  </p>
                )}
                <button
                  type="button"
                  aria-label={`Remove ${line.product.name}`}
                  onClick={() => removeFromCart([line.offer_id])}
                >
                  Remove
                </button>
              </div>
              <select
                aria-label={`Quantity of ${line.product.name}`}
                value={line.quantity}
                onChange={(event) => setQuantity(line.offer_id, Number(event.target.value))}
              >
                {quantities(line.stock, line.quantity).map((quantity) => (
                  <option key={quantity}>{quantity}</option>
                ))}
              </select>
              <strong>{formatPrice(line.price_cents * line.quantity)}</strong>
            </li>
          ))}
        </ul>
        <aside className="panel">
          <p className="total">
            Total <strong>{formatPrice(quote.total_cents)}</strong>
          </p>
          {failure && (
            <p role="alert" className="error">
              {failure}
            </p>
          )}
          {user ? (
            <button
              type="button"
              className="button"
              disabled={sending || loading || !quote.available}
              onClick={() => placeOrder(quote)}
            >
              Continue to payment
            </button>
          ) : (
            <Link to="/login" state={{ from: '/cart' }} className="button">
              Log in to check out
            </Link>
          )}
          <p className="muted">Your keys are reserved for 15 minutes while you pay.</p>
        </aside>
      </div>
    </>
  )
}

/** 1 to what is in stock, plus the current choice even when it has become too large. */
function quantities(stock: number, current: number): number[] {
  const options = Array.from({ length: Math.min(stock, MAX_QUANTITY) }, (_, index) => index + 1)
  return options.includes(current) ? options : [...options, current]
}

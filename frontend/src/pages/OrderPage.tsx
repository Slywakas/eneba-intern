import { type FormEvent, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import OrderStatus from '../components/OrderStatus'
import { ApiError, type Order, post, useApi } from '../lib/api'
import { removeFromCart } from '../lib/cart'
import { formatMoment, formatPrice, formatTime } from '../lib/format'
import NotFoundPage from './NotFoundPage'
import styles from './OrderPage.module.css'

/** One order in all its stages: waiting for payment, paid with keys, or no longer valid. */
export default function OrderPage() {
  const { number = '' } = useParams()
  const { data, error, loading, reload } = useApi<{ data: Order }>(
    `/orders/${encodeURIComponent(number)}`,
  )

  if (loading) return <p role="status">Loading order…</p>
  if (error instanceof ApiError && error.status === 404) return <NotFoundPage />
  if (!data) {
    return (
      <section className="notice">
        <h1>The order could not be loaded</h1>
        <p>{error?.message}</p>
        <button type="button" className="button-outline" onClick={reload}>
          Try again
        </button>
      </section>
    )
  }

  const order = data.data

  return (
    <>
      <div className={styles.heading}>
        <h1>{order.status === 'paid' ? 'Thank you! Your keys are ready' : 'Your order'}</h1>
        <OrderStatus status={order.status} />
      </div>
      <p className="muted">
        {order.number}, {formatMoment(order.created_at)}
      </p>
      <div className="with-panel">
        <ul className="rows">
          {order.items.map((item, index) => (
            <li key={index} className={styles.item}>
              <div className={styles.row}>
                <div>
                  <b>
                    {item.product_slug ? (
                      <Link to={`/product/${item.product_slug}`}>{item.product_name}</Link>
                    ) : (
                      item.product_name
                    )}
                  </b>
                  <p className="muted">
                    {item.quantity} × {formatPrice(item.price_cents)}, sold by {item.seller_name}
                  </p>
                </div>
                <strong>{formatPrice(item.price_cents * item.quantity)}</strong>
              </div>
              {item.keys?.map((code) => (
                <KeyCode key={code} code={code} />
              ))}
              {order.status === 'paid' && item.platform && (
                <p className="muted">Activate it on your {item.platform} account.</p>
              )}
            </li>
          ))}
        </ul>
        <aside className="panel">
          <p className="total">
            Total <strong>{formatPrice(order.total_cents)}</strong>
          </p>
          {order.status === 'pending' && <Payment order={order} onChange={reload} />}
          {order.status === 'paid' && (
            <Link to="/orders" className="button-outline">
              All my orders
            </Link>
          )}
          {(order.status === 'expired' || order.status === 'cancelled') && (
            <>
              <p>The keys are no longer reserved and nothing was charged.</p>
              <Link to="/cart" className="button">
                Back to cart
              </Link>
            </>
          )}
        </aside>
      </div>
    </>
  )
}

function Payment({ order, onChange }: { order: Order; onChange: () => void }) {
  const [failure, setFailure] = useState<string | null>(null)
  const [sending, setSending] = useState(false)

  async function pay(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const method = new FormData(event.currentTarget).get('method')
    setSending(true)
    setFailure(null)
    try {
      await post(`/orders/${order.number}/payment`, { method })
      removeFromCart(order.items.flatMap((item) => item.offer_id ?? []))
      onChange()
    } catch (reason) {
      setFailure((reason as Error).message)
      setSending(false)
      // The order itself has changed, for example its reservation has run out.
      if (reason instanceof ApiError && reason.status === 409) onChange()
    }
  }

  return (
    <form className={styles.payment} onSubmit={pay}>
      <p className="muted">
        This is a demo: no real money is charged. Choose a test card. Your keys are reserved until{' '}
        <b>{formatTime(order.expires_at)}</b>.
      </p>
      <fieldset>
        <legend>Payment method</legend>
        {order.payment_methods?.map((method, index) => (
          <label key={method.id}>
            <input type="radio" name="method" value={method.id} defaultChecked={index === 0} />
            <span>
              <b>{method.label}</b>
              <small>{method.hint}</small>
            </span>
          </label>
        ))}
      </fieldset>
      {failure && (
        <p role="alert" className="error">
          {failure}
        </p>
      )}
      <button className="button" disabled={sending}>
        {sending ? 'Paying…' : `Pay ${formatPrice(order.total_cents)}`}
      </button>
    </form>
  )
}

function KeyCode({ code }: { code: string }) {
  const [copied, setCopied] = useState(false)

  function copy() {
    // Without permission to use the clipboard the code can still be selected by hand.
    navigator.clipboard?.writeText(code).then(
      () => setCopied(true),
      () => setCopied(false),
    )
  }

  return (
    <div className={styles.key}>
      <code>{code}</code>
      <button type="button" onClick={copy}>
        {copied ? 'Copied ✓' : 'Copy'}
      </button>
    </div>
  )
}

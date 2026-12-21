import { Link } from 'react-router-dom'
import OrderStatus from '../components/OrderStatus'
import { type Order, useApi } from '../lib/api'
import { formatMoment, formatPrice } from '../lib/format'
import styles from './OrdersPage.module.css'

export default function OrdersPage() {
  const { data, error } = useApi<{ data: Order[] }>('/orders')

  if (error) {
    return (
      <section className="notice">
        <h1>Your orders could not be loaded</h1>
        <p>{error.message}</p>
      </section>
    )
  }
  if (!data) return <p role="status">Loading orders…</p>
  if (data.data.length === 0) {
    return (
      <section className="notice">
        <h1>No orders yet</h1>
        <Link to="/store" className="button">
          Browse the store
        </Link>
      </section>
    )
  }

  return (
    <>
      <h1 className={styles.title}>My orders</h1>
      <ul className="rows">
        {data.data.map((order) => (
          <li key={order.number} className={styles.order}>
            <div>
              <Link to={`/orders/${order.number}`}>
                {order.items.map((item) => `${item.quantity} × ${item.product_name}`).join(', ')}
              </Link>
              <p className="muted">{formatMoment(order.created_at)}</p>
            </div>
            <OrderStatus status={order.status} />
            <strong>{formatPrice(order.total_cents)}</strong>
          </li>
        ))}
      </ul>
    </>
  )
}

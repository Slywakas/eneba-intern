import type { Order } from '../lib/api'
import styles from './OrderStatus.module.css'

const LABELS: Record<Order['status'], string> = {
  pending: 'Waiting for payment',
  paid: 'Paid',
  cancelled: 'Cancelled',
  expired: 'Cancelled, not paid in time',
}

export default function OrderStatus({ status }: { status: Order['status'] }) {
  return <span className={`${styles.status} ${styles[status] ?? ''}`}>{LABELS[status]}</span>
}

import type { ProductCardData } from '../lib/api'
import styles from './Cover.module.css'

/** Cover art drawn from the title and two colours, because real covers are copyrighted. */
export default function Cover({ product }: { product: ProductCardData }) {
  const { title, from, to } = product.cover
  const [name, subtitle] = title.split(/:\s*/, 2)

  return (
    <div
      className={styles.cover}
      style={{ background: `linear-gradient(160deg, ${from} 35%, ${to} 130%)` }}
      aria-hidden="true"
    >
      <svg viewBox="0 0 100 140" preserveAspectRatio="xMidYMid slice" className={styles.art}>
        <circle cx="78" cy="98" r="44" fill={to} opacity=".55" />
        <circle cx="78" cy="98" r="30" fill={from} opacity=".5" />
        <path d="M-10 120 60 50M-10 145 85 50M15 145 110 50" stroke={to} strokeWidth="5" opacity=".35" />
      </svg>
      <strong className={name.length > 18 ? styles.long : undefined}>{name}</strong>
      {subtitle && <span>{subtitle}</span>}
    </div>
  )
}

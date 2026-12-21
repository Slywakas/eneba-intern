import { Link } from 'react-router-dom'
import type { ProductCardData } from '../lib/api'
import { formatPrice } from '../lib/format'
import Cover from './Cover'
import styles from './ProductCard.module.css'

export default function ProductCard({ product }: { product: ProductCardData }) {
  const soldOut = product.price_cents === null

  return (
    <article className={`${styles.card} ${soldOut ? styles.soldOut : ''}`}>
      <div className={styles.media}>
        <Cover product={product} />
        <div className={styles.platform}>{product.platform.label}</div>
      </div>
      <div className={styles.body}>
        <h3>
          {/* The link stretches over the whole card in CSS. */}
          <Link to={`/product/${product.slug}`}>{product.name}</Link>
        </h3>
        <p className={styles.region}>{product.region.label}</p>
        <div className={styles.price}>
          {product.price_cents === null ? (
            <p>Sold out</p>
          ) : (
            <>
              <p className={styles.from}>
                From{' '}
                {product.discount_percent !== null && (
                  <>
                    <s>{formatPrice(product.retail_price_cents)}</s>{' '}
                    <b className={styles.discount}>-{product.discount_percent}%</b>
                  </>
                )}
              </p>
              <strong>{formatPrice(product.price_cents)}</strong>
            </>
          )}
        </div>
      </div>
    </article>
  )
}

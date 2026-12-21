import { useRef } from 'react'
import { Link } from 'react-router-dom'
import { type HomeBlock, type ProductCardData, useApi } from '../../lib/api'
import ProductCard from '../ProductCard'
import styles from './ProductRowBlock.module.css'

export default function ProductRowBlock({ block }: { block: HomeBlock }) {
  const { data, error } = useApi<{ data: ProductCardData[] }>(`/home/${block.key}`)
  const row = useRef<HTMLDivElement>(null)
  if (data?.data.length === 0) return null

  const scroll = (direction: 1 | -1) =>
    row.current?.scrollBy({ left: direction * row.current.clientWidth * 0.8, behavior: 'smooth' })

  return (
    <section className={styles.block}>
      <div className="container">
        <div className={styles.heading}>
          <h2>{block.title}</h2>
          <button type="button" aria-label="Scroll back" onClick={() => scroll(-1)}>
            ‹
          </button>
          <button type="button" aria-label="Scroll forward" onClick={() => scroll(1)}>
            ›
          </button>
        </div>
        {error ? (
          <p>These products could not be loaded.</p>
        ) : (
          <div className={styles.row} ref={row}>
            {data?.data.map((product) => <ProductCard key={product.slug} product={product} />)}
          </div>
        )}
        {block.link && (
          <Link to={block.link} className={`button-outline ${styles.all}`}>
            Show all
          </Link>
        )}
      </div>
    </section>
  )
}

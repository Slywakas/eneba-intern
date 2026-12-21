import { Link } from 'react-router-dom'
import { type Category, type HomeBlock, useApi } from '../../lib/api'
import { formatNumber } from '../../lib/format'
import styles from './CategoryBlock.module.css'

export default function CategoryBlock({ block }: { block: HomeBlock }) {
  const { data, error } = useApi<{ data: Category[] }>(`/home/${block.key}`)
  if (error || data?.data.length === 0) return null

  return (
    <nav className={`container ${styles.categories}`} aria-label="Shop by category">
      {data?.data.map((category) => (
        <Link key={category.id} to={category.link}>
          <b>{category.label}</b>
          <small>{formatNumber(category.count)}</small>
        </Link>
      ))}
    </nav>
  )
}

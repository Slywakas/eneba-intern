import { Link } from 'react-router-dom'
import { type Banner, type HomeBlock, useApi } from '../../lib/api'
import styles from './BannerBlock.module.css'

export default function BannerBlock({ block }: { block: HomeBlock }) {
  const { data, error } = useApi<{ data: Banner[] }>(`/home/${block.key}`)
  if (error || data?.data.length === 0) return null

  return (
    <section className={styles.banners} aria-label="Highlights">
      {data?.data.map((banner) => (
        <Link
          key={banner.id}
          to={banner.link}
          style={{
            background: `radial-gradient(circle at 85% 90%, ${banner.color_to}, transparent 65%), ${banner.color_from}`,
          }}
        >
          <h2>{banner.title}</h2>
          <p>{banner.text}</p>
          <span>{banner.button}</span>
        </Link>
      ))}
    </section>
  )
}

import type { ComponentType } from 'react'
import { Link } from 'react-router-dom'
import BannerBlock from '../components/home/BannerBlock'
import CategoryBlock from '../components/home/CategoryBlock'
import ProductRowBlock from '../components/home/ProductRowBlock'
import { type HomeBlock, useApi } from '../lib/api'
import { useTitle } from '../lib/head'
import styles from './HomePage.module.css'

/** How each layout named by the backend is displayed. Titles, links and order come from there. */
const LAYOUTS: Record<string, ComponentType<{ block: HomeBlock }>> = {
  banners: BannerBlock,
  categories: CategoryBlock,
  products: ProductRowBlock,
}

const HEADING = 'Game keys, gift cards and subscriptions'

export default function HomePage() {
  const { data, error } = useApi<{ data: HomeBlock[] }>('/home')
  useTitle(HEADING)

  if (error) {
    return (
      <section className="container notice">
        <h1>The homepage could not be loaded</h1>
        <p>{error.message}</p>
        <Link to="/store" className="button-outline">
          Browse the store
        </Link>
      </section>
    )
  }

  // Every block loads its own content, so a slow or broken one does not hold up the rest.
  return (
    <>
      <h1 className={`container ${styles.heading}`}>{HEADING}</h1>
      {data?.data.map((block) => {
        const Layout = LAYOUTS[block.layout]
        return Layout && <Layout key={block.key} block={block} />
      })}
    </>
  )
}

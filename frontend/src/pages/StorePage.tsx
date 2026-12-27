import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import Filters from '../components/Filters'
import Pagination from '../components/Pagination'
import ProductCard from '../components/ProductCard'
import { type Catalog, useApi } from '../lib/api'
import { formatNumber } from '../lib/format'
import { useTitle } from '../lib/head'
import styles from './StorePage.module.css'

const SORTS = [
  { value: 'popular', label: 'Most popular' },
  { value: 'price_asc', label: 'Price: low to high' },
  { value: 'price_desc', label: 'Price: high to low' },
  { value: 'discount', label: 'Biggest discount' },
  { value: 'newest', label: 'Newest first' },
]

const RELEVANCE = { value: 'relevance', label: 'Most relevant' }

/** The address bar holds all filters, so any store view can be shared or bookmarked. */
export default function StorePage() {
  const [params, setParams] = useSearchParams()
  const [filtersOpen, setFiltersOpen] = useState(false)
  const { data, error, loading } = useApi<Catalog>(`/products?${params}`)
  const search = params.get('search')
  const type = data?.facets.type.find((option) => option.value === params.get('type'))
  const heading = search
    ? `Results for “${search}”`
    : (type?.label ?? 'Games, gift cards, top-ups and more')
  useTitle(heading)
  const sorts = search ? [RELEVANCE, ...SORTS] : SORTS

  function update(changes: Record<string, string>) {
    const next = new URLSearchParams(params)
    next.delete('page') // a different selection starts from the first page
    for (const [name, value] of Object.entries(changes)) {
      if (value) next.set(name, value)
      else next.delete(name)
    }
    setParams(next)
  }

  function linkToPage(page: number) {
    const next = new URLSearchParams(params)
    if (page > 1) next.set('page', String(page))
    else next.delete('page')
    return { search: next.toString() }
  }

  if (error) {
    return (
      <section className="notice">
        <h1>The store could not be loaded</h1>
        <p>{error.message}</p>
        <Link to="/store" className="button-outline">
          Clear filters
        </Link>
      </section>
    )
  }

  if (!data) return <p role="status">Loading products…</p>

  return (
    <>
      <h1>{heading}</h1>
      <div className={styles.layout}>
        <aside>
          <button
            type="button"
            className={`button-outline ${styles.toggle}`}
            aria-expanded={filtersOpen}
            onClick={() => setFiltersOpen(!filtersOpen)}
          >
            Filters
          </button>
          <div className={filtersOpen ? undefined : styles.collapsed}>
            <Filters facets={data.facets} params={params} onChange={update} />
          </div>
        </aside>
        <section aria-busy={loading} className={loading ? styles.loading : undefined}>
          <div className={styles.toolbar}>
            <p role="status">
              Results found: <b>{formatNumber(data.meta.total)}</b>
            </p>
            <select
              aria-label="Sort by"
              value={params.get('sort') ?? sorts[0].value}
              onChange={(event) => update({ sort: event.target.value })}
            >
              {sorts.map((sort) => (
                <option key={sort.value} value={sort.value}>
                  {sort.label}
                </option>
              ))}
            </select>
          </div>
          {data.data.length > 0 ? (
            <div className="product-grid">
              {data.data.map((product) => (
                <ProductCard key={product.slug} product={product} />
              ))}
            </div>
          ) : (
            <div className="notice">
              <h2>Nothing matches this selection</h2>
              <Link to="/store" className="button-outline">
                Clear filters
              </Link>
            </div>
          )}
          <Pagination page={data.meta.current_page} lastPage={data.meta.last_page} linkTo={linkToPage} />
        </section>
      </div>
    </>
  )
}

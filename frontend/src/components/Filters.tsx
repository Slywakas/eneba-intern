import { type FormEvent } from 'react'
import type { Catalog, FacetName } from '../lib/api'
import { formatNumber } from '../lib/format'
import styles from './Filters.module.css'

const GROUPS: { name: FacetName; title: string }[] = [
  { name: 'type', title: 'Product type' },
  { name: 'platform', title: 'Platform' },
  { name: 'region', title: 'Region' },
  { name: 'genre', title: 'Genre' },
]

type Props = {
  facets: Catalog['facets']
  params: URLSearchParams
  onChange: (changes: Record<string, string>) => void
}

export default function Filters({ facets, params, onChange }: Props) {
  const selected = (name: FacetName) => params.get(name)?.split(',').filter(Boolean) ?? []

  function toggle(name: FacetName, value: string) {
    const current = selected(name)
    const next = current.includes(value)
      ? current.filter((item) => item !== value)
      : [...current, value]
    onChange({ [name]: next.join(',') })
  }

  function submitPrice(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    onChange({ price_min: String(form.get('price_min')), price_max: String(form.get('price_max')) })
  }

  const priceMin = params.get('price_min') ?? ''
  const priceMax = params.get('price_max') ?? ''

  return (
    <div className={styles.filters}>
      <form key={`${priceMin}-${priceMax}`} className={styles.group} onSubmit={submitPrice}>
        <h2>Price range (EUR)</h2>
        <div className={styles.price}>
          <input name="price_min" type="number" min="0" max="100000" step="0.01" defaultValue={priceMin} placeholder="Min" aria-label="Minimum price" />
          <input name="price_max" type="number" min="0" max="100000" step="0.01" defaultValue={priceMax} placeholder="Max" aria-label="Maximum price" />
          <button type="submit">Go</button>
        </div>
      </form>
      {GROUPS.filter(({ name }) => facets[name].length > 0).map(({ name, title }) => (
        <details key={name} className={styles.group} open>
          <summary>{title}</summary>
          {facets[name].map((option) => (
            <label key={option.value} className={styles.option}>
              <input
                type="checkbox"
                checked={selected(name).includes(option.value)}
                onChange={() => toggle(name, option.value)}
              />
              <span>{option.label}</span>
              <small>{formatNumber(option.count)}</small>
            </label>
          ))}
        </details>
      ))}
    </div>
  )
}

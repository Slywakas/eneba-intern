import { type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { BRAND } from '../lib/brand'
import styles from './Header.module.css'
import { SearchIcon } from './icons'

const LINKS = [
  { label: 'All products', to: '/store' },
  { label: 'Games', to: '/store?type=game' },
  { label: 'DLC', to: '/store?type=dlc' },
  { label: 'Gift cards', to: '/store?type=gift_card' },
  { label: 'Subscriptions', to: '/store?type=subscription' },
  { label: 'Software', to: '/store?type=software' },
]

export default function Header() {
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const search = params.get('search') ?? ''

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const text = String(new FormData(event.currentTarget).get('search')).trim()
    navigate(text ? `/store?${new URLSearchParams({ search: text })}` : '/store')
  }

  return (
    <header>
      <div className={`container ${styles.top}`}>
        <Link to="/" className={styles.logo}>
          <svg viewBox="0 0 32 32" width="36" height="36" aria-hidden="true">
            <circle cx="11" cy="16" r="7" fill="none" stroke="#fad318" strokeWidth="5" />
            <path d="M18 16h12M24 16v6M29 16v5" stroke="#63e3c2" strokeWidth="4.5" fill="none" />
          </svg>
          {BRAND}
        </Link>
        <form role="search" className={styles.search} onSubmit={submit}>
          <button type="submit" aria-label="Search">
            <SearchIcon />
          </button>
          {/* The key resets the field when the search in the address changes. */}
          <input
            key={search}
            name="search"
            type="search"
            maxLength={100}
            defaultValue={search}
            aria-label="Search products"
            placeholder="Search for games, top-ups and more"
          />
        </form>
      </div>
      <nav className={styles.nav} aria-label="Categories">
        <div className={`container ${styles.links}`}>
          {LINKS.map((link) => (
            <Link key={link.to} to={link.to}>
              {link.label}
            </Link>
          ))}
        </div>
      </nav>
    </header>
  )
}

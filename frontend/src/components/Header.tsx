import { Link, useSearchParams } from 'react-router-dom'
import { post } from '../lib/api'
import { BRAND } from '../lib/brand'
import { useCart } from '../lib/cart'
import { session } from '../lib/session'
import styles from './Header.module.css'
import { CartIcon } from './icons'
import SearchBox from './SearchBox'

const LINKS = [
  { label: 'All products', to: '/store' },
  { label: 'Games', to: '/store?type=game' },
  { label: 'DLC', to: '/store?type=dlc' },
  { label: 'Gift cards', to: '/store?type=gift_card' },
  { label: 'Subscriptions', to: '/store?type=subscription' },
  { label: 'Software', to: '/store?type=software' },
]

export default function Header() {
  const [params] = useSearchParams()
  const search = params.get('search') ?? ''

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
        {/* The key resets the field when the search in the address changes. */}
        <SearchBox key={search} initialText={search} />
        <Account />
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

function Account() {
  const user = session.use()
  const count = useCart().reduce((sum, item) => sum + item.quantity, 0)

  async function signOut() {
    try {
      await post('/logout')
      session.set(null)
    } catch {
      // Still signed in, and the header keeps showing that.
    }
  }

  return (
    <div className={styles.account}>
      {user && (
        <>
          <Link to="/orders">My orders</Link>
          <button type="button" title={`Signed in as ${user.email}`} onClick={signOut}>
            Log out
          </button>
        </>
      )}
      {user === null && <Link to="/login">Log in</Link>}
      <Link to="/cart" className={styles.cart} aria-label={`Cart, items: ${count}`}>
        <CartIcon />
        {count > 0 && <span>{count}</span>}
      </Link>
    </div>
  )
}

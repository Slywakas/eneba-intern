import { Link, type To } from 'react-router-dom'
import styles from './Pagination.module.css'

type Props = { page: number; lastPage: number; linkTo: (page: number) => To }

export default function Pagination({ page, lastPage, linkTo }: Props) {
  if (lastPage <= 1) return null

  // First, last and the current page with its neighbours; a gap is shown as an ellipsis.
  const pages = Array.from({ length: lastPage }, (_, index) => index + 1).filter(
    (number) => number === 1 || number === lastPage || Math.abs(number - page) <= 1,
  )

  return (
    <nav className={styles.pagination} aria-label="Pages">
      {pages.map((number, index) => (
        <span key={number}>
          {index > 0 && number - pages[index - 1] > 1 && <i>…</i>}
          {/* Links, not buttons: search engines find the other pages through them. */}
          <Link
            to={linkTo(number)}
            aria-label={`Page ${number}`}
            aria-current={number === page ? 'page' : undefined}
            onClick={() => window.scrollTo(0, 0)}
          >
            {number}
          </Link>
        </span>
      ))}
    </nav>
  )
}

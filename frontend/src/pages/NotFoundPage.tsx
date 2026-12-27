import { Link } from 'react-router-dom'
import { useTitle } from '../lib/head'

export default function NotFoundPage() {
  useTitle('Page not found')
  return (
    <section className="notice">
      <h1>Page not found</h1>
      <p>This page does not exist or has moved.</p>
      <Link to="/store" className="button-outline">
        Browse the store
      </Link>
    </section>
  )
}

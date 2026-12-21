import { Link } from 'react-router-dom'

export default function NotFoundPage() {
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

import { Link } from 'react-router-dom'
import { BRAND } from '../lib/brand'

export default function Footer() {
  return (
    <footer className="footer">
      <div className="container">
        <p>
          {BRAND} is a student project made for the Eneba internship assignment. It is not
          affiliated with Eneba, no real money is involved and the keys do not activate anything.
        </p>
        <p>
          <Link to="/how-it-works">How it works</Link>
        </p>
      </div>
    </footer>
  )
}

import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { session } from '../lib/session'

/** Pages inside are only for signed-in users; guests sign in first and then come back. */
export default function RequireUser() {
  const user = session.use()
  const { pathname } = useLocation()

  if (user === undefined) return <p role="status">Loading…</p>
  if (user === null) return <Navigate to="/login" state={{ from: pathname }} replace />
  return <Outlet />
}

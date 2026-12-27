import { NavLink, Outlet } from 'react-router-dom'
import { send } from '../../lib/api'
import { useTitle } from '../../lib/head'
import { session } from '../../lib/session'
import { useSubmit } from '../../lib/useSubmit'
import styles from './Account.module.css'

const TABS = [
  { to: '/account', label: 'Profile' },
  { to: '/account/orders', label: 'Orders' },
  { to: '/account/security', label: 'Security' },
  { to: '/account/referrals', label: 'Invite friends' },
]

/** The account menu; the chosen page appears beside it. */
export default function AccountLayout() {
  const user = session.use()
  useTitle('My account')
  const signOut = useSubmit(async () => {
    await send('POST', '/logout')
    session.set(null) // RequireUser then shows the sign-in form
  })

  return (
    <>
      <h1>Hello, {user?.name}</h1>
      <div className={styles.layout}>
        <div className={styles.menu}>
          <nav aria-label="Account">
            {TABS.map((tab) => (
              <NavLink key={tab.to} to={tab.to} end>
                {tab.label}
              </NavLink>
            ))}
          </nav>
          <form onSubmit={signOut.submit}>
            <button disabled={signOut.sending}>Log out</button>
          </form>
          {signOut.failure && (
            <p role="alert" className="error">
              {signOut.failure}
            </p>
          )}
        </div>
        <div className={styles.content}>
          <Outlet />
        </div>
      </div>
    </>
  )
}

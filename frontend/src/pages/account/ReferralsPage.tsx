import CopyText from '../../components/CopyText'
import { type Referrals, useApi } from '../../lib/api'
import { formatDate, formatPrice } from '../../lib/format'
import styles from './Account.module.css'
import Stats from './Stats'

export default function ReferralsPage() {
  const { data, error } = useApi<{ data: Referrals }>('/account/referrals')

  if (error) return <p className="error">{error.message}</p>
  if (!data) return <p role="status">Loading invitations…</p>

  const referrals = data.data

  return (
    <>
      <section className={`panel ${styles.section}`}>
        <h2>Invite friends, earn {referrals.reward_percent}%</h2>
        <p>
          When a friend creates an account with your link, you get {referrals.reward_percent}% of what
          they pay for their first order. It becomes store credit and lowers your next payment by
          itself.
        </p>
        <CopyText text={`${window.location.origin}/register?ref=${referrals.code}`} />
      </section>
      <Stats
        items={{
          'Friends joined': String(referrals.friends_count),
          'Earned in total': formatPrice(referrals.earned_cents),
          'Credit to spend': formatPrice(referrals.credit_cents),
        }}
      />
      {referrals.friends.length > 0 && (
        <section className={styles.section}>
          <h2>Your friends</h2>
          <ul className="rows">
            {referrals.friends.map((friend, index) => (
              <li key={index} className={styles.row}>
                <div>
                  <b>{friend.name}</b>
                  <p className="muted">Joined {formatDate(friend.joined_at)}</p>
                </div>
                {friend.reward_cents > 0 ? (
                  <b className="success">+{formatPrice(friend.reward_cents)}</b>
                ) : (
                  <span className="muted">No reward yet</span>
                )}
              </li>
            ))}
          </ul>
        </section>
      )}
    </>
  )
}

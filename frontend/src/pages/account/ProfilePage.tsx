import { useState } from 'react'
import Field from '../../components/Field'
import { type Account, send, useApi } from '../../lib/api'
import { formatDate, formatPrice } from '../../lib/format'
import { session, type User } from '../../lib/session'
import { useSubmit } from '../../lib/useSubmit'
import Stats from './Stats'

export default function ProfilePage() {
  const user = session.use()!
  const { data } = useApi<{ data: Account }>('/account')
  const [email, setEmail] = useState(user.email)
  const form = useSubmit(async (values) => {
    const saved = await send<{ data: User }>('PATCH', '/account', values)
    session.set(saved.data)
    setEmail(saved.data.email)
  })

  return (
    <>
      {data && (
        <Stats
          items={{
            'Store credit': formatPrice(data.data.credit_cents),
            'Paid orders': String(data.data.paid_orders),
            'Keys bought': String(data.data.keys),
            'Member since': formatDate(data.data.member_since),
          }}
        />
      )}
      <form className="form" onSubmit={form.submit}>
        <h2>Your details</h2>
        {form.failure && (
          <p role="alert" className="error">
            {form.failure}
          </p>
        )}
        <Field
          name="name"
          label="Name"
          errors={form.fields}
          defaultValue={user.name}
          required
          maxLength={100}
          autoComplete="name"
        />
        <Field
          name="email"
          label="Email"
          errors={form.fields}
          type="email"
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          required
          maxLength={255}
          autoComplete="email"
        />
        {email !== user.email && (
          <Field
            name="current_password"
            label="Current password"
            hint="Needed because you sign in with this email"
            errors={form.fields}
            type="password"
            required
            autoComplete="current-password"
          />
        )}
        <button className="button" disabled={form.sending}>
          Save changes
        </button>
        {form.done && (
          <p role="status" className="success">
            Saved
          </p>
        )}
      </form>
    </>
  )
}

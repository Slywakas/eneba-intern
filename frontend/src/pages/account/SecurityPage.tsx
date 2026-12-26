import Field from '../../components/Field'
import { type Device, send, useApi } from '../../lib/api'
import { formatMoment } from '../../lib/format'
import { session } from '../../lib/session'
import { useSubmit } from '../../lib/useSubmit'
import styles from './Account.module.css'

export default function SecurityPage() {
  const devices = useApi<{ data: Device[] }>('/account/sessions')

  return (
    <>
      <PasswordForm onChanged={devices.reload} />
      <section className={styles.section}>
        <h2>Where you are signed in</h2>
        {devices.error && <p className="error">{devices.error.message}</p>}
        <ul className="rows">
          {devices.data?.data.map((device, index) => (
            <li key={index} className={styles.row}>
              <div>
                <b>{device.device}</b>
                <p className="muted">
                  {device.ip}, active {formatMoment(device.last_active)}
                </p>
              </div>
              {device.current && <span className={styles.current}>This device</span>}
            </li>
          ))}
        </ul>
        {devices.data?.data.some((device) => !device.current) && (
          <SignOutOthers onDone={devices.reload} />
        )}
      </section>
      <DeleteAccount />
    </>
  )
}

function PasswordForm({ onChanged }: { onChanged: () => void }) {
  const form = useSubmit(async (values) => {
    await send('PUT', '/account/password', values)
    onChanged()
  })
  const rules = { type: 'password', required: true, maxLength: 72, errors: form.fields }

  return (
    <form className="form" onSubmit={form.submit}>
      <h2>Change password</h2>
      {form.failure && (
        <p role="alert" className="error">
          {form.failure}
        </p>
      )}
      <Field {...rules} name="current_password" label="Current password" autoComplete="current-password" />
      <Field
        {...rules}
        name="password"
        label="New password"
        hint="At least 8 characters"
        minLength={8}
        autoComplete="new-password"
      />
      <Field {...rules} name="password_confirmation" label="Repeat new password" autoComplete="new-password" />
      <button className="button" disabled={form.sending}>
        Change password
      </button>
      {form.done && (
        <p role="status" className="success">
          Password changed. Other devices were signed out.
        </p>
      )}
    </form>
  )
}

function SignOutOthers({ onDone }: { onDone: () => void }) {
  const form = useSubmit(async () => {
    await send('DELETE', '/account/sessions')
    onDone()
  })

  return (
    <form onSubmit={form.submit}>
      <button className="button-outline" disabled={form.sending}>
        Log out other devices
      </button>
      {form.failure && (
        <p role="alert" className="error">
          {form.failure}
        </p>
      )}
    </form>
  )
}

function DeleteAccount() {
  const form = useSubmit(async (values) => {
    await send('DELETE', '/account', values)
    session.set(null)
  })

  return (
    <details className={styles.danger}>
      <summary>Delete account</summary>
      <form className="form" onSubmit={form.submit}>
        <p>
          Your name and email are erased and you lose access to your orders, keys and store credit.
          This cannot be undone.
        </p>
        {form.failure && (
          <p role="alert" className="error">
            {form.failure}
          </p>
        )}
        <Field
          name="password"
          label="Your password"
          errors={form.fields}
          type="password"
          required
          autoComplete="current-password"
        />
        <button className="button-outline" disabled={form.sending}>
          Delete my account forever
        </button>
      </form>
    </details>
  )
}

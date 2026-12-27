import { Link, Navigate, useLocation } from 'react-router-dom'
import Field from '../components/Field'
import { send } from '../lib/api'
import { useTitle } from '../lib/head'
import { session, type User } from '../lib/session'
import { useSubmit } from '../lib/useSubmit'

const TEXTS = {
  login: { title: 'Log in', other: 'No account yet?', otherLink: 'Create one', otherPath: '/register' },
  register: { title: 'Create an account', other: 'Have an account?', otherLink: 'Log in', otherPath: '/login' },
}

export default function AuthPage({ mode }: { mode: 'login' | 'register' }) {
  const user = session.use()
  const { state, search } = useLocation() as { state: { from?: string } | null; search: string }
  // An invitation link looks like /register?ref=CODE.
  const referralCode = new URLSearchParams(search).get('ref')
  const form = useSubmit(async (values) => {
    const { data } = await send<{ data: User }>('POST', `/${mode}`, values)
    session.set(data)
  })
  const texts = TEXTS[mode]
  useTitle(texts.title)

  // Also runs right after a successful sign-in, when the user appears in the session.
  if (user) return <Navigate to={state?.from ?? '/'} replace />

  return (
    <form className="form form-page" onSubmit={form.submit}>
      <h1>{texts.title}</h1>
      {form.failure && (
        <p role="alert" className="error">
          {form.failure}
        </p>
      )}
      {mode === 'register' && (
        <>
          {referralCode && <p>A friend invited you. Welcome!</p>}
          {referralCode && <input type="hidden" name="referral_code" value={referralCode} />}
          <Field name="name" label="Name" errors={form.fields} required maxLength={100} autoComplete="name" />
        </>
      )}
      <Field
        name="email"
        label="Email"
        errors={form.fields}
        type="email"
        required
        maxLength={255}
        autoComplete="email"
      />
      <Field
        name="password"
        label="Password"
        hint={mode === 'register' ? 'At least 8 characters' : undefined}
        errors={form.fields}
        type="password"
        required
        minLength={mode === 'register' ? 8 : undefined}
        maxLength={72}
        autoComplete={mode === 'register' ? 'new-password' : 'current-password'}
      />
      <button className="button" disabled={form.sending}>
        {texts.title}
      </button>
      <p>
        {texts.other}{' '}
        <Link to={{ pathname: texts.otherPath, search }} state={state}>
          {texts.otherLink}
        </Link>
      </p>
    </form>
  )
}

import { type FormEvent, useState } from 'react'
import { Link, Navigate, useLocation } from 'react-router-dom'
import { ApiError, post } from '../lib/api'
import { session, type User } from '../lib/session'
import styles from './AuthPage.module.css'

const TEXTS = {
  login: { title: 'Log in', other: 'No account yet?', otherLink: 'Create one', otherPath: '/register' },
  register: { title: 'Create an account', other: 'Have an account?', otherLink: 'Log in', otherPath: '/login' },
}

export default function AuthPage({ mode }: { mode: 'login' | 'register' }) {
  const user = session.use()
  const state = useLocation().state as { from?: string } | null
  const [error, setError] = useState<Error | null>(null)
  const [sending, setSending] = useState(false)
  const texts = TEXTS[mode]

  // Also runs right after a successful sign-in, when the user appears in the session.
  if (user) return <Navigate to={state?.from ?? '/'} replace />

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setSending(true)
    setError(null)
    try {
      const values = Object.fromEntries(new FormData(event.currentTarget))
      const { data } = await post<{ data: User }>(`/${mode}`, values)
      session.set(data)
    } catch (reason) {
      setError(reason as Error)
      setSending(false)
    }
  }

  const fields = error instanceof ApiError ? error.fields : {}
  const describe = (name: string) => ({
    name,
    'aria-invalid': name in fields,
    'aria-describedby': name in fields ? `${name}-error` : undefined,
  })
  const fieldError = (name: string) =>
    fields[name] && (
      <span id={`${name}-error`} role="alert" className="error">
        {fields[name][0]}
      </span>
    )

  return (
    <form className={styles.form} onSubmit={submit}>
      <h1>{texts.title}</h1>
      {error && Object.keys(fields).length === 0 && (
        <p role="alert" className="error">
          {error.message}
        </p>
      )}
      {mode === 'register' && (
        <label>
          Name
          <input {...describe('name')} required maxLength={100} autoComplete="name" />
          {fieldError('name')}
        </label>
      )}
      <label>
        Email
        <input {...describe('email')} type="email" required maxLength={255} autoComplete="email" />
        {fieldError('email')}
      </label>
      <label>
        Password
        <input
          {...describe('password')}
          type="password"
          required
          minLength={mode === 'register' ? 8 : undefined}
          maxLength={72}
          autoComplete={mode === 'register' ? 'new-password' : 'current-password'}
        />
        {mode === 'register' && <small>At least 8 characters</small>}
        {fieldError('password')}
      </label>
      <button className="button" disabled={sending}>
        {texts.title}
      </button>
      <p>
        {texts.other}{' '}
        <Link to={texts.otherPath} state={state}>
          {texts.otherLink}
        </Link>
      </p>
    </form>
  )
}

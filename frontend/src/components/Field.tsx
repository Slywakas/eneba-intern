import type { InputHTMLAttributes } from 'react'

type Props = InputHTMLAttributes<HTMLInputElement> & {
  name: string
  label: string
  hint?: string
  /** All messages of the form; the field picks its own. */
  errors: Record<string, string[]>
}

export default function Field({ name, label, hint, errors, ...input }: Props) {
  const error = errors[name]?.[0]
  const errorId = `${name}-error`

  return (
    <label>
      {label}
      <input
        {...input}
        name={name}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? errorId : undefined}
      />
      {hint && <small>{hint}</small>}
      {error && (
        <span id={errorId} role="alert" className="error">
          {error}
        </span>
      )}
    </label>
  )
}

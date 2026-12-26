import { type FormEvent, useState } from 'react'
import { ApiError } from './api'

/** State of a form: sends its values and keeps the error or the success for display. */
export function useSubmit(action: (values: Record<string, string>) => Promise<void>) {
  const [error, setError] = useState<Error | null>(null)
  const [sending, setSending] = useState(false)
  const [done, setDone] = useState(false)

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    setSending(true)
    setError(null)
    setDone(false)
    try {
      await action(Object.fromEntries(new FormData(form)) as Record<string, string>)
      setDone(true)
      // Passwords should not stay on the screen after they were used.
      form.querySelectorAll<HTMLInputElement>('input[type=password]').forEach((input) => {
        input.value = ''
      })
    } catch (reason) {
      setError(reason as Error)
    } finally {
      setSending(false)
    }
  }

  const fields = error instanceof ApiError ? error.fields : {}
  return {
    submit,
    sending,
    done,
    /** Messages for single fields, shown next to them. */
    fields,
    /** Any other failure, shown above the form. */
    failure: error && Object.keys(fields).length === 0 ? error.message : null,
  }
}

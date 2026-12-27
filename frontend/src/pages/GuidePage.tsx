import { useApi } from '../lib/api'
import { useTitle } from '../lib/head'
import styles from './GuidePage.module.css'

export default function GuidePage() {
  const { data, error } = useApi<{ data: string }>('/guide')
  useTitle('How it works')

  if (error) return <p className="error">{error.message}</p>
  if (!data) return <p role="status">Loading…</p>

  // Our own text, converted from Markdown on the server. Nothing in it comes from visitors.
  return <article className={styles.guide} dangerouslySetInnerHTML={{ __html: data.data }} />
}

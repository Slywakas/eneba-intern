import styles from './Account.module.css'

export default function Stats({ items }: { items: Record<string, string> }) {
  return (
    <dl className={styles.stats}>
      {Object.entries(items).map(([label, value]) => (
        <div key={label}>
          <dt>{label}</dt>
          <dd>{value}</dd>
        </div>
      ))}
    </dl>
  )
}

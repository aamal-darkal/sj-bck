import type { ReactNode } from 'react'
import { Link } from 'react-router'
import styles from './StatGrid.module.css'

type StatProps = {
  label: string
  value: number
  to?: string
}

/** One figure; with "to" the label links to the page that lists those items. */
export function Stat({ label, value, to }: StatProps) {
  return (
    <div className={styles.stat}>
      <dt className={styles.label}>{to ? <Link to={to}>{label}</Link> : label}</dt>
      <dd className={styles.value}>{value}</dd>
    </div>
  )
}

export function StatGrid({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section aria-label={title} className={styles.group}>
      <h3>{title}</h3>
      <dl className={styles.grid}>{children}</dl>
    </section>
  )
}

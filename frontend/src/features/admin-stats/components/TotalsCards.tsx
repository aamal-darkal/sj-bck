import type { ReactNode } from 'react'
import { StatLink } from '../../stats/components/StatLink'
import { summaryIcons, type SummaryIcon, type SummaryTone } from '../../stats/components/summaryIcons'
import styles from './TotalsCards.module.css'

type TotalRow = { label: string; value: number; to?: string }

type TotalsCardProps = {
  title: string
  icon: SummaryIcon
  tone: SummaryTone
  rows: TotalRow[]
  wide?: boolean
}

export function TotalsGrid({ children }: { children: ReactNode }) {
  return <div className={styles.grid}>{children}</div>
}

/** A group of current totals; on wide screens, wide cards fill half a row and the others a third. */
export function TotalsCard({ title, icon, tone, rows, wide = false }: TotalsCardProps) {
  return (
    <section aria-label={title} className={`${styles.card} ${wide ? styles.wide : ''}`}>
      <header className={styles.header}>
        <span className={`${styles.tile} ${styles[tone]}`}>{summaryIcons[icon]}</span>
        <h3>{title}</h3>
      </header>
      <dl className={styles.rows}>
        {rows.map((row) => (
          <div key={row.label} className={styles.row}>
            <dt className={styles.label}>{row.to ? <StatLink to={row.to}>{row.label}</StatLink> : row.label}</dt>
            <dd className={styles.value}>{row.value}</dd>
          </div>
        ))}
      </dl>
    </section>
  )
}

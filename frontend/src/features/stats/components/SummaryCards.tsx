import { StatLink } from './StatLink'
import { summaryIcons, type SummaryIcon, type SummaryTone } from './summaryIcons'
import styles from './SummaryCards.module.css'

type SummaryItem = {
  label: string
  value: number | string
  to?: string
  tone: SummaryTone
  icon: SummaryIcon
}

export function SummaryCards({ items }: { items: SummaryItem[] }) {
  return (
    <ul className={styles.list}>
      {items.map((item) => (
        <li key={item.label} className={styles.card}>
          <span className={`${styles.tile} ${styles[item.tone]}`}>{summaryIcons[item.icon]}</span>
          <span className={styles.text}>
            <span className={styles.label}>{item.to ? <StatLink to={item.to}>{item.label}</StatLink> : item.label}</span>
            <span className={styles.value}>{item.value}</span>
          </span>
        </li>
      ))}
    </ul>
  )
}

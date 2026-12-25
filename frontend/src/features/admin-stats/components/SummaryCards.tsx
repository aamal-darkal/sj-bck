import type { ReactNode } from 'react'
import styles from './SummaryCards.module.css'

type SummaryItem = {
  label: string
  value: number
  tone: 'primary' | 'success' | 'warning' | 'accent'
  icon: 'users' | 'building' | 'calendar' | 'map'
}

const icon = (paths: ReactNode) => (
  <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
    {paths}
  </svg>
)

const summaryIcons = {
  users: icon(
    <>
      <circle cx="9" cy="8" r="3.2" />
      <path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6" />
      <path d="M16 5a3 3 0 0 1 0 6M18 14.4c1.8.7 3 2.4 3 4.6" />
    </>,
  ),
  building: icon(
    <>
      <path d="M5 21V4h9v17M14 9h5v12M3 21h18" />
      <path d="M8 8h3M8 12h3M8 16h3" />
    </>,
  ),
  calendar: icon(
    <>
      <rect x="3.5" y="5" width="17" height="15" rx="3" />
      <path d="M8 3v4M16 3v4M3.5 10h17" />
    </>,
  ),
  map: icon(
    <>
      <path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2Z" />
      <path d="M9 4v14M15 6v14" />
    </>,
  ),
}

export function SummaryCards({ items }: { items: SummaryItem[] }) {
  return (
    <ul className={styles.list}>
      {items.map((item) => (
        <li key={item.label} className={styles.card}>
          <span className={`${styles.tile} ${styles[item.tone]}`}>{summaryIcons[item.icon]}</span>
          <span className={styles.text}>
            <span className={styles.label}>{item.label}</span>
            <span className={styles.value}>{item.value}</span>
          </span>
        </li>
      ))}
    </ul>
  )
}

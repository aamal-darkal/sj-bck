import { Link } from 'react-router'
import { Badge } from '../../../shared/ui'
import { bookingStatusLabels, bookingStatusTones, type BookingStatus } from '../../bookings/types'
import styles from './StatPanels.module.css'

const statuses = Object.keys(bookingStatusLabels) as BookingStatus[]

type Bar = { label: string; value: number; to?: string; tone?: 'primary' | 'accent' | 'success' | 'star' }

/** Rows with a proportional bar, as in the design's progress lists. */
export function BarList({ title, bars }: { title: string; bars: Bar[] }) {
  const max = Math.max(1, ...bars.map((bar) => bar.value))

  return (
    <section aria-label={title} className={styles.panel}>
      <h3>{title}</h3>
      <div className={styles.bars}>
        {bars.map((bar) => (
          <div key={bar.label} className={styles.bar}>
            <span className={styles.barLabel}>{bar.to ? <Link to={bar.to}>{bar.label}</Link> : bar.label}</span>
            <span className={styles.barValue}>{bar.value}</span>
            <span className={styles.track}>
              <span className={`${styles.fill} ${styles[bar.tone ?? 'primary']}`} style={{ inlineSize: `${(bar.value / max) * 100}%` }} />
            </span>
          </div>
        ))}
      </div>
    </section>
  )
}

/** The statuses that have bookings in one row, each in its own tone. */
export function StatusSummary({ counts }: { counts: Record<BookingStatus, number> }) {
  return (
    <div className={styles.badges}>
      {statuses
        .filter((status) => counts[status] > 0)
        .map((status) => (
          <Badge key={status} tone={bookingStatusTones[status]}>
            {bookingStatusLabels[status]}: {counts[status]}
          </Badge>
        ))}
    </div>
  )
}

/** A count next to a status pill, as in the design's booking status card. */
export function StatusList({ title, counts, linkTo }: { title: string; counts: Record<BookingStatus, number>; linkTo?: (status: BookingStatus) => string }) {
  return (
    <section aria-label={title} className={styles.panel}>
      <h3>{title}</h3>
      <div className={styles.statuses}>
        {statuses.map((status) => (
          <div key={status} className={styles.status}>
            <span className={styles.statusValue}>{counts[status]}</span>
            <Badge tone={bookingStatusTones[status]}>{linkTo ? <Link to={linkTo(status)}>{bookingStatusLabels[status]}</Link> : bookingStatusLabels[status]}</Badge>
          </div>
        ))}
      </div>
    </section>
  )
}

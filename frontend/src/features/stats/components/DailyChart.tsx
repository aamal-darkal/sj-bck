import { useState } from 'react'
import { formatDayMonth } from '../../../shared/utils/formatDate'
import styles from './DailyChart.module.css'

export type DayCount = { date: string; count: number }

const width = 100
const height = 100

/** Whole-number steps, five gridlines at most. */
function scale(max: number) {
  const step = Math.max(1, Math.ceil(max / 4))
  const lines = Math.max(1, Math.ceil(max / step))

  return { top: step * lines, ticks: Array.from({ length: lines + 1 }, (_, index) => step * (lines - index)) }
}

/** A line of daily counts, read from right to left: the oldest day on the right and today on the left. */
export function DailyChart({ title, total, days }: { title: string; total: number; days: DayCount[] }) {
  const [active, setActive] = useState<number | null>(null)
  const { top, ticks } = scale(Math.max(...days.map((day) => day.count)))
  const last = Math.max(1, days.length - 1)
  const start = (index: number) => (index / last) * width
  const y = (count: number) => height - (count / top) * height
  const line = days.map((day, index) => `${index === 0 ? 'M' : 'L'}${width - start(index)} ${y(day.count)}`).join(' ')
  const chosen = active === null ? undefined : days[active]
  const labelled = [0, Math.round(last / 2), last]

  return (
    <section aria-label={title} className={styles.panel}>
      <div className={styles.header}>
        <h3>{title}</h3>
        <strong>{total}</strong>
      </div>
      <div className={styles.chart} aria-hidden="true">
        <div className={styles.ticks}>
          {ticks.map((tick) => (
            <span key={tick}>{tick}</span>
          ))}
        </div>
        <div
          className={styles.plot}
          onPointerMove={(event) => {
            const box = event.currentTarget.getBoundingClientRect()
            const index = Math.round(((box.right - event.clientX) / box.width) * last)
            setActive(Math.min(last, Math.max(0, index)))
          }}
          onPointerLeave={() => setActive(null)}
        >
          {ticks.map((tick) => (
            <span key={tick} className={styles.gridline} style={{ insetBlockStart: `${y(tick)}%` }} />
          ))}
          <svg viewBox={`0 0 ${width} ${height}`} preserveAspectRatio="none" className={styles.svg}>
            <path d={`${line} L0 ${height} L${width} ${height} Z`} className={styles.area} />
            <path d={line} className={styles.line} />
          </svg>
          {active !== null && chosen && (
            <>
              <span className={styles.crosshair} style={{ insetInlineStart: `${start(active)}%` }} />
              <span className={styles.dot} style={{ insetInlineStart: `${start(active)}%`, insetBlockStart: `${y(chosen.count)}%` }} />
              <span className={styles.tooltip} style={{ insetInlineStart: `${start(active)}%`, transform: `translateX(${start(active)}%)` }}>
                {formatDayMonth(chosen.date)}: <strong>{chosen.count}</strong>
              </span>
            </>
          )}
        </div>
        <div className={styles.dates}>
          {labelled.map((index) => days[index] && <span key={index}>{formatDayMonth(days[index].date)}</span>)}
        </div>
      </div>
      <table className={styles.table}>
        <caption>{title}</caption>
        <tbody>
          {days
            .filter((day) => day.count > 0)
            .map((day) => (
              <tr key={day.date}>
                <th scope="row">{formatDayMonth(day.date)}</th>
                <td>{day.count}</td>
              </tr>
            ))}
        </tbody>
      </table>
    </section>
  )
}

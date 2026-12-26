import { formatAverage, formatRatingsCount } from '../utils/formatRating'
import styles from './Stars.module.css'

/** The average with the number of ratings, or a note when nothing is rated yet (never a 0-star score). */
export function RatingSummary({ average, count }: { average: string | null; count: number }) {
  if (average === null) {
    return <>لا توجد تقييمات</>
  }

  return (
    <span className={styles.summary}>
      <span className={styles.filled}>★</span> <strong>{formatAverage(average)}</strong> ({formatRatingsCount(count)})
    </span>
  )
}

import styles from './Stars.module.css'

const max = 5

/** A rating as five stars, the given ones filled. */
export function Stars({ value }: { value: number }) {
  return (
    <span role="img" aria-label={`${value} من ${max}`} className={styles.stars}>
      <span className={styles.filled}>{'★'.repeat(value)}</span>
      <span className={styles.empty}>{'★'.repeat(max - value)}</span>
    </span>
  )
}

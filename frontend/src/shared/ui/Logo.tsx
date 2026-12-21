import styles from './Logo.module.css'

/** The brand mark: a leaf inside a round badge, followed by the product name. */
export function Logo() {
  return (
    <span className={styles.logo}>
      <svg className={styles.mark} viewBox="0 0 32 32" aria-hidden="true">
        <circle cx="16" cy="16" r="16" fill="currentColor" />
        <path d="M9 21c0-6 4-10 13-10 0 8-4 12-10 12-1 0-2-.5-3-2z" fill="var(--color-on-primary)" />
      </svg>
      <span>رحلة ذكية</span>
    </span>
  )
}

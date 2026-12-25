import { useId, type ReactNode } from 'react'
import styles from './InfoTip.module.css'

type InfoHeadingProps = {
  /** The heading element. */
  children: ReactNode
  /** An explanation shown on hover, focus or tap of the icon beside the heading. */
  info: string
}

export function InfoHeading({ children, info }: InfoHeadingProps) {
  const tipId = useId()

  return (
    <div className={styles.heading}>
      {children}
      <button
        type="button"
        className={styles.trigger}
        aria-label="معلومات"
        aria-describedby={tipId}
        onKeyDown={(event) => event.key === 'Escape' && event.currentTarget.blur()}
      >
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9" />
          <path d="M12 11v5M12 8h.01" />
        </svg>
      </button>
      <span role="tooltip" id={tipId} className={styles.tip}>
        {info}
      </span>
    </div>
  )
}

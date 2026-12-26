import { useEffect, useRef, useState } from 'react'
import { Button } from '../../shared/ui'
import styles from './AccountMenu.module.css'

type AccountMenuProps = {
  name: string
  email: string
  className?: string
  isLoggingOut: boolean
  onLogout: () => void
}

/** The user's name, opening a small list with the email and signing out. */
export function AccountMenu({ name, email, className = '', isLoggingOut, onLogout }: AccountMenuProps) {
  const [isOpen, setIsOpen] = useState(false)
  const rootRef = useRef<HTMLDivElement>(null)
  const triggerRef = useRef<HTMLButtonElement>(null)

  useEffect(() => {
    if (!isOpen) {
      return
    }

    const closeOutside = (event: PointerEvent) => {
      if (!rootRef.current?.contains(event.target as Node)) {
        setIsOpen(false)
      }
    }
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setIsOpen(false)
        triggerRef.current?.focus()
      }
    }

    document.addEventListener('pointerdown', closeOutside)
    document.addEventListener('keydown', closeOnEscape)

    return () => {
      document.removeEventListener('pointerdown', closeOutside)
      document.removeEventListener('keydown', closeOnEscape)
    }
  }, [isOpen])

  return (
    <div ref={rootRef} className={`${styles.root} ${className}`}>
      <button
        ref={triggerRef}
        type="button"
        className={styles.trigger}
        aria-expanded={isOpen}
        aria-label={`حساب ${name}`}
        onClick={() => setIsOpen(!isOpen)}
      >
        <span className={styles.name}>{name}</span>
        <svg className={styles.arrow} viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
          <path d="m6 9 6 6 6-6" />
        </svg>
      </button>
      {isOpen && (
        <div className={styles.list}>
          <span className={styles.email}>{email}</span>
          <Button variant="secondary" loading={isLoggingOut} onClick={onLogout}>
            تسجيل الخروج
          </Button>
        </div>
      )}
    </div>
  )
}

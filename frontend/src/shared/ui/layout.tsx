import type { ReactNode } from 'react'
import { BackLink } from './BackLink'
import { InfoHeading } from './InfoTip'
import styles from './layout.module.css'

type PageProps = {
  title: string
  subtitle?: string
  /** A longer explanation, kept behind an information icon beside the title. */
  info?: string
  actions?: ReactNode
  narrow?: boolean
  medium?: boolean
  children: ReactNode
}

/** A page with a heading row; narrow pages (forms) are limited to the form width, medium ones to a wider column. */
export function Page({ title, subtitle, info, actions, narrow = false, medium = false, children }: PageProps) {
  return (
    <section className={`${styles.page} ${narrow ? styles.narrow : medium ? styles.medium : ''}`}>
      <header className={styles.pageHeader}>
        <div className={styles.titleBlock}>
          <div className={styles.titleRow}>
            <BackLink />
            {info ? (
              <InfoHeading info={info}>
                <h1>{title}</h1>
              </InfoHeading>
            ) : (
              <h1>{title}</h1>
            )}
          </div>
          {subtitle && <p className={styles.subtitle}>{subtitle}</p>}
        </div>
        {actions && <div className={styles.actions}>{actions}</div>}
      </header>
      {children}
    </section>
  )
}

type StackProps = {
  direction?: 'column' | 'row'
  gap?: 2 | 3 | 4 | 5
  align?: 'start' | 'center' | 'end'
  children: ReactNode
}

export function Stack({ direction = 'column', gap = 4, align, children }: StackProps) {
  return (
    <div
      className={[styles.stack, styles[direction], styles[`gap${gap}`], align && styles[`align-${align}`]]
        .filter(Boolean)
        .join(' ')}
    >
      {children}
    </div>
  )
}

/** A surface; `highlighted` marks something that needs attention, such as an unread item. */
type CardProps = {
  children: ReactNode
  highlighted?: boolean
  /** Less space around the content, for search boxes. */
  compact?: boolean
}

export function Card({ children, highlighted = false, compact = false }: CardProps) {
  return <div className={`${styles.card} ${highlighted ? styles.highlighted : ''} ${compact ? styles.compact : ''}`}>{children}</div>
}

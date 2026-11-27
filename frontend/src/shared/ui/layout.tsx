import type { ReactNode } from 'react'
import styles from './layout.module.css'

type PageProps = {
  title: string
  actions?: ReactNode
  narrow?: boolean
  children: ReactNode
}

/** A page with a heading row; narrow pages (forms) are limited to the form width. */
export function Page({ title, actions, narrow = false, children }: PageProps) {
  return (
    <section className={`${styles.page} ${narrow ? styles.narrow : ''}`}>
      <header className={styles.pageHeader}>
        <h1>{title}</h1>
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

export function Card({ children }: { children: ReactNode }) {
  return <div className={styles.card}>{children}</div>
}

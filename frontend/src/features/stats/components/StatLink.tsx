import type { ReactNode } from 'react'
import { Link, useLocation } from 'react-router'

/** A link from a dashboard number; the page it opens shows an arrow back to that dashboard. */
export function StatLink({ to, children }: { to: string; children: ReactNode }) {
  return (
    <Link to={to} state={{ back: useLocation().pathname }}>
      {children}
    </Link>
  )
}

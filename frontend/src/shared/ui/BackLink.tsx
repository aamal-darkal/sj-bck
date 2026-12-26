import { useState } from 'react'
import { Link, useLocation } from 'react-router'
import styles from './layout.module.css'

/** An arrow back to the page that opened this one, when the link said which it was. It stays while the page changes its own filters. */
export function BackLink() {
  const location = useLocation()
  const [back] = useState((location.state as { back?: string } | null)?.back)

  return back ? (
    <Link to={back} className={styles.back} aria-label="رجوع" title="رجوع">
      →
    </Link>
  ) : null
}

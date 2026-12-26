import type { PaginationMeta } from '../api/types'
import { Button } from './Button'
import styles from './Pagination.module.css'

type PaginationProps = {
  meta: Pick<PaginationMeta, 'current_page' | 'last_page'>
  onPageChange: (page: number) => void
}

export function Pagination({ meta, onPageChange }: PaginationProps) {
  if (meta.last_page <= 1) {
    return null
  }

  return (
    <nav className={styles.pagination} aria-label="التنقل بين الصفحات">
      <Button variant="secondary" disabled={meta.current_page <= 1} onClick={() => onPageChange(meta.current_page - 1)}>
        السابق
      </Button>
      <span>
        صفحة {meta.current_page} من {meta.last_page}
      </span>
      <Button
        variant="secondary"
        disabled={meta.current_page >= meta.last_page}
        onClick={() => onPageChange(meta.current_page + 1)}
      >
        التالي
      </Button>
    </nav>
  )
}

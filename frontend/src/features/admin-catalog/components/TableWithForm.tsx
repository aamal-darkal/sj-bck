import type { ReactNode, RefObject } from 'react'
import { Button } from '../../../shared/ui'
import styles from './TableWithForm.module.css'

type TableWithFormProps = {
  form: ReactNode
  formRef: RefObject<HTMLDivElement | null>
  isEditing?: boolean
  /** Runs when the "add" shortcut of narrow screens is pressed; it should bring the form into view. */
  onAdd: () => void
  children: ReactNode
}

/** Records with a small form: before them (on the right in Arabic) on wide screens, below them on narrow ones. */
export function TableWithForm({ form, formRef, isEditing = false, onAdd, children }: TableWithFormProps) {
  return (
    <div className={styles.layout}>
      <div className={styles.records}>
        <Button className={styles.shortcut} onClick={onAdd}>
          إضافة جديد
        </Button>
        {children}
      </div>
      <div ref={formRef} className={`${styles.form} ${isEditing ? styles.editing : ''}`}>
        {form}
      </div>
    </div>
  )
}

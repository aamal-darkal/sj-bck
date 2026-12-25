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

/** Records first, with a small form beside them on wide screens and below them on narrow ones. */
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

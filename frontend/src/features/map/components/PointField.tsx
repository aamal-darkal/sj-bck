import { useState } from 'react'
import type { GeoPoint } from '../../../shared/geo/syria'
import { Alert, Button, Stack } from '../../../shared/ui'
import type { PlaceSearcher } from '../types'
import { PointPicker } from './PointPicker'
import styles from './PointPicker.module.css'

type PointFieldProps = {
  label: string
  value: GeoPoint | null
  onChange: (point: GeoPoint | null) => void
  /** Required locations cannot be removed. */
  required?: boolean
  error?: string
  search?: PlaceSearcher
}

/** A form field for a location: a status line and a button that opens the picker. */
export function PointField({ label, value, onChange, required = false, error, search }: PointFieldProps) {
  const [isOpen, setIsOpen] = useState(false)

  return (
    <div className={styles.field}>
      <strong>{label}</strong>
      <Stack direction="row" gap={2} align="center">
        <span className={styles.status}>{value ? 'تم تحديد الموقع.' : 'لم يُحدد موقع.'}</span>
        {!isOpen && (
          <Button variant="secondary" onClick={() => setIsOpen(true)}>
            {value ? 'تعديل الموقع على الخريطة' : 'تحديد الموقع على الخريطة'}
          </Button>
        )}
        {!isOpen && value && !required && (
          <Button variant="secondary" onClick={() => onChange(null)}>
            إزالة الموقع
          </Button>
        )}
      </Stack>
      {error && <Alert tone="danger">{error}</Alert>}
      {isOpen && (
        <PointPicker
          label={`خريطة ${label}`}
          value={value}
          search={search}
          onConfirm={(point) => {
            onChange(point)
            setIsOpen(false)
          }}
          onRemove={required ? undefined : () => {
            onChange(null)
            setIsOpen(false)
          }}
          onCancel={() => setIsOpen(false)}
        />
      )}
    </div>
  )
}

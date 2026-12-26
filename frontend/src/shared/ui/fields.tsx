import { useId, type ComponentPropsWithRef, type ReactNode } from 'react'
import styles from './fields.module.css'

type FieldFrameProps = {
  id: string
  label: string
  error?: string
  hint?: string
  /** Hides the label on screen, still read out, when a heading already says it. */
  hideLabel?: boolean
  inlineLabel?: boolean
  children: ReactNode
}

function FieldFrame({ id, label, error, hint, hideLabel = false, inlineLabel = false, children }: FieldFrameProps) {
  return (
    <div className={`${styles.field} ${inlineLabel ? styles.inline : ''}`}>
      <label htmlFor={id} className={hideLabel ? styles.hiddenLabel : styles.label}>
        {label}
      </label>
      {children}
      {hint && !error && <p className={styles.hint}>{hint}</p>}
      {error && (
        <p id={`${id}-error`} className={styles.error} role="alert">
          {error}
        </p>
      )}
    </div>
  )
}

type CommonProps = {
  label: string
  error?: string
  hint?: string
  /** Hides the label on screen, still read out, when a heading already says it. */
  hideLabel?: boolean
  /** Puts the label beside the field instead of above it. */
  inlineLabel?: boolean
}

function describedBy(id: string, error?: string): string | undefined {
  return error ? `${id}-error` : undefined
}

export function TextField({ label, error, hint, hideLabel, inlineLabel, id, ...props }: CommonProps & ComponentPropsWithRef<'input'>) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <FieldFrame id={fieldId} label={label} error={error} hint={hint} hideLabel={hideLabel} inlineLabel={inlineLabel}>
      <input
        id={fieldId}
        className={styles.control}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(fieldId, error)}
        {...props}
      />
    </FieldFrame>
  )
}

export function TextAreaField({ label, error, hint, hideLabel, id, ...props }: Omit<CommonProps, 'inlineLabel'> & ComponentPropsWithRef<'textarea'>) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <FieldFrame id={fieldId} label={label} error={error} hint={hint} hideLabel={hideLabel}>
      <textarea
        id={fieldId}
        className={`${styles.control} ${styles.textarea}`}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(fieldId, error)}
        {...props}
      />
    </FieldFrame>
  )
}

type SelectFieldProps = CommonProps &
  ComponentPropsWithRef<'select'> & {
    options: { value: string | number; label: string }[]
    placeholder?: string
  }

export function SelectField({ label, error, hint, hideLabel, inlineLabel, id, options, placeholder, ...props }: SelectFieldProps) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <FieldFrame id={fieldId} label={label} error={error} hint={hint} hideLabel={hideLabel} inlineLabel={inlineLabel}>
      <select
        id={fieldId}
        className={styles.control}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(fieldId, error)}
        {...props}
      >
        {placeholder !== undefined && <option value="">{placeholder}</option>}
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </FieldFrame>
  )
}

type RangeFieldProps = { label: string; min: number; max: number; step: number } & Omit<ComponentPropsWithRef<'input'>, 'min' | 'max' | 'step'>

/** A slider that stops at fixed steps, each marked with a tick. */
export function RangeField({ label, id, min, max, step, ...props }: RangeFieldProps) {
  const generatedId = useId()
  const fieldId = id ?? generatedId
  const stops = Array.from({ length: Math.floor((max - min) / step) + 1 }, (_, index) => min + index * step)

  return (
    <FieldFrame id={fieldId} label={label}>
      <input id={fieldId} type="range" className={styles.range} min={min} max={max} step={step} list={`${fieldId}-stops`} {...props} />
      <datalist id={`${fieldId}-stops`}>
        {stops.map((stop) => (
          <option key={stop} value={stop} />
        ))}
      </datalist>
    </FieldFrame>
  )
}

export function CheckboxField({ label, error, id, ...props }: Omit<CommonProps, 'hint' | 'hideLabel' | 'inlineLabel'> & ComponentPropsWithRef<'input'>) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <div className={styles.checkbox}>
      <input id={fieldId} type="checkbox" aria-invalid={error ? true : undefined} {...props} />
      <label htmlFor={fieldId}>{label}</label>
      {error && (
        <p className={styles.error} role="alert">
          {error}
        </p>
      )}
    </div>
  )
}

/** Related checkboxes, closed by a thin line; three in a row, or one under the other when `stacked`. */
export function CheckboxGroup({ label, stacked = false, children }: { label: string; stacked?: boolean; children: ReactNode }) {
  return (
    <div role="group" aria-label={label} className={`${styles.checkboxGroup} ${stacked ? styles.stacked : ''}`}>
      {children}
    </div>
  )
}

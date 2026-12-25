import { useId, type ComponentPropsWithRef, type ReactNode } from 'react'
import styles from './fields.module.css'

type FieldFrameProps = {
  id: string
  label: string
  error?: string
  hint?: string
  /** Hides the label on screen, still read out, when a heading already says it. */
  hideLabel?: boolean
  children: ReactNode
}

function FieldFrame({ id, label, error, hint, hideLabel = false, children }: FieldFrameProps) {
  return (
    <div className={styles.field}>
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
}

function describedBy(id: string, error?: string): string | undefined {
  return error ? `${id}-error` : undefined
}

export function TextField({ label, error, hint, hideLabel, id, ...props }: CommonProps & ComponentPropsWithRef<'input'>) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <FieldFrame id={fieldId} label={label} error={error} hint={hint} hideLabel={hideLabel}>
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

export function TextAreaField({ label, error, hint, hideLabel, id, ...props }: CommonProps & ComponentPropsWithRef<'textarea'>) {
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

export function SelectField({ label, error, hint, hideLabel, id, options, placeholder, ...props }: SelectFieldProps) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <FieldFrame id={fieldId} label={label} error={error} hint={hint} hideLabel={hideLabel}>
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

export function CheckboxField({ label, error, id, ...props }: Omit<CommonProps, 'hint' | 'hideLabel'> & ComponentPropsWithRef<'input'>) {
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

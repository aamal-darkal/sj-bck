import { useId, type ComponentPropsWithRef } from 'react'
import fieldStyles from './fields.module.css'
import styles from './StarsField.module.css'

const starNames = ['نجمة واحدة', 'نجمتان', '3 نجوم', '4 نجوم', '5 نجوم']

/** A rating chosen by clicking one of five stars; the value is "1" to "5". */
export function StarsField({ label, error, ...props }: { label: string; error?: string } & ComponentPropsWithRef<'input'>) {
  const id = useId()

  return (
    <div className={fieldStyles.field} role="radiogroup" aria-labelledby={id} aria-describedby={error ? `${id}-error` : undefined}>
      <span id={id} className={fieldStyles.label}>
        {label}
      </span>
      <div className={styles.stars}>
        {starNames.map((name, index) => (
          <label key={name} className={styles.star}>
            <input type="radio" value={index + 1} aria-label={name} {...props} />
            <span aria-hidden="true">★</span>
          </label>
        ))}
      </div>
      {error && (
        <p id={`${id}-error`} className={fieldStyles.error} role="alert">
          {error}
        </p>
      )}
    </div>
  )
}

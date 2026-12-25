import { Badge, Stack } from '../../../shared/ui'
import { dataTypeLabels, type ServiceTemplate } from '../../templates/types'
import styles from './TemplateItem.module.css'

/** One template as a row that opens to show its fields. */
export function TemplateItem({ template }: { template: ServiceTemplate }) {
  return (
    <details className={styles.item}>
      <summary className={styles.summary}>
        <h3>{template.name}</h3>
        <Badge>{template.sub_category_name ?? 'عام'}</Badge>
        {template.requires_location && <Badge tone="warning">يتطلب موقعاً</Badge>}
      </summary>
      <div className={styles.body}>
        {template.description && <p>{template.description}</p>}
        <ul className={styles.fields} aria-label={`حقول ${template.name}`}>
          {(template.fields ?? []).map((field) => (
            <li key={field.id}>
              <Stack direction="row" gap={2} align="center">
                <span>{field.label}</span>
                <span className={styles.type}>({dataTypeLabels[field.data_type]})</span>
                {field.is_required && <Badge tone="warning">إلزامي</Badge>}
                {field.options && <span className={styles.type}>— {field.options.join('، ')}</span>}
              </Stack>
            </li>
          ))}
        </ul>
      </div>
    </details>
  )
}

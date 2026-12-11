import { Card, Stack } from '../../../shared/ui'
import type { ServiceField } from '../types'

function FieldValue({ field }: { field: ServiceField }) {
  if (typeof field.value === 'boolean') {
    return field.value ? 'نعم' : 'لا'
  }

  if (field.type === 'url' && /^https?:\/\//i.test(String(field.value))) {
    return (
      <a href={String(field.value)} target="_blank" rel="noreferrer">
        {field.value}
      </a>
    )
  }

  return field.value
}

export function ServiceFields({ fields }: { fields: ServiceField[] }) {
  return (
    <Card>
      <section aria-label="تفاصيل الخدمة">
        <Stack gap={2}>
          <h2>تفاصيل الخدمة</h2>
          {fields.map((field) => (
            <span key={field.label}>
              {field.label}: <FieldValue field={field} />
            </span>
          ))}
        </Stack>
      </section>
    </Card>
  )
}

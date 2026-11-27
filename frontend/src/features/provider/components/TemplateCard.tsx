import { Badge, Card, Stack } from '../../../shared/ui'
import { dataTypeLabels, type ServiceTemplate } from '../../templates/types'

export function TemplateCard({ template }: { template: ServiceTemplate }) {
  return (
    <Card>
      <Stack gap={3}>
        <Stack direction="row" gap={2} align="center">
          <h2>{template.name}</h2>
          <Badge>{template.sub_category_name ?? 'عام'}</Badge>
          {template.requires_location && <Badge tone="warning">يتطلب موقعاً</Badge>}
        </Stack>
        {template.description && <p>{template.description}</p>}
        <ul aria-label={`حقول ${template.name}`}>
          {(template.fields ?? []).map((field) => (
            <li key={field.id}>
              <Stack direction="row" gap={2} align="center">
                <span>{field.label}</span>
                <span>({dataTypeLabels[field.data_type]})</span>
                {field.is_required && <Badge tone="warning">إلزامي</Badge>}
                {field.options && <span>— {field.options.join('، ')}</span>}
              </Stack>
            </li>
          ))}
        </ul>
      </Stack>
    </Card>
  )
}

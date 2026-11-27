import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, ConfirmButton, Stack, Table, type Column } from '../../../shared/ui'
import { dataTypeLabels, type ServiceTemplate, type TemplateField } from '../../templates/types'
import { useDeleteField, useMoveField } from '../hooks/useAdminTemplates'

type FieldListProps = {
  template: ServiceTemplate
  onEdit: (field: TemplateField) => void
}

export function FieldList({ template, onEdit }: FieldListProps) {
  const fields = template.fields ?? []
  const moveField = useMoveField(template)
  const deleteField = useDeleteField()
  const error = moveField.error ?? deleteField.error

  const columns: Column<TemplateField>[] = [
    {
      header: 'الحقل',
      cell: (field) => (
        <Stack direction="row" gap={2} align="center">
          <span>{field.label}</span>
          {field.is_required && <Badge tone="warning">إلزامي</Badge>}
          {field.is_in_use && <Badge>مستخدم</Badge>}
        </Stack>
      ),
    },
    { header: 'المفتاح', cell: (field) => <bdi>{field.field_key}</bdi> },
    { header: 'النوع', cell: (field) => dataTypeLabels[field.data_type] },
    { header: 'الخيارات', cell: (field) => field.options?.join('، ') ?? '—' },
    {
      header: 'الإجراءات',
      cell: (field) => {
        const index = fields.indexOf(field)

        return (
          <Stack direction="row" gap={2}>
            <Button variant="secondary" aria-label={`نقل ${field.label} للأعلى`} disabled={index === 0 || moveField.isPending} onClick={() => moveField.move(index, -1)}>
              ↑
            </Button>
            <Button
              variant="secondary"
              aria-label={`نقل ${field.label} للأسفل`}
              disabled={index === fields.length - 1 || moveField.isPending}
              onClick={() => moveField.move(index, 1)}
            >
              ↓
            </Button>
            <Button variant="secondary" onClick={() => onEdit(field)}>
              تعديل
            </Button>
            {!field.is_in_use && (
              <ConfirmButton message={`حذف الحقل «${field.label}»؟`} onConfirm={() => deleteField.mutate(field)}>
                حذف
              </ConfirmButton>
            )}
          </Stack>
        )
      },
    },
  ]

  return (
    <Stack gap={3}>
      {error && <Alert tone="danger">{errorMessage(error)}</Alert>}
      {fields.length === 0 ? <Alert>لا توجد حقول بعد.</Alert> : <Table columns={columns} rows={fields} rowKey={(field) => field.id} />}
    </Stack>
  )
}

import { Link, useNavigate } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Card, ConfirmButton, Page, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { useCategories } from '../../catalog/hooks/useCatalog'
import type { ServiceTemplate } from '../../templates/types'
import { TemplateForm } from '../components/TemplateForm'
import { useDeleteTemplate, useTemplates } from '../hooks/useAdminTemplates'

export function TemplatesPage() {
  const navigate = useNavigate()
  const categories = useCategories()
  const { query, categoryId, setCategoryId } = useTemplates()
  const deleteTemplate = useDeleteTemplate()
  const templates = query.data ?? []

  const columns: Column<ServiceTemplate>[] = [
    { header: 'القالب', cell: (template) => <Link to={String(template.id)}>{template.name}</Link> },
    { header: 'التصنيف', cell: (template) => template.category_name },
    { header: 'التصنيف الفرعي', cell: (template) => template.sub_category_name ?? 'عام' },
    { header: 'الحقول', cell: (template) => template.fields_count },
    { header: 'الخدمات', cell: (template) => template.services_count },
    {
      header: 'الإجراءات',
      cell: (template) =>
        template.services_count === 0 && (
          <ConfirmButton
            loading={deleteTemplate.isPending && deleteTemplate.variables?.id === template.id}
            message={`حذف القالب «${template.name}»؟`}
            onConfirm={() => deleteTemplate.mutate(template)}
          >
            حذف
          </ConfirmButton>
        ),
    },
  ]

  return (
    <Page title="قوالب الخدمات" subtitle="يختارها المزود عند إنشاء خدمة لتعبئة الحقول تلقائياً.">
      <Card>
        <TemplateForm template={null} onSaved={(template) => navigate(String(template.id))} />
      </Card>
      <Stack>
        <SelectField
          label="عرض قوالب التصنيف"
          placeholder="كل التصنيفات"
          options={(categories.data ?? []).map((category) => ({ value: category.id, label: category.name }))}
          value={categoryId ?? ''}
          onChange={(event) => setCategoryId(event.target.value ? Number(event.target.value) : null)}
        />
        {deleteTemplate.isError && <Alert tone="danger">{errorMessage(deleteTemplate.error)}</Alert>}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={templates.length === 0} emptyMessage="لا توجد قوالب.">
          <Table columns={columns} rows={templates} rowKey={(template) => template.id} />
        </QueryState>
      </Stack>
    </Page>
  )
}

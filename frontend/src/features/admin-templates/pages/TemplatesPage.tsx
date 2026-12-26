import { useRef } from 'react'
import { Link, useNavigate } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, ConfirmButton, Page, Pagination, QueryState, SelectField, Table, type Column } from '../../../shared/ui'
import { TableWithForm } from '../../admin-catalog/components/TableWithForm'
import { usePagedList } from '../../admin-catalog/hooks/usePagedList'
import { useCategories } from '../../catalog/hooks/useCatalog'
import type { ServiceTemplate } from '../../templates/types'
import { TemplateForm } from '../components/TemplateForm'
import { useDeleteTemplate, useTemplates } from '../hooks/useAdminTemplates'

const noTemplates: ServiceTemplate[] = []

export function TemplatesPage() {
  const navigate = useNavigate()
  const formRef = useRef<HTMLDivElement>(null)
  const categories = useCategories()
  const { query, categoryId, setCategoryId } = useTemplates()
  const deleteTemplate = useDeleteTemplate()
  const { rows, meta, goToPage } = usePagedList(query.data ?? noTemplates)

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
    <Page title="قوالب الخدمات" info="يختارها المزود عند إنشاء خدمة لتعبئة الحقول تلقائياً.">
      <TableWithForm
        formRef={formRef}
        onAdd={() => formRef.current?.scrollIntoView?.({ block: 'nearest' })}
        form={<TemplateForm template={null} onSaved={(template) => navigate(String(template.id))} />}
      >
        <SelectField
          label="اختيار التصنيف"
          inlineLabel
          placeholder="كل التصنيفات"
          options={(categories.data ?? []).map((category) => ({ value: category.id, label: category.name }))}
          value={categoryId ?? ''}
          onChange={(event) => {
            goToPage(1)
            setCategoryId(event.target.value ? Number(event.target.value) : null)
          }}
        />
        {deleteTemplate.isError && <Alert tone="danger">{errorMessage(deleteTemplate.error)}</Alert>}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={meta.total === 0} emptyMessage="لا توجد قوالب.">
          <Table columns={columns} rows={rows} rowKey={(template) => template.id} />
          <Pagination meta={meta} onPageChange={goToPage} />
        </QueryState>
      </TableWithForm>
    </Page>
  )
}

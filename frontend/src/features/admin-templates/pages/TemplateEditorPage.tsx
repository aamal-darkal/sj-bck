import { useState } from 'react'
import { useParams } from 'react-router'
import { Card, LinkButton, Page, QueryState, Stack } from '../../../shared/ui'
import type { TemplateField } from '../../templates/types'
import { FieldForm } from '../components/FieldForm'
import { FieldList } from '../components/FieldList'
import { TemplateForm } from '../components/TemplateForm'
import { useTemplate } from '../hooks/useAdminTemplates'

export function TemplateEditorPage() {
  const templateId = Number(useParams().templateId)
  const template = useTemplate(templateId)
  const [editingField, setEditingField] = useState<TemplateField | null>(null)

  return (
    <Page title={template.data ? `القالب: ${template.data.name}` : 'القالب'} actions={
        <LinkButton to=".." relative="path" variant="secondary">
          العودة إلى القوالب
        </LinkButton>
      }>
      <QueryState isPending={template.isPending} error={template.error}>
        {template.data && (
          <Stack gap={5}>
            <Card>
              <TemplateForm key={template.data.id} template={template.data} onSaved={() => {}} />
            </Card>
            <Stack gap={3}>
              <h2>الحقول</h2>
              <FieldList template={template.data} onEdit={setEditingField} />
            </Stack>
            <Card>
              <FieldForm key={editingField?.id ?? 'new'} templateId={template.data.id} field={editingField} onDone={() => setEditingField(null)} />
            </Card>
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

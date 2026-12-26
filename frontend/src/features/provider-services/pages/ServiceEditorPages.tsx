import { useState } from 'react'
import { useNavigate, useParams } from 'react-router'
import { Alert, Card, LinkButton, Page, QueryState, SelectField, Stack } from '../../../shared/ui'
import { useAvailableTemplates } from '../../provider/hooks/useAvailableTemplates'
import { BookingConfigSection } from '../../provider-integration/components/BookingConfigSection'
import { PeriodsSection } from '../components/PeriodsSection'
import { ServiceForm } from '../components/ServiceForm'
import { useService } from '../hooks/useProviderServices'

const backLink = (
  <LinkButton to="/provider/services" replace variant="secondary">
    العودة إلى خدماتي
  </LinkButton>
)

export function NewServicePage() {
  const navigate = useNavigate()
  const templates = useAvailableTemplates()
  const [templateId, setTemplateId] = useState('')
  const template = templates.data?.find((candidate) => String(candidate.id) === templateId)

  return (
    <Page medium title="إضافة خدمة" actions={backLink}>
      <QueryState
        isPending={templates.isPending}
        error={templates.error}
        isEmpty={templates.data?.length === 0}
        emptyMessage="لا توجد قوالب خدمات لتصنيفك بعد."
      >
        <Card>
          <Stack>
            <SelectField
              label="قالب الخدمة"
              placeholder="اختر القالب"
              hint="لا يمكن تغيير القالب بعد إنشاء الخدمة."
              options={(templates.data ?? []).map((candidate) => ({ value: candidate.id, label: candidate.name }))}
              value={templateId}
              onChange={(event) => setTemplateId(event.target.value)}
            />
            {template && (
              <ServiceForm
                key={template.id}
                template={template}
                service={null}
                onSaved={(service) => navigate(`/provider/services/${service.id}`, { replace: true })}
              />
            )}
          </Stack>
        </Card>
      </QueryState>
    </Page>
  )
}

export function EditServicePage() {
  const serviceId = Number(useParams().serviceId)
  const service = useService(serviceId)
  const templates = useAvailableTemplates()
  const [savedAt, setSavedAt] = useState<number | null>(null)
  const template = templates.data?.find((candidate) => candidate.id === service.data?.template_id)

  return (
    <Page medium title={service.data ? `الخدمة: ${service.data.name}` : 'الخدمة'} actions={backLink}>
      <QueryState isPending={service.isPending || templates.isPending} error={service.error ?? templates.error}>
        {service.data && !template && <Alert tone="danger">قالب هذه الخدمة لم يعد متاحاً لتصنيفك، لذا لا يمكن تعديلها.</Alert>}
        {service.data && template && (
          <Stack gap={5}>
            {savedAt && <Alert tone="success">تم حفظ الخدمة.</Alert>}
            <Card>
              <ServiceForm key={service.data.id} template={template} service={service.data} onSaved={() => setSavedAt(Date.now())} />
            </Card>
            <PeriodsSection service={service.data} />
            <BookingConfigSection serviceId={service.data.id} />
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

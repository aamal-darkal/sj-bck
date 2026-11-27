import { Page, QueryState, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { TemplateCard } from '../components/TemplateCard'
import { useAvailableTemplates } from '../hooks/useAvailableTemplates'

export function ProviderDashboardPage() {
  const { user } = useAuth()
  const templates = useAvailableTemplates()

  return (
    <Page title={user?.provider?.business_name ?? 'لوحة المزود'}>
      <Stack>
        <h2>قوالب الخدمات المتاحة</h2>
        <p>يمكنك إنشاء خدماتك من هذه القوالب، وتظهر بحسب تصنيفك وتصنيفاتك الفرعية.</p>
        <QueryState
          isPending={templates.isPending}
          error={templates.error}
          isEmpty={templates.data?.length === 0}
          emptyMessage="لا توجد قوالب خدمات لتصنيفك بعد."
        >
          {templates.data?.map((template) => (
            <TemplateCard key={template.id} template={template} />
          ))}
        </QueryState>
      </Stack>
    </Page>
  )
}

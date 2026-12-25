import { InfoHeading, Page, QueryState, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { BookingSummary } from '../../provider-bookings/components/BookingSummary'
import { TemplateCard } from '../components/TemplateCard'
import { useAvailableTemplates } from '../hooks/useAvailableTemplates'
import styles from './ProviderDashboardPage.module.css'

export function ProviderDashboardPage() {
  const { user } = useAuth()
  const templates = useAvailableTemplates()

  return (
    <Page title={user?.provider?.business_name ?? 'لوحة المزود'} info="ملخص طلبات الحجز على خدماتك.">
      <Stack gap={5}>
        <BookingSummary />
        <Stack>
          <InfoHeading info="يمكنك إنشاء خدماتك من هذه القوالب، وتظهر بحسب تصنيفك وتصنيفاتك الفرعية.">
            <h2>قوالب الخدمات المتاحة</h2>
          </InfoHeading>
          <QueryState
            isPending={templates.isPending}
            error={templates.error}
            isEmpty={templates.data?.length === 0}
            emptyMessage="لا توجد قوالب خدمات لتصنيفك بعد."
          >
            <div className={styles.templates}>
              {templates.data?.map((template) => (
                <TemplateCard key={template.id} template={template} />
              ))}
            </div>
          </QueryState>
        </Stack>
      </Stack>
    </Page>
  )
}

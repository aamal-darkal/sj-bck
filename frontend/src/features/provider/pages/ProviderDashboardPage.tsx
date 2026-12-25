import { Card, InfoHeading, LinkButton, Page, QueryState, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { useProviderBookingSummary } from '../../provider-bookings/hooks/useProviderBookings'
import { useOverallRating } from '../../provider-ratings/hooks/useProviderRatings'
import { DailyChart } from '../../stats/components/DailyChart'
import { BarList, StatusList } from '../../stats/components/StatPanels'
import { SummaryCards } from '../../stats/components/SummaryCards'
import { LatestBookings } from '../components/LatestBookings'
import { TemplateItem } from '../components/TemplateItem'
import { useAvailableTemplates } from '../hooks/useAvailableTemplates'
import styles from './ProviderDashboardPage.module.css'

export function ProviderDashboardPage() {
  const { user } = useAuth()
  const summary = useProviderBookingSummary()
  const rating = useOverallRating()
  const templates = useAvailableTemplates()
  const bookings = summary.data
  const businessName = user?.provider?.business_name

  return (
    <Page
      title={businessName ? `أهلاً، ${businessName}` : 'لوحة المزود'}
      info="ملخص الحجوزات والتقييمات على خدماتك. «مؤكّدة قادمة» حجوزات مؤكّدة تبدأ اليوم أو بعده، واليوم محسوب بالتوقيت العالمي (UTC)."
      actions={<LinkButton to="/provider/services/new">إضافة خدمة</LinkButton>}
    >
      <Stack gap={4}>
        <QueryState isPending={summary.isPending} error={summary.error}>
          {bookings && (
            <SummaryCards
              items={[
                { label: 'بانتظار التأكيد', value: bookings.by_status.pending, to: '/provider/bookings?status=pending', tone: 'warning', icon: 'clock' },
                { label: 'مؤكّدة قادمة', value: bookings.upcoming_confirmed, to: '/provider/bookings?status=confirmed', tone: 'success', icon: 'check' },
                { label: 'حجوزات آخر 30 يومًا', value: bookings.last_30_days, tone: 'primary', icon: 'calendar' },
                { label: 'متوسط التقييم', value: rating.data?.average?.toFixed(1) ?? '—', to: '/provider/ratings', tone: 'accent', icon: 'star' },
              ]}
            />
          )}
        </QueryState>
        {bookings && (
          <Card>
            <DailyChart title="الحجوزات خلال 30 يومًا" total={bookings.last_30_days} days={bookings.by_day} />
          </Card>
        )}
        <div className={styles.columns}>
          {bookings && (
            <Card>
              <StatusList
                title={`الحجوزات حسب الحالة (${bookings.total})`}
                counts={bookings.by_status}
                linkTo={(status) => `/provider/bookings?status=${status}`}
              />
            </Card>
          )}
          <Card>
            <QueryState isPending={rating.isPending} error={rating.error}>
              {rating.data && (
                <BarList
                  title={`توزيع التقييمات (${rating.data.total})`}
                  bars={rating.data.stars.map((row) => ({ label: `${row.stars} ★`, value: row.count, tone: 'star' }))}
                />
              )}
            </QueryState>
          </Card>
        </div>
        <LatestBookings />
        <Card>
          <InfoHeading info="يمكنك إنشاء خدماتك من هذه القوالب، وتظهر بحسب تصنيفك وتصنيفاتك الفرعية. اضغط على القالب لرؤية حقوله.">
            <h2>قوالب الخدمات المتاحة</h2>
          </InfoHeading>
          <QueryState
            isPending={templates.isPending}
            error={templates.error}
            isEmpty={templates.data?.length === 0}
            emptyMessage="لا توجد قوالب خدمات لتصنيفك بعد."
          >
            {templates.data?.map((template) => (
              <TemplateItem key={template.id} template={template} />
            ))}
          </QueryState>
        </Card>
      </Stack>
    </Page>
  )
}

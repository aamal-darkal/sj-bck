import { Card, InfoHeading, Page, QueryState, SelectField, Stack } from '../../../shared/ui'
import { BarList, StatusList } from '../components/BookingPanels'
import { SummaryCards } from '../components/SummaryCards'
import { TotalsCard, TotalsGrid } from '../components/TotalsCards'
import { useAdminStatistics } from '../hooks/useAdminStatistics'
import { bookingStatusLabels, type BookingStatus } from '../../bookings/types'
import { statisticsRanges, type BookingCounts, type StatisticsRange } from '../types'
import styles from './AdminDashboardPage.module.css'

const statuses = Object.keys(bookingStatusLabels) as BookingStatus[]

function recentBars(total: number, counts: BookingCounts) {
  return [
    { label: 'الإجمالي', value: total },
    ...statuses.map((status) => ({ label: bookingStatusLabels[status], value: counts[status], tone: 'accent' as const })),
  ]
}

export function AdminDashboardPage() {
  const { query, days, setDays } = useAdminStatistics()
  const data = query.data

  return (
    <Page
      title="لوحة التحكم"
      info="تؤثر الفترة المختارة على قسم «الحجوزات المنشأة في الفترة» فقط."
      actions={
        <SelectField
          label="الفترة"
          value={String(days)}
          onChange={(event) => setDays(Number(event.target.value) as StatisticsRange)}
          options={statisticsRanges.map((value) => ({ value: String(value), label: `آخر ${value} يومًا` }))}
        />
      }
    >
      <QueryState isPending={query.isPending} error={query.error}>
        {data && (
          <Stack gap={5}>
            <SummaryCards
              items={[
                { label: 'السياح', value: data.users.tourists, tone: 'primary', icon: 'users' },
                { label: 'المزودون المقبولون', value: data.providers.approved, tone: 'success', icon: 'building' },
                { label: `حجوزات آخر ${data.days} يومًا`, value: data.bookings.recent.total, tone: 'warning', icon: 'calendar' },
                { label: 'رحلات قيد التسجيل', value: data.group_trips.open, tone: 'accent', icon: 'map' },
              ]}
            />
            <div className={styles.columns}>
              <Card>
                <BarList title={`الحجوزات المنشأة في آخر ${data.days} يومًا`} bars={recentBars(data.bookings.recent.total, data.bookings.recent.by_status)} />
              </Card>
              <Card>
                <StatusList title="كل الحجوزات حسب الحالة (لا تتأثر بالفترة)" counts={data.bookings.by_status} />
              </Card>
            </div>
            <Card>
              <BarList
                title="تحتاج متابعة (لا تتأثر بالفترة)"
                bars={[
                  { label: 'متأخرة', value: data.bookings.attention.late, to: '/admin/bookings?kind=late' },
                  { label: 'مرفوضة', value: data.bookings.attention.rejected, to: '/admin/bookings?kind=rejected' },
                  { label: 'تعذّر إرسالها', value: data.bookings.attention.failed, to: '/admin/bookings?kind=failed' },
                  { label: 'تعذّر إلغاؤها عند المزوّد', value: data.bookings.attention.cancel_failed, to: '/admin/bookings?kind=cancel_failed' },
                ]}
              />
            </Card>
            <Stack gap={4}>
              <InfoHeading info="هذه مجاميع حالية، ولا تتأثر باختيار الفترة الزمنية الخاص بالحجوزات.">
                <h2>الأرقام الحالية</h2>
              </InfoHeading>
              <TotalsGrid>
                <TotalsCard
                  title="الحسابات"
                  icon="users"
                  tone="primary"
                  wide
                  rows={[
                    { label: 'السياح', value: data.users.tourists },
                    { label: 'المزودون', value: data.users.providers },
                    { label: 'المديرون', value: data.users.admins },
                    { label: 'المحظورون', value: data.users.blocked, to: '/admin/users' },
                  ]}
                />
                <TotalsCard
                  title="الرحلات الجماعية"
                  icon="map"
                  tone="accent"
                  wide
                  rows={[
                    { label: 'قيد التسجيل', value: data.group_trips.open },
                    { label: 'مكتملة', value: data.group_trips.full },
                    { label: 'مغلقة', value: data.group_trips.closed },
                    { label: 'ملغاة', value: data.group_trips.cancelled },
                    { label: 'الأشخاص المسجلون', value: data.group_trips.registered_persons },
                  ]}
                />
                <TotalsCard
                  title="طلبات المزودين"
                  icon="shield"
                  tone="success"
                  rows={[
                    { label: 'قيد المراجعة', value: data.providers.pending, to: '/admin/providers' },
                    { label: 'مقبولون', value: data.providers.approved },
                    { label: 'مرفوضون', value: data.providers.rejected },
                  ]}
                />
                <TotalsCard
                  title="الخدمات"
                  icon="list"
                  tone="primary"
                  rows={[
                    { label: 'ظاهرة', value: data.services.visible },
                    { label: 'مخفية', value: data.services.hidden },
                  ]}
                />
                <TotalsCard
                  title="المتابعة"
                  icon="flag"
                  tone="warning"
                  rows={[
                    { label: 'شكاوى مفتوحة', value: data.complaints.open, to: '/admin/complaints?status=open' },
                    { label: 'تعليقات مخفية', value: data.ratings.hidden_comments, to: '/admin/ratings' },
                  ]}
                />
              </TotalsGrid>
            </Stack>
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

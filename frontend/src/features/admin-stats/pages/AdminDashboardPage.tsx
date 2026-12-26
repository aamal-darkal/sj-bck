import { Card, InfoHeading, Page, QueryState, SelectField, Stack } from '../../../shared/ui'
import { DailyChart } from '../../stats/components/DailyChart'
import { BarList, StatusList, StatusSummary } from '../../stats/components/StatPanels'
import { SummaryCards } from '../../stats/components/SummaryCards'
import { TotalsCard, TotalsGrid } from '../components/TotalsCards'
import { useAdminStatistics } from '../hooks/useAdminStatistics'
import { statisticsRanges, type StatisticsRange } from '../types'
import styles from './AdminDashboardPage.module.css'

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
          inlineLabel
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
                { label: 'السياح', value: data.users.tourists, to: '/admin/users?role=tourist', tone: 'primary', icon: 'users' },
                { label: 'المزودون المقبولون', value: data.providers.approved, to: '/admin/providers?account_status=approved', tone: 'success', icon: 'building' },
                { label: `حجوزات آخر ${data.days} يومًا`, value: data.bookings.recent.total, to: `/admin/all-bookings?days=${data.days}`, tone: 'warning', icon: 'calendar' },
                { label: 'رحلات قيد التسجيل', value: data.group_trips.open, to: '/admin/group-trips?status=open', tone: 'accent', icon: 'map' },
              ]}
            />
            <div className={styles.columns}>
              <Card>
                <Stack gap={4}>
                  <DailyChart title={`الحجوزات المنشأة في آخر ${data.days} يومًا`} total={data.bookings.recent.total} days={data.bookings.recent.by_day} />
                  <StatusSummary counts={data.bookings.recent.by_status} linkTo={(status) => `/admin/all-bookings?status=${status}&days=${data.days}`} />
                </Stack>
              </Card>
              <Card>
                <StatusList title="كل الحجوزات حسب الحالة (لا تتأثر بالفترة)" counts={data.bookings.by_status} linkTo={(status) => `/admin/all-bookings?status=${status}`} />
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
                    { label: 'السياح', value: data.users.tourists, to: '/admin/users?role=tourist' },
                    { label: 'المزودون', value: data.users.providers, to: '/admin/users?role=provider' },
                    { label: 'المديرون', value: data.users.admins, to: '/admin/users?role=admin' },
                    { label: 'المحظورون', value: data.users.blocked, to: '/admin/users?status=blocked' },
                  ]}
                />
                <TotalsCard
                  title="الرحلات الجماعية"
                  icon="map"
                  tone="accent"
                  wide
                  rows={[
                    { label: 'قيد التسجيل', value: data.group_trips.open, to: '/admin/group-trips?status=open' },
                    { label: 'مكتملة', value: data.group_trips.full, to: '/admin/group-trips?status=full' },
                    { label: 'مغلقة', value: data.group_trips.closed, to: '/admin/group-trips?status=closed' },
                    { label: 'ملغاة', value: data.group_trips.cancelled, to: '/admin/group-trips?status=cancelled' },
                    { label: 'الأشخاص المسجلون', value: data.group_trips.registered_persons, to: '/admin/group-trips' },
                  ]}
                />
                <TotalsCard
                  title="طلبات المزودين"
                  icon="shield"
                  tone="success"
                  rows={[
                    { label: 'قيد المراجعة', value: data.providers.pending, to: '/admin/providers' },
                    { label: 'مقبولون', value: data.providers.approved, to: '/admin/providers?account_status=approved' },
                    { label: 'مرفوضون', value: data.providers.rejected, to: '/admin/providers?account_status=rejected' },
                  ]}
                />
                <TotalsCard
                  title="الخدمات"
                  icon="list"
                  tone="primary"
                  rows={[
                    { label: 'ظاهرة', value: data.services.visible, to: '/admin/services?is_visible=1' },
                    { label: 'مخفية', value: data.services.hidden, to: '/admin/services?is_visible=0' },
                  ]}
                />
                <TotalsCard
                  title="خطط السياح"
                  icon="calendar"
                  tone="accent"
                  rows={[
                    { label: 'سياحية', value: data.plans.tourism, to: '/admin/plans?trip_type=tourism' },
                    { label: 'علاجية', value: data.plans.medical, to: '/admin/plans?trip_type=medical' },
                    { label: 'تعليمية', value: data.plans.educational, to: '/admin/plans?trip_type=educational' },
                  ]}
                />
                <TotalsCard
                  title="الأماكن السياحية"
                  icon="map"
                  tone="success"
                  wide
                  rows={[
                    { label: 'مفعّلة', value: data.places.active, to: '/admin/places?is_active=1' },
                    { label: 'غير مفعّلة', value: data.places.inactive, to: '/admin/places?is_active=0' },
                  ]}
                />
                <TotalsCard
                  title="المتابعة"
                  icon="flag"
                  tone="warning"
                  wide
                  rows={[
                    { label: 'شكاوى مفتوحة', value: data.complaints.open, to: '/admin/complaints?status=open' },
                    { label: 'تعليقات مخفية', value: data.ratings.hidden_comments, to: '/admin/ratings?hidden=1' },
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

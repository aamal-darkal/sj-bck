import { Alert, Card, Page, QueryState, SelectField, Stack, Stat, StatGrid } from '../../../shared/ui'
import { bookingStatusLabels, type BookingStatus } from '../../bookings/types'
import { SummaryCards } from '../components/SummaryCards'
import { useAdminStatistics } from '../hooks/useAdminStatistics'
import { statisticsRanges, type BookingCounts, type StatisticsRange } from '../types'

const statuses = Object.keys(bookingStatusLabels) as BookingStatus[]

function StatusStats({ counts }: { counts: BookingCounts }) {
  return statuses.map((status) => <Stat key={status} label={bookingStatusLabels[status]} value={counts[status]} />)
}

export function AdminDashboardPage() {
  const { query, days, setDays } = useAdminStatistics()
  const data = query.data

  return (
    <Page title="لوحة التحكم" subtitle="نظرة عامة على نشاط المنصة.">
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
            <Card>
              <Stack gap={4}>
                <h2>الأرقام الحالية</h2>
                <Alert>هذه مجاميع حالية، ولا تتأثر باختيار الفترة الزمنية الخاص بالحجوزات.</Alert>
                <StatGrid title="الحسابات">
                  <Stat label="السياح" value={data.users.tourists} />
                  <Stat label="المزودون" value={data.users.providers} />
                  <Stat label="المديرون" value={data.users.admins} />
                  <Stat label="المحظورون" value={data.users.blocked} to="/admin/users" />
                </StatGrid>
                <StatGrid title="طلبات المزودين">
                  <Stat label="قيد المراجعة" value={data.providers.pending} to="/admin/providers" />
                  <Stat label="مقبولون" value={data.providers.approved} />
                  <Stat label="مرفوضون" value={data.providers.rejected} />
                </StatGrid>
                <StatGrid title="الخدمات">
                  <Stat label="ظاهرة" value={data.services.visible} />
                  <Stat label="مخفية" value={data.services.hidden} />
                </StatGrid>
                <StatGrid title="المتابعة">
                  <Stat label="شكاوى مفتوحة" value={data.complaints.open} to="/admin/complaints?status=open" />
                  <Stat label="تعليقات مخفية" value={data.ratings.hidden_comments} to="/admin/ratings" />
                </StatGrid>
                <StatGrid title="الرحلات الجماعية">
                  <Stat label="قيد التسجيل" value={data.group_trips.open} />
                  <Stat label="مكتملة" value={data.group_trips.full} />
                  <Stat label="مغلقة" value={data.group_trips.closed} />
                  <Stat label="ملغاة" value={data.group_trips.cancelled} />
                  <Stat label="الأشخاص المسجلون" value={data.group_trips.registered_persons} />
                </StatGrid>
              </Stack>
            </Card>
            <Card>
              <Stack gap={4}>
                <h2>الحجوزات</h2>
                <SelectField
                  label="الفترة"
                  value={String(days)}
                  onChange={(event) => setDays(Number(event.target.value) as StatisticsRange)}
                  options={statisticsRanges.map((value) => ({ value: String(value), label: `آخر ${value} يومًا` }))}
                  hint="تؤثر هذه الفترة على قسم «الحجوزات المنشأة في الفترة» فقط."
                />
                <StatGrid title={`الحجوزات المنشأة في آخر ${data.days} يومًا`}>
                  <Stat label="الإجمالي" value={data.bookings.recent.total} />
                  <StatusStats counts={data.bookings.recent.by_status} />
                </StatGrid>
                <StatGrid title="كل الحجوزات حسب الحالة (لا تتأثر بالفترة)">
                  <StatusStats counts={data.bookings.by_status} />
                </StatGrid>
                <StatGrid title="تحتاج متابعة (لا تتأثر بالفترة)">
                  <Stat label="متأخرة" value={data.bookings.attention.late} to="/admin/bookings?kind=late" />
                  <Stat label="مرفوضة" value={data.bookings.attention.rejected} to="/admin/bookings?kind=rejected" />
                  <Stat label="تعذّر إرسالها" value={data.bookings.attention.failed} to="/admin/bookings?kind=failed" />
                  <Stat label="تعذّر إلغاؤها عند المزوّد" value={data.bookings.attention.cancel_failed} to="/admin/bookings?kind=cancel_failed" />
                </StatGrid>
              </Stack>
            </Card>
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

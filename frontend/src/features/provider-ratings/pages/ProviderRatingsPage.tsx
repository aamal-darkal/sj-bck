import { Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { formatRating } from '../../../shared/utils/formatRating'
import type { PublicRating } from '../../ratings/types'
import { useProviderRatings, useRatingsSummary } from '../hooks/useProviderRatings'
import type { ServiceRatingSummary } from '../types'

const summaryColumns: Column<ServiceRatingSummary>[] = [
  { header: 'الخدمة', cell: (service) => service.service_name },
  { header: 'التقييم', cell: (service) => formatRating(service.avg_rating, service.ratings_count) },
  {
    header: 'توزيع النجوم',
    cell: (service) =>
      service.stars_distribution
        .slice()
        .reverse()
        .map((row) => `${row.stars}★: ${row.count}`)
        .join('، '),
  },
]

const ratingColumns: Column<PublicRating>[] = [
  { header: 'الخدمة', cell: (rating) => rating.service?.name },
  { header: 'النجوم', cell: (rating) => <span aria-label={`${rating.stars} من 5`}>{'★'.repeat(rating.stars)}</span> },
  { header: 'السائح', cell: (rating) => rating.author_first_name },
  { header: 'التعليق', cell: (rating) => (rating.comment_hidden ? 'أخفى المدير هذا التعليق.' : (rating.comment ?? '—')) },
  { header: 'التاريخ', cell: (rating) => formatDateTime(rating.created_at) },
]

export function ProviderRatingsPage() {
  const summary = useRatingsSummary()
  const { query, serviceId, goToPage, filterByService } = useProviderRatings()
  const services = summary.data ?? []
  const ratings = query.data?.data ?? []

  return (
    <Page title="تقييمات خدماتي" subtitle="ما قاله السائحون عن خدماتك.">
      <Stack gap={5}>
        <Stack gap={3}>
          <h2>ملخص التقييمات</h2>
          <QueryState isPending={summary.isPending} error={summary.error} isEmpty={services.length === 0} emptyMessage="لا توجد خدمات بعد.">
            <Table columns={summaryColumns} rows={services} rowKey={(service) => service.service_id} />
          </QueryState>
        </Stack>
        <Stack gap={3}>
          <h2>آراء السياح</h2>
          <SelectField
            label="الخدمة"
            placeholder="كل الخدمات"
            value={serviceId ?? ''}
            onChange={(event) => filterByService(event.target.value ? Number(event.target.value) : null)}
            options={services.map((service) => ({ value: service.service_id, label: service.service_name }))}
          />
          <QueryState isPending={query.isPending} error={query.error} isEmpty={ratings.length === 0} emptyMessage="لا توجد تقييمات بعد.">
            <Table columns={ratingColumns} rows={ratings} rowKey={(rating) => rating.id} />
            {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
          </QueryState>
        </Stack>
      </Stack>
    </Page>
  )
}

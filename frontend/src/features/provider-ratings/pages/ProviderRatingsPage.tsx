import { Page, Pagination, QueryState, SelectField, Stack, Stars, Table, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { formatAverage } from '../../../shared/utils/formatRating'
import type { PublicRating } from '../../ratings/types'
import { useProviderRatings, useRatingsSummary } from '../hooks/useProviderRatings'
import type { ServiceRatingSummary } from '../types'
import styles from './ProviderRatingsPage.module.css'

const summaryColumns: Column<ServiceRatingSummary>[] = [
  { header: 'الخدمة', cell: (service) => service.service_name },
  {
    header: 'المتوسط',
    nowrap: true,
    cell: (service) => (service.avg_rating === null ? 'لا توجد تقييمات' : <strong>{formatAverage(service.avg_rating)} من 5</strong>),
  },
  { header: 'عدد التقييمات', cell: (service) => service.ratings_count },
  ...[5, 4, 3, 2, 1].map((stars) => ({
    header: `${stars} ★`,
    cell: (service: ServiceRatingSummary) => {
      const count = service.stars_distribution.find((row) => row.stars === stars)?.count ?? 0

      return <span className={count === 0 ? styles.none : styles.some}>{count}</span>
    },
  })),
]

const ratingColumns: Column<PublicRating>[] = [
  { header: 'الخدمة', cell: (rating) => rating.service?.name },
  { header: 'النجوم', cell: (rating) => <Stars value={rating.stars} /> },
  { header: 'السائح', cell: (rating) => rating.author_first_name },
  { header: 'التعليق', cell: (rating) => (rating.comment_hidden ? 'أخفى المدير هذا التعليق.' : (rating.comment ?? '—')) },
  { header: 'التاريخ', nowrap: true, cell: (rating) => formatDateTime(rating.created_at) },
]

export function ProviderRatingsPage() {
  const summary = useRatingsSummary()
  const { query, serviceId, goToPage, filterByService } = useProviderRatings()
  const services = summary.data ?? []
  const ratings = query.data?.data ?? []

  return (
    <Page title="تقييمات خدماتي" info="ما قاله السائحون عن خدماتك.">
      <Stack gap={5}>
        <Stack gap={3}>
          <h2>ملخص التقييمات</h2>
          <QueryState isPending={summary.isPending} error={summary.error} isEmpty={services.length === 0} emptyMessage="لا توجد خدمات بعد.">
            <Table columns={summaryColumns} rows={services} rowKey={(service) => service.service_id} />
          </QueryState>
        </Stack>
        <Stack gap={3}>
          <div className={styles.heading}>
            <h2>آراء السياح</h2>
            <div className={styles.filter}>
              <SelectField
                label="الخدمة"
                hideLabel
                placeholder="كل الخدمات"
                value={serviceId ?? ''}
                onChange={(event) => filterByService(event.target.value ? Number(event.target.value) : null)}
                options={services.map((service) => ({ value: service.service_id, label: service.service_name }))}
              />
            </div>
          </div>
          <QueryState isPending={query.isPending} error={query.error} isEmpty={ratings.length === 0} emptyMessage="لا توجد تقييمات بعد.">
            <Table columns={ratingColumns} rows={ratings} rowKey={(rating) => rating.id} />
            {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
          </QueryState>
        </Stack>
      </Stack>
    </Page>
  )
}

import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { useAdminRatings, useToggleRatingComment } from '../hooks/useAdminRatings'
import type { AdminRating, HiddenFilter } from '../types'

const hiddenOptions = [
  { value: '0', label: 'الظاهرة' },
  { value: '1', label: 'المخفية' },
]

function targetLabel(rating: AdminRating): string {
  const kind = rating.target.type === 'place' ? 'مكان' : 'خدمة'
  const provider = rating.target.provider_name ? ` — ${rating.target.provider_name}` : ''

  return `${kind}: ${rating.target.name ?? ''}${provider}`
}

export function AdminRatingsPage() {
  const { query, hidden, goToPage, filterByHidden } = useAdminRatings()
  const toggle = useToggleRatingComment()
  const ratings = query.data?.data ?? []

  const columns: Column<AdminRating>[] = [
    { header: 'الهدف', cell: targetLabel },
    { header: 'السائح', cell: (rating) => rating.user.name },
    { header: 'النجوم', cell: (rating) => <span aria-label={`${rating.stars} من 5`}>{'★'.repeat(rating.stars)}</span> },
    { header: 'التعليق', cell: (rating) => rating.comment },
    { header: 'التاريخ', nowrap: true, cell: (rating) => formatDateTime(rating.created_at) },
    {
      header: 'الحالة',
      cell: (rating) => (rating.is_hidden ? <Badge tone="warning">مخفي</Badge> : <Badge tone="success">ظاهر</Badge>),
    },
    {
      header: 'الإجراءات',
      cell: (rating) => (
        <Button
          variant={rating.is_hidden ? 'secondary' : 'danger'}
          loading={toggle.isPending && toggle.variables?.id === rating.id}
          onClick={() => toggle.mutate(rating)}
        >
          {rating.is_hidden ? 'إظهار التعليق' : 'إخفاء التعليق'}
        </Button>
      ),
    },
  ]

  return (
    <Page
      title="تعليقات التقييمات"
      info="راجع تعليقات السياح وأخفِ المخالف منها. إخفاء التعليق يحذف نصّه من صفحات المنصة وصفحة المزوّد، وتبقى النجوم محسوبة في متوسط التقييم. يرى صاحب التعليق أنه مخفي."
      actions={
        <SelectField
          label="الحالة"
          placeholder="كل التعليقات"
          value={hidden}
          onChange={(event) => filterByHidden(event.target.value as HiddenFilter)}
          options={hiddenOptions}
        />
      }
    >
      <Stack gap={3}>
        {toggle.isError && <Alert tone="danger">{errorMessage(toggle.error)}</Alert>}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={ratings.length === 0} emptyMessage="لا توجد تعليقات مطابقة.">
          <Table columns={columns} rows={ratings} rowKey={(rating) => rating.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

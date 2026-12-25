import { Page, Pagination, QueryState, SelectField, Stack } from '../../../shared/ui'
import type { AccountStatus } from '../../auth/types'
import { ProviderReviewCard } from '../components/ProviderReviewCard'
import { useAdminProviders } from '../hooks/useAdminProviders'

const statusOptions = [
  { value: 'pending', label: 'قيد المراجعة' },
  { value: 'approved', label: 'مقبولون' },
  { value: 'rejected', label: 'مرفوضون' },
]

export function AdminProvidersPage() {
  const { query, status, changeStatus, goToPage } = useAdminProviders()
  const providers = query.data?.data ?? []

  return (
    <Page title="مزودو الخدمة" subtitle="راجع حسابات المزودين وقرّر قبولها أو رفضها.">
      <Stack>
        <SelectField
          label="حالة الحساب"
          options={statusOptions}
          value={status}
          onChange={(event) => changeStatus(event.target.value as AccountStatus)}
        />
        <QueryState isPending={query.isPending} error={query.error} isEmpty={providers.length === 0} emptyMessage="لا يوجد مزودون بهذه الحالة.">
          {providers.map((provider) => (
            <ProviderReviewCard key={provider.id} provider={provider} />
          ))}
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

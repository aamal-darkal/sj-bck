import { useSearchParams } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, Page, Pagination, QueryState, Stack, Table, type Column } from '../../../shared/ui'
import type { User } from '../../auth/types'
import { EmailVerifiedBadge } from '../components/EmailVerifiedBadge'
import { UserFiltersForm } from '../components/UserFiltersForm'
import { useAdminUsers, useUpdateUserStatus } from '../hooks/useAdminUsers'
import { roleLabels } from '../labels'

export function AdminUsersPage() {
  const [searchParams] = useSearchParams()
  const { query, filters, applyFilters, goToPage } = useAdminUsers(searchParams.get('search') ?? '')
  const updateStatus = useUpdateUserStatus()
  const users = query.data?.data ?? []

  const columns: Column<User>[] = [
    { header: 'الاسم', cell: (user) => user.name },
    { header: 'البريد الإلكتروني', cell: (user) => user.email },
    { header: 'تأكيد البريد', cell: (user) => <EmailVerifiedBadge verified={user.email_verified} /> },
    { header: 'الدور', cell: (user) => roleLabels[user.role] },
    {
      header: 'الحالة',
      cell: (user) => (user.status === 'active' ? <Badge tone="success">نشط</Badge> : <Badge tone="danger">محظور</Badge>),
    },
    {
      header: 'الإجراءات',
      cell: (user) =>
        user.role === 'admin' ? null : (
          <Button
            variant={user.status === 'active' ? 'danger' : 'secondary'}
            loading={updateStatus.isPending && updateStatus.variables?.user.id === user.id}
            onClick={() => updateStatus.mutate({ user, status: user.status === 'active' ? 'blocked' : 'active' })}
          >
            {user.status === 'active' ? 'حظر' : 'إلغاء الحظر'}
          </Button>
        ),
    },
  ]

  return (
    <Page title="المستخدمون">
      <Stack>
        <UserFiltersForm initial={{ role: filters.role, status: filters.status, search: filters.search }} onApply={applyFilters} />
        {updateStatus.isError && <Alert tone="danger">{errorMessage(updateStatus.error)}</Alert>}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={users.length === 0} emptyMessage="لا يوجد مستخدمون مطابقون.">
          <Table columns={columns} rows={users} rowKey={(user) => user.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

import { useSearchParams } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, ConfirmButton, Page, Pagination, QueryState, Stack, Table, type Column } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import type { User } from '../../auth/types'
import type { UserFilters } from '../api/adminUsersApi'
import { EmailVerifiedBadge } from '../components/EmailVerifiedBadge'
import { UserFiltersForm } from '../components/UserFiltersForm'
import { roleChangeError, useAdminUsers, useUpdateUserRole, useUpdateUserStatus } from '../hooks/useAdminUsers'
import { roleLabels } from '../labels'

export function AdminUsersPage() {
  const [searchParams] = useSearchParams()
  const { query, filters, applyFilters, goToPage } = useAdminUsers({
    role: (searchParams.get('role') ?? '') as UserFilters['role'],
    status: (searchParams.get('status') ?? '') as UserFilters['status'],
    search: searchParams.get('search') ?? '',
  })
  const updateStatus = useUpdateUserStatus()
  const updateRole = useUpdateUserRole()
  const canManageAdmins = useAuth().user?.is_main_admin === true
  const users = query.data?.data ?? []

  const columns: Column<User>[] = [
    { header: 'الاسم', cell: (user) => user.name },
    { header: 'البريد الإلكتروني', cell: (user) => user.email },
    { header: 'تأكيد البريد', cell: (user) => <EmailVerifiedBadge verified={user.email_verified} /> },
    {
      header: 'الدور',
      cell: (user) => (user.is_main_admin ? <Badge>المدير الرئيسي</Badge> : roleLabels[user.role]),
    },
    {
      header: 'الحالة',
      cell: (user) => (user.status === 'active' ? <Badge tone="success">نشط</Badge> : <Badge tone="danger">محظور</Badge>),
    },
    {
      header: 'الإجراءات',
      cell: (user) => (
        <Stack direction="row" gap={2}>
          {user.role !== 'admin' && (
            <Button
              variant={user.status === 'active' ? 'danger' : 'secondary'}
              loading={updateStatus.isPending && updateStatus.variables?.user.id === user.id}
              onClick={() => updateStatus.mutate({ user, status: user.status === 'active' ? 'blocked' : 'active' })}
            >
              {user.status === 'active' ? 'حظر' : 'إلغاء الحظر'}
            </Button>
          )}
          {canManageAdmins && user.role === 'tourist' && (
            <ConfirmButton
              variant="secondary"
              loading={updateRole.isPending && updateRole.variables?.user.id === user.id}
              message={`ترقية «${user.name}» إلى مدير؟ سيُسجَّل خروجه من كل الأجهزة.`}
              onConfirm={() => updateRole.mutate({ user, role: 'admin' })}
            >
              ترقية إلى مدير
            </ConfirmButton>
          )}
          {canManageAdmins && user.role === 'admin' && !user.is_main_admin && (
            <ConfirmButton
              loading={updateRole.isPending && updateRole.variables?.user.id === user.id}
              message={`إزالة صلاحية المدير من «${user.name}»؟ سيعود سائحاً ويُسجَّل خروجه من كل الأجهزة.`}
              onConfirm={() => updateRole.mutate({ user, role: 'tourist' })}
            >
              إزالة صلاحية المدير
            </ConfirmButton>
          )}
        </Stack>
      ),
    },
  ]

  return (
    <Page title="المستخدمون" info="استعرض الحسابات واحظر أو فعّل حساباً عند الحاجة.">
      <Stack>
        <UserFiltersForm initial={{ role: filters.role, status: filters.status, search: filters.search }} onApply={applyFilters} />
        {updateStatus.isError && <Alert tone="danger">{errorMessage(updateStatus.error)}</Alert>}
        {updateRole.isError && <Alert tone="danger">{roleChangeError(updateRole.error)}</Alert>}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={users.length === 0} emptyMessage="لا يوجد مستخدمون مطابقون.">
          <Table columns={columns} rows={users} rowKey={(user) => user.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

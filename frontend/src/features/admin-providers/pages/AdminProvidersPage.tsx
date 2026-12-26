import { useRef, useState } from 'react'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { Alert, Button, Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { EmailVerifiedBadge } from '../../admin-users/components/EmailVerifiedBadge'
import type { AccountStatus, ProviderProfile } from '../../auth/types'
import { RejectProviderForm } from '../components/RejectProviderForm'
import { useAdminProviders, useApproveProvider } from '../hooks/useAdminProviders'
import styles from './AdminProvidersPage.module.css'

const statusOptions = [
  { value: 'pending', label: 'قيد المراجعة' },
  { value: 'approved', label: 'مقبولون' },
  { value: 'rejected', label: 'مرفوضون' },
]

const isUnverified = (provider: ProviderProfile) => provider.user?.email_verified === false

export function AdminProvidersPage() {
  const { query, status, changeStatus, goToPage } = useAdminProviders()
  const approval = useApproveProvider()
  const [rejecting, setRejecting] = useState<ProviderProfile | null>(null)
  const topRef = useRef<HTMLDivElement>(null)
  const providers = query.data?.data ?? []

  const startRejecting = (provider: ProviderProfile) => {
    setRejecting(provider)
    topRef.current?.scrollIntoView?.({ block: 'nearest' })
  }

  const columns: Column<ProviderProfile>[] = [
    { header: 'المزود', cell: (provider) => <strong>{provider.business_name}</strong> },
    { header: 'التصنيف', cell: (provider) => provider.main_category_name ?? provider.main_category_id },
    {
      header: 'صاحب الحساب',
      cell: (provider) => (
        <div className={styles.stacked}>
          <span>{provider.user?.name}</span>
          <span className={styles.muted}>{provider.user?.email}</span>
        </div>
      ),
    },
    {
      header: 'تأكيد البريد',
      cell: (provider) => (
        <div className={styles.stacked}>
          {provider.user && <EmailVerifiedBadge verified={provider.user.email_verified} />}
          {provider.account_status === 'pending' && isUnverified(provider) && (
            <span className={styles.muted}>لا يمكن قبول المزود قبل تأكيد بريده الإلكتروني.</span>
          )}
        </div>
      ),
    },
    { header: 'الوصف', cell: (provider) => <div className={styles.text}>{provider.description}</div> },
  ]

  if (status === 'rejected') {
    columns.push({ header: 'سبب الرفض', cell: (provider) => <div className={styles.text}>{provider.review_note}</div> })
  }

  if (status === 'pending') {
    columns.push({
      header: 'الإجراءات',
      cell: (provider) =>
        provider.account_status === 'pending' && (
          <Stack direction="row" gap={2}>
            <Button
              loading={approval.isPending && approval.variables?.providerId === provider.id}
              disabled={isUnverified(provider)}
              onClick={() => approval.approve(provider.id)}
            >
              قبول
            </Button>
            <Button variant="danger" onClick={() => startRejecting(provider)}>
              رفض
            </Button>
          </Stack>
        ),
    })
  }

  return (
    <Page
      title="مزودو الخدمة"
      info="راجع حسابات المزودين وقرّر قبولها أو رفضها."
      actions={
        <SelectField
          label="حالة الحساب"
          inlineLabel
          options={statusOptions}
          value={status}
          onChange={(event) => {
            setRejecting(null)
            changeStatus(event.target.value as AccountStatus)
          }}
        />
      }
    >
      <div ref={topRef}>
        <Stack>
          {approval.isError && (
            <Alert tone="danger">{(isApiError(approval.error) && approval.error.fieldErrors.account_status) || errorMessage(approval.error)}</Alert>
          )}
          {rejecting && <RejectProviderForm key={rejecting.id} provider={rejecting} onDone={() => setRejecting(null)} />}
          <QueryState isPending={query.isPending} error={query.error} isEmpty={providers.length === 0} emptyMessage="لا يوجد مزودون بهذه الحالة.">
            <Table columns={columns} rows={providers} rowKey={(provider) => provider.id} />
            {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
          </QueryState>
        </Stack>
      </div>
    </Page>
  )
}

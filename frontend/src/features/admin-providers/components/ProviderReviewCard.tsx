import { useState } from 'react'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, Stack, TextAreaField } from '../../../shared/ui'
import type { ProviderProfile } from '../../auth/types'
import { EmailVerifiedBadge } from '../../admin-users/components/EmailVerifiedBadge'
import { AccountStatusBadge } from '../../provider/components/AccountStatusBadge'
import { useApproveProvider, useRejectProviderForm } from '../hooks/useAdminProviders'

function RejectForm({ providerId, onCancel }: { providerId: number; onCancel: () => void }) {
  const { form, submit, isPending } = useRejectProviderForm(providerId)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack gap={3}>
        <FormRootError errors={errors} />
        <TextAreaField label="سبب الرفض" error={errors.review_note?.message} {...form.register('review_note')} />
        <Stack direction="row" gap={2}>
          <Button type="submit" variant="danger" loading={isPending}>
            تأكيد الرفض
          </Button>
          <Button variant="secondary" onClick={onCancel}>
            إلغاء
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}

export function ProviderReviewCard({ provider }: { provider: ProviderProfile }) {
  const [isRejecting, setIsRejecting] = useState(false)
  const approval = useApproveProvider(provider.id)
  const canApprove = provider.user?.email_verified !== false

  return (
    <Card>
      <Stack gap={3}>
        <Stack direction="row" gap={3} align="center">
          <h2>{provider.business_name}</h2>
          <AccountStatusBadge status={provider.account_status} />
          {provider.user && <EmailVerifiedBadge verified={provider.user.email_verified} />}
        </Stack>
        <p>
          {provider.user?.name} — {provider.user?.email}
        </p>
        <p>التصنيف: {provider.main_category_name ?? provider.main_category_id}</p>
        <p>{provider.description}</p>
        {provider.review_note && <Alert>ملاحظة المراجعة: {provider.review_note}</Alert>}
        {approval.isError && (
          <Alert tone="danger">{(isApiError(approval.error) && approval.error.fieldErrors.account_status) || errorMessage(approval.error)}</Alert>
        )}

        {provider.account_status === 'pending' &&
          (isRejecting ? (
            <RejectForm providerId={provider.id} onCancel={() => setIsRejecting(false)} />
          ) : (
            <Stack gap={2}>
              {!canApprove && <Alert tone="warning">لا يمكن قبول المزود قبل تأكيد بريده الإلكتروني.</Alert>}
              <Stack direction="row" gap={2}>
                <Button loading={approval.isPending} disabled={!canApprove} onClick={approval.approve}>
                  قبول
                </Button>
                <Button variant="danger" onClick={() => setIsRejecting(true)}>
                  رفض
                </Button>
              </Stack>
            </Stack>
          ))}
      </Stack>
    </Card>
  )
}

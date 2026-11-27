import { Link } from 'react-router'
import { Alert, Badge, Button, Card, Page, Stack } from '../../../shared/ui'
import { AccountStatusBadge } from '../components/AccountStatusBadge'
import { useProviderStatus } from '../hooks/useProviderStatus'

export function ProviderStatusPage() {
  const { profile, refresh, isRefreshing } = useProviderStatus()

  if (!profile) {
    return (
      <Page title="حالة حساب المزود" narrow>
        <Alert tone="danger">لا يوجد ملف مزود لهذا الحساب.</Alert>
      </Page>
    )
  }

  return (
    <Page title="حالة حساب المزود" narrow>
      <Card>
        <Stack>
          <Stack direction="row" gap={3} align="center">
            <strong>{profile.business_name}</strong>
            <AccountStatusBadge status={profile.account_status} />
          </Stack>

          {profile.account_status === 'pending' && (
            <Alert tone="warning">حسابك قيد المراجعة. ستصلك رسالة عند قبوله أو رفضه.</Alert>
          )}

          <Link to="/provider/profile">{profile.account_status === 'rejected' ? 'عرض ملفي' : 'إكمال بيانات ملفي'}</Link>

          {profile.account_status === 'rejected' && (
            <Alert tone="danger">
              <Stack gap={2}>
                <span>تم رفض حساب المزود.</span>
                {profile.review_note && (
                  <span>
                    <Badge tone="danger">ملاحظة المراجعة</Badge> {profile.review_note}
                  </span>
                )}
              </Stack>
            </Alert>
          )}

          {profile.account_status === 'approved' ? (
            <Link to="/provider">الانتقال إلى لوحة المزود</Link>
          ) : (
            <Button variant="secondary" loading={isRefreshing} onClick={refresh}>
              تحديث الحالة
            </Button>
          )}
        </Stack>
      </Card>
    </Page>
  )
}

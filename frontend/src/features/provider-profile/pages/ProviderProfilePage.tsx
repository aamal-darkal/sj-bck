import { Alert, Card, Page, QueryState, Stack } from '../../../shared/ui'
import { ContactsSection } from '../components/ContactsSection'
import { DetailsSection } from '../components/DetailsSection'
import { HoursSection } from '../components/HoursSection'
import { ImagesSection } from '../components/ImagesSection'
import { canEditProfile, useProfile } from '../hooks/useProfile'

export function ProviderProfilePage() {
  const { data: profile, isPending, error } = useProfile()
  const readOnly = profile ? !canEditProfile(profile) : true

  return (
    <Page title="ملفي" subtitle="تظهر هذه البيانات للسائحين.">
      <QueryState isPending={isPending} error={error}>
        {profile && (
          <Stack gap={5}>
            {readOnly && <Alert tone="danger">تم رفض حساب المزود، لذا يمكنك عرض ملفك فقط.</Alert>}
            {profile.account_status === 'pending' && (
              <Alert tone="warning">حسابك قيد المراجعة. أكمل بيانات ملفك ليراجعها مدير النظام.</Alert>
            )}
            <Card>
              <DetailsSection profile={profile} readOnly={readOnly} />
            </Card>
            <Card>
              <ContactsSection profile={profile} readOnly={readOnly} />
            </Card>
            <Card>
              <HoursSection profile={profile} readOnly={readOnly} />
            </Card>
            <Card>
              <ImagesSection profile={profile} readOnly={readOnly} />
            </Card>
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

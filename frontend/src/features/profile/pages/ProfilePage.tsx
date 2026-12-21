import { Card, Page, Stack } from '../../../shared/ui'
import { InterestsSection } from '../components/InterestsSection'
import { PhoneSection } from '../components/PhoneSection'

export function ProfilePage() {
  return (
    <Page title="ملفي" subtitle="هاتفك واهتماماتك." narrow>
      <Stack gap={5}>
        <Card>
          <PhoneSection />
        </Card>
        <Card>
          <InterestsSection />
        </Card>
      </Stack>
    </Page>
  )
}

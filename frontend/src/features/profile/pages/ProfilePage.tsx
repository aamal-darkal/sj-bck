import { Card, Page, Stack } from '../../../shared/ui'
import { InterestsSection } from '../components/InterestsSection'
import { PhoneSection } from '../components/PhoneSection'

export function ProfilePage() {
  return (
    <Page title="ملفي" medium>
      <Stack gap={4}>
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

import { Card, Page } from '../../../shared/ui'
import { InterestsSection } from '../components/InterestsSection'
import { PhoneSection } from '../components/PhoneSection'
import styles from './ProfilePage.module.css'

export function ProfilePage() {
  return (
    <Page title="ملفي">
      <div className={styles.columns}>
        <Card>
          <PhoneSection />
        </Card>
        <Card>
          <InterestsSection />
        </Card>
      </div>
    </Page>
  )
}

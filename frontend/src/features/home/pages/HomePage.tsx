import { Link } from 'react-router'
import { Alert, LinkButton } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import type { User } from '../../auth/types'
import { useInterestAnswers } from '../../profile/hooks/useTouristProfile'
import { hasAnswers } from '../../profile/schemas'
import { TopPlaces } from '../components/TopPlaces'
import { TripTypes } from '../components/TripTypes'
import styles from './HomePage.module.css'

/** The one main step for each visitor; the other pages are already in the header. */
function mainAction(user: User | null): { to: string; label: string } {
  switch (user?.role) {
    case undefined:
      return { to: '/register', label: 'ابدأ التخطيط لرحلتك' }
    case 'tourist':
      return { to: '/plans/new', label: 'ابدأ خطة جديدة' }
    case 'provider':
      return { to: user?.provider?.account_status === 'approved' ? '/provider' : '/provider/status', label: 'لوحة المزود' }
    case 'admin':
      return { to: '/admin', label: 'لوحة الإدارة' }
  }
}

/** Asks a verified tourist with no saved answers to fill in the interests. */
function InterestsPrompt() {
  const { data } = useInterestAnswers()

  if (!data || data.length === 0 || hasAnswers(data)) {
    return null
  }

  return (
    <Alert>
      لم تحدد اهتماماتك بعد. <Link to="/profile">أجب عن أسئلة الاهتمامات</Link> لتعرف ما يناسبك.
    </Alert>
  )
}

export function HomePage() {
  const { user } = useAuth()
  const verifiedTourist = user?.role === 'tourist' && user.email_verified
  const travels = !user || user.role === 'tourist'
  const action = mainAction(user)

  return (
    <div className={styles.page}>
      <section className={styles.hero}>
        <h1>{user ? `مرحباً، ${user.name}` : 'مرحباً بك في رحلة ذكية'}</h1>
        {travels && <p className={styles.lead}>خطط لرحلتك داخل سوريا: سياحية أو علاجية أو تعليمية، من اختيار الأماكن إلى حجز الخدمات وحساب التكلفة.</p>}
        <LinkButton to={action.to} variant="secondary">
          {action.label}
        </LinkButton>
      </section>
      {verifiedTourist && <InterestsPrompt />}
      {travels && (
        <>
          <TripTypes />
          <TopPlaces />
        </>
      )}
    </div>
  )
}

import { Link } from 'react-router'
import { Alert, LinkButton, Page, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import type { User } from '../../auth/types'
import { useInterestAnswers } from '../../profile/hooks/useTouristProfile'
import { hasAnswers } from '../../profile/schemas'
import styles from './HomePage.module.css'

type QuickLink = { to: string; label: string }

const touristLinks: QuickLink[] = [
  { to: '/places', label: 'استكشف الأماكن' },
  { to: '/map', label: 'الخريطة' },
  { to: '/plans/new', label: 'ابدأ خطة جديدة' },
  { to: '/group-trips', label: 'الرحلات الجماعية' },
  { to: '/bookings', label: 'حجوزاتي' },
]

const guestLinks: QuickLink[] = [
  { to: '/places', label: 'استكشف الأماكن' },
  { to: '/map', label: 'الخريطة' },
  { to: '/group-trips', label: 'الرحلات الجماعية' },
  { to: '/login', label: 'تسجيل الدخول' },
  { to: '/register', label: 'إنشاء حساب' },
]

function providerLinks(user: User): QuickLink[] {
  return [{ to: user.provider?.account_status === 'approved' ? '/provider' : '/provider/status', label: 'لوحة المزود' }]
}

function QuickLinks({ links }: { links: QuickLink[] }) {
  return (
    <div className={styles.links}>
      {links.map((link, index) => (
        <LinkButton key={link.to} to={link.to} variant={index === 0 ? 'primary' : 'secondary'}>
          {link.label}
        </LinkButton>
      ))}
    </div>
  )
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

  return (
    <Page title={user ? `مرحباً، ${user.name}` : 'مرحباً بك في Smart Journey'} subtitle="خطط لرحلتك داخل سوريا: سياحية أو علاجية أو تعليمية.">
      <Stack>
        {verifiedTourist && <InterestsPrompt />}
        <div className={styles.hero}>
          <QuickLinks
            links={!user ? guestLinks : user.role === 'tourist' ? touristLinks : user.role === 'provider' ? providerLinks(user) : [{ to: '/admin', label: 'لوحة الإدارة' }]}
          />
        </div>
      </Stack>
    </Page>
  )
}

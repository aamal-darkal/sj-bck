import { Link } from 'react-router'
import { useAuth } from '../../features/auth/hooks/AuthContext'
import { Alert, Page } from '../../shared/ui'

export function HomePage() {
  const { user } = useAuth()

  return (
    <Page title={user ? `مرحباً، ${user.name}` : 'مرحباً بك في Smart Journey'}>
      <p>خطط لرحلتك داخل سوريا: سياحية أو علاجية أو تعليمية.</p>
    </Page>
  )
}

export function ProviderHomePage() {
  return (
    <Page title="لوحة المزود">
      <Alert>ستظهر هنا إدارة الخدمات.</Alert>
    </Page>
  )
}

export function NotFoundPage() {
  return (
    <Page title="الصفحة غير موجودة">
      <Link to="/">العودة إلى الرئيسية</Link>
    </Page>
  )
}

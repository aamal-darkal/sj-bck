import { Link } from 'react-router'
import { Page } from '../../shared/ui'

export function NotFoundPage() {
  return (
    <Page title="الصفحة غير موجودة">
      <Link to="/">العودة إلى الرئيسية</Link>
    </Page>
  )
}

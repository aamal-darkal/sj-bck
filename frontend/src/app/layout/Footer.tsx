import { Link } from 'react-router'
import { useAuth } from '../../features/auth/hooks/AuthContext'
import { Logo } from '../../shared/ui'
import styles from './Footer.module.css'

type FooterLink = { to: string; label: string }

const exploreLinks: FooterLink[] = [
  { to: '/places', label: 'الأماكن السياحية' },
  { to: '/map', label: 'خريطة الأماكن والخدمات' },
  { to: '/group-trips', label: 'الرحلات الجماعية' },
]

const guestLinks: FooterLink[] = [
  { to: '/login', label: 'تسجيل الدخول' },
  { to: '/register', label: 'إنشاء حساب سائح' },
  { to: '/provider/register', label: 'انضم كمزوّد خدمة' },
]

const touristLinks: FooterLink[] = [
  { to: '/plans', label: 'خططي' },
  { to: '/bookings', label: 'حجوزاتي' },
  { to: '/complaints', label: 'شكاواي' },
]

const year = new Date().getFullYear()

function LinkGroup({ title, links }: { title: string; links: FooterLink[] }) {
  return (
    <nav aria-label={title}>
      <h2 className={styles.title}>{title}</h2>
      <ul className={styles.links}>
        {links.map((link) => (
          <li key={link.to}>
            <Link to={link.to}>{link.label}</Link>
          </li>
        ))}
      </ul>
    </nav>
  )
}

/** The footer of the public and tourist pages; provider and admin pages have a sidebar instead. */
export function Footer() {
  const { user } = useAuth()

  return (
    <footer className={styles.footer}>
      <div className={styles.columns}>
        <div className={styles.about}>
          <Logo />
          <p>منصة لتخطيط الرحلات السياحية والعلاجية والتعليمية داخل سوريا.</p>
        </div>
        <LinkGroup title="استكشف" links={exploreLinks} />
        {(!user || user.email_verified) && <LinkGroup title="حسابك" links={user ? touristLinks : guestLinks} />}
      </div>
      <p className={styles.copyright}>© {year} رحلة ذكية. جميع الحقوق محفوظة.</p>
    </footer>
  )
}

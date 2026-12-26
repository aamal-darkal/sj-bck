import { useEffect, useRef, useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router'
import { VerifyEmailBanner } from '../../features/auth/components/VerifyEmailBanner'
import { useAuth } from '../../features/auth/hooks/AuthContext'
import { useLogout } from '../../features/auth/hooks/useLogout'
import { NotificationBell } from '../../features/notifications/components/NotificationBell'
import type { Role } from '../../features/auth/types'
import { useOffersGroupTrips } from '../../features/provider-group-trips/hooks/useOfficeGroupTrips'
import { Button, Logo } from '../../shared/ui'
import { closeOnLeave } from '../../shared/utils/closeOnLeave'
import { homePath } from '../routing/homePath'
import { AccountMenu } from './AccountMenu'
import { Footer } from './Footer'
import { NavIcon, type NavIconName } from './NavIcon'
import styles from './AppLayout.module.css'

type NavItem = { to: string; label: string; icon?: NavIconName }

const navByRole: Record<Role, NavItem[]> = {
  tourist: [
    { to: '/', label: 'الرئيسية' },
    { to: '/places', label: 'الأماكن' },
    { to: '/map', label: 'الخريطة' },
    { to: '/group-trips', label: 'الرحلات الجماعية' },
    { to: '/plans', label: 'خططي' },
    { to: '/bookings', label: 'حجوزاتي' },
    { to: '/my-group-trips', label: 'رحلاتي الجماعية' },
    { to: '/complaints', label: 'شكاواي' },
    { to: '/profile', label: 'ملفي' },
  ],
  provider: [
    { to: '/provider', label: 'لوحة التحكم', icon: 'chart' },
    { to: '/provider/services', label: 'خدماتي', icon: 'bag' },
    { to: '/provider/bookings', label: 'الحجوزات', icon: 'calendar' },
    { to: '/provider/ratings', label: 'التقييمات', icon: 'star' },
    { to: '/provider/integration', label: 'ربط الحجز', icon: 'link' },
    { to: '/provider/profile', label: 'ملفي', icon: 'user' },
  ],
  admin: [
    { to: '/admin', label: 'لوحة التحكم', icon: 'chart' },
    { to: '/admin/users', label: 'المستخدمون', icon: 'users' },
    { to: '/admin/providers', label: 'المزودون', icon: 'shield' },
    { to: '/admin/templates', label: 'قوالب الخدمات', icon: 'list' },
    { to: '/admin/places', label: 'الأماكن', icon: 'map' },
    { to: '/admin/ratings', label: 'التقييمات', icon: 'star' },
    { to: '/admin/bookings', label: 'حجوزات للمتابعة', icon: 'calendar' },
    { to: '/admin/complaints', label: 'الشكاوى', icon: 'flag' },
    { to: '/admin/catalog', label: 'الجداول المرجعية', icon: 'tag' },
  ],
}

const notificationsLink: NavItem = { to: '/notifications', label: 'الإشعارات', icon: 'bell' }

/** The home pages; the other links stay marked on the pages below them. */
const homePaths = ['/', '/provider', '/admin']

const guestNav: NavItem[] = [
  { to: '/places', label: 'الأماكن' },
  { to: '/map', label: 'الخريطة' },
  { to: '/group-trips', label: 'الرحلات الجماعية' },
  { to: '/login', label: 'تسجيل الدخول' },
  { to: '/register', label: 'إنشاء حساب' },
]

export function AppLayout() {
  const { user } = useAuth()
  const logout = useLogout()
  const offersGroupTrips = useOffersGroupTrips(user)
  const officeLinks: NavItem[] = offersGroupTrips ? [{ to: '/provider/group-trips', label: 'الرحلات الجماعية', icon: 'map' }] : []

  const { key: locationKey } = useLocation()
  // The page the menu was opened on, so that following a link closes it.
  const [menuOpenedAt, setMenuOpenedAt] = useState<string | null>(null)
  const isMenuOpen = menuOpenedAt === locationKey

  const header = useRef<HTMLElement>(null)

  useEffect(() => (isMenuOpen ? closeOnLeave(header.current!, () => setMenuOpenedAt(null)) : undefined), [isMenuOpen])

  const verified = user !== null && user.email_verified
  const sidebar = verified && (user.role === 'provider' || user.role === 'admin')
  const layout = sidebar ? styles.withSidebar : verified ? styles.tourist : ''

  return (
    <div className={`${styles.shell} ${layout} ${isMenuOpen ? styles.menuOpen : ''}`}>
      <header ref={header} className={styles.header}>
        <div className={styles.menu}>
          <NavLink to={sidebar ? homePath(user) : '/'} className={styles.brand} aria-label="رحلة ذكية">
            <Logo />
          </NavLink>
          <button
            type="button"
            className={styles.menuButton}
            aria-label={isMenuOpen ? 'إغلاق القائمة' : 'فتح القائمة'}
            aria-expanded={isMenuOpen}
            aria-controls="main-nav"
            onClick={() => setMenuOpenedAt(isMenuOpen ? null : locationKey)}
          >
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true">
              <path d={isMenuOpen ? 'M6 6l12 12M18 6L6 18' : 'M4 7h16M4 12h16M4 17h16'} />
            </svg>
          </button>
          <nav id="main-nav" className={styles.nav} aria-label="القائمة الرئيسية">
            {user && !user.email_verified ? (
              <NavLink to="/verify-email" className={styles.link}>
                تأكيد البريد
              </NavLink>
            ) : user ? (
              <>
                {[...navByRole[user.role], ...(user.role === 'provider' ? officeLinks : []), notificationsLink].map((item) => (
                  <NavLink key={item.to} to={item.to} end={homePaths.includes(item.to)} className={styles.link}>
                    {sidebar && item.icon && <NavIcon name={item.icon} className={styles.icon} />}
                    {item.label}
                  </NavLink>
                ))}
              </>
            ) : (
              guestNav.map((item) => (
                <NavLink key={item.to} to={item.to} className={styles.link}>
                  {item.label}
                </NavLink>
              ))
            )}
          </nav>
          {user && (
            <div className={styles.account}>
              {verified && (
                <span className={styles.identity}>
                  <span className={styles.name}>{user.name}</span>
                  <span className={styles.email}>{user.email}</span>
                </span>
              )}
              <Button variant="secondary" loading={logout.isPending} onClick={() => logout.mutate()}>
                تسجيل الخروج
              </Button>
            </div>
          )}
        </div>
        {verified && (
          <div className={styles.corner}>
            {sidebar && (
              <span className={styles.cornerName} title={user.email}>
                {user.name}
              </span>
            )}
            <NotificationBell icon={<NavIcon name="bell" />} />
            {!sidebar && (
              <AccountMenu
                className={styles.accountMenu}
                name={user.name}
                email={user.email}
                isLoggingOut={logout.isPending}
                onLogout={() => logout.mutate()}
              />
            )}
          </div>
        )}
      </header>
      <main className={styles.main}>
        <div className={styles.content}>
          <VerifyEmailBanner />
          <Outlet />
        </div>
      </main>
      {user?.role !== 'provider' && user?.role !== 'admin' && <Footer />}
    </div>
  )
}

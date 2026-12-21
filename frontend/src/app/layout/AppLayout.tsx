import { NavLink, Outlet } from 'react-router'
import { VerifyEmailBanner } from '../../features/auth/components/VerifyEmailBanner'
import { useAuth } from '../../features/auth/hooks/AuthContext'
import { useLogout } from '../../features/auth/hooks/useLogout'
import { NotificationBell } from '../../features/notifications/components/NotificationBell'
import type { Role } from '../../features/auth/types'
import { useOffersGroupTrips } from '../../features/provider-group-trips/hooks/useOfficeGroupTrips'
import { Button, Logo } from '../../shared/ui'
import styles from './AppLayout.module.css'

type NavItem = { to: string; label: string }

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
    { to: '/provider', label: 'لوحة المزود' },
    { to: '/provider/services', label: 'خدماتي' },
    { to: '/provider/bookings', label: 'الحجوزات' },
    { to: '/provider/ratings', label: 'التقييمات' },
    { to: '/provider/integration', label: 'ربط الحجز' },
    { to: '/provider/profile', label: 'ملفي' },
  ],
  admin: [
    { to: '/admin', label: 'لوحة التحكم' },
    { to: '/admin/users', label: 'المستخدمون' },
    { to: '/admin/providers', label: 'المزودون' },
    { to: '/admin/ratings', label: 'التقييمات' },
    { to: '/admin/bookings', label: 'متابعة الحجوزات' },
    { to: '/admin/complaints', label: 'الشكاوى' },
    { to: '/admin/catalog', label: 'الكتالوج' },
  ],
}

export function AppLayout() {
  const { user } = useAuth()
  const logout = useLogout()
  const offersGroupTrips = useOffersGroupTrips(user)
  const officeLinks: NavItem[] = offersGroupTrips ? [{ to: '/provider/group-trips', label: 'الرحلات الجماعية' }] : []

  const sidebar = user?.email_verified !== false && (user?.role === 'provider' || user?.role === 'admin')
  const initial = user?.name?.trim().charAt(0)

  return (
    <div className={`${styles.shell} ${sidebar ? styles.withSidebar : ''}`}>
      <header className={styles.header}>
        <NavLink to="/" className={styles.brand} aria-label="رحلة ذكية">
          <Logo />
        </NavLink>
        <nav className={styles.nav} aria-label="القائمة الرئيسية">
          {user && !user.email_verified ? (
            <>
              <NavLink to="/verify-email" className={styles.link}>
                تأكيد البريد
              </NavLink>
              <Button variant="secondary" loading={logout.isPending} onClick={() => logout.mutate()}>
                تسجيل الخروج
              </Button>
            </>
          ) : user ? (
            <>
              {[...navByRole[user.role], ...(user.role === 'provider' ? officeLinks : [])].map((item) => (
                <NavLink key={item.to} to={item.to} end className={styles.link}>
                  {item.label}
                </NavLink>
              ))}
              <NotificationBell className={styles.link} />
              {initial && (
                <span className={styles.avatar} aria-hidden="true">
                  {initial}
                </span>
              )}
              <Button variant="secondary" loading={logout.isPending} onClick={() => logout.mutate()}>
                تسجيل الخروج
              </Button>
            </>
          ) : (
            <>
              <NavLink to="/places" className={styles.link}>
                الأماكن
              </NavLink>
              <NavLink to="/map" className={styles.link}>
                الخريطة
              </NavLink>
              <NavLink to="/group-trips" className={styles.link}>
                الرحلات الجماعية
              </NavLink>
              <NavLink to="/login" className={styles.link}>
                تسجيل الدخول
              </NavLink>
              <NavLink to="/register" className={styles.link}>
                إنشاء حساب
              </NavLink>
            </>
          )}
        </nav>
      </header>
      <main className={styles.main}>
        <div className={styles.content}>
          <VerifyEmailBanner />
          <Outlet />
        </div>
      </main>
    </div>
  )
}

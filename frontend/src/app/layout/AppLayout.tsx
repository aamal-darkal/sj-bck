import { NavLink, Outlet } from 'react-router'
import { VerifyEmailBanner } from '../../features/auth/components/VerifyEmailBanner'
import { useAuth } from '../../features/auth/hooks/AuthContext'
import { useLogout } from '../../features/auth/hooks/useLogout'
import { NotificationBell } from '../../features/notifications/components/NotificationBell'
import type { Role } from '../../features/auth/types'
import { useOffersGroupTrips } from '../../features/provider-group-trips/hooks/useOfficeGroupTrips'
import { Button, Logo } from '../../shared/ui'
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
    { to: '/provider', label: 'لوحة المزود', icon: 'chart' },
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
    { to: '/admin/ratings', label: 'التقييمات', icon: 'star' },
    { to: '/admin/bookings', label: 'متابعة الحجوزات', icon: 'calendar' },
    { to: '/admin/complaints', label: 'الشكاوى', icon: 'flag' },
    { to: '/admin/catalog', label: 'الجداول المرجعية', icon: 'tag' },
  ],
}

export function AppLayout() {
  const { user } = useAuth()
  const logout = useLogout()
  const offersGroupTrips = useOffersGroupTrips(user)
  const officeLinks: NavItem[] = offersGroupTrips ? [{ to: '/provider/group-trips', label: 'الرحلات الجماعية', icon: 'map' }] : []

  const sidebar = user?.email_verified !== false && (user?.role === 'provider' || user?.role === 'admin')
  const initial = user?.name?.trim().charAt(0)

  return (
    <div className={`${styles.shell} ${sidebar ? styles.withSidebar : ''}`}>
      <header className={styles.header}>
        <NavLink to="/" className={styles.brand} aria-label="رحلة ذكية">
          <Logo />
        </NavLink>
        {sidebar && <span className={styles.role}>{user?.role === 'admin' ? 'مدير النظام' : 'مزوّد خدمة'}</span>}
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
                  {sidebar && item.icon && <NavIcon name={item.icon} className={styles.icon} />}
                  {item.label}
                </NavLink>
              ))}
              <NotificationBell className={styles.link} icon={sidebar && <NavIcon name="bell" className={styles.icon} />} />
              {initial && (
                <span className={styles.account}>
                  <span className={styles.avatar} aria-hidden="true">
                    {initial}
                  </span>
                  <span className={styles.identity}>
                    <span className={styles.name}>{user?.name}</span>
                    <span className={styles.email}>{user?.email}</span>
                  </span>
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

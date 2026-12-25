import { NavLink, Outlet } from 'react-router'
import { Stack } from '../../../shared/ui'
import styles from './CatalogLayout.module.css'

const sections = [
  { to: 'categories', label: 'التصنيفات' },
  { to: 'interests', label: 'الاهتمامات' },
  { to: 'transport-modes', label: 'أنماط التنقل' },
  { to: 'complaint-reasons', label: 'أسباب الشكاوى' },
  { to: 'templates', label: 'قوالب الخدمات' },
  { to: 'places', label: 'الأماكن' },
]

export function CatalogLayout() {
  return (
    <Stack>
      <nav className={styles.tabs} aria-label="أقسام الجداول المرجعية">
        {sections.map((section) => (
          <NavLink key={section.to} to={section.to} className={styles.tab}>
            {section.label}
          </NavLink>
        ))}
      </nav>
      <Outlet />
    </Stack>
  )
}

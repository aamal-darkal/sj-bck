import type { ReactNode } from 'react'
import { Card } from '../../../shared/ui'
import styles from './TripTypes.module.css'

type TripType = { title: string; text: string; tone: 'primary' | 'success' | 'warning'; icon: ReactNode }

const tripTypes: TripType[] = [
  {
    title: 'رحلة سياحية',
    text: 'اختر الأماكن والفنادق والمطاعم، ورتّبها على أيام رحلتك.',
    tone: 'primary',
    icon: <path d="M3 20h18M5 20l5-11 4 7 2-3 3 7M17 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z" />,
  },
  {
    title: 'رحلة علاجية',
    text: 'ابدأ من المشفى أو العيادة، ثم أضف الإقامة والمواعيد حولها.',
    tone: 'success',
    icon: <path d="M4 4h16v16H4zM12 8v8M8 12h8" />,
  },
  {
    title: 'رحلة تعليمية',
    text: 'انطلق من الجامعة أو المعهد، ونظّم سكنك وتنقّلاتك.',
    tone: 'warning',
    icon: <path d="M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5" />,
  },
]

export function TripTypes() {
  return (
    <section className={styles.section} aria-label="أنواع الرحلات">
      <h2>ما نوع رحلتك؟</h2>
      <div className={styles.grid}>
        {tripTypes.map((type) => (
          <Card key={type.title}>
            <div className={styles.type}>
              <span className={`${styles.tile} ${styles[type.tone]}`}>
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                  {type.icon}
                </svg>
              </span>
              <div>
                <h3>{type.title}</h3>
                <p className={styles.text}>{type.text}</p>
              </div>
            </div>
          </Card>
        ))}
      </div>
    </section>
  )
}

import type { GroupTrip } from '../types'
import styles from './SeatsBar.module.css'

/** How much of the trip is booked, as a bar and in numbers. */
export function SeatsBar({ trip }: { trip: GroupTrip }) {
  const taken = Math.max(trip.capacity - trip.seats_left, 0)

  return (
    <div className={styles.seats}>
      <progress className={styles.bar} max={trip.capacity} value={taken} aria-label="المقاعد المحجوزة" />
      <span className={styles.count}>
        محجوز {taken} من {trip.capacity} مقعد
      </span>
    </div>
  )
}

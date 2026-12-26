import { Button, LinkButton, RatingSummary } from '../../../shared/ui'
import type { MapPoint } from '../types'
import styles from './PointPopup.module.css'

type PointPopupProps = {
  point: MapPoint
  /** Present for a verified tourist. */
  onAddToPlan?: () => void
  onRoute?: () => void
}

/** The bubble over the chosen point: its name, rating and shortcuts. */
export function PointPopup({ point, onAddToPlan, onRoute }: PointPopupProps) {
  return (
    <div className={styles.popup}>
      <strong className={styles.name}>{point.name}</strong>
      <span>
        <RatingSummary average={point.avg_rating} count={point.ratings_count} />
      </span>
      <div className={styles.actions}>
        <LinkButton to={point.type === 'place' ? `/places/${point.id}` : `/providers/${point.id}`}>التفاصيل</LinkButton>
        {onAddToPlan && (
          <Button variant="secondary" onClick={onAddToPlan}>
            أضف إلى خطة
          </Button>
        )}
        {onRoute && (
          <Button variant="secondary" onClick={onRoute}>
            المسار
          </Button>
        )}
      </div>
    </div>
  )
}

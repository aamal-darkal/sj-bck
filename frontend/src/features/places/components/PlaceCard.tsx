import { Link } from 'react-router'
import { activityLabels } from '../../../shared/activity/activity'
import { Badge, RatingSummary, Stack } from '../../../shared/ui'
import { formatDuration, formatEntryPrice } from '../format'
import type { Place } from '../types'
import styles from './PlaceCard.module.css'

export function PlaceCard({ place }: { place: Place }) {
  const duration = formatDuration(place.estimated_duration_minutes)

  return (
    <article className={styles.card}>
      {place.main_image_url && <img src={place.main_image_url} alt={place.name} className={styles.image} loading="lazy" />}
      <div className={styles.body}>
        <h2>
          <Link to={`/places/${place.id}`}>{place.name}</Link>
        </h2>
        <Stack direction="row" gap={2} align="center">
          <span>{place.governorate_name}</span>
          <Badge tone={place.avg_rating === null ? 'neutral' : 'success'}>
            <RatingSummary average={place.avg_rating} count={place.ratings_count} />
          </Badge>
          {place.is_outdoor && <Badge>في الهواء الطلق</Badge>}
          {place.activity_level && <Badge>نشاط {activityLabels[place.activity_level]}</Badge>}
        </Stack>
        <Stack direction="row" gap={3}>
          <span>{formatEntryPrice(place.entry_price)}</span>
          {duration && <span>المدة المقترحة: {duration}</span>}
        </Stack>
      </div>
    </article>
  )
}

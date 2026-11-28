import { Link } from 'react-router'
import { Badge, Card, Stack } from '../../../shared/ui'
import { formatRating } from '../../../shared/utils/formatRating'
import { formatDuration, formatEntryPrice } from '../format'
import type { Place } from '../types'
import styles from './PlaceCard.module.css'

export function PlaceCard({ place }: { place: Place }) {
  const duration = formatDuration(place.estimated_duration_minutes)

  return (
    <Card>
      <Stack gap={3}>
        {place.main_image_url && <img src={place.main_image_url} alt={place.name} className={styles.image} loading="lazy" />}
        <h2>
          <Link to={`/places/${place.id}`}>{place.name}</Link>
        </h2>
        <Stack direction="row" gap={2} align="center">
          <span>{place.governorate_name}</span>
          {place.distance_km !== undefined && <Badge>{place.distance_km} كم</Badge>}
          <Badge tone={place.avg_rating === null ? 'neutral' : 'success'}>{formatRating(place.avg_rating, place.ratings_count)}</Badge>
          {place.is_outdoor && <Badge>في الهواء الطلق</Badge>}
        </Stack>
        <Stack direction="row" gap={3}>
          <span>{formatEntryPrice(place.entry_price)}</span>
          {duration && <span>المدة المقترحة: {duration}</span>}
        </Stack>
      </Stack>
    </Card>
  )
}

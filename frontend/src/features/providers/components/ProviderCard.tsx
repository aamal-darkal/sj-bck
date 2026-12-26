import { Link } from 'react-router'
import { Badge, RatingSummary, Stack } from '../../../shared/ui'
import styles from '../../places/components/PlaceCard.module.css'
import type { ProviderCardData } from '../types'

export function ProviderCard({ provider }: { provider: ProviderCardData }) {
  return (
    <article className={styles.card}>
      {provider.main_image_url ? (
        <img src={provider.main_image_url} alt={provider.business_name} className={styles.image} loading="lazy" />
      ) : (
        <div className={`${styles.image} ${styles.placeholder}`} aria-hidden="true">
          {provider.category_name}
        </div>
      )}
      <div className={styles.body}>
        <h2>
          <Link to={`/providers/${provider.id}`}>{provider.business_name}</Link>
        </h2>
        <Stack direction="row" gap={2} align="center">
          <span>{[provider.category_name, provider.governorate_name].filter(Boolean).join(' · ')}</span>
          <Badge tone={provider.avg_rating === null ? 'neutral' : 'success'}>
            <RatingSummary average={provider.avg_rating} count={provider.ratings_count} />
          </Badge>
        </Stack>
        <span>عدد الخدمات: {provider.services_count}</span>
      </div>
    </article>
  )
}

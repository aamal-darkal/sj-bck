import { Link } from 'react-router'
import { QueryState } from '../../../shared/ui'
import { PlaceCard } from '../../places/components/PlaceCard'
import { useTopPlaces } from '../../places/hooks/usePlaces'
import styles from './TopPlaces.module.css'

export function TopPlaces() {
  const places = useTopPlaces(3)

  return (
    <section className={styles.section} aria-label="الأعلى تقييماً">
      <div className={styles.heading}>
        <h2>الأماكن الأعلى تقييماً</h2>
        <Link to="/places">عرض كل الأماكن</Link>
      </div>
      <QueryState isPending={places.isPending} error={places.error} isEmpty={places.data?.length === 0} emptyMessage="لا توجد أماكن بعد.">
        <div className={styles.grid}>
          {places.data?.map((place) => (
            <PlaceCard key={place.id} place={place} />
          ))}
        </div>
      </QueryState>
    </section>
  )
}

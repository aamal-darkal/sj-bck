import { Card, Page, Pagination, QueryState, Stack } from '../../../shared/ui'
import { PlaceCard } from '../components/PlaceCard'
import { PlaceFiltersForm } from '../components/PlaceFiltersForm'
import { usePlaces } from '../hooks/usePlaces'
import styles from './PlacesPage.module.css'

export function PlacesPage() {
  const { query, filters, applyFilters, goToPage } = usePlaces()
  const places = query.data?.data ?? []

  return (
    <Page title="الأماكن السياحية" subtitle="اكتشف الأماكن وأضفها إلى خطتك.">
      <Stack>
        <Card>
          <PlaceFiltersForm filters={filters} onApply={applyFilters} />
        </Card>
        <QueryState isPending={query.isPending} error={query.error} isEmpty={places.length === 0} emptyMessage="لا توجد أماكن مطابقة.">
          <div className={styles.grid}>
            {places.map((place) => (
              <PlaceCard key={place.id} place={place} />
            ))}
          </div>
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

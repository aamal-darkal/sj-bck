import { Card, Page, Pagination, QueryState, Stack } from '../../../shared/ui'
import { ProviderCard } from '../../providers/components/ProviderCard'
import { PlaceCard } from '../components/PlaceCard'
import { PlaceFiltersForm } from '../components/PlaceFiltersForm'
import { useExplore } from '../hooks/useExplore'
import styles from './PlacesPage.module.css'

export function PlacesPage() {
  const { items, isPending, error, page, lastPage, filters, applyFilters, goToPage } = useExplore()

  return (
    <Page title="الأماكن والخدمات" info="اكتشف الأماكن وأضفها إلى خطتك، وافتح مزود الخدمة لترى خدماته وتحجزها.">
      <div className={styles.layout}>
        <Card compact>
          <PlaceFiltersForm filters={filters} onApply={applyFilters} />
        </Card>
        <Stack>
          <QueryState isPending={isPending} error={error} isEmpty={items.length === 0} emptyMessage="لا توجد نتائج مطابقة.">
            <div className={styles.grid}>
              {items.map((item) =>
                item.kind === 'place' ? <PlaceCard key={`place-${item.place.id}`} place={item.place} /> : <ProviderCard key={`provider-${item.provider.id}`} provider={item.provider} />,
              )}
            </div>
            <Pagination meta={{ current_page: page, last_page: lastPage }} onPageChange={goToPage} />
          </QueryState>
        </Stack>
      </div>
    </Page>
  )
}

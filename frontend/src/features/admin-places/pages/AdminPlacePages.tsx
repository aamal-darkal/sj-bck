import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, Card, ConfirmButton, LinkButton, Page, Pagination, QueryState, SelectField, Stack, Table, TextField, type Column } from '../../../shared/ui'
import { formatRating } from '../../../shared/utils/formatRating'
import { useGovernorates } from '../../places/hooks/usePlaces'
import type { Place } from '../../places/types'
import { PlaceForm } from '../components/PlaceForm'
import { PlaceImagesSection } from '../components/PlaceImagesSection'
import { useAdminPlace, useAdminPlaces, useDeletePlace } from '../hooks/useAdminPlaces'

export function AdminPlacesPage() {
  const { query, filters, applyFilters, goToPage } = useAdminPlaces()
  const governorates = useGovernorates()
  const deletePlace = useDeletePlace()
  const [search, setSearch] = useState(filters.search)
  const places = query.data?.data ?? []

  const columns: Column<Place>[] = [
    { header: 'المكان', cell: (place) => <Link to={String(place.id)}>{place.name}</Link> },
    { header: 'المحافظة', cell: (place) => place.governorate_name },
    { header: 'التقييم', cell: (place) => formatRating(place.avg_rating, place.ratings_count) },
    { header: 'الحالة', cell: (place) => (place.is_active ? <Badge tone="success">مفعّل</Badge> : <Badge tone="warning">غير مفعّل</Badge>) },
    {
      header: 'الإجراءات',
      cell: (place) => (
        <ConfirmButton
          loading={deletePlace.isPending && deletePlace.variables?.id === place.id}
          message={`حذف «${place.name}»؟`}
          onConfirm={() => deletePlace.mutate(place)}
        >
          حذف
        </ConfirmButton>
      ),
    },
  ]

  return (
    <Page title="الأماكن السياحية" subtitle="الأماكن العامة التي تظهر على الخريطة وتُربط بالاهتمامات." actions={<LinkButton to="new">إضافة مكان</LinkButton>}>
      <Stack>
        <form
          role="search"
          onSubmit={(event) => {
            event.preventDefault()
            applyFilters({ search })
          }}
        >
          <Stack direction="row" gap={3} align="end">
            <TextField label="بحث بالاسم" type="search" value={search} onChange={(event) => setSearch(event.target.value)} />
            <SelectField
              label="المحافظة"
              placeholder="كل المحافظات"
              options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
              value={filters.governorate_id}
              onChange={(event) => applyFilters({ governorate_id: event.target.value })}
            />
            <SelectField
              label="الحالة"
              placeholder="الكل"
              options={[
                { value: '1', label: 'مفعّل' },
                { value: '0', label: 'غير مفعّل' },
              ]}
              value={filters.is_active}
              onChange={(event) => applyFilters({ is_active: event.target.value as '' | '1' | '0' })}
            />
            <Button type="submit">بحث</Button>
          </Stack>
        </form>
        {deletePlace.isError && <Alert tone="danger">{errorMessage(deletePlace.error)}</Alert>}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={places.length === 0} emptyMessage="لا توجد أماكن مطابقة.">
          <Table columns={columns} rows={places} rowKey={(place) => place.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

const backLink = (
  <LinkButton to="/admin/catalog/places" replace variant="secondary">
    العودة إلى الأماكن
  </LinkButton>
)

export function NewPlacePage() {
  const navigate = useNavigate()

  return (
    <Page title="إضافة مكان" actions={backLink}>
      <Card>
        <PlaceForm place={null} onSaved={(place) => navigate(`/admin/catalog/places/${place.id}`, { replace: true })} />
      </Card>
    </Page>
  )
}

export function EditPlacePage() {
  const place = useAdminPlace(Number(useParams().placeId))
  const [savedAt, setSavedAt] = useState<number | null>(null)

  return (
    <Page title={place.data ? `المكان: ${place.data.name}` : 'المكان'} actions={backLink}>
      <QueryState isPending={place.isPending} error={place.error}>
        {place.data && (
          <Stack gap={5}>
            {savedAt && <Alert tone="success">تم حفظ المكان.</Alert>}
            <Card>
              <PlaceForm key={place.data.id} place={place.data} onSaved={() => setSavedAt(Date.now())} />
            </Card>
            <Card>
              <PlaceImagesSection place={place.data} />
            </Card>
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

import { useParams } from 'react-router'
import { activityLabels } from '../../../shared/activity/activity'
import { Badge, Card, LinkButton, Page, QueryState, RatingSummary, Stack } from '../../../shared/ui'
import { RatingsSection } from '../../ratings/components/RatingsSection'
import { OpeningHours } from '../components/OpeningHours'
import { PlaceGallery } from '../components/PlaceGallery'
import { formatDuration, formatEntryPrice } from '../format'
import { usePlace } from '../hooks/usePlaces'
import styles from './PlaceDetailPage.module.css'

export function PlaceDetailPage() {
  const place = usePlace(Number(useParams().placeId))
  const data = place.data

  return (
    <Page title={data?.name ?? 'المكان'} actions={<LinkButton to="/places" variant="secondary">كل الأماكن</LinkButton>}>
      <QueryState isPending={place.isPending} error={place.error}>
        {data && (
          <div className={styles.layout}>
            <div className={styles.facts}>
              <Stack direction="row" gap={2} align="center">
                <span>{data.governorate_name}</span>
                <Badge tone={data.avg_rating === null ? 'neutral' : 'success'}>
                  <RatingSummary average={data.avg_rating} count={data.ratings_count} />
                </Badge>
                {data.is_outdoor && <Badge>في الهواء الطلق</Badge>}
                {data.activity_level && <Badge>نشاط {activityLabels[data.activity_level]}</Badge>}
                {data.interests?.map((interest) => (
                  <Badge key={interest.id}>{interest.short_name}</Badge>
                ))}
              </Stack>
            </div>
            <Stack gap={5}>
              {!!data.images?.length && <PlaceGallery images={data.images} mainUrl={data.main_image_url} placeName={data.name} />}
              {data.description && <p>{data.description}</p>}
              <Stack gap={2}>
                <h2>ساعات الزيارة</h2>
                <OpeningHours hours={data.working_hours ?? []} isAlwaysOpen={data.is_always_open} />
              </Stack>
              <RatingsSection target={{ kind: 'place', id: data.id }} average={data.avg_rating} count={data.ratings_count} />
            </Stack>
            <aside className={styles.side}>
              <Card>
                <Stack gap={2}>
                  <span className={styles.price}>{formatEntryPrice(data.entry_price)}</span>
                  {formatDuration(data.estimated_duration_minutes) && <span>المدة المقترحة للزيارة: {formatDuration(data.estimated_duration_minutes)}</span>}
                  <LinkButton to={`/map?place=${data.id}`}>عرض على الخريطة</LinkButton>
                </Stack>
              </Card>
            </aside>
          </div>
        )}
      </QueryState>
    </Page>
  )
}

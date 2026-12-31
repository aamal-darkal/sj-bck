import { Link, useParams } from 'react-router'
import { activityLabels } from '../../../shared/activity/activity'
import { TreatmentPhases } from '../../../shared/activity/TreatmentPhases'
import { Badge, Card, Page, QueryState, RatingSummary, Stack } from '../../../shared/ui'
import { ComplaintSection } from '../../complaints/components/ComplaintSection'
import { formatDuration } from '../../places/format'
import { RatingsSection } from '../../ratings/components/RatingsSection'
import { ProviderDetails } from '../components/ProviderDetails'
import { ServiceBooking } from '../components/ServiceBooking'
import { ServiceFields } from '../components/ServiceFields'
import { useService } from '../hooks/useServices'
import { pricingUnitLabels } from '../types'
import styles from './ServiceDetailPage.module.css'

export function ServiceDetailPage() {
  const service = useService(Number(useParams().serviceId))
  const data = service.data

  return (
    <Page title={data?.name ?? 'الخدمة'}>
      <QueryState isPending={service.isPending} error={service.error}>
        {data && (
          <div className={styles.layout}>
            <Stack gap={5}>
              <Stack direction="row" gap={2} align="center">
                {data.provider ? <Link to={`/providers/${data.provider.id}`}>{data.provider.business_name}</Link> : <span>{data.provider_name}</span>}
                {data.template_name && <Badge>{data.template_name}</Badge>}
                {data.activity_level && <Badge>نشاط {activityLabels[data.activity_level]}</Badge>}
                <Badge tone={data.avg_rating === null ? 'neutral' : 'success'}>
                  <RatingSummary average={data.avg_rating} count={data.ratings_count} />
                </Badge>
              </Stack>
              {!!data.treatment_phases?.length && (
                <Stack gap={2}>
                  <h2>فترة العلاج</h2>
                  <p>النشاط المسموح للمريض في أسوأ حالة متوقعة، بدءاً من يوم العلاج الأول.</p>
                  <TreatmentPhases phases={data.treatment_phases} />
                </Stack>
              )}
              {!!data.details?.length && <ServiceFields fields={data.details} />}
              {data.provider && <ProviderDetails provider={data.provider} />}
              <RatingsSection target={{ kind: 'service', id: data.id }} average={data.avg_rating} count={data.ratings_count} />
              <ComplaintSection
                service={{ id: data.id, name: data.name }}
                provider={data.provider && { id: data.provider.id, name: data.provider.business_name }}
              />
            </Stack>
            <aside className={styles.side}>
              <Card>
                <Stack gap={2}>
                  <span className={styles.price}>
                    {data.price} $ {pricingUnitLabels[data.pricing_unit]}
                  </span>
                  {formatDuration(data.estimated_duration_minutes) && <span>المدة التقديرية: {formatDuration(data.estimated_duration_minutes)}</span>}
                </Stack>
              </Card>
              {data.bookable && <ServiceBooking service={{ id: data.id, name: data.name, booking_fields: data.booking_fields }} />}
            </aside>
          </div>
        )}
      </QueryState>
    </Page>
  )
}

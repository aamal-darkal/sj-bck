import { Link, useParams } from 'react-router'
import { Badge, Card, Page, QueryState, RatingSummary, Stack } from '../../../shared/ui'
import { formatDuration } from '../../places/format'
import { ProviderDetails } from '../../services/components/ProviderDetails'
import { pricingUnitLabels, type ServiceDetail } from '../../services/types'
import { useProvider } from '../hooks/useProviders'
import styles from './ProviderPage.module.css'

function ServiceItem({ service, governorate }: { service: ServiceDetail; governorate: string | null }) {
  const duration = formatDuration(service.estimated_duration_minutes)

  return (
    <li>
      <Card compact>
        <Stack gap={2}>
          <h3>
            <Link to={`/services/${service.id}`}>{service.name}</Link>
          </h3>
          <Stack direction="row" gap={3} align="center">
            <strong>
              {Number(service.price)} $ {pricingUnitLabels[service.pricing_unit]}
            </strong>
            {duration && <span>المدة: {duration}</span>}
            {service.governorate_name && service.governorate_name !== governorate && <span>{service.governorate_name}</span>}
          </Stack>
          <Badge tone={service.avg_rating === null ? 'neutral' : 'success'}>
            <RatingSummary average={service.avg_rating} count={service.ratings_count} />
          </Badge>
        </Stack>
      </Card>
    </li>
  )
}

/** A provider with the services it offers; each service opens its own page, where it is booked. */
export function ProviderPage() {
  const provider = useProvider(Number(useParams().providerId))
  const data = provider.data

  return (
    <Page title={data?.business_name ?? 'مزود الخدمة'}>
      <QueryState isPending={provider.isPending} error={provider.error}>
        {data && (
          <Stack gap={5}>
            <Stack gap={2}>
              <Stack direction="row" gap={2} align="center">
                <span>{[data.category_name, data.governorate_name].filter(Boolean).join(' · ')}</span>
                <Badge tone={data.avg_rating === null ? 'neutral' : 'success'}>
                  <RatingSummary average={data.avg_rating} count={data.ratings_count} />
                </Badge>
              </Stack>
              <p>{data.description}</p>
            </Stack>
            <section aria-label="الخدمات">
              <Stack gap={3}>
                <h2>الخدمات</h2>
                <ul className={styles.services}>
                  {data.services.map((service) => (
                    <ServiceItem key={service.id} service={service} governorate={data.governorate_name} />
                  ))}
                </ul>
              </Stack>
            </section>
            <ProviderDetails provider={data.details} title="التواصل وساعات العمل" />
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

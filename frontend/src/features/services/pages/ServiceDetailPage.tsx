import { useParams } from 'react-router'
import { Badge, Card, Page, QueryState, Stack } from '../../../shared/ui'
import { formatRating } from '../../../shared/utils/formatRating'
import { formatDuration } from '../../places/format'
import { RatingsSection } from '../../ratings/components/RatingsSection'
import { useService } from '../hooks/useServices'
import { pricingUnitLabels } from '../types'

export function ServiceDetailPage() {
  const service = useService(Number(useParams().serviceId))
  const data = service.data

  return (
    <Page title={data?.name ?? 'الخدمة'}>
      <QueryState isPending={service.isPending} error={service.error}>
        {data && (
          <Stack gap={5}>
            <Stack direction="row" gap={2} align="center">
              <span>{data.provider_name}</span>
              {data.template_name && <Badge>{data.template_name}</Badge>}
              <Badge tone={data.avg_rating === null ? 'neutral' : 'success'}>{formatRating(data.avg_rating, data.ratings_count)}</Badge>
            </Stack>
            <Card>
              <Stack gap={2}>
                <span>
                  {data.price} $ {pricingUnitLabels[data.pricing_unit]}
                </span>
                {formatDuration(data.estimated_duration_minutes) && <span>المدة التقديرية: {formatDuration(data.estimated_duration_minutes)}</span>}
              </Stack>
            </Card>
            <RatingsSection target={{ kind: 'service', id: data.id }} average={data.avg_rating} count={data.ratings_count} />
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

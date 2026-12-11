import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Alert, Badge, Button, Card, Page, QueryState, Stack } from '../../../shared/ui'
import { formatRating } from '../../../shared/utils/formatRating'
import { useAuth } from '../../auth/hooks/AuthContext'
import { ComplaintForm } from '../../complaints/components/ComplaintForm'
import { formatDuration } from '../../places/format'
import { RatingsSection } from '../../ratings/components/RatingsSection'
import { ProviderDetails } from '../components/ProviderDetails'
import { ServiceFields } from '../components/ServiceFields'
import { useService } from '../hooks/useServices'
import { pricingUnitLabels } from '../types'

export function ServiceDetailPage() {
  const service = useService(Number(useParams().serviceId))
  const data = service.data
  const { user } = useAuth()
  const [complaint, setComplaint] = useState<'closed' | 'open' | 'sent'>('closed')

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
            {!!data.details?.length && <ServiceFields fields={data.details} />}
            {data.provider && <ProviderDetails provider={data.provider} />}
            <RatingsSection target={{ kind: 'service', id: data.id }} average={data.avg_rating} count={data.ratings_count} />
            {user?.role === 'tourist' && user.email_verified && (
              <Card>
                {complaint === 'open' ? (
                  <ComplaintForm serviceId={data.id} serviceName={data.name} onFiled={() => setComplaint('sent')} onCancel={() => setComplaint('closed')} />
                ) : (
                  <Stack gap={3}>
                    {complaint === 'sent' && (
                      <Alert tone="success">
                        وصلت شكواك إلى إدارة المنصة. تابع ردّها في <Link to="/complaints">شكاواي</Link>.
                      </Alert>
                    )}
                    <Stack direction="row">
                      <Button variant="secondary" onClick={() => setComplaint('open')}>
                        تقديم شكوى
                      </Button>
                    </Stack>
                  </Stack>
                )}
              </Card>
            )}
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

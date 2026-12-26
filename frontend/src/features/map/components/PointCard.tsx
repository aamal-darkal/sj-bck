import { Link } from 'react-router'
import { Badge, Button, Card, RatingSummary, Stack } from '../../../shared/ui'
import type { MapPoint } from '../types'
import { ProviderServices } from './ProviderServices'

type PointCardProps = {
  point: MapPoint
  onClose: () => void
  /** Present for a verified tourist. */
  onAddToPlan?: () => void
  onRoute?: () => void
  /** Guests are asked to sign in first. */
  askToSignIn?: boolean
}

export function PointCard({ point, onClose, onAddToPlan, onRoute, askToSignIn = false }: PointCardProps) {
  const detailsPath = point.type === 'place' ? `/places/${point.id}` : `/providers/${point.id}`

  return (
    <Card>
      <Stack gap={3}>
        <h2>{point.name}</h2>
        <Stack direction="row" gap={2} align="center">
          <Badge>{point.type === 'place' ? 'مكان' : 'مزود خدمة'}</Badge>
          <Badge tone={point.avg_rating === null ? 'neutral' : 'success'}>
            <RatingSummary average={point.avg_rating} count={point.ratings_count} />
          </Badge>
          {point.tags.map((tag) => (
            <Badge key={tag}>{tag}</Badge>
          ))}
        </Stack>
        {point.type === 'provider' && <ProviderServices providerId={point.id} />}
        <Stack direction="row" gap={2} align="center">
          <Link to={detailsPath}>عرض التفاصيل</Link>
          {onAddToPlan && <Button onClick={onAddToPlan}>إضافة إلى خطة</Button>}
          {onRoute && (
            <Button variant="secondary" onClick={onRoute}>
              المسار إلى هنا
            </Button>
          )}
          {askToSignIn && <Link to="/login">سجّل الدخول لإضافته إلى خطة</Link>}
          <Button variant="secondary" onClick={onClose}>
            إغلاق
          </Button>
        </Stack>
      </Stack>
    </Card>
  )
}

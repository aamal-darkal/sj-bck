import { Link } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, Card, SelectField, Stack } from '../../../shared/ui'
import { formatDuration } from '../../places/format'
import type { useRouting } from '../hooks/useRouting'

type RoutePanelProps = {
  routing: ReturnType<typeof useRouting>
}

export function RoutePanel({ routing }: RoutePanelProps) {
  const { target, route } = routing

  if (!target) {
    return null
  }

  return (
    <Card>
      <Stack gap={3}>
        <h3>المسار إلى «{target.name}»</h3>
        {routing.plansQuery.isError && <Alert tone="danger">{errorMessage(routing.plansQuery.error)}</Alert>}
        <Stack direction="row" gap={3} align="end">
          <SelectField
            label="ابدأ من خطة"
            placeholder="اختر خطة"
            options={routing.plans.map((plan) => ({ value: plan.id, label: plan.title }))}
            value={routing.planId}
            onChange={(event) => routing.choosePlan(event.target.value)}
          />
          <Button variant="secondary" loading={routing.isLocating} onClick={routing.locate}>
            موقعي
          </Button>
        </Stack>
        {routing.plansQuery.isSuccess && routing.plans.length === 0 && (
          <p>
            لا توجد لديك خطط للبدء منها. <Link to="/plans/new">أنشئ خطة</Link> أو استخدم موقعي.
          </p>
        )}
        {routing.locationProblem && <Alert tone="warning">{routing.locationProblem}</Alert>}
        {routing.needsStart && <Alert tone="warning">لا توجد نقطة بداية في هذه الخطة ولا عناصر لها موقع. حدّد نقطة بداية للخطة أو استخدم موقعي.</Alert>}
        {routing.start && <p>نقطة البداية: {routing.start.label}</p>}
        {route.isPending && routing.start && <p role="status">جارٍ حساب المسار…</p>}
        {route.isError && <Alert tone="danger">{errorMessage(route.error)}</Alert>}
        {route.data && (
          <Stack direction="row" gap={2} align="center">
            <span>
              {route.data.distance_km} كم · {formatDuration(route.data.duration_minutes) ?? 'أقل من دقيقة'}
            </span>
            {route.data.approximate && <Badge tone="warning">تقريبي (خط مستقيم)</Badge>}
          </Stack>
        )}
        <Button variant="secondary" onClick={routing.close}>
          إخفاء المسار
        </Button>
      </Stack>
    </Card>
  )
}

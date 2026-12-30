import { useState } from 'react'
import { Link } from 'react-router'
import { Alert, Card, QueryState, SelectField, Stack } from '../../../shared/ui'
import { usePlans } from '../../plans/hooks/usePlans'
import { useProvider } from '../../providers/hooks/useProviders'
import { needsAnchor } from '../../plans/types'
import type { MapPoint } from '../types'
import { AddToPlanForm } from './AddToPlanForm'

type AddToPlanPanelProps = {
  point: MapPoint
}

/** Pick one of the tourist's plans, then the day and times for the chosen place, or for one of the provider's services. */
export function AddToPlanPanel({ point }: AddToPlanPanelProps) {
  const { query } = usePlans()
  const plans = query.data?.data ?? []
  const isProvider = point.type === 'provider'
  const provider = useProvider(point.id, isProvider)
  const [serviceId, setServiceId] = useState('')
  const target = isProvider ? { type: 'service' as const, id: Number(serviceId) } : { type: 'place' as const, id: point.id }
  const [planId, setPlanId] = useState('')
  const [addedTo, setAddedTo] = useState<number | null>(null)
  const plan = plans.find((candidate) => String(candidate.id) === planId) ?? null
  const added = addedTo === null ? null : (plans.find((candidate) => candidate.id === addedTo) ?? null)

  return (
    <Card>
      <Stack gap={3}>
        <h3>{isProvider ? `إضافة خدمة من «${point.name}» إلى خطة` : `إضافة «${point.name}» إلى خطة`}</h3>
        <QueryState isPending={query.isPending || (isProvider && provider.isPending)} error={query.error ?? provider.error}>
          {plans.length === 0 ? (
            <Alert>
              لا توجد لديك خطط بعد. <Link to="/plans/new">أنشئ خطة جديدة</Link> ثم أضف إليها.
            </Alert>
          ) : added ? (
            <Alert tone="success">
              تمت الإضافة إلى «{added.title}». <Link to={`/plans/${added.id}`}>فتح الخطة</Link>
            </Alert>
          ) : (
            <>
              {isProvider && (
                <SelectField
                  label="الخدمة"
                  placeholder="اختر خدمة"
                  options={(provider.data?.services ?? []).map((service) => ({ value: service.id, label: service.name }))}
                  value={serviceId}
                  onChange={(event) => setServiceId(event.target.value)}
                />
              )}
              <SelectField
                label="الخطة"
                placeholder="اختر خطة"
                options={plans.map((candidate) => ({ value: candidate.id, label: `${candidate.title} (${candidate.start_date})` }))}
                value={planId}
                onChange={(event) => setPlanId(event.target.value)}
              />
              {plan && needsAnchor(plan) && (
                <Alert>
                  {plan.trip_type === 'medical' ? 'اختر المشفى أو المركز الطبي لهذه الخطة أولاً.' : 'اختر الجهة التعليمية لهذه الخطة أولاً.'} <Link to={`/plans/${plan.id}`}>فتح الخطة</Link>
                </Alert>
              )}
              {plan && !needsAnchor(plan) && target.id > 0 && <AddToPlanForm key={`${plan.id}-${target.id}`} plan={plan} target={target} onAdded={() => setAddedTo(plan.id)} />}
            </>
          )}
        </QueryState>
      </Stack>
    </Card>
  )
}

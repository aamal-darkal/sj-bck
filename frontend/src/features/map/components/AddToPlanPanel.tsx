import { useState } from 'react'
import { Link } from 'react-router'
import { Alert, Card, QueryState, SelectField, Stack } from '../../../shared/ui'
import { usePlans } from '../../plans/hooks/usePlans'
import type { MapPoint } from '../types'
import { AddToPlanForm } from './AddToPlanForm'

type AddToPlanPanelProps = {
  point: MapPoint
}

/** Pick one of the tourist's plans, then the day and times for the chosen place or service. */
export function AddToPlanPanel({ point }: AddToPlanPanelProps) {
  const { query } = usePlans()
  const plans = query.data?.data ?? []
  const [planId, setPlanId] = useState('')
  const [addedTo, setAddedTo] = useState<number | null>(null)
  const plan = plans.find((candidate) => String(candidate.id) === planId) ?? null
  const added = addedTo === null ? null : (plans.find((candidate) => candidate.id === addedTo) ?? null)

  return (
    <Card>
      <Stack gap={3}>
        <h3>إضافة «{point.name}» إلى خطة</h3>
        <QueryState isPending={query.isPending} error={query.error}>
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
              <SelectField
                label="الخطة"
                placeholder="اختر خطة"
                options={plans.map((candidate) => ({ value: candidate.id, label: `${candidate.title} (${candidate.start_date})` }))}
                value={planId}
                onChange={(event) => setPlanId(event.target.value)}
              />
              {plan && <AddToPlanForm key={plan.id} plan={plan} point={point} onAdded={() => setAddedTo(plan.id)} />}
            </>
          )}
        </QueryState>
      </Stack>
    </Card>
  )
}

import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Card, Page, Pagination, QueryState, Stack } from '../../../shared/ui'
import { tripTypeLabels } from '../../catalog/types'
import { AnchorPicker } from '../components/AnchorPicker'
import { CommitmentForm } from '../components/CommitmentForm'
import { CostSummary } from '../components/CostSummary'
import { ItemForm } from '../components/ItemForm'
import { PlanDays } from '../components/PlanDays'
import { PlanForm } from '../components/PlanForm'
import { useDeleteCommitment, useDeleteItem, useDeletePlan, usePlan, usePlans } from '../hooks/usePlans'
import type { PlanCommitment, PlanItem } from '../types'

export function PlansPage() {
  const { query, goToPage } = usePlans()
  const plans = query.data?.data ?? []

  return (
    <Page title="خططي" actions={<Link to="new">خطة جديدة</Link>}>
      <QueryState isPending={query.isPending} error={query.error} isEmpty={plans.length === 0} emptyMessage="لم تنشئ أي خطة بعد.">
        <Stack gap={3}>
          {plans.map((plan) => (
            <Card key={plan.id}>
              <Stack gap={2}>
                <h2>
                  <Link to={String(plan.id)}>{plan.title}</Link>
                </h2>
                <span>
                  {tripTypeLabels[plan.trip_type]} · من {plan.start_date} · {plan.duration_days} أيام · {plan.travellers} مسافر
                </span>
                {plan.cost_min !== null && (
                  <span>
                    التكلفة التقديرية: {Number(plan.cost_min)}–{Number(plan.cost_max)} $
                  </span>
                )}
              </Stack>
            </Card>
          ))}
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </Stack>
      </QueryState>
    </Page>
  )
}

export function NewPlanPage() {
  const navigate = useNavigate()

  return (
    <Page title="خطة جديدة" actions={<Link to="/plans">خططي</Link>}>
      <Card>
        <PlanForm plan={null} onSaved={(plan) => navigate(`/plans/${plan.id}`, { replace: true })} />
      </Card>
    </Page>
  )
}

export function PlanPage() {
  const navigate = useNavigate()
  const plan = usePlan(Number(useParams().planId))
  const deleteItem = useDeleteItem()
  const deleteCommitment = useDeleteCommitment()
  const deletePlan = useDeletePlan()
  const [isEditingPlan, setIsEditingPlan] = useState(false)
  const [editingItem, setEditingItem] = useState<PlanItem | null>(null)
  const [editingCommitment, setEditingCommitment] = useState<PlanCommitment | null>(null)
  const deleteError = deleteItem.error ?? deleteCommitment.error ?? deletePlan.error
  const data = plan.data

  return (
    <Page
      title={data?.title ?? 'الخطة'}
      actions={
        data && (
          <Stack direction="row" gap={2}>
            <Button variant="secondary" onClick={() => setIsEditingPlan((current) => !current)}>
              {isEditingPlan ? 'إخفاء بيانات الخطة' : 'تعديل بيانات الخطة'}
            </Button>
            <Button
              variant="danger"
              onClick={() => window.confirm('حذف هذه الخطة؟') && deletePlan.mutate(data, { onSuccess: () => navigate('/plans', { replace: true }) })}
            >
              حذف الخطة
            </Button>
          </Stack>
        )
      }
    >
      <QueryState isPending={plan.isPending} error={plan.error}>
        {data && (
          <Stack gap={5}>
            <p>
              {tripTypeLabels[data.trip_type]} · من {data.start_date} · {data.duration_days} أيام · {data.travellers} مسافر
              {data.transport_mode && ` · ${data.transport_mode.name}`}
            </p>
            {isEditingPlan && (
              <Card>
                <PlanForm key={data.id} plan={data} onSaved={() => setIsEditingPlan(false)} />
              </Card>
            )}
            {data.trip_type !== 'tourism' && (
              <Card>
                <AnchorPicker plan={data} />
              </Card>
            )}
            {data.cost && <CostSummary cost={data.cost} />}
            {deleteError && <Alert tone="danger">{errorMessage(deleteError)}</Alert>}
            <PlanDays
              plan={data}
              onEdit={setEditingItem}
              onDelete={(item) => window.confirm('حذف هذا العنصر؟') && deleteItem.mutate(item)}
              onEditCommitment={setEditingCommitment}
              onDeleteCommitment={(commitment) => window.confirm('حذف هذا الموعد؟') && deleteCommitment.mutate(commitment)}
            />
            <Card>
              <ItemForm key={editingItem?.id ?? 'new'} plan={data} item={editingItem} onDone={() => setEditingItem(null)} />
            </Card>
            <Card>
              <CommitmentForm key={editingCommitment?.id ?? 'new'} plan={data} commitment={editingCommitment} onDone={() => setEditingCommitment(null)} />
            </Card>
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

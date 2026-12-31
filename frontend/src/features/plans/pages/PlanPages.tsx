import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { treatmentDays } from '../../../shared/activity/activity'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Card, ConfirmButton, LinkButton, Page, Pagination, QueryState, Stack } from '../../../shared/ui'
import { tripTypeLabels } from '../../catalog/types'
import { anchorNotice } from '../anchorNotice'
import { AnchorNoticeDialog } from '../components/AnchorNoticeDialog'
import { AnchorPicker } from '../components/AnchorPicker'
import { CommitmentForm } from '../components/CommitmentForm'
import { CostSummary } from '../components/CostSummary'
import { ItemForm } from '../components/ItemForm'
import { PlacesStep } from '../components/PlacesStep'
import { PlanDays } from '../components/PlanDays'
import { PlanForm } from '../components/PlanForm'
import { useDeleteCommitment, useDeleteItem, useDeletePlan, usePlan, usePlans } from '../hooks/usePlans'
import { BookingForm } from '../../bookings/components/BookingForm'
import { addDays } from '../../bookings/schemas'
import type { BookingDraft } from '../../bookings/types'
import { needsAnchor, type Plan, type PlanCommitment, type PlanItem } from '../types'
import styles from './PlanPages.module.css'

export function PlansPage() {
  const { query, goToPage } = usePlans()
  const plans = query.data?.data ?? []

  return (
    <Page title="خططي" info="كل رحلاتك المحفوظة في مكان واحد." actions={<LinkButton to="new">خطة جديدة</LinkButton>}>
      <QueryState isPending={query.isPending} error={query.error} isEmpty={plans.length === 0} emptyMessage="لم تنشئ أي خطة بعد.">
        <div className={styles.plansGrid}>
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
        </div>
        {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
      </QueryState>
    </Page>
  )
}

export function NewPlanPage() {
  const navigate = useNavigate()

  return (
    <Page title="خطة جديدة" actions={<LinkButton to="/plans" variant="secondary">خططي</LinkButton>}>
      <Card>
        <PlanForm plan={null} onSaved={(plan) => navigate(`/plans/${plan.id}`, { replace: true })} />
      </Card>
    </Page>
  )
}

/** A booking for a plan item: its day (or stay nights) and the plan travellers. */
function itemDraft(plan: Plan, item: PlanItem): BookingDraft | null {
  if (!item.service) {
    return null
  }

  const startDate = addDays(plan.start_date, item.day_no - 1)

  return {
    serviceId: item.service.id,
    serviceName: item.service.name,
    planItemId: item.id,
    startDate,
    endDate: item.end_day_no ? addDays(plan.start_date, item.end_day_no - 1) : startDate,
    persons: plan.travellers,
    fields: item.service.booking_fields,
  }
}

/** A booking for the chosen entity: the treatment days of a medical trip, the whole trip of an educational one. */
function anchorDraft(plan: Plan, anchor: NonNullable<Plan['anchor_service']>): BookingDraft {
  const firstDay = plan.treatment_day ?? 1
  const treatedDays = Math.max(1, treatmentDays(anchor.treatment_phases ?? []))
  const lastDay = plan.treatment_day ? Math.min(firstDay + treatedDays - 1, plan.duration_days) : plan.duration_days

  return {
    serviceId: anchor.id,
    serviceName: anchor.name,
    planItemId: null,
    planId: plan.id,
    startDate: addDays(plan.start_date, firstDay - 1),
    endDate: addDays(plan.start_date, lastDay - 1),
    persons: plan.travellers,
    fields: anchor.booking_fields,
  }
}

export function PlanPage() {
  const navigate = useNavigate()
  const plan = usePlan(Number(useParams().planId))
  const deleteItem = useDeleteItem()
  const deleteCommitment = useDeleteCommitment()
  const deletePlan = useDeletePlan()
  const [isAddingPlaces, setIsAddingPlaces] = useState(false)
  const [isEditingPlan, setIsEditingPlan] = useState(false)
  const [editingItem, setEditingItem] = useState<PlanItem | null>(null)
  const [editingCommitment, setEditingCommitment] = useState<PlanCommitment | null>(null)
  const [bookingDraft, setBookingDraft] = useState<BookingDraft | null>(null)
  const [notice, setNotice] = useState<{ item: PlanItem; message: string } | null>(null)
  const deleteError = deleteItem.error ?? deleteCommitment.error ?? deletePlan.error
  const data = plan.data
  const isChoosingAnchor = data !== undefined && needsAnchor(data)
  const hasItems = (data?.items ?? []).length > 0
  const hasContent = !isChoosingAnchor || hasItems || (data?.commitments ?? []).length > 0
  const isAskingForPlaces = data !== undefined && data.trip_type !== 'tourism' && !isChoosingAnchor && !hasItems && !isAddingPlaces

  function handleBookItem(current: Plan, item: PlanItem) {
    const message = anchorNotice(current, item)

    if (message) {
      setNotice({ item, message })
    } else {
      setBookingDraft(itemDraft(current, item))
    }
  }

  return (
    <Page
      title={data?.title ?? 'الخطة'}
      subtitle={data && `${tripTypeLabels[data.trip_type]} · من ${data.start_date} · ${data.duration_days} أيام · ${data.travellers} مسافر${data.transport_mode ? ` · ${data.transport_mode.name}` : ''}`}
      actions={
        data && (
          <Stack direction="row" gap={2}>
            <Button variant="secondary" onClick={() => setIsEditingPlan((current) => !current)}>
              {isEditingPlan ? 'إخفاء بيانات الخطة' : 'تعديل بيانات الخطة'}
            </Button>
            <ConfirmButton
              message="حذف هذه الخطة؟"
              onConfirm={() => deletePlan.mutate(data, { onSuccess: () => navigate('/plans', { replace: true }) })}
            >
              حذف الخطة
            </ConfirmButton>
          </Stack>
        )
      }
    >
      <QueryState isPending={plan.isPending} error={plan.error}>
        {data && (
          <Stack gap={5}>
            {isEditingPlan && (
              <Card>
                <PlanForm key={data.id} plan={data} onSaved={() => setIsEditingPlan(false)} />
              </Card>
            )}
            {data.trip_type !== 'tourism' && (
              <Card>
                <AnchorPicker plan={data} onBook={() => data.anchor_service && setBookingDraft(anchorDraft(data, data.anchor_service))} />
              </Card>
            )}
            {isAskingForPlaces && (
              <Card>
                <PlacesStep onAdd={() => setIsAddingPlaces(true)} />
              </Card>
            )}
            {bookingDraft && (
              <Card>
                <BookingForm
                  key={`${bookingDraft.serviceId}-${bookingDraft.planItemId}`}
                  draft={bookingDraft}
                  onBooked={(booking) => navigate(`/bookings/${booking.id}`)}
                  onCancel={() => setBookingDraft(null)}
                />
              </Card>
            )}
            {notice && (
              <AnchorNoticeDialog planId={data.id} message={notice.message} onContinue={() => setBookingDraft(itemDraft(data, notice.item))} onClose={() => setNotice(null)} />
            )}
            {hasContent && data.cost && <CostSummary cost={data.cost} />}
            {deleteError && <Alert tone="danger">{errorMessage(deleteError)}</Alert>}
            {hasContent && (
              <PlanDays
                plan={data}
                onEdit={setEditingItem}
                onDelete={(item) => deleteItem.mutate(item)}
                onBook={(item) => handleBookItem(data, item)}
                onEditCommitment={setEditingCommitment}
                onDeleteCommitment={(commitment) => deleteCommitment.mutate(commitment)}
              />
            )}
            {(editingItem || (!isChoosingAnchor && !isAskingForPlaces)) && (
              <Card>
                <ItemForm key={editingItem?.id ?? 'new'} plan={data} item={editingItem} onDone={() => setEditingItem(null)} />
              </Card>
            )}
            {(editingCommitment || !isChoosingAnchor) && (
              <Card>
                <CommitmentForm key={editingCommitment?.id ?? 'new'} plan={data} commitment={editingCommitment} onDone={() => setEditingCommitment(null)} />
              </Card>
            )}
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

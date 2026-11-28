import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { Badge, Button, Card, ConfirmButton, Stack } from '../../../shared/ui'
import { formatDate } from '../../../shared/utils/formatDate'
import { BookingStatusBadge } from '../../bookings/components/BookingStatusBadge'
import { commitmentKindLabels, itemTypeLabels, type Plan, type PlanCommitment, type PlanItem, type PlanLeg } from '../types'

type PlanDaysProps = {
  plan: Plan
  onEdit: (item: PlanItem) => void
  onDelete: (item: PlanItem) => void
  onBook: (item: PlanItem) => void
  onEditCommitment: (commitment: PlanCommitment) => void
  onDeleteCommitment: (commitment: PlanCommitment) => void
}

type Entry = { kind: 'item'; at: string; item: PlanItem } | { kind: 'commitment'; at: string; commitment: PlanCommitment }

function LegLine({ leg }: { leg: PlanLeg }) {
  return (
    <p>
      ↓ {leg.distance_km} كم، نحو {leg.duration_minutes} دقيقة{leg.cost !== null && `، ${leg.cost} $`}
      {leg.approximate && (
        <>
          {' '}
          <Badge tone="warning">تقريبي</Badge>
        </>
      )}
    </p>
  )
}

function itemName(item: PlanItem): ReactNode {
  if (item.place) {
    return <Link to={`/places/${item.place.id}`}>{item.place.name}</Link>
  }

  if (item.service) {
    return (
      <>
        <Link to={`/services/${item.service.id}`}>{item.service.name}</Link> — {item.service.provider_name ?? ''}
      </>
    )
  }

  return itemTypeLabels[item.item_type]
}

function BookingAction({ item, onBook }: { item: PlanItem; onBook: (item: PlanItem) => void }) {
  if (item.booking) {
    return (
      <Link to={`/bookings/${item.booking.id}`}>
        <BookingStatusBadge status={item.booking.status} />
      </Link>
    )
  }

  return item.service?.bookable ? <Button onClick={() => onBook(item)}>احجز</Button> : null
}

export function PlanDays({ plan, onEdit, onDelete, onBook, onEditCommitment, onDeleteCommitment }: PlanDaysProps) {
  const items = plan.items ?? []
  const commitments = plan.commitments ?? []

  return (
    <Stack gap={4}>
      {(plan.cost?.days ?? []).map((day) => {
        const entries: Entry[] = [
          ...items.filter((item) => item.item_type !== 'stay' && item.day_no === day.day_no).map((item) => ({ kind: 'item' as const, at: item.start_time, item })),
          ...commitments.filter((commitment) => commitment.day_no === day.day_no).map((commitment) => ({ kind: 'commitment' as const, at: commitment.start_time, commitment })),
        ].sort((a, b) => a.at.localeCompare(b.at))
        const stay = items.find((item) => item.item_type === 'stay' && item.day_no <= day.day_no && day.day_no < (item.end_day_no ?? 0))
        const legBack = day.legs.find((leg) => leg.to_item_id === null && leg.to_commitment_id === null)

        return (
          <Card key={day.day_no}>
            <section aria-label={`اليوم ${day.day_no}`}>
              <Stack gap={3}>
                <h2>
                  اليوم {day.day_no} — {formatDate(day.date)}
                </h2>
                {entries.length === 0 && <p>لا توجد زيارات في هذا اليوم.</p>}
                {entries.map((entry) => {
                  if (entry.kind === 'commitment') {
                    const { commitment } = entry
                    const leg = day.legs.find((candidate) => candidate.to_commitment_id === commitment.id)

                    return (
                      <Stack key={`commitment-${commitment.id}`} gap={2}>
                        {leg && <LegLine leg={leg} />}
                        <Stack direction="row" gap={2} align="center">
                          <strong>
                            {commitment.start_time}–{commitment.end_time}
                          </strong>
                          <Badge>{commitmentKindLabels[commitment.kind]}</Badge>
                          <span>{commitment.title}</span>
                          <Badge>{commitment.source === 'service' ? 'من جدول الخدمة' : 'يدوي'}</Badge>
                          {commitment.source === 'manual' && (
                            <>
                              <Button variant="secondary" onClick={() => onEditCommitment(commitment)}>
                                تعديل الموعد
                              </Button>
                              <ConfirmButton message="حذف هذا الموعد؟" onConfirm={() => onDeleteCommitment(commitment)}>
                                حذف الموعد
                              </ConfirmButton>
                            </>
                          )}
                        </Stack>
                      </Stack>
                    )
                  }

                  const { item } = entry
                  const leg = day.legs.find((candidate) => candidate.to_item_id === item.id)

                  return (
                    <Stack key={item.id} gap={2}>
                      {leg && <LegLine leg={leg} />}
                      <Stack direction="row" gap={2} align="center">
                        <strong>
                          {item.start_time}–{item.end_time}
                        </strong>
                        <Badge>{itemTypeLabels[item.item_type]}</Badge>
                        <span>{itemName(item)}</span>
                        {item.item_cost !== null && Number(item.item_cost) > 0 && <span>{Number(item.item_cost)} $</span>}
                        <BookingAction item={item} onBook={onBook} />
                        <Button variant="secondary" onClick={() => onEdit(item)}>
                          تعديل
                        </Button>
                        <ConfirmButton message="حذف هذا العنصر؟" onConfirm={() => onDelete(item)}>
                          حذف
                        </ConfirmButton>
                      </Stack>
                    </Stack>
                  )
                })}
                {legBack && entries.length > 0 && <LegLine leg={legBack} />}
                {stay && (
                  <Stack direction="row" gap={2} align="center">
                    <Badge tone="success">المبيت</Badge>
                    <span>{itemName(stay)}</span>
                    {stay.day_no === day.day_no && (
                      <>
                        <span>
                          (حتى اليوم {stay.end_day_no}، {Number(stay.item_cost)} $)
                        </span>
                        <BookingAction item={stay} onBook={onBook} />
                        <Button variant="secondary" onClick={() => onEdit(stay)}>
                          تعديل
                        </Button>
                        <ConfirmButton message="حذف هذا العنصر؟" onConfirm={() => onDelete(stay)}>
                          حذف
                        </ConfirmButton>
                      </>
                    )}
                  </Stack>
                )}
              </Stack>
            </section>
          </Card>
        )
      })}
    </Stack>
  )
}

import { Badge, Button, Card, ConfirmButton, Stack } from '../../../shared/ui'
import { formatDate } from '../../../shared/utils/formatDate'
import { itemTypeLabels, type Plan, type PlanItem, type PlanLeg } from '../types'

type PlanDaysProps = {
  plan: Plan
  onEdit: (item: PlanItem) => void
  onDelete: (item: PlanItem) => void
}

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

function itemName(item: PlanItem): string {
  return item.place?.name ?? (item.service ? `${item.service.name} — ${item.service.provider_name ?? ''}` : itemTypeLabels[item.item_type])
}

export function PlanDays({ plan, onEdit, onDelete }: PlanDaysProps) {
  const items = plan.items ?? []

  return (
    <Stack gap={4}>
      {(plan.cost?.days ?? []).map((day) => {
        const dayItems = items.filter((item) => item.item_type !== 'stay' && item.day_no === day.day_no)
        const stay = items.find((item) => item.item_type === 'stay' && item.day_no <= day.day_no && day.day_no < (item.end_day_no ?? 0))
        const legTo = (itemId: number | null) => day.legs.find((leg) => leg.to_item_id === itemId)

        return (
          <Card key={day.day_no}>
            <section aria-label={`اليوم ${day.day_no}`}>
              <Stack gap={3}>
                <h2>
                  اليوم {day.day_no} — {formatDate(day.date)}
                </h2>
                {dayItems.length === 0 && <p>لا توجد زيارات في هذا اليوم.</p>}
                {dayItems.map((item) => {
                  const leg = legTo(item.id)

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
                {legTo(null) && dayItems.length > 0 && <LegLine leg={legTo(null)!} />}
                {stay && (
                  <Stack direction="row" gap={2} align="center">
                    <Badge tone="success">المبيت</Badge>
                    <span>{itemName(stay)}</span>
                    {stay.day_no === day.day_no && (
                      <>
                        <span>
                          (حتى اليوم {stay.end_day_no}، {Number(stay.item_cost)} $)
                        </span>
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

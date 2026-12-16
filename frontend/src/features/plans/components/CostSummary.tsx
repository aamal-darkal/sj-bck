import { Alert, Card, Stack } from '../../../shared/ui'
import type { PlanCost } from '../types'

export function CostSummary({ cost }: { cost: PlanCost }) {
  return (
    <Card>
      <Stack gap={3}>
        <h2>التكلفة التقديرية</h2>
        <p>
          من {cost.cost_min} $ إلى {cost.cost_max} $
          {cost.budget !== null && <> — الميزانية {Number(cost.budget)} $</>}
        </p>
        <Stack direction="row" gap={4}>
          <span>الأماكن والخدمات: {cost.items_cost} $</span>
          {cost.anchor_cost !== null && <span>منها الخدمة الأساسية: {cost.anchor_cost} $</span>}
          <span>
            التنقل: {cost.transport_cost === null ? 'غير مقدّر' : `${cost.transport_cost} $`} ({cost.transport_km} كم{cost.vehicles !== null && cost.vehicles > 1 ? `، ${cost.vehicles} مركبات` : ''}، ±10٪)
          </span>
        </Stack>
        {cost.warnings.length > 0 && (
          <Stack gap={2}>
            {cost.warnings.map((warning, index) => (
              <Alert key={`${warning.code}-${warning.item_id ?? warning.commitment_id ?? index}`} tone={warning.code === 'over_budget' ? 'danger' : 'warning'}>
                {warning.message}
              </Alert>
            ))}
          </Stack>
        )}
      </Stack>
    </Card>
  )
}

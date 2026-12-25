import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Card, ConfirmButton, InfoHeading, Stack, Table, type Column } from '../../../shared/ui'
import { useDeletePeriod } from '../hooks/usePeriods'
import { periodKindLabels, weekdayLabels, type ProviderService, type ServicePeriod } from '../types'
import { PeriodForm } from './PeriodForm'

function describeDays(period: ServicePeriod): string {
  const weekday = period.day_of_week === null ? null : `كل ${weekdayLabels[period.day_of_week]}`
  const range = period.start_date ? `من ${period.start_date} إلى ${period.end_date}` : null

  return [weekday, range].filter(Boolean).join('، ')
}

export function PeriodsSection({ service }: { service: ProviderService }) {
  const [editing, setEditing] = useState<ServicePeriod | null>(null)
  const deletePeriod = useDeletePeriod(service.id)
  const periods = service.periods ?? []

  const columns: Column<ServicePeriod>[] = [
    { header: 'النوع', cell: (period) => periodKindLabels[period.kind] },
    { header: 'الأيام', cell: describeDays },
    { header: 'الوقت', cell: (period) => `${period.start_time} – ${period.end_time}` },
    { header: 'ملاحظة', cell: (period) => period.note ?? '—' },
    {
      header: 'الإجراءات',
      cell: (period) => (
        <Stack direction="row" gap={2}>
          <Button variant="secondary" onClick={() => setEditing(period)}>
            تعديل
          </Button>
          <ConfirmButton message="حذف هذه الفترة؟" onConfirm={() => deletePeriod.mutate(period)}>
            حذف
          </ConfirmButton>
        </Stack>
      ),
    },
  ]

  return (
    <Stack gap={3}>
      <InfoHeading info="المواعيد أو الدوام المتاح، والاستراحات أو العطل. لا تتداخل فترتان من النوع نفسه.">
        <h2>أوقات الخدمة</h2>
      </InfoHeading>
      {deletePeriod.isError && <Alert tone="danger">{errorMessage(deletePeriod.error)}</Alert>}
      {periods.length === 0 ? <Alert>لا توجد فترات بعد.</Alert> : <Table columns={columns} rows={periods} rowKey={(period) => period.id} />}
      <Card>
        <PeriodForm key={editing?.id ?? 'new'} serviceId={service.id} period={editing} onDone={() => setEditing(null)} />
      </Card>
    </Stack>
  )
}

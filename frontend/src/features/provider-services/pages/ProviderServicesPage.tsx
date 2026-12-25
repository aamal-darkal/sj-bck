import { Link } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, ConfirmButton, LinkButton, Page, QueryState, Stack, Table, type Column } from '../../../shared/ui'
import { formatRating } from '../../../shared/utils/formatRating'
import { useDeleteService, useServices, useSetVisibility } from '../hooks/useProviderServices'
import { pricingUnitLabels, type ProviderService } from '../types'

export function ProviderServicesPage() {
  const services = useServices()
  const setVisibility = useSetVisibility()
  const deleteService = useDeleteService()
  const error = setVisibility.error ?? deleteService.error

  const columns: Column<ProviderService>[] = [
    { header: 'الخدمة', cell: (service) => <Link to={String(service.id)}>{service.name}</Link> },
    { header: 'القالب', cell: (service) => service.template_name },
    { header: 'السعر', cell: (service) => `${service.price} $ ${pricingUnitLabels[service.pricing_unit]}` },
    { header: 'التقييم', cell: (service) => formatRating(service.avg_rating, service.ratings_count) },
    {
      header: 'الظهور',
      cell: (service) => (service.is_visible ? <Badge tone="success">ظاهرة</Badge> : <Badge tone="warning">مخفية</Badge>),
    },
    { header: 'الحجز', cell: (service) => (service.bookable ? <Badge tone="success">قابلة للحجز</Badge> : <Badge>غير مربوطة</Badge>) },
    {
      header: 'الإجراءات',
      cell: (service) => (
        <Stack direction="row" gap={2}>
          <Button
            variant="secondary"
            loading={setVisibility.isPending && setVisibility.variables?.service.id === service.id}
            onClick={() => setVisibility.mutate({ service, isVisible: !service.is_visible })}
          >
            {service.is_visible ? 'إخفاء' : 'إظهار'}
          </Button>
          {!service.is_in_use && (
            <ConfirmButton
              loading={deleteService.isPending && deleteService.variables?.id === service.id}
              message={`حذف الخدمة «${service.name}»؟`}
              onConfirm={() => deleteService.mutate(service)}
            >
              حذف
            </ConfirmButton>
          )}
        </Stack>
      ),
    },
  ]

  return (
    <Page title="خدماتي" subtitle="الخدمات التي تظهر للسائحين وتُحجز من خلالها." actions={<LinkButton to="new">إضافة خدمة</LinkButton>}>
      {error && <Alert tone="danger">{errorMessage(error)}</Alert>}
      <QueryState
        isPending={services.isPending}
        error={services.error}
        isEmpty={services.data?.length === 0}
        emptyMessage="لم تضف أي خدمة بعد."
      >
        <Table columns={columns} rows={services.data ?? []} rowKey={(service) => service.id} />
      </QueryState>
    </Page>
  )
}

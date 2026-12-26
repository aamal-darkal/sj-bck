import { Link, useParams } from 'react-router'
import { Alert, Badge, Button, Card, InfoHeading, LinkButton, Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { ComplaintStatusBadge } from '../../complaints/components/ComplaintStatusBadge'
import { complaintStatusLabels, complaintTypeLabels, type ComplaintStatus } from '../../complaints/types'
import { CloseComplaintForm } from '../components/CloseComplaintForm'
import { useAdminComplaint, useAdminComplaints } from '../hooks/useAdminComplaints'
import type { AdminComplaint } from '../types'

const columns: Column<AdminComplaint>[] = [
  { header: 'النوع', cell: (complaint) => <Badge>{complaintTypeLabels[complaint.type]}</Badge> },
  { header: 'الشكوى على', cell: (complaint) => <Link to={String(complaint.id)}>{complaint.service?.name ?? complaint.provider.name}</Link> },
  { header: 'المزوّد', cell: (complaint) => complaint.provider.name },
  { header: 'السائح', cell: (complaint) => complaint.user.name },
  { header: 'السبب', cell: (complaint) => complaint.reason.label },
  { header: 'الحالة', cell: (complaint) => <ComplaintStatusBadge status={complaint.status} /> },
  { header: 'التاريخ', nowrap: true, cell: (complaint) => formatDateTime(complaint.created_at) },
]

export function AdminComplaintsPage() {
  const { query, filters, providerName, goToPage, filterByStatus, clearProvider } = useAdminComplaints()
  const complaints = query.data?.data ?? []

  return (
    <Page
      title="الشكاوى"
      info="شكاوى السائحين ضد المزوّدين."
      actions={
        <SelectField
          label="الحالة"
          inlineLabel
          placeholder="كل الحالات"
          value={filters.status}
          onChange={(event) => filterByStatus(event.target.value as ComplaintStatus | '')}
          options={(Object.keys(complaintStatusLabels) as ComplaintStatus[]).map((value) => ({ value, label: complaintStatusLabels[value] }))}
        />
      }
    >
      <Stack gap={3}>
        {filters.providerId && (
          <Stack direction="row" gap={2} align="center">
            <Badge>المزوّد: {providerName ?? filters.providerId}</Badge>
            <Button variant="secondary" onClick={clearProvider}>
              كل المزودين
            </Button>
          </Stack>
        )}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={complaints.length === 0} emptyMessage="لا توجد شكاوى مطابقة.">
          <Table columns={columns} rows={complaints} rowKey={(complaint) => complaint.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

export function AdminComplaintPage() {
  const complaint = useAdminComplaint(Number(useParams().complaintId))
  const data = complaint.data

  return (
    <Page title={data ? `شكوى عن ${data.service?.name ?? data.provider.name}` : 'الشكوى'} actions={
        <LinkButton to="/admin/complaints" variant="secondary">
          كل الشكاوى
        </LinkButton>
      }>
      <QueryState isPending={complaint.isPending} error={complaint.error}>
        {data && (
          <Stack gap={5}>
            <Card>
              <Stack gap={2}>
                <span>
                  الحالة: <ComplaintStatusBadge status={data.status} />
                </span>
                <span>
                  السائح: {data.user.name} ({data.user.email})
                </span>
                <span>نوع الشكوى: على {complaintTypeLabels[data.type]}</span>
                {data.service && (
                  <span>
                    الخدمة: {data.service.name} {!data.service.is_visible && <Badge tone="warning">مخفية</Badge>}
                  </span>
                )}
                <span>المزوّد: {data.provider.name}</span>
                <span>السبب: {data.reason.label}</span>
                <span>التاريخ: {formatDateTime(data.created_at)}</span>
                <p>{data.text}</p>
              </Stack>
            </Card>
            <Card>
              <Stack gap={2}>
                <InfoHeading info="أي إجراء بحق المزوّد (كحظر حسابه) يتم من إدارة الحسابات.">
                  <h2>متابعة المزوّد</h2>
                </InfoHeading>
                <Stack direction="row" gap={3}>
                  <Link to={`/admin/users?search=${encodeURIComponent(data.provider.email)}`}>فتح حساب المزوّد في إدارة المستخدمين</Link>
                  <Link to={`/admin/complaints?provider_id=${data.provider.id}&provider_name=${encodeURIComponent(data.provider.name)}`}>كل شكاوى هذا المزوّد</Link>
                </Stack>
              </Stack>
            </Card>
            {data.status === 'open' ? (
              <Card>
                <CloseComplaintForm complaint={data} />
              </Card>
            ) : (
              <Alert tone={data.status === 'resolved' ? 'success' : 'info'}>
                أُغلقت الشكوى ({complaintStatusLabels[data.status]}){data.handled_by_name && ` بواسطة ${data.handled_by_name}`}.
                {data.admin_note && ` ملاحظة للسائح: ${data.admin_note}`}
              </Alert>
            )}
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

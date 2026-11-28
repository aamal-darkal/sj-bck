import { Link } from 'react-router'
import { Page, Pagination, QueryState, Table, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { ComplaintStatusBadge } from '../components/ComplaintStatusBadge'
import { useComplaints } from '../hooks/useComplaints'
import type { Complaint } from '../types'

export function MyComplaintsPage() {
  const { query, goToPage } = useComplaints()
  const complaints = query.data?.data ?? []

  const columns: Column<Complaint>[] = [
    { header: 'الخدمة', cell: (complaint) => <Link to={`/services/${complaint.service.id}`}>{complaint.service.name}</Link> },
    { header: 'المزوّد', cell: (complaint) => complaint.provider.name },
    { header: 'السبب', cell: (complaint) => complaint.reason.label },
    { header: 'الشكوى', cell: (complaint) => complaint.text },
    { header: 'الحالة', cell: (complaint) => <ComplaintStatusBadge status={complaint.status} /> },
    { header: 'ردّ الإدارة', cell: (complaint) => complaint.admin_note ?? '—' },
    { header: 'التاريخ', cell: (complaint) => formatDateTime(complaint.created_at) },
  ]

  return (
    <Page title="شكاواي">
      <p>لتقديم شكوى، افتح صفحة الخدمة واضغط «تقديم شكوى».</p>
      <QueryState isPending={query.isPending} error={query.error} isEmpty={complaints.length === 0} emptyMessage="لم تقدّم أي شكوى بعد.">
        <Table columns={columns} rows={complaints} rowKey={(complaint) => complaint.id} />
        {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
      </QueryState>
    </Page>
  )
}

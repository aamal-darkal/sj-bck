import { useRef, useState } from 'react'
import { Badge, Page, Pagination, QueryState } from '../../../shared/ui'
import { useCategories, useComplaintReasons, useTransportModes } from '../../catalog/hooks/useCatalog'
import type { Category } from '../../catalog/types'
import { CategoryItem } from '../components/CategoryItem'
import { CategoryForm } from '../components/CategoryForm'
import { CrudSection } from '../components/CrudSection'
import { ComplaintReasonForm, InterestForm, TransportModeForm } from '../components/ReferenceForms'
import { TableWithForm } from '../components/TableWithForm'
import { useAdminInterests, useDeleteComplaintReason, useDeleteTransportMode } from '../hooks/useAdminCatalog'
import { usePagedList } from '../hooks/usePagedList'
import styles from './CatalogPages.module.css'

const noCategories: Category[] = []

export function CategoriesPage() {
  const categories = useCategories()
  const { rows, meta, goToPage } = usePagedList(categories.data ?? noCategories)
  const [editing, setEditing] = useState<Category | null>(null)
  const formRef = useRef<HTMLDivElement>(null)

  const showForm = (category: Category | null) => {
    setEditing(category)
    formRef.current?.scrollIntoView?.({ block: 'nearest' })
  }

  return (
    <Page title="التصنيفات" info="التصنيفات الرئيسية والفرعية للمزودين.">
      <TableWithForm
        formRef={formRef}
        isEditing={editing !== null}
        onAdd={() => showForm(null)}
        form={<CategoryForm key={editing?.id ?? 'new'} category={editing} onDone={() => setEditing(null)} />}
      >
        <h2>التصنيفات الرئيسية وفروعها</h2>
        <QueryState isPending={categories.isPending} error={categories.error} isEmpty={meta.total === 0} emptyMessage="لا توجد تصنيفات.">
          <div className={styles.list}>
            {rows.map((category) => (
              <CategoryItem key={category.id} category={category} onEdit={showForm} />
            ))}
          </div>
          <Pagination meta={meta} onPageChange={goToPage} />
        </QueryState>
      </TableWithForm>
    </Page>
  )
}

export function InterestsPage() {
  return (
    <Page title="الاهتمامات" info="تُسأل عنها السياح وتُربط بالأماكن.">
      <CrudSection
        query={useAdminInterests()}
        emptyMessage="لا توجد اهتمامات."
        columns={[
          { header: 'الاسم المختصر', cell: (interest) => interest.short_name },
          { header: 'السؤال', cell: (interest) => interest.question_text },
          {
            header: 'الحالة',
            cell: (interest) => (interest.is_active ? <Badge tone="success">مفعّل</Badge> : <Badge tone="warning">موقوف</Badge>),
          },
        ]}
        renderForm={(item, done) => <InterestForm item={item} onDone={done} />}
      />
    </Page>
  )
}

export function TransportModesPage() {
  return (
    <Page title="أنماط التنقل" info="تُستخدم في تقدير تكلفة التنقل داخل الخطة.">
      <CrudSection
        query={useTransportModes()}
        remove={useDeleteTransportMode()}
        emptyMessage="لا توجد أنماط تنقل."
        columns={[
          { header: 'الاسم', cell: (mode) => mode.name },
          { header: 'سعر الكيلومتر للمركبة (دولار)', cell: (mode) => mode.price_per_km },
          { header: 'السعة', cell: (mode) => mode.capacity },
        ]}
        renderForm={(item, done) => <TransportModeForm item={item} onDone={done} />}
      />
    </Page>
  )
}

export function ComplaintReasonsPage() {
  return (
    <Page title="أسباب الشكاوى" info="الأسباب التي يختار منها السائح عند تقديم شكوى.">
      <CrudSection
        query={useComplaintReasons()}
        remove={useDeleteComplaintReason()}
        emptyMessage="لا توجد أسباب شكاوى."
        columns={[{ header: 'السبب', cell: (reason) => reason.label }]}
        renderForm={(item, done) => <ComplaintReasonForm item={item} onDone={done} />}
      />
    </Page>
  )
}

import { useRef, useState } from 'react'
import { Badge, Card, Page, Pagination, QueryState, Stack } from '../../../shared/ui'
import { useCategories, useComplaintReasons, useTransportModes } from '../../catalog/hooks/useCatalog'
import type { Category } from '../../catalog/types'
import { CategoryItem } from '../components/CategoryItem'
import { CategoryForm } from '../components/CategoryForm'
import { CrudSection } from '../components/CrudSection'
import { ComplaintReasonForm, InterestForm, TransportModeForm } from '../components/ReferenceForms'
import { useAdminInterests, useDeleteComplaintReason, useDeleteTransportMode } from '../hooks/useAdminCatalog'
import { usePagedList } from '../hooks/usePagedList'
import styles from './CatalogPages.module.css'

const noCategories: Category[] = []

export function CategoriesPage() {
  const categories = useCategories()
  const { rows, meta, goToPage } = usePagedList(categories.data ?? noCategories)
  const [editing, setEditing] = useState<Category | null>(null)
  const formRef = useRef<HTMLDivElement>(null)

  const startEditing = (category: Category) => {
    setEditing(category)
    formRef.current?.scrollIntoView?.({ block: 'center' })
  }

  return (
    <Page title="التصنيفات" info="التصنيفات الرئيسية والفرعية للمزودين.">
      <Card>
        <div key={editing?.id ?? 'new'} ref={formRef}>
          <CategoryForm category={editing} onDone={() => setEditing(null)} />
        </div>
      </Card>
      <QueryState isPending={categories.isPending} error={categories.error} isEmpty={meta.total === 0} emptyMessage="لا توجد تصنيفات.">
        <Stack>
          <h2>التصنيفات الرئيسية ({meta.total})</h2>
          <div className={styles.list}>
            {rows.map((category) => (
              <CategoryItem key={category.id} category={category} onEdit={startEditing} />
            ))}
          </div>
          <Pagination meta={meta} onPageChange={goToPage} />
        </Stack>
      </QueryState>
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

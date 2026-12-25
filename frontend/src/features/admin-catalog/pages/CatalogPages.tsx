import { useState } from 'react'
import { Badge, Card, Page, QueryState, Stack } from '../../../shared/ui'
import { useCategories, useComplaintReasons, useTransportModes } from '../../catalog/hooks/useCatalog'
import type { Category } from '../../catalog/types'
import { CategoryCard } from '../components/CategoryCard'
import { CategoryForm } from '../components/CategoryForm'
import { CrudSection } from '../components/CrudSection'
import { ComplaintReasonForm, InterestForm, TransportModeForm } from '../components/ReferenceForms'
import { useAdminInterests, useDeleteComplaintReason, useDeleteTransportMode } from '../hooks/useAdminCatalog'

export function CategoriesPage() {
  const categories = useCategories()
  const [editing, setEditing] = useState<Category | null>(null)

  return (
    <Page title="التصنيفات" subtitle="التصنيفات الرئيسية والفرعية للمزودين.">
      <Card>
        <div key={editing?.id ?? 'new'}>
          <CategoryForm category={editing} onDone={() => setEditing(null)} />
        </div>
      </Card>
      <QueryState isPending={categories.isPending} error={categories.error} isEmpty={categories.data?.length === 0} emptyMessage="لا توجد تصنيفات.">
        <Stack>
          {categories.data?.map((category) => (
            <CategoryCard key={category.id} category={category} onEdit={setEditing} />
          ))}
        </Stack>
      </QueryState>
    </Page>
  )
}

export function InterestsPage() {
  return (
    <Page title="الاهتمامات" subtitle="تُسأل عنها السياح وتُربط بالأماكن.">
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
    <Page title="أنماط التنقل" subtitle="تُستخدم في تقدير تكلفة التنقل داخل الخطة.">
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
    <Page title="أسباب الشكاوى" subtitle="الأسباب التي يختار منها السائح عند تقديم شكوى.">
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

import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, Card, ConfirmButton, Stack } from '../../../shared/ui'
import { tripTypeLabels, type Category, type SubCategory } from '../../catalog/types'
import { useDeleteCategory, useDeleteSubCategory } from '../hooks/useAdminCatalog'
import { SubCategoryForm } from './SubCategoryForm'

type CategoryCardProps = {
  category: Category
  onEdit: (category: Category) => void
}

export function CategoryCard({ category, onEdit }: CategoryCardProps) {
  const [editingSubCategory, setEditingSubCategory] = useState<SubCategory | null>(null)
  const deleteCategory = useDeleteCategory()
  const deleteSubCategory = useDeleteSubCategory()

  return (
    <Card>
      <Stack gap={3}>
        <Stack direction="row" gap={3} align="center">
          <h2>{category.name}</h2>
          {category.trip_types.map((tripType) => (
            <Badge key={tripType.trip_type}>
              {tripTypeLabels[tripType.trip_type]}
              {tripType.is_anchor ? ' (محوري)' : ''}
            </Badge>
          ))}
          {category.offers_group_trips && <Badge tone="success">رحلات جماعية</Badge>}
        </Stack>

        <Stack direction="row" gap={2}>
          <Button variant="secondary" onClick={() => onEdit(category)}>
            تعديل التصنيف
          </Button>
          <ConfirmButton
            loading={deleteCategory.isPending}
            message={`حذف التصنيف «${category.name}»؟`}
            onConfirm={() => deleteCategory.mutate(category)}
          >
            حذف التصنيف
          </ConfirmButton>
        </Stack>
        {deleteCategory.isError && <Alert tone="danger">{errorMessage(deleteCategory.error)}</Alert>}

        <h3>التصنيفات الفرعية</h3>
        {deleteSubCategory.isError && <Alert tone="danger">{errorMessage(deleteSubCategory.error)}</Alert>}
        <ul aria-label={`التصنيفات الفرعية لـ ${category.name}`}>
          {category.sub_categories.map((subCategory) => (
            <li key={subCategory.id}>
              <Stack direction="row" gap={2} align="center">
                <span>{subCategory.name}</span>
                <Button variant="secondary" onClick={() => setEditingSubCategory(subCategory)}>
                  إعادة تسمية
                </Button>
                <ConfirmButton
                  message={`حذف «${subCategory.name}»؟`}
                  onConfirm={() => deleteSubCategory.mutate(subCategory)}
                >
                  حذف
                </ConfirmButton>
              </Stack>
            </li>
          ))}
        </ul>
        <div key={editingSubCategory?.id ?? 'new'}>
          <SubCategoryForm categoryId={category.id} subCategory={editingSubCategory} onDone={() => setEditingSubCategory(null)} />
        </div>
      </Stack>
    </Card>
  )
}

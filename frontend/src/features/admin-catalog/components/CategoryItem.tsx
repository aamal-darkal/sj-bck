import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, ConfirmButton } from '../../../shared/ui'
import { tripTypeLabels, type Category } from '../../catalog/types'
import { useDeleteCategory, useDeleteSubCategory } from '../hooks/useAdminCatalog'
import styles from './CategoryItem.module.css'
import { SubCategoryForm } from './SubCategoryForm'

type CategoryItemProps = {
  category: Category
  onEdit: (category: Category) => void
}

/** One line per main category; opening it shows its actions and sub-categories. */
export function CategoryItem({ category, onEdit }: CategoryItemProps) {
  const [editingId, setEditingId] = useState<number | null>(null)
  const deleteCategory = useDeleteCategory()
  const deleteSubCategory = useDeleteSubCategory()

  return (
    <details className={styles.item}>
      <summary className={styles.summary}>
        <svg className={styles.chevron} viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
          <path d="m15 6-6 6 6 6" />
        </svg>
        <h3>{category.name}</h3>
        <span className={styles.count}>التصنيفات الفرعية: {category.sub_categories.length}</span>
        <span className={styles.badges}>
          {category.trip_types.map((tripType) => (
            <Badge key={tripType.trip_type}>
              {tripTypeLabels[tripType.trip_type]}
              {tripType.is_anchor ? ' (محوري)' : ''}
            </Badge>
          ))}
          {category.offers_group_trips && <Badge tone="success">رحلات جماعية</Badge>}
        </span>
      </summary>

      <div className={styles.body}>
        <div className={styles.bodyHeader}>
          <h4 className={styles.subtitle}>التصنيفات الفرعية لـ «{category.name}»</h4>
          <div className={styles.actions}>
            <Button variant="secondary" className={styles.small} onClick={() => onEdit(category)}>
              تعديل التصنيف
            </Button>
            <ConfirmButton
              className={styles.small}
              loading={deleteCategory.isPending}
              message={`حذف التصنيف «${category.name}»؟`}
              onConfirm={() => deleteCategory.mutate(category)}
            >
              حذف التصنيف
            </ConfirmButton>
          </div>
        </div>
        {deleteCategory.isError && <Alert tone="danger">{errorMessage(deleteCategory.error)}</Alert>}
        {deleteSubCategory.isError && <Alert tone="danger">{errorMessage(deleteSubCategory.error)}</Alert>}
        {category.sub_categories.length === 0 ? (
          <p className={styles.empty}>لا توجد تصنيفات فرعية بعد.</p>
        ) : (
          <ul className={styles.list} aria-label={`التصنيفات الفرعية لـ ${category.name}`}>
            {category.sub_categories.map((subCategory) => (
              <li key={subCategory.id} className={styles.row}>
                {editingId === subCategory.id ? (
                  <SubCategoryForm categoryId={category.id} subCategory={subCategory} onDone={() => setEditingId(null)} />
                ) : (
                  <>
                    <span>{subCategory.name}</span>
                    <div className={styles.actions}>
                      <Button variant="secondary" className={styles.small} onClick={() => setEditingId(subCategory.id)}>
                        إعادة تسمية
                      </Button>
                      <ConfirmButton
                        className={styles.small}
                        message={`حذف «${subCategory.name}»؟`}
                        onConfirm={() => deleteSubCategory.mutate(subCategory)}
                      >
                        حذف
                      </ConfirmButton>
                    </div>
                  </>
                )}
              </li>
            ))}
          </ul>
        )}
        <SubCategoryForm categoryId={category.id} subCategory={null} onDone={() => undefined} />
      </div>
    </details>
  )
}

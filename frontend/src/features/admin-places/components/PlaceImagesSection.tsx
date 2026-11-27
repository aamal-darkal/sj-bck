import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Badge, Button, ConfirmButton, Stack, TextField } from '../../../shared/ui'
import type { Place, PlaceImage } from '../../places/types'
import { useCreditsForm, useGalleryActions, useImageUploadForm } from '../hooks/useAdminPlaces'
import { imageToCredits } from '../schemas'
import { CreditFields } from './CreditFields'
import styles from './PlaceImagesSection.module.css'

function UploadForm({ placeId }: { placeId: number }) {
  const { form, submit, chooseFile, file, fileProblem, isPending } = useImageUploadForm(placeId)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="رفع صورة">
      <Stack gap={3}>
        <h3>رفع صورة</h3>
        <FormRootError errors={errors} />
        <TextField
          key={file ? 'chosen' : 'empty'}
          label="الصورة"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          error={fileProblem ?? undefined}
          onChange={(event) => chooseFile(event.target.files?.[0] ?? null)}
        />
        <CreditFields register={form.register} errors={errors} />
        <Button type="submit" loading={isPending} disabled={fileProblem !== null && file !== null}>
          رفع الصورة
        </Button>
      </Stack>
    </form>
  )
}

function CreditsEditor({ image, onDone }: { image: PlaceImage; onDone: () => void }) {
  const { form, submit, isPending } = useCreditsForm(image.id, imageToCredits(image), onDone)

  return (
    <form onSubmit={submit} noValidate>
      <Stack gap={2}>
        <CreditFields register={form.register} errors={form.formState.errors} />
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            حفظ البيانات
          </Button>
          <Button variant="secondary" onClick={onDone}>
            إلغاء
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}

export function PlaceImagesSection({ place }: { place: Place }) {
  const images = place.images ?? []
  const actions = useGalleryActions(place)
  const [editingId, setEditingId] = useState<number | null>(null)
  const failure = [actions.remove, actions.setMain, actions.reorder].find((mutation) => mutation.isError)

  return (
    <Stack>
      <h2>الصور</h2>
      {failure && <Alert tone="danger">{errorMessage(failure.error)}</Alert>}
      {images.length === 0 && <Alert>لا توجد صور لهذا المكان.</Alert>}
      <ul className={styles.list} aria-label="صور المكان">
        {images.map((image, index) => {
          const isMain = image.url === place.main_image_url

          return (
            <li key={image.id} className={styles.item}>
              <img src={image.url} alt={`صورة ${index + 1}`} className={styles.thumb} />
              <Stack gap={2}>
                <Stack direction="row" gap={2} align="center">
                  {isMain && <Badge tone="success">الصورة الرئيسية</Badge>}
                  <span>
                    {image.author} — {image.license}
                  </span>
                </Stack>
                {editingId === image.id ? (
                  <CreditsEditor image={image} onDone={() => setEditingId(null)} />
                ) : (
                  <Stack direction="row" gap={2}>
                    {!isMain && (
                      <Button variant="secondary" onClick={() => actions.setMain.mutate(image.id)}>
                        تعيين كصورة رئيسية
                      </Button>
                    )}
                    <Button variant="secondary" onClick={() => setEditingId(image.id)}>
                      تعديل البيانات
                    </Button>
                    <Button variant="secondary" aria-label={`نقل الصورة ${index + 1} للأمام`} disabled={index === 0} onClick={() => actions.move(index, -1)}>
                      →
                    </Button>
                    <Button
                      variant="secondary"
                      aria-label={`نقل الصورة ${index + 1} للخلف`}
                      disabled={index === images.length - 1}
                      onClick={() => actions.move(index, 1)}
                    >
                      ←
                    </Button>
                    <ConfirmButton aria-label={`حذف الصورة ${index + 1}`} message="حذف هذه الصورة؟" onConfirm={() => actions.remove.mutate(image.id)}>
                      حذف
                    </ConfirmButton>
                  </Stack>
                )}
              </Stack>
            </li>
          )
        })}
      </ul>
      <UploadForm placeId={place.id} />
    </Stack>
  )
}

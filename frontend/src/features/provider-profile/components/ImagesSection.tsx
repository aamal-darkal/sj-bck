import { useState, type ChangeEvent } from 'react'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { Alert, Button, Stack, TextField } from '../../../shared/ui'
import { galleryLimit, imageProblem, useGallery, useMainImage } from '../hooks/useProfileImages'
import type { FullProfile } from '../types'
import styles from './ImagesSection.module.css'

function uploadError(error: unknown): string {
  return isApiError(error) && error.fieldErrors.image ? error.fieldErrors.image : errorMessage(error)
}

function FilePicker({ label, disabled, onFile }: { label: string; disabled: boolean; onFile: (file: File) => void }) {
  const pick = (event: ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    event.target.value = ''

    if (file) {
      onFile(file)
    }
  }

  return <TextField label={label} type="file" accept="image/jpeg,image/png,image/webp" disabled={disabled} onChange={pick} />
}

export function ImagesSection({ profile, readOnly }: { profile: FullProfile; readOnly: boolean }) {
  const mainImage = useMainImage()
  const gallery = useGallery(profile)
  const [localProblem, setLocalProblem] = useState<string | null>(null)

  const checked = (upload: (file: File) => void) => (file: File) => {
    const problem = imageProblem(file)
    setLocalProblem(problem)

    if (!problem) {
      upload(file)
    }
  }

  const failure = [mainImage.upload, mainImage.remove, gallery.add, gallery.remove, gallery.reorder].find((mutation) => mutation.isError)
  const isFull = profile.images.length >= galleryLimit

  return (
    <Stack>
      <h2>الصور</h2>
      <p>JPG أو PNG أو WebP، حتى 2 ميغابايت لكل صورة.</p>
      {localProblem && <Alert tone="danger">{localProblem}</Alert>}
      {failure && <Alert tone="danger">{uploadError(failure.error)}</Alert>}

      <h3>الصورة الرئيسية</h3>
      {profile.main_image_url ? (
        <img src={profile.main_image_url} alt={`الصورة الرئيسية لـ ${profile.business_name}`} className={styles.main} />
      ) : (
        <Alert>لا توجد صورة رئيسية.</Alert>
      )}
      {!readOnly && (
        <Stack direction="row" gap={2} align="center">
          <FilePicker
            label={mainImage.upload.isPending ? 'جارٍ الرفع…' : profile.main_image_url ? 'تغيير الصورة الرئيسية' : 'رفع صورة رئيسية'}
            disabled={mainImage.upload.isPending}
            onFile={checked((file) => mainImage.upload.mutate(file))}
          />
          {profile.main_image_url && (
            <Button variant="danger" loading={mainImage.remove.isPending} onClick={() => window.confirm('حذف الصورة الرئيسية؟') && mainImage.remove.mutate()}>
              حذف الصورة الرئيسية
            </Button>
          )}
        </Stack>
      )}

      <h3>
        معرض الصور ({profile.images.length} من {galleryLimit})
      </h3>
      {profile.images.length === 0 && <Alert>لا توجد صور في المعرض.</Alert>}
      <ul className={styles.gallery} aria-label="معرض الصور">
        {profile.images.map((image, index) => (
          <li key={image.id} className={styles.item}>
            <img src={image.url} alt={`صورة ${index + 1}`} className={styles.thumb} />
            {!readOnly && (
              <Stack direction="row" gap={2}>
                <Button variant="secondary" aria-label={`نقل الصورة ${index + 1} للأمام`} disabled={index === 0 || gallery.reorder.isPending} onClick={() => gallery.move(index, -1)}>
                  →
                </Button>
                <Button
                  variant="secondary"
                  aria-label={`نقل الصورة ${index + 1} للخلف`}
                  disabled={index === profile.images.length - 1 || gallery.reorder.isPending}
                  onClick={() => gallery.move(index, 1)}
                >
                  ←
                </Button>
                <Button variant="danger" aria-label={`حذف الصورة ${index + 1}`} onClick={() => window.confirm('حذف هذه الصورة؟') && gallery.remove.mutate(image.id)}>
                  حذف
                </Button>
              </Stack>
            )}
          </li>
        ))}
      </ul>
      {!readOnly && (
        <FilePicker
          label={gallery.add.isPending ? 'جارٍ الرفع…' : isFull ? 'اكتمل المعرض' : 'إضافة صورة إلى المعرض'}
          disabled={isFull || gallery.add.isPending}
          onFile={checked((file) => gallery.add.mutate(file))}
        />
      )}
    </Stack>
  )
}

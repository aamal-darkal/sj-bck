import { useState } from 'react'
import { Alert, ConfirmButton, Stack } from '../../../shared/ui'
import { galleryLimit, imageProblem, uploadError, useGallery, useMainImage } from '../hooks/useProfileImages'
import type { FullProfile } from '../types'
import { FilePicker, GalleryEditor } from './GalleryEditor'
import styles from './ImagesSection.module.css'

export function ImagesSection({ profile, readOnly }: { profile: FullProfile; readOnly: boolean }) {
  const mainImage = useMainImage()
  const gallery = useGallery()
  const [localProblem, setLocalProblem] = useState<string | null>(null)

  const checked = (upload: (file: File) => void) => (file: File) => {
    const problem = imageProblem(file)
    setLocalProblem(problem)

    if (!problem) {
      upload(file)
    }
  }

  const failure = [mainImage.upload, mainImage.remove, gallery.add, gallery.remove, gallery.reorder].find((mutation) => mutation.isError)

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
            onFiles={([file]) => checked((picked) => mainImage.upload.mutate(picked))(file)}
          />
          {profile.main_image_url && (
            <ConfirmButton loading={mainImage.remove.isPending} message="حذف الصورة الرئيسية؟" onConfirm={() => mainImage.remove.mutate()}>
              حذف الصورة الرئيسية
            </ConfirmButton>
          )}
        </Stack>
      )}

      <h3>
        معرض الصور ({profile.images.length} من {galleryLimit})
      </h3>
      <GalleryEditor
        label="معرض الصور"
        images={profile.images}
        readOnly={readOnly}
        isUploading={gallery.add.isPending}
        isReordering={gallery.reorder.isPending}
        onAdd={([file]) => checked((picked) => gallery.add.mutate(picked))(file)}
        onRemove={(id) => gallery.remove.mutate(id)}
        onReorder={(ids) => gallery.reorder.mutate(ids)}
      />
    </Stack>
  )
}

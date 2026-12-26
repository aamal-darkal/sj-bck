import type { ChangeEvent } from 'react'
import { Alert, Button, ConfirmButton, Stack, TextField } from '../../../shared/ui'
import { galleryLimit } from '../hooks/useProfileImages'
import styles from './GalleryEditor.module.css'

type FilePickerProps = { label: string; disabled: boolean; multiple?: boolean; onFiles: (files: File[]) => void }

export function FilePicker({ label, disabled, multiple, onFiles }: FilePickerProps) {
  const pick = (event: ChangeEvent<HTMLInputElement>) => {
    const files = [...(event.target.files ?? [])]
    event.target.value = ''

    if (files.length > 0) {
      onFiles(files)
    }
  }

  return <TextField label={label} type="file" accept="image/jpeg,image/png,image/webp" multiple={multiple} disabled={disabled} onChange={pick} />
}

type GalleryEditorProps = {
  label: string
  images: { id: number; url: string }[]
  readOnly?: boolean
  multiple?: boolean
  isUploading: boolean
  isReordering: boolean
  onAdd: (files: File[]) => void
  onRemove: (id: number) => void
  onReorder: (ids: number[]) => void
}

/** Photos in their display order, with adding, moving and deleting; moving one sends the whole new order. */
export function GalleryEditor({ label, images, readOnly = false, multiple, isUploading, isReordering, onAdd, onRemove, onReorder }: GalleryEditorProps) {
  const isFull = images.length >= galleryLimit

  const move = (index: number, direction: -1 | 1) => {
    const ids = images.map((image) => image.id)
    ;[ids[index], ids[index + direction]] = [ids[index + direction], ids[index]]
    onReorder(ids)
  }

  return (
    <>
      {images.length === 0 && <Alert>لا توجد صور بعد.</Alert>}
      <ul className={styles.gallery} aria-label={label}>
        {images.map((image, index) => (
          <li key={image.id} className={styles.item}>
            <img src={image.url} alt={`صورة ${index + 1}`} className={styles.thumb} />
            {!readOnly && (
              <Stack direction="row" gap={2}>
                <Button variant="secondary" aria-label={`نقل الصورة ${index + 1} للأمام`} disabled={index === 0 || isReordering} onClick={() => move(index, -1)}>
                  →
                </Button>
                <Button
                  variant="secondary"
                  aria-label={`نقل الصورة ${index + 1} للخلف`}
                  disabled={index === images.length - 1 || isReordering}
                  onClick={() => move(index, 1)}
                >
                  ←
                </Button>
                <ConfirmButton aria-label={`حذف الصورة ${index + 1}`} message="حذف هذه الصورة؟" onConfirm={() => onRemove(image.id)}>
                  حذف
                </ConfirmButton>
              </Stack>
            )}
          </li>
        ))}
      </ul>
      {!readOnly && (
        <FilePicker
          label={isUploading ? 'جارٍ الرفع…' : isFull ? 'اكتمل المعرض' : multiple ? 'إضافة صور' : 'إضافة صورة إلى المعرض'}
          multiple={multiple}
          disabled={isFull || isUploading}
          onFiles={onAdd}
        />
      )}
    </>
  )
}

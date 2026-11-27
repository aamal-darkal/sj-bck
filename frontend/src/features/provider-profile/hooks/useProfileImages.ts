import { profileApi } from '../api/profileApi'
import type { FullProfile } from '../types'
import { useProfileMutation } from './useProfile'

export const galleryLimit = 10

const allowedTypes = ['image/jpeg', 'image/png', 'image/webp']
const maxBytes = 2 * 1024 * 1024

/** A quick check before uploading; the server checks the file content again. */
export function imageProblem(file: File): string | null {
  if (!allowedTypes.includes(file.type)) {
    return 'يجب أن تكون الصورة بصيغة JPG أو PNG أو WebP.'
  }

  if (file.size > maxBytes) {
    return 'يجب ألا يتجاوز حجم الصورة 2 ميغابايت.'
  }

  return null
}

export function useMainImage() {
  return {
    upload: useProfileMutation(profileApi.uploadMainImage),
    remove: useProfileMutation(profileApi.removeMainImage),
  }
}

/** Gallery actions; moving an image saves the whole new order. */
export function useGallery(profile: FullProfile) {
  const add = useProfileMutation(profileApi.addImage)
  const remove = useProfileMutation(profileApi.removeImage)
  const reorder = useProfileMutation(profileApi.reorderImages)

  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction
    const ids = profile.images.map((image) => image.id)

    if (target < 0 || target >= ids.length) {
      return
    }

    ;[ids[index], ids[target]] = [ids[target], ids[index]]
    reorder.mutate(ids)
  }

  return { add, remove, reorder, move }
}

import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { profileApi } from '../api/profileApi'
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

export function uploadError(error: unknown): string {
  return isApiError(error) && error.fieldErrors.image ? error.fieldErrors.image : errorMessage(error)
}

export function useMainImage() {
  return {
    upload: useProfileMutation(profileApi.uploadMainImage),
    remove: useProfileMutation(profileApi.removeMainImage),
  }
}

export function useGallery() {
  return {
    add: useProfileMutation(profileApi.addImage),
    remove: useProfileMutation(profileApi.removeImage),
    reorder: useProfileMutation(profileApi.reorderImages),
  }
}

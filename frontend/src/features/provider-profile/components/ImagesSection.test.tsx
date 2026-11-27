import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { FullProfile } from '../types'
import { ImagesSection } from './ImagesSection'

const baseProfile: FullProfile = {
  id: 5,
  main_category_id: 1,
  main_category_name: 'فندق',
  business_name: 'فندق الياسمين',
  description: '',
  latitude: null,
  longitude: null,
  main_image_url: null,
  account_status: 'approved',
  review_note: null,
  sub_category_ids: [],
  interest_ids: [],
  contacts: [],
  working_hours: [],
  images: [],
}

const gallery = [
  { id: 1, url: 'http://localhost:8000/uploads/providers/5/gallery/a.jpg', sort_order: 0 },
  { id: 2, url: 'http://localhost:8000/uploads/providers/5/gallery/b.jpg', sort_order: 1 },
]

function renderImages(profile: FullProfile = baseProfile, readOnly = false) {
  return renderRoutes([{ path: '/', element: <ImagesSection profile={profile} readOnly={readOnly} /> }], {
    auth: makeAuth({ user: makeUser({ role: 'provider' }) }),
  })
}

const photo = () => new File(['image-bytes'], 'photo.jpg', { type: 'image/jpeg' })

afterEach(() => {
  vi.restoreAllMocks()
})

describe('profile images', () => {
  it('uploads the main image as a form file', async () => {
    const requests = mockApi([
      { method: 'POST', url: '/provider/main-image', body: { data: { ...baseProfile, main_image_url: 'http://localhost:8000/uploads/m.jpg' } } },
    ])
    renderImages()

    await userEvent.upload(screen.getByLabelText('رفع صورة رئيسية'), photo())

    await waitFor(() => expect(requests).toHaveLength(1))
    const body = requests[0].data as FormData
    expect(body).toBeInstanceOf(FormData)
    expect((body.get('image') as File).name).toBe('photo.jpg')
  })

  it('refuses unsupported or oversized files before uploading', async () => {
    const requests = mockApi([])
    renderImages()

    await userEvent.upload(screen.getByLabelText('رفع صورة رئيسية'), new File(['gif'], 'anim.gif', { type: 'image/gif' }), {
      applyAccept: false,
    })
    expect(screen.getByText('يجب أن تكون الصورة بصيغة JPG أو PNG أو WebP.')).toBeInTheDocument()

    const huge = new File([new Uint8Array(3 * 1024 * 1024)], 'huge.jpg', { type: 'image/jpeg' })
    await userEvent.upload(screen.getByLabelText('رفع صورة رئيسية'), huge)
    expect(screen.getByText('يجب ألا يتجاوز حجم الصورة 2 ميغابايت.')).toBeInTheDocument()

    expect(requests).toHaveLength(0)
  })

  it('shows the server message when an upload is refused', async () => {
    mockApi([
      { method: 'POST', url: '/provider/images', status: 422, body: { errors: { image: ['يجب أن تكون أبعاد الصورة صالحة.'] } } },
    ])
    renderImages()

    await userEvent.upload(screen.getByLabelText('إضافة صورة إلى المعرض'), photo())

    expect(await screen.findByText('يجب أن تكون أبعاد الصورة صالحة.')).toBeInTheDocument()
  })

  it('shows the gallery and saves the new order when an image moves', async () => {
    const requests = mockApi([{ method: 'PUT', url: '/provider/images/order', body: { data: { ...baseProfile, images: gallery } } }])
    renderImages({ ...baseProfile, images: gallery })

    const list = screen.getByRole('list', { name: 'معرض الصور' })
    expect(within(list).getAllByRole('img')).toHaveLength(2)
    expect(screen.getByRole('button', { name: 'نقل الصورة 1 للأمام' })).toBeDisabled()

    await userEvent.click(screen.getByRole('button', { name: 'نقل الصورة 1 للخلف' }))

    await waitFor(() => expect(requests[0]?.data).toEqual({ image_ids: [2, 1] }))
  })

  it('deletes a gallery image after confirmation', async () => {
    vi.spyOn(window, 'confirm').mockReturnValue(true)
    const requests = mockApi([{ method: 'DELETE', url: '/provider/images/2', body: { data: { ...baseProfile, images: [gallery[0]] } } }])
    renderImages({ ...baseProfile, images: gallery })

    await userEvent.click(screen.getByRole('button', { name: 'حذف الصورة 2' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'DELETE')).toBe(true))
  })

  it('stops adding when the gallery is full and hides actions on a read-only profile', () => {
    const full = Array.from({ length: 10 }, (_, index) => ({ id: index + 1, url: `http://x/${index}.jpg`, sort_order: index }))
    const view = renderImages({ ...baseProfile, images: full })

    expect(screen.getByText('معرض الصور (10 من 10)')).toBeInTheDocument()
    expect(screen.getByLabelText('اكتمل المعرض')).toBeDisabled()
    view.unmount()

    renderImages({ ...baseProfile, main_image_url: 'http://x/m.jpg', images: gallery }, true)
    expect(screen.getByRole('img', { name: 'الصورة الرئيسية لـ فندق الياسمين' })).toBeInTheDocument()
    expect(screen.queryByLabelText(/صورة رئيسية/)).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /حذف/ })).not.toBeInTheDocument()
  })
})

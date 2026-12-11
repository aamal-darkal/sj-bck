import type { KeyboardEvent } from 'react'
import type { GeoPoint } from '../../../shared/geo/syria'
import { Alert, Button, Stack, TextField } from '../../../shared/ui'
import { usePointPicker } from '../hooks/usePointPicker'
import type { PlaceSearcher } from '../types'
import { MapView, type MapMarker } from './MapView'
import styles from './PointPicker.module.css'

type PointPickerProps = {
  label: string
  value: GeoPoint | null
  onConfirm: (point: GeoPoint) => void
  onCancel: () => void
  /** Shown when the point may be removed (an optional location that is already set). */
  onRemove?: () => void
  /** Turns on the search box: place names are looked up only on Enter or the search button. */
  search?: PlaceSearcher
}

/** Tap the map to place one marker, then confirm. Coordinates are never typed. */
export function PointPicker({ label, value, onConfirm, onCancel, onRemove, search }: PointPickerProps) {
  const picker = usePointPicker(value, search)
  const markers: MapMarker[] = picker.draft ? [{ id: 'picked', kind: 'point', latitude: picker.draft.latitude, longitude: picker.draft.longitude, title: 'الموقع المحدد' }] : []

  const searchOnEnter = (event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'Enter') {
      event.preventDefault()
      void picker.runSearch()
    }
  }

  return (
    <div className={styles.panel}>
      {search && (
        <Stack gap={2}>
          <div className={styles.searchRow}>
            <TextField label="ابحث عن مكان بالاسم" type="search" value={picker.query} onChange={(event) => picker.setQuery(event.target.value)} onKeyDown={searchOnEnter} />
            <Button variant="secondary" loading={picker.isSearching} disabled={picker.query.trim().length < 2} onClick={() => void picker.runSearch()}>
              بحث
            </Button>
          </div>
          {picker.results.length > 0 && (
            <ul className={styles.results} aria-label="نتائج البحث">
              {picker.results.map((result) => (
                <li key={`${result.latitude},${result.longitude},${result.display_name}`}>
                  <button type="button" className={styles.result} onClick={() => picker.pickResult(result)}>
                    {result.display_name}
                  </button>
                </li>
              ))}
            </ul>
          )}
          <p className={styles.status}>نتائج البحث من © OpenStreetMap (Nominatim).</p>
        </Stack>
      )}
      <MapView
        label={label}
        markers={markers}
        focus={picker.focus}
        initialView={value ? { ...value, zoom: 13 } : null}
        onMapClick={picker.tap}
      />
      {picker.message && <Alert tone="warning">{picker.message}</Alert>}
      <p className={styles.status}>{picker.draft ? 'تم اختيار موقع. اضغط على الخريطة لتغييره.' : 'اضغط على الخريطة لاختيار الموقع.'}</p>
      <Stack direction="row" gap={2}>
        <Button disabled={!picker.draft} onClick={() => picker.draft && onConfirm(picker.draft)}>
          تأكيد الموقع
        </Button>
        <Button variant="secondary" loading={picker.isLocating} onClick={picker.locate}>
          موقعي
        </Button>
        {onRemove && value && (
          <Button variant="danger" onClick={onRemove}>
            إزالة الموقع
          </Button>
        )}
        <Button variant="secondary" onClick={onCancel}>
          إلغاء
        </Button>
      </Stack>
    </div>
  )
}

import { useMemo, useState } from 'react'
import { Alert, Button, Page, Stack } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { AddToPlanPanel } from '../components/AddToPlanPanel'
import { MapFiltersForm } from '../components/MapFiltersForm'
import { MapView, type MapMarker } from '../components/MapView'
import { PointCard } from '../components/PointCard'
import { PointList } from '../components/PointList'
import { useMapExplorer } from '../hooks/useMap'
import { pointKey } from '../types'
import styles from './MapPage.module.css'

export function MapPage() {
  const explorer = useMapExplorer()
  const { user } = useAuth()
  const [addingKey, setAddingKey] = useState<string | null>(null)
  const isTourist = user?.role === 'tourist' && user.email_verified
  const selectedKey = explorer.selected ? pointKey(explorer.selected) : null
  const markers = useMemo<MapMarker[]>(
    () => explorer.points.map((point) => ({ id: pointKey(point), kind: point.type, latitude: point.latitude, longitude: point.longitude, title: point.name })),
    [explorer.points],
  )

  return (
    <Page
      title="الخريطة"
      actions={
        <Button variant="secondary" loading={explorer.isLocating} onClick={explorer.locate}>
          موقعي
        </Button>
      }
    >
      <div className={styles.layout}>
        <div className={styles.side}>
          <MapFiltersForm filters={explorer.filters} onApply={explorer.applyFilters} />
        </div>
        <div className={styles.main}>
          {explorer.locationProblem && <Alert tone="warning">{explorer.locationProblem}</Alert>}
          <MapView
            label="خريطة الأماكن والخدمات"
            markers={markers}
            selectedId={selectedKey}
            focus={explorer.focus}
            onBoundsChange={explorer.setBounds}
            onMarkerSelect={explorer.selectOnMap}
          />
          {explorer.query.isError && <Alert tone="danger">تعذّر تحميل النقاط. حرّك الخريطة أو أعد المحاولة.</Alert>}
          {explorer.truncated && <Alert tone="warning">النتائج كثيرة، يُعرض جزء منها فقط. قرّب الخريطة أو ضيّق التصفية لعرض المزيد.</Alert>}
          {explorer.selected && (
            <PointCard
              point={explorer.selected}
              onClose={() => explorer.select(null)}
              onAddToPlan={isTourist ? () => setAddingKey(selectedKey) : undefined}
              askToSignIn={!user}
            />
          )}
          {explorer.selected && isTourist && addingKey === selectedKey && <AddToPlanPanel key={selectedKey} point={explorer.selected} />}
          <Stack gap={2}>
            {explorer.query.isSuccess && explorer.points.length === 0 ? (
              <p>لا توجد نقاط في المنطقة الظاهرة.</p>
            ) : (
              <PointList points={explorer.points} selectedKey={selectedKey} onSelect={explorer.select} />
            )}
          </Stack>
        </div>
      </div>
    </Page>
  )
}

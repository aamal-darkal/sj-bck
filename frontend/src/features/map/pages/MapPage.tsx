import { useMemo, useRef, useState } from 'react'
import { useSearchParams } from 'react-router'
import { Alert, Button, Card, Page } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { AddToPlanPanel } from '../components/AddToPlanPanel'
import { MapFiltersForm } from '../components/MapFiltersForm'
import { MapView, type MapMarker } from '../components/MapView'
import { PointCard } from '../components/PointCard'
import { PointList } from '../components/PointList'
import { PointPopup } from '../components/PointPopup'
import { RoutePanel } from '../components/RoutePanel'
import { useMapExplorer } from '../hooks/useMap'
import { useRouting } from '../hooks/useRouting'
import { pointKey } from '../types'
import styles from './MapPage.module.css'

export function MapPage() {
  const [params] = useSearchParams()
  const placeParam = Number(params.get('place'))
  const explorer = useMapExplorer(Number.isInteger(placeParam) && placeParam > 0 ? placeParam : null)
  const routing = useRouting()
  const { user } = useAuth()
  const [addingKey, setAddingKey] = useState<string | null>(null)
  const [isPopupOpen, setIsPopupOpen] = useState(true)
  const isTourist = user?.role === 'tourist' && user.email_verified
  const selectedKey = explorer.selected ? pointKey(explorer.selected) : null
  const start = routing.start
  const markers = useMemo<MapMarker[]>(
    () => [
      ...explorer.points.map((point): MapMarker => ({ id: pointKey(point), kind: point.type, latitude: point.latitude, longitude: point.longitude, title: point.name })),
      ...(start && routing.target ? [{ id: 'route-start', kind: 'start' as const, ...start.point, title: start.label }] : []),
    ],
    [explorer.points, start, routing.target],
  )

  const details = useRef<HTMLDivElement>(null)
  const addToPlan = isTourist ? () => setAddingKey(selectedKey) : undefined
  const openRoute = isTourist && explorer.selected ? () => routing.open(explorer.selected!) : undefined
  /** The bubble's shortcuts open their panel below the map, so the page moves to it. */
  const thenShowDetails = (action?: () => void) =>
    action &&
    (() => {
      setIsPopupOpen(false)
      action()
      details.current?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    })

  return (
    <Page
      title="الخريطة"
      info="ابحث عن أماكن ومزودي خدمات قريبين وأضفها إلى خطتك."
      actions={
        <Button variant="secondary" loading={explorer.isLocating} onClick={explorer.locate}>
          موقعي
        </Button>
      }
    >
      <div className={styles.layout}>
        <Card compact>
          <MapFiltersForm filters={explorer.filters} isApplying={explorer.isLocating} onApply={explorer.applyFilters} />
        </Card>
        <div className={styles.main}>
          {explorer.locationProblem && <Alert tone="warning">{explorer.locationProblem}</Alert>}
          <div className={styles.frame}>
            <MapView
              label="خريطة الأماكن والخدمات"
              markers={markers}
              selectedId={selectedKey}
              line={routing.line}
              focus={explorer.focus}
              popup={
                isPopupOpen &&
                explorer.selected && (
                  <PointPopup
                    point={explorer.selected}
                    onAddToPlan={thenShowDetails(addToPlan)}
                    onRoute={thenShowDetails(openRoute)}
                  />
                )
              }
              onPopupClose={() => setIsPopupOpen(false)}
              onBoundsChange={explorer.setBounds}
              onMarkerSelect={(key) => {
                if (key !== 'route-start') {
                  explorer.selectOnMap(key)
                  setIsPopupOpen(true)
                }
              }}
            />
            <div className={styles.legend}>
              <span>أماكن</span>
              <span className={styles.provider}>مزودو خدمات</span>
            </div>
          </div>
          {explorer.query.isError && <Alert tone="danger">تعذّر تحميل النقاط. حرّك الخريطة أو أعد المحاولة.</Alert>}
          {explorer.truncated && <Alert tone="warning">النتائج كثيرة، يُعرض جزء منها فقط. قرّب الخريطة أو ضيّق التصفية لعرض المزيد.</Alert>}
          <div className={explorer.selected || routing.target ? styles.results : undefined}>
            <div ref={details} className={styles.details}>
              {explorer.selected && (
                <PointCard
                  point={explorer.selected}
                  onClose={() => explorer.select(null)}
                  onAddToPlan={addToPlan}
                  onRoute={openRoute}
                  askToSignIn={!user}
                />
              )}
              {isTourist && <RoutePanel routing={routing} />}
              {explorer.selected && isTourist && addingKey === selectedKey && <AddToPlanPanel key={selectedKey} point={explorer.selected} />}
            </div>
            {explorer.query.isSuccess && explorer.points.length === 0 ? (
              <p>لا توجد نقاط في المنطقة الظاهرة.</p>
            ) : (
              <PointList
                points={explorer.points}
                selectedKey={selectedKey}
                onSelect={(point) => {
                  explorer.select(point)
                  setIsPopupOpen(true)
                }}
              />
            )}
          </div>
        </div>
      </div>
    </Page>
  )
}

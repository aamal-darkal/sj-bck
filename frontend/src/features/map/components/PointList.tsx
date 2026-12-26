import { pointKey, type MapPoint } from '../types'
import styles from './PointList.module.css'

type PointListProps = {
  points: MapPoint[]
  selectedKey: string | null
  onSelect: (point: MapPoint) => void
}

/** The points in view as a list, for choosing without tapping the map. */
export function PointList({ points, selectedKey, onSelect }: PointListProps) {
  return (
    <ul className={styles.list} aria-label="النقاط في المنطقة الظاهرة">
      {points.map((point) => (
        <li key={pointKey(point)}>
          <button type="button" className={styles.item} aria-pressed={pointKey(point) === selectedKey} onClick={() => onSelect(point)}>
            <span>{point.name}</span>
            <span className={styles.kind}>{point.type === 'place' ? 'مكان' : 'مزود خدمة'}</span>
          </button>
        </li>
      ))}
    </ul>
  )
}

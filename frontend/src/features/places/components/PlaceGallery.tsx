import type { PlaceImage } from '../types'
import { PhotoCredit } from './PhotoCredit'
import styles from './PlaceGallery.module.css'

/** The main photo large, the others below it; each with its credit line, as its license requires. */
export function PlaceGallery({ images, mainUrl, placeName }: { images: PlaceImage[]; mainUrl: string | null; placeName: string }) {
  const ordered = [...images].sort((a, b) => Number(b.url === mainUrl) - Number(a.url === mainUrl))

  return (
    <ul className={styles.gallery} aria-label={`صور ${placeName}`}>
      {ordered.map((image, index) => (
        <li key={image.id}>
          <figure className={styles.figure}>
            <img src={image.url} alt={`${placeName} — صورة ${index + 1}`} className={styles.image} loading="lazy" />
            <PhotoCredit {...image} />
          </figure>
        </li>
      ))}
    </ul>
  )
}

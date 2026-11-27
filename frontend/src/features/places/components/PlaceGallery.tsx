import type { PlaceImage } from '../types'
import styles from './PlaceGallery.module.css'

/** Each photo with its credit line, as its license requires. */
export function PlaceGallery({ images, placeName }: { images: PlaceImage[]; placeName: string }) {
  return (
    <ul className={styles.gallery} aria-label={`صور ${placeName}`}>
      {images.map((image, index) => (
        <li key={image.id}>
          <figure className={styles.figure}>
            <img src={image.url} alt={`${placeName} — صورة ${index + 1}`} className={styles.image} loading="lazy" />
            <figcaption className={styles.credit}>
              الصورة: {image.source_url ? <a href={image.source_url}>{image.author}</a> : image.author} —{' '}
              {image.license_url ? <a href={image.license_url}>{image.license}</a> : image.license}
            </figcaption>
          </figure>
        </li>
      ))}
    </ul>
  )
}

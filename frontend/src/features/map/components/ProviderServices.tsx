import { Link } from 'react-router'
import { QueryState } from '../../../shared/ui'
import { useProvider } from '../../providers/hooks/useProviders'
import { pricingUnitLabels } from '../../services/types'
import styles from './ProviderServices.module.css'

/** The services of the provider chosen on the map; each opens its own page. */
export function ProviderServices({ providerId }: { providerId: number }) {
  const provider = useProvider(providerId)

  return (
    <QueryState isPending={provider.isPending} error={provider.error}>
      <ul className={styles.list} aria-label="خدمات المزود">
        {provider.data?.services.map((service) => (
          <li key={service.id} className={styles.item}>
            <Link to={`/services/${service.id}`}>{service.name}</Link>
            <span>
              {Number(service.price)} $ {pricingUnitLabels[service.pricing_unit]}
            </span>
          </li>
        ))}
      </ul>
    </QueryState>
  )
}

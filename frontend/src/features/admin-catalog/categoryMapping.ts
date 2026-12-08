import type { Category, TripType } from '../catalog/types'
import type { CategoryInput } from './api/adminCatalogApi'
import type { CategoryValues } from './schemas'

const tripTypes: TripType[] = ['tourism', 'medical', 'educational']

export const emptyCategory: CategoryValues = {
  name: '',
  offers_group_trips: false,
  tourism: false,
  medical: false,
  educational: false,
  medical_anchor: false,
  educational_anchor: false,
}

export function categoryToValues(category: Category): CategoryValues {
  const find = (type: TripType) => category.trip_types.find((tripType) => tripType.trip_type === type)

  return {
    name: category.name,
    offers_group_trips: category.offers_group_trips,
    tourism: Boolean(find('tourism')),
    medical: Boolean(find('medical')),
    educational: Boolean(find('educational')),
    medical_anchor: find('medical')?.is_anchor ?? false,
    educational_anchor: find('educational')?.is_anchor ?? false,
  }
}

export function valuesToCategoryInput(values: CategoryValues): CategoryInput {
  return {
    name: values.name,
    offers_group_trips: values.offers_group_trips,
    trip_types: tripTypes
      .filter((type) => values[type])
      .map((type) => ({
        trip_type: type,
        is_anchor: type === 'medical' ? values.medical_anchor : type === 'educational' ? values.educational_anchor : false,
      })),
  }
}

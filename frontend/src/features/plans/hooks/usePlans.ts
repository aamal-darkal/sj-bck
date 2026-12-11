import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { placesApi } from '../../places/api/placesApi'
import { plansApi, type AnchorInput } from '../api/plansApi'
import {
  buildCommitmentSchema,
  buildItemSchema,
  commitmentToValues,
  itemToValues,
  planSchema,
  planToValues,
  valuesToCommitmentInput,
  valuesToItemInput,
  valuesToPlanInput,
  type CommitmentValues,
  type ItemValues,
  type PlanValues,
} from '../schemas'
import type { Plan, PlanCommitment, PlanItem } from '../types'

export const planKeys = {
  all: ['plans'] as const,
  list: (page: number) => [...planKeys.all, 'list', page] as const,
  detail: (id: number) => [...planKeys.all, 'detail', id] as const,
}

export function usePlans() {
  const [page, setPage] = useState(1)
  const query = useQuery({ queryKey: planKeys.list(page), queryFn: () => plansApi.list(page), placeholderData: keepPreviousData })

  return { query, goToPage: setPage }
}

export function usePlan(id: number) {
  return useQuery({ queryKey: planKeys.detail(id), queryFn: () => plansApi.get(id) })
}

/** Every plan change returns the recalculated plan, which replaces the cached one. */
function usePlanMutation<TVariables>(mutationFn: (variables: TVariables) => Promise<Plan>) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn,
    onSuccess: async (plan) => {
      queryClient.setQueryData(planKeys.detail(plan.id), plan)
      await queryClient.invalidateQueries({ queryKey: [...planKeys.all, 'list'] })
    },
  })
}

/** `beforeSave` runs once the form is valid, and its failure keeps the plan from being saved. */
export function usePlanForm(plan: Plan | null, onSaved: (plan: Plan) => void, beforeSave?: () => Promise<void>) {
  const form = useForm<PlanValues>({ resolver: zodResolver(planSchema), defaultValues: planToValues(plan) })
  const mutation = usePlanMutation(async (values: PlanValues) => {
    await beforeSave?.()

    return plan ? plansApi.update(plan.id, valuesToPlanInput(values)) : plansApi.create(valuesToPlanInput(values))
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: (saved) => {
        form.reset(planToValues(saved))
        onSaved(saved)
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useDeletePlan() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (plan: Plan) => plansApi.remove(plan.id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: planKeys.all }),
  })
}

/** `preset` fills some starting values, e.g. the place chosen on the map. */
export function useItemForm(plan: Plan, item: PlanItem | null, onDone: () => void, preset: Partial<ItemValues> = {}) {
  const form = useForm<ItemValues>({ resolver: zodResolver(buildItemSchema(plan.duration_days)), defaultValues: { ...itemToValues(item), ...preset } })
  const mutation = usePlanMutation((values: ItemValues) =>
    item ? plansApi.updateItem(item.id, valuesToItemInput(values)) : plansApi.addItem(plan.id, valuesToItemInput(values)),
  )

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: () => {
        form.reset(itemToValues(null))
        onDone()
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useDeleteItem() {
  return usePlanMutation((item: PlanItem) => plansApi.removeItem(item.id))
}

/** Places and services to pick from, searched by name as the tourist types. */
export function useItemSearch(kind: 'place' | 'service', search: string) {
  return useQuery({
    queryKey: ['plans', 'search', kind, search],
    queryFn: async () =>
      kind === 'place'
        ? (
            await placesApi.list({ page: 1, governorate_id: '', interest_id: '', search, outdoor: '', free: false, near: null, radius_km: 25 })
          ).data.map((place) => ({ id: place.id, label: `${place.name} — ${place.governorate_name ?? ''}` }))
        : (await plansApi.searchServices(search)).map((service) => ({ id: service.id, label: `${service.name} — ${service.provider_name ?? ''}` })),
    placeholderData: keepPreviousData,
  })
}

/** Services that can anchor this medical or educational plan, searched by name. */
export function useAnchorServices(plan: Plan, search: string) {
  return useQuery({
    queryKey: ['plans', 'anchor-services', plan.id, plan.trip_type, search],
    queryFn: () => plansApi.anchorServices(plan.id, search),
    placeholderData: keepPreviousData,
  })
}

export function useSetAnchor(plan: Plan) {
  return usePlanMutation((input: AnchorInput) => plansApi.setAnchor(plan.id, input))
}

export function useRemoveAnchor(plan: Plan) {
  return usePlanMutation(() => plansApi.removeAnchor(plan.id))
}

export function useCommitmentForm(plan: Plan, commitment: PlanCommitment | null, onDone: () => void) {
  const form = useForm<CommitmentValues>({ resolver: zodResolver(buildCommitmentSchema(plan.duration_days)), defaultValues: commitmentToValues(commitment, plan) })
  const mutation = usePlanMutation((values: CommitmentValues) =>
    commitment ? plansApi.updateCommitment(commitment.id, valuesToCommitmentInput(values)) : plansApi.addCommitment(plan.id, valuesToCommitmentInput(values)),
  )

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: () => {
        form.reset(commitmentToValues(null, plan))
        onDone()
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useDeleteCommitment() {
  return usePlanMutation((commitment: PlanCommitment) => plansApi.removeCommitment(commitment.id))
}

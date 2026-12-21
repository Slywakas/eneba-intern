import { useEffect, useState } from 'react'

type Option = { value: string; label: string }

export type ProductCardData = {
  slug: string
  name: string
  type: Option
  platform: Option
  region: Option
  cover: { title: string; from: string; to: string }
  retail_price_cents: number
  /** Cheapest offer in stock; null when sold out. */
  price_cents: number | null
  discount_percent: number | null
  offers_count: number
}

export type Offer = {
  id: number
  price_cents: number
  discount_percent: number | null
  stock: number
  seller: { name: string; rating: number; reviews_count: number }
}

export type ProductDetails = ProductCardData & {
  genre: string | null
  description: string
  released_on: string | null
  recommended_offer_id: number | null
  offers: Offer[]
  similar: ProductCardData[]
}

export type FacetName = 'type' | 'platform' | 'region' | 'genre'
export type FacetOption = Option & { count: number }

export type Catalog = {
  data: ProductCardData[]
  meta: { current_page: number; last_page: number; total: number }
  facets: Record<FacetName, FacetOption[]>
}

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

async function request<T>(path: string, signal: AbortSignal): Promise<T> {
  const response = await fetch(`/api${path}`, { signal, headers: { Accept: 'application/json' } })
  if (!response.ok) {
    const body = (await response.json().catch(() => null)) as { message?: string } | null
    throw new ApiError(response.status, body?.message ?? 'The server did not respond as expected.')
  }
  return response.json() as Promise<T>
}

type Result<T> = { path: string; data?: T; error?: Error }

/**
 * Loads a path and reloads when it changes. The previous data stays available while the
 * next is loading, so lists do not flash empty between filter clicks.
 */
export function useApi<T>(path: string) {
  const [result, setResult] = useState<Result<T> | null>(null)

  useEffect(() => {
    const controller = new AbortController()
    request<T>(path, controller.signal)
      .then((data) => setResult({ path, data }))
      .catch((error: Error) => {
        // An aborted request was replaced by a newer one, so it is not a failure.
        if (!controller.signal.aborted) setResult({ path, error })
      })
    return () => controller.abort()
  }, [path])

  return { data: result?.data, error: result?.error, loading: result?.path !== path }
}

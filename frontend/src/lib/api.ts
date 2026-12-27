import { useEffect, useState } from 'react'
import { peekPreloaded, takePreloaded } from './preload'
import { session, type User } from './session'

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

export type Suggestions = { phrases: string[]; products: ProductCardData[] }

export type HomeBlock = { key: string; layout: string; title: string | null; link: string | null }

export type Banner = {
  id: number
  title: string
  text: string
  button: string
  link: string
  color_from: string
  color_to: string
}

export type Category = { id: string; label: string; count: number; link: string }

export type CartQuote = {
  lines: {
    offer_id: number
    quantity: number
    price_cents: number
    stock: number
    seller: string
    product: ProductCardData
  }[]
  total_cents: number
  /** False when some line asks for more keys than there are. */
  available: boolean
}

export type Order = {
  number: string
  status: 'pending' | 'paid' | 'cancelled' | 'expired'
  total_cents: number
  /** Paid with store credit; the rest, due_cents, with a card. */
  credit_cents: number
  due_cents: number
  created_at: string
  /** Time left to pay; only while the order waits for payment. */
  seconds_left?: number
  payment_methods?: { id: string; label: string; hint: string }[]
  items: {
    offer_id: number | null
    product_name: string
    product_slug: string | null
    platform: string | null
    seller_name: string
    price_cents: number
    quantity: number
    /** Only on the order's own page, and empty until the order is paid. */
    keys?: string[]
  }[]
}

export type Account = {
  member_since: string
  paid_orders: number
  keys: number
  credit_cents: number
}

export type Device = { device: string; ip: string | null; last_active: string; current: boolean }

export type Referrals = {
  code: string
  reward_percent: number
  earned_cents: number
  credit_cents: number
  friends_count: number
  friends: { name: string; joined_at: string; reward_cents: number }[]
}

export class ApiError extends Error {
  readonly status: number
  /** Messages by form field, when the server refused the input. */
  readonly fields: Record<string, string[]>

  constructor(status: number, message: string, fields: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.fields = fields
  }
}

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const response = await fetch(`/api${path}`, {
    ...init,
    headers: { Accept: 'application/json', ...init.headers },
  })
  if (!response.ok) {
    // The session has run out: pages that need a user will show the sign-in form.
    if (response.status === 401) session.set(null)
    const body = (await response.json().catch(() => null)) as {
      message?: string
      errors?: Record<string, string[]>
    } | null
    throw new ApiError(
      response.status,
      body?.message ?? 'The server did not respond as expected.',
      body?.errors,
    )
  }
  return (response.status === 204 ? undefined : await response.json()) as T
}

/** Sends data. The token from the cookie proves that the request comes from this site. */
export function send<T>(
  method: 'POST' | 'PATCH' | 'PUT' | 'DELETE',
  path: string,
  body: object = {},
): Promise<T> {
  const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? ''
  return request<T>(path, {
    method,
    body: JSON.stringify(body),
    headers: { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) },
  })
}

export function loadUser() {
  request<{ data: User | null }>('/user')
    .then(({ data }) => session.set(data))
    .catch(() => session.set(null))
}

type Result<T> = { path: string; data?: T; error?: Error }

/**
 * Loads a path and reloads when it changes. The previous data stays available while the
 * next is loading, so lists do not flash empty between filter clicks. A null path loads nothing.
 */
export function useApi<T>(path: string | null) {
  const [result, setResult] = useState<Result<T> | null>(() => {
    const data = path === null ? undefined : peekPreloaded(path)
    return path !== null && data ? { path, data: data as T } : null
  })
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    if (path === null) return
    const controller = new AbortController()
    const preloaded = takePreloaded(path) as T | undefined
    const answer = preloaded
      ? Promise.resolve(preloaded)
      : request<T>(path, { signal: controller.signal })
    answer
      .then((data) => setResult({ path, data }))
      .catch((error: Error) => {
        // An aborted request was replaced by a newer one, so it is not a failure.
        if (!controller.signal.aborted) setResult({ path, error })
      })
    return () => controller.abort()
  }, [path, attempt])

  return {
    data: result?.data,
    error: result?.error,
    loading: path !== null && result?.path !== path,
    reload: () => setAttempt((count) => count + 1),
  }
}

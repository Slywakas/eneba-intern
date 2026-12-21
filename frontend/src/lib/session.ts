import { createStore } from './store'

export type User = { name: string; email: string }

/** undefined: not known yet; null: a guest. The sign-in itself lives in an HttpOnly cookie. */
export const session = createStore<User | null | undefined>(undefined)

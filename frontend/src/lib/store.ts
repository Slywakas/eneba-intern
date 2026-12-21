import { useSyncExternalStore } from 'react'

/** A value shared by the whole app; components that use it re-render when it changes. */
export function createStore<T>(initial: T) {
  let value = initial
  const listeners = new Set<() => void>()

  const get = () => value
  const set = (next: T) => {
    value = next
    listeners.forEach((listener) => listener())
  }
  const subscribe = (listener: () => void) => {
    listeners.add(listener)
    return () => {
      listeners.delete(listener)
    }
  }

  return { get, set, use: () => useSyncExternalStore(subscribe, get) }
}

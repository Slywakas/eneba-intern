import { createStore } from './store'

/** Prices are not stored: the server supplies the current ones whenever the cart is shown. */
export type CartItem = { offerId: number; quantity: number }

// The same limits as in the backend's CartRequest.
export const MAX_ITEMS = 20
export const MAX_QUANTITY = 10

const STORAGE_KEY = 'cart'

function read(): CartItem[] {
  try {
    const saved: unknown = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    return Array.isArray(saved) ? saved.filter(isCartItem).slice(0, MAX_ITEMS) : []
  } catch {
    return []
  }
}

function isCartItem(item: Partial<CartItem> | null): item is CartItem {
  return (
    Number.isInteger(item?.offerId) &&
    Number.isInteger(item?.quantity) &&
    item!.quantity! >= 1 &&
    item!.quantity! <= MAX_QUANTITY
  )
}

const cart = createStore(read())

// Keeps several open tabs in step.
window.addEventListener('storage', (event) => {
  if (event.key === STORAGE_KEY) cart.set(read())
})

function save(items: CartItem[]) {
  cart.set(items)
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items))
  } catch {
    // Storage may be full or blocked; the cart then lasts until the page is closed.
  }
}

export const useCart = cart.use

export function addToCart(offerId: number) {
  const items = cart.get()
  if (items.length < MAX_ITEMS && !items.some((item) => item.offerId === offerId)) {
    save([...items, { offerId, quantity: 1 }])
  }
}

export function setQuantity(offerId: number, quantity: number) {
  save(cart.get().map((item) => (item.offerId === offerId ? { offerId, quantity } : item)))
}

export function removeFromCart(offerIds: number[]) {
  save(cart.get().filter((item) => !offerIds.includes(item.offerId)))
}

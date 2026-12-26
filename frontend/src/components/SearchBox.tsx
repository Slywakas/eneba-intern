import { type FormEvent, type KeyboardEvent, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { type Suggestions, useApi } from '../lib/api'
import { formatPrice } from '../lib/format'
import Cover from './Cover'
import { SearchIcon } from './icons'
import styles from './SearchBox.module.css'

const DELAY_MS = 200

const storeLink = (text: string) => `/store?${new URLSearchParams({ search: text })}`

/** Search field with suggestions, usable with the mouse or with the arrow keys. */
export default function SearchBox({ initialText }: { initialText: string }) {
  const navigate = useNavigate()
  const [text, setText] = useState(initialText)
  const [query, setQuery] = useState(initialText.trim())
  const [open, setOpen] = useState(false)
  const [active, setActive] = useState(-1)

  // Ask the server only after a short pause, not on every key press.
  useEffect(() => {
    const timer = setTimeout(() => setQuery(text.trim()), DELAY_MS)
    return () => clearTimeout(timer)
  }, [text])

  const { data } = useApi<Suggestions>(
    open ? `/search/suggestions?${new URLSearchParams({ search: query })}` : null,
  )
  const phrases = data?.phrases ?? []
  const products = data?.products ?? []
  const links = [...phrases.map(storeLink), ...products.map((product) => `/product/${product.slug}`)]

  function close() {
    setOpen(false)
    setActive(-1)
  }

  function go(link: string) {
    close()
    navigate(link)
  }

  function submit(event: FormEvent) {
    event.preventDefault()
    const search = text.trim()
    go(links[active] ?? (search ? storeLink(search) : '/store'))
  }

  function handleKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
      event.preventDefault() // the browser would also erase the text, which reopens the list
      close()
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault()
      setOpen(true)
      // Position -1 is the text field itself, so the arrows go around through it.
      const count = links.length + 1
      const step = event.key === 'ArrowDown' ? 1 : -1
      setActive(((active + 1 + step + count) % count) - 1)
    }
  }

  const option = (index: number) => ({
    id: `search-option-${index}`,
    role: 'option',
    'aria-selected': index === active,
    // Keeps the focus in the field; otherwise it would close before the click arrives.
    onMouseDown: (event: React.MouseEvent) => event.preventDefault(),
    onClick: () => go(links[index]),
  })

  return (
    <>
      {open && <div className={styles.backdrop} />}
      <form
        role="search"
        className={`${styles.search} ${open ? styles.open : ''}`}
        onSubmit={submit}
      >
        <button type="submit" aria-label="Search">
          <SearchIcon />
        </button>
        <input
          type="search"
          role="combobox"
          maxLength={100}
          value={text}
          autoComplete="off"
          aria-label="Search products"
          aria-expanded={open && links.length > 0}
          aria-controls="search-options"
          aria-activedescendant={active >= 0 ? `search-option-${active}` : undefined}
          placeholder="Search for games, top-ups and more"
          onChange={(event) => {
            setText(event.target.value)
            setOpen(true)
            setActive(-1)
          }}
          onClick={() => setOpen(true)}
          onKeyDown={handleKey}
          onBlur={close}
        />
        {open && data && (
          <div id="search-options" role="listbox" aria-label="Suggestions" className={styles.panel}>
            {query === '' && phrases.length > 0 && <p>Popular searches</p>}
            {query !== '' && links.length === 0 && <p>Nothing found for “{query}”</p>}
            {phrases.map((phrase, index) => (
              <div key={phrase} className={styles.phrase} {...option(index)}>
                <SearchIcon size={16} />
                {phrase}
              </div>
            ))}
            {products.map((product, index) => (
              <div key={product.slug} className={styles.product} {...option(phrases.length + index)}>
                <div>
                  <Cover product={product} />
                </div>
                <b>{product.name}</b>
                <strong>
                  {product.price_cents === null ? 'Sold out' : formatPrice(product.price_cents)}
                </strong>
              </div>
            ))}
          </div>
        )}
      </form>
    </>
  )
}

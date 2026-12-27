import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { BRAND } from './brand'

/**
 * The server writes the title and the description of the page that was opened first (see
 * PageRenderer in the backend). They stay as they are until the visitor moves to another page.
 */
const firstPage = window.location.pathname + window.location.search
let describedByServer = document.querySelector('[data-page]') !== null

function leaveFirstPage(address: string) {
  if (!describedByServer || address === firstPage) return
  describedByServer = false
  document.querySelectorAll('[data-page]').forEach((element) => element.remove())
}

export function useTitle(title: string | undefined) {
  const { pathname, search } = useLocation()

  useEffect(() => {
    leaveFirstPage(pathname + search)
    if (title && !describedByServer) document.title = `${title} | ${BRAND}`
  }, [title, pathname, search])
}

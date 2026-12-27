/** Answers the server put into the page, so its first view needs no requests. */
const element = document.getElementById('preload')
const answers = new Map<string, unknown>(
  element ? Object.entries(JSON.parse(element.textContent) as Record<string, unknown>) : [],
)

export const peekPreloaded = (path: string) => answers.get(path)

/** Each answer is used once: later visits should see current prices. */
export function takePreloaded(path: string) {
  const answer = answers.get(path)
  answers.delete(path)
  return answer
}

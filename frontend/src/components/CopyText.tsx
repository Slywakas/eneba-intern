import { useRef, useState } from 'react'
import styles from './CopyText.module.css'

/** A key or a link in a frame, with a button that copies it. */
export default function CopyText({ text }: { text: string }) {
  const code = useRef<HTMLElement>(null)
  const [label, setLabel] = useState('Copy')

  async function copy() {
    try {
      await navigator.clipboard.writeText(text)
      setLabel('Copied ✓')
    } catch {
      // The browser does not allow it, so select the text for copying by hand.
      window.getSelection()?.selectAllChildren(code.current!)
      setLabel('Selected, now copy it')
    }
  }

  return (
    <div className={styles.frame}>
      <code ref={code}>{text}</code>
      <button type="button" onClick={copy}>
        {label}
      </button>
    </div>
  )
}

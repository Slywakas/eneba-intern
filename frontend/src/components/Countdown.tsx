import { useEffect, useEffectEvent, useState } from 'react'
import styles from './Countdown.module.css'

const HURRY_SECONDS = 120

/**
 * Counts down to zero and then calls onEnd once. It starts from the seconds the server says
 * are left, so a wrong clock on the visitor's computer does not matter.
 */
export default function Countdown({ seconds, onEnd }: { seconds: number; onEnd: () => void }) {
  const [left, setLeft] = useState(seconds)
  const end = useEffectEvent(onEnd)

  useEffect(() => {
    const deadline = Date.now() + seconds * 1000
    // Measured against the deadline each time: browsers slow down timers in hidden tabs.
    const timer = setInterval(() => {
      const now = Math.max(0, Math.ceil((deadline - Date.now()) / 1000))
      setLeft(now)
      if (now === 0) {
        clearInterval(timer)
        end()
      }
    }, 250)
    return () => clearInterval(timer)
  }, [seconds])

  const minutes = String(Math.floor(left / 60)).padStart(2, '0')
  return (
    <span role="timer" className={`${styles.time} ${left <= HURRY_SECONDS ? styles.hurry : ''}`}>
      {minutes}:{String(left % 60).padStart(2, '0')}
    </span>
  )
}

"use client"

import { useEffect, useRef, useState } from "react"
import { motion } from "motion/react"

/** Flashes green or red for a moment when the value goes up or down. */
export function Flash({ value, children, className }: { value: number; children: React.ReactNode; className?: string }) {
  const prev = useRef(value)
  const [dir, setDir] = useState<"up" | "down" | null>(null)
  const [n, setN] = useState(0)

  useEffect(() => {
    if (value !== prev.current) {
      setDir(value > prev.current ? "up" : "down")
      setN((x) => x + 1)
      prev.current = value
    }
  }, [value])

  return (
    <motion.span
      key={n}
      className={className}
      initial={dir ? { backgroundColor: dir === "up" ? "rgba(22,163,74,.18)" : "rgba(220,38,38,.18)" } : false}
      animate={{ backgroundColor: "rgba(0,0,0,0)" }}
      transition={{ duration: 1.2, ease: "easeOut" }}
      style={{ borderRadius: 8 }}
    >
      {children}
    </motion.span>
  )
}

"use client"

import { usePathname } from "next/navigation"
import { useEffect } from "react"

/** Brings every [data-reveal] block in once, the first time it enters the screen. */
export function RevealObserver() {
  const path = usePathname()
  useEffect(() => {
    const io = new IntersectionObserver(
      (entries) => entries.forEach((e) => {
        // anything already scrolled past counts as seen, so a jump down the page never leaves a hole above
        if (!e.isIntersecting && e.boundingClientRect.top > 0) return
        e.target.setAttribute("data-in", "")
        io.unobserve(e.target)
      }),
      { rootMargin: "0px 0px -8% 0px", threshold: 0.08 },
    )
    const scan = () => document.querySelectorAll("[data-reveal]:not([data-in])").forEach((el) => io.observe(el))
    scan()
    const mo = new MutationObserver(scan)
    mo.observe(document.getElementById("main") ?? document.body, { childList: true, subtree: true })
    return () => { io.disconnect(); mo.disconnect() }
  }, [path])
  return null
}

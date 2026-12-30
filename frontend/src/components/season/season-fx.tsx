"use client"

import { useEffect, useRef } from "react"
import { useSeason, useSeasonFx, type Season } from "@/lib/season"
import { useTheme } from "@/lib/theme"

type P = { x: number; y: number; vx: number; vy: number; r: number; a: number; rot: number; spin: number; phase: number; c: string }

const DENSITY: Record<Season, number> = { winter: 1, autumn: 0.42, spring: 0.5, summer: 0.45 }
const PALETTE: Record<Season, { light: string[]; dark: string[] }> = {
  winter: { light: ["#9DB8D3", "#B9CDE0", "#8AA9C8"], dark: ["#FFFFFF", "#E8F0F8", "#DCE7F2"] },
  autumn: { light: ["#C8641E", "#D9902B", "#A8431C", "#C9A23F"], dark: ["#D9782A", "#E8A93D", "#B9522A", "#D8B455"] },
  spring: { light: ["#EFA0B8", "#F4B6C8", "#E58BA8", "#9CCB86"], dark: ["#F4B6C8", "#F9D3DD", "#EFA0B8", "#A9D892"] },
  summer: { light: ["#E8B046", "#F0C263", "#D99A2B"], dark: ["#F0C263", "#FFE3A1", "#E8B046"] },
}

const rand = (a: number, b: number) => a + Math.random() * (b - a)
const pick = <T,>(xs: T[]) => xs[Math.floor(Math.random() * xs.length)]

function spawn(season: Season, w: number, h: number, colours: string[], anywhere: boolean): P {
  const rising = season === "summer"
  const y = anywhere ? rand(0, h) : rising ? h + 12 : -14
  const base = { x: rand(0, w), y, rot: rand(0, Math.PI * 2), phase: rand(0, Math.PI * 2), c: pick(colours) }
  switch (season) {
    case "winter":
      return { ...base, vx: rand(-0.25, 0.25), vy: rand(0.35, 1.15), r: rand(1, 3.2), a: rand(0.55, 0.95), spin: 0 }
    case "autumn":
      return { ...base, vx: rand(-0.4, 0.4), vy: rand(0.55, 1.25), r: rand(5.5, 10), a: rand(0.75, 0.95), spin: rand(-0.03, 0.03) }
    case "spring":
      return { ...base, vx: rand(-0.3, 0.5), vy: rand(0.4, 0.95), r: rand(3.5, 6), a: rand(0.7, 0.95), spin: rand(-0.04, 0.04) }
    case "summer":
      return { ...base, vx: rand(-0.15, 0.15), vy: -rand(0.15, 0.45), r: rand(1, 2.6), a: rand(0.35, 0.8), spin: 0 }
  }
}

function draw(ctx: CanvasRenderingContext2D, s: Season, p: P, t: number) {
  ctx.globalAlpha = p.a
  ctx.fillStyle = p.c
  if (s === "winter") {
    ctx.beginPath()
    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2)
    ctx.fill()
    return
  }
  if (s === "summer") {
    ctx.globalAlpha = p.a * (0.55 + 0.45 * Math.sin(t / 700 + p.phase))
    const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 3)
    g.addColorStop(0, p.c)
    g.addColorStop(1, "transparent")
    ctx.fillStyle = g
    ctx.beginPath()
    ctx.arc(p.x, p.y, p.r * 3, 0, Math.PI * 2)
    ctx.fill()
    return
  }
  ctx.save()
  ctx.translate(p.x, p.y)
  ctx.rotate(p.rot)
  ctx.scale(Math.cos(t / 900 + p.phase) * 0.85 + 0.15, 1) // the leaf or petal turns over as it falls
  ctx.beginPath()
  if (s === "autumn") {
    // a pointed leaf with its stem
    ctx.moveTo(0, -p.r)
    ctx.quadraticCurveTo(p.r * 0.95, -p.r * 0.1, 0, p.r)
    ctx.quadraticCurveTo(-p.r * 0.95, -p.r * 0.1, 0, -p.r)
    ctx.fill()
    ctx.globalAlpha = p.a * 0.5
    ctx.strokeStyle = "rgba(60,30,10,.6)"
    ctx.lineWidth = 0.8
    ctx.beginPath()
    ctx.moveTo(0, -p.r * 0.8)
    ctx.lineTo(0, p.r * 1.35)
    ctx.stroke()
  } else {
    // a petal: round at the top, a notch at the tip
    ctx.ellipse(0, 0, p.r * 0.62, p.r, 0, 0, Math.PI * 2)
    ctx.fill()
  }
  ctx.restore()
}

/** The season's weather over the page: snow, falling leaves, blossom or warm light. Off under reduced motion. */
export function SeasonFx() {
  const season = useSeason()
  const on = useSeasonFx()
  const theme = useTheme()
  const ref = useRef<HTMLCanvasElement>(null)

  useEffect(() => {
    const canvas = ref.current
    if (!on || !season || !canvas) return
    const still = window.matchMedia("(prefers-reduced-motion: reduce)")
    if (still.matches) return
    const ctx = canvas.getContext("2d")
    if (!ctx) return

    const colours = PALETTE[season][theme]
    let w = 0, h = 0, raf = 0, last = performance.now()
    let ps: P[] = []
    const resize = () => {
      const dpr = Math.min(window.devicePixelRatio || 1, 2)
      w = window.innerWidth
      h = window.innerHeight
      canvas.width = Math.round(w * dpr)
      canvas.height = Math.round(h * dpr)
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
      const n = Math.round(Math.min(110, Math.max(28, (w * h) / 16000)) * DENSITY[season])
      ps = ps.slice(0, n)
      while (ps.length < n) ps.push(spawn(season, w, h, colours, true))
    }
    resize()

    const frame = (t: number) => {
      const k = Math.min(3, (t - last) / 16.67)
      last = t
      ctx.clearRect(0, 0, w, h)
      for (let i = 0; i < ps.length; i++) {
        const p = ps[i]
        const sway = season === "summer" ? 0.25 : season === "winter" ? 0.35 : 0.9
        p.x += (p.vx + Math.sin(t / 1400 + p.phase) * sway) * k
        p.y += p.vy * k
        p.rot += p.spin * k
        const gone = p.y > h + 16 || p.y < -16 || p.x < -24 || p.x > w + 24
        if (gone) ps[i] = spawn(season, w, h, colours, false)
        draw(ctx, season, ps[i], t)
      }
      ctx.globalAlpha = 1
      raf = requestAnimationFrame(frame)
    }
    const start = () => { cancelAnimationFrame(raf); last = performance.now(); raf = requestAnimationFrame(frame) }
    const onVisible = () => (document.hidden ? cancelAnimationFrame(raf) : start())
    const onMotion = () => { if (still.matches) { cancelAnimationFrame(raf); ctx.clearRect(0, 0, w, h) } else start() }

    start()
    window.addEventListener("resize", resize)
    document.addEventListener("visibilitychange", onVisible)
    still.addEventListener("change", onMotion)
    return () => {
      cancelAnimationFrame(raf)
      window.removeEventListener("resize", resize)
      document.removeEventListener("visibilitychange", onVisible)
      still.removeEventListener("change", onMotion)
      ctx.clearRect(0, 0, w, h)
    }
  }, [season, on, theme])

  if (!on) return null
  return <canvas ref={ref} aria-hidden="true" className="pointer-events-none fixed inset-0 z-[45] h-full w-full" />
}

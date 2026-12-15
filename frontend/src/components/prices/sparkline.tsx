/** Tiny trend line for price cards (last 30 daily closes). */
export function Sparkline({ points, up, width = 86, height = 28, className }: { points: number[]; up: boolean; width?: number; height?: number; className?: string }) {
  if (points.length < 2) return <svg width={width} height={height} className={className} aria-hidden="true" />
  const min = Math.min(...points)
  const max = Math.max(...points)
  const span = max - min || 1
  const d = points
    .map((p, i) => `${((i / (points.length - 1)) * width).toFixed(1)},${(height - 3 - ((p - min) / span) * (height - 6)).toFixed(1)}`)
    .join(" ")
  return (
    <svg viewBox={`0 0 ${width} ${height}`} width={width} height={height} className={className} style={{ direction: "ltr" }} aria-hidden="true">
      <polyline fill="none" stroke={up ? "var(--up)" : "var(--down)"} strokeWidth="2" strokeLinejoin="round" points={d} />
    </svg>
  )
}

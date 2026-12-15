import { formatPct } from "@/lib/format"
import { cn } from "@/lib/utils"

export function Change({ pct, className }: { pct: number | null; className?: string }) {
  if (pct === null) return <span className={cn("text-mute", className)}>—</span>
  const up = pct >= 0
  return (
    <span className={cn("num font-semibold", up ? "text-up" : "text-down", className)}>
      <span aria-hidden="true">{up ? "▲" : "▼"} </span>
      <span className="sr-only">{up ? "افزایش" : "کاهش"} </span>
      {formatPct(pct)}
    </span>
  )
}

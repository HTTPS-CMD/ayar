"use client"

import { useEffect, useId, useRef, useState } from "react"
import { Flower2, Leaf, Snowflake, Sun, type LucideIcon } from "lucide-react"
import { SEASONS, seasonOfToday, setSeasonFx, setSeasonPref, useSeason, useSeasonFx, useSeasonPref, type Season } from "@/lib/season"
import { cn } from "@/lib/utils"

const ICON: Record<Season, LucideIcon> = { winter: Snowflake, spring: Flower2, summer: Sun, autumn: Leaf }
const FX_NAME: Record<Season, string> = { winter: "بارش برف", spring: "شکوفه‌ها", summer: "نور تابستان", autumn: "برگ‌ریزان" }

/** Header: pick the season's look (or follow the calendar) and switch its falling effect off or on. */
export function SeasonMenu() {
  const season = useSeason() ?? "winter"
  const pref = useSeasonPref()
  const fx = useSeasonFx()
  const [open, setOpen] = useState(false)
  const box = useRef<HTMLDivElement>(null)
  const id = useId()
  const Icon = ICON[season]
  const label = SEASONS.find((s) => s.value === season)?.label

  useEffect(() => {
    if (!open) return
    const onDown = (e: PointerEvent) => !box.current?.contains(e.target as Node) && setOpen(false)
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false)
    document.addEventListener("pointerdown", onDown)
    document.addEventListener("keydown", onKey)
    return () => {
      document.removeEventListener("pointerdown", onDown)
      document.removeEventListener("keydown", onKey)
    }
  }, [open])

  const options: { value: "auto" | Season; label: string; hint?: string }[] = [
    { value: "auto", label: "خودکار", hint: SEASONS.find((s) => s.value === seasonOfToday())?.label },
    ...SEASONS,
  ]

  return (
    <div ref={box} className="relative">
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        aria-expanded={open}
        aria-controls={id}
        aria-label={`تم فصل: ${label}${fx ? `، ${FX_NAME[season]} روشن` : ""}`}
        title={`تم فصل: ${label}`}
        className="relative grid size-11 place-items-center rounded-full text-ink transition-colors hover:bg-sand"
      >
        <Icon key={season} className="enter size-5 text-[var(--season-ink)]" strokeWidth={1.8} />
        {fx && <span className="absolute right-2.5 top-2.5 size-1.5 rounded-full bg-[var(--season-ink)]" aria-hidden />}
      </button>

      {open && (
        <div
          id={id}
          className="enter absolute left-0 top-[calc(100%+8px)] z-50 w-64 rounded-2xl border border-line bg-card p-2 shadow-[0_18px_50px_-18px_rgba(0,0,0,.45)] sm:left-auto sm:right-0"
        >
          <p className="px-2.5 pb-1.5 pt-1 text-[12px] font-medium text-mute">تم فصل</p>
          <div role="radiogroup" aria-label="تم فصل" className="grid grid-cols-2 gap-1">
            {options.map((o) => {
              const OIcon = o.value === "auto" ? ICON[seasonOfToday()] : ICON[o.value]
              const checked = pref === o.value
              return (
                <button
                  key={o.value}
                  type="button"
                  role="radio"
                  aria-checked={checked}
                  onClick={() => setSeasonPref(o.value)}
                  className={cn(
                    "flex h-11 items-center gap-2 rounded-xl px-2.5 text-[13.5px] font-medium transition-colors",
                    o.value === "auto" && "col-span-2",
                    checked ? "bg-gold text-on-gold" : "text-ink hover:bg-sand",
                  )}
                >
                  <OIcon className="size-4" strokeWidth={1.8} aria-hidden />
                  {o.label}
                  {o.hint && <span className={cn("ms-auto text-[12px] font-normal", checked ? "text-on-gold/75" : "text-mute")}>اکنون {o.hint}</span>}
                </button>
              )
            })}
          </div>
          <div className="my-2 h-px bg-line" />
          <button
            type="button"
            role="switch"
            aria-checked={fx}
            onClick={() => setSeasonFx(!fx)}
            className="flex h-11 w-full items-center justify-between rounded-xl px-2.5 text-[13.5px] font-medium text-ink transition-colors hover:bg-sand"
          >
            <span>{FX_NAME[season]} روی صفحه</span>
            <span className={cn("relative h-6 w-10 rounded-full transition-colors", fx ? "bg-gold" : "bg-line")} aria-hidden>
              <span className={cn("absolute top-0.5 size-5 rounded-full bg-white shadow transition-[right] duration-200", fx ? "right-0.5" : "right-[18px]")} />
            </span>
          </button>
        </div>
      )}
    </div>
  )
}

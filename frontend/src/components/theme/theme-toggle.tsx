"use client"

import { Monitor, Moon, Sun } from "lucide-react"
import { setPref, useThemePref, type ThemePref } from "@/lib/theme"
import { cn } from "@/lib/utils"

const OPTIONS: { value: ThemePref; label: string; icon: typeof Sun }[] = [
  { value: "auto", label: "خودکار", icon: Monitor },
  { value: "light", label: "روشن", icon: Sun },
  { value: "dark", label: "تیره", icon: Moon },
]

/** Header: one button that steps through automatic, light and dark. */
export function ThemeToggle({ className }: { className?: string }) {
  const pref = useThemePref()
  const i = OPTIONS.findIndex((o) => o.value === pref)
  const next = OPTIONS[(i + 1) % OPTIONS.length]
  const Icon = OPTIONS[i].icon
  return (
    <button
      type="button"
      onClick={() => setPref(next.value)}
      aria-label={`تم: ${OPTIONS[i].label}. تغییر به ${next.label}`}
      title={`تم: ${OPTIONS[i].label}`}
      className={cn("grid size-11 place-items-center rounded-full text-ink transition-colors hover:bg-sand", className)}
    >
      <Icon key={pref} className="enter size-5" strokeWidth={1.8} />
    </button>
  )
}

/** Footer: the three choices side by side. */
export function ThemeSwitch({ className, onPage = false }: { className?: string; onPage?: boolean }) {
  const pref = useThemePref()
  return (
    <div role="radiogroup" aria-label="تم سایت" className={cn("inline-flex rounded-full border p-1", onPage ? "border-line" : "border-white/15", className)}>
      {OPTIONS.map(({ value, label, icon: Icon }) => (
        <button
          key={value}
          type="button"
          role="radio"
          aria-checked={pref === value}
          onClick={() => setPref(value)}
          className={cn("inline-flex h-9 items-center gap-1.5 rounded-full px-3.5 text-[13px] font-medium transition-colors", pref === value ? "bg-gold text-on-gold" : onPage ? "text-sub hover:text-ink" : "text-[#CFCBC2] hover:text-white")}
        >
          <Icon className="size-4" strokeWidth={1.8} aria-hidden="true" />
          {label}
        </button>
      ))}
    </div>
  )
}

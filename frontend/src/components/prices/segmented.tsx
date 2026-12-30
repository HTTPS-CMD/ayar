"use client"

import { ToggleGroup } from "@base-ui/react/toggle-group"
import { Toggle } from "@base-ui/react/toggle"
import { cn } from "@/lib/utils"

type Option<T extends string> = { value: T; label: string }

/** A single-choice pill switch (ranges, chart type, metal…). Arrow keys move between options. */
export function Segmented<T extends string>({
  options, value, onChange, label, tone = "light", className,
}: {
  options: Option<T>[]
  value: T
  onChange: (v: T) => void
  label: string
  tone?: "light" | "dark" | "chips" | "tabs"
  className?: string
}) {
  return (
    <ToggleGroup
      aria-label={label}
      value={[value]}
      onValueChange={(v) => v[0] && onChange(v[0] as T)}
      className={cn(
        "flex w-max max-w-full gap-0.5 overflow-x-auto [scrollbar-width:none]",
        tone === "light" && "rounded-full bg-sand p-1 text-[13px]",
        tone === "dark" && "rounded-lg bg-black/25 p-[3px] text-[12.5px]",
        tone === "chips" && "flex-wrap gap-2 text-[13px]",
        tone === "tabs" && "gap-1.5 text-sm",
        className,
      )}
    >
      {options.map((o) => (
        <Toggle
          key={o.value}
          value={o.value}
          className={cn(
            "cursor-pointer whitespace-nowrap font-semibold transition-colors",
            tone === "light" && "rounded-full px-3.5 py-1.5 text-sub hover:text-on-gold data-[pressed]:bg-gold data-[pressed]:text-on-gold",
            tone === "dark" && "rounded-lg px-3 py-[5px] text-sub data-[pressed]:bg-gold data-[pressed]:text-on-gold",
            tone === "tabs" && "rounded-full border border-line bg-card px-4 py-2 text-sub hover:border-[var(--hair-gold)] hover:text-on-gold data-[pressed]:border-gold data-[pressed]:bg-gold data-[pressed]:text-on-gold",
            tone === "chips" && "rounded-full border border-line px-3.5 py-2 hover:text-ink text-sub data-[pressed]:border-gold data-[pressed]:bg-gold-bg data-[pressed]:text-gold-text",
          )}
        >
          {o.label}
        </Toggle>
      ))}
    </ToggleGroup>
  )
}

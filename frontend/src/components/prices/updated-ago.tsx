"use client"

import { timeAgo } from "@/lib/format"
import { useNow } from "@/hooks/use-prices"

/** "۲۱ ثانیه قبل" — how old a price is, kept current. */
export function UpdatedAgo({ at, stale }: { at: string; stale?: boolean }) {
  const now = useNow()
  return (
    <time dateTime={at} suppressHydrationWarning className={stale ? "whitespace-nowrap font-semibold text-down" : "whitespace-nowrap"} title={stale ? "منبع اصلی جواب نداده؛ آخرین قیمت موجود" : undefined}>
      {timeAgo(at, now)}
    </time>
  )
}

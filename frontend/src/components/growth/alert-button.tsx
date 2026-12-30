"use client"

import { usePathname, useRouter } from "next/navigation"
import { useState } from "react"
import { Dialog } from "@base-ui/react/dialog"
import { Bell, BellRing, X } from "lucide-react"
import { useQueryClient } from "@tanstack/react-query"
import { growth } from "@/lib/growth"
import { ApiError } from "@/lib/shop"
import { useSession } from "@/lib/session"
import { formatPrice, formatQuote, toFaDigits, unitLabel } from "@/lib/format"
import type { Quote } from "@/lib/api"
import { cn } from "@/lib/utils"

const toLatin = (s: string) => s.replace(/[۰-۹]/g, (d) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(d))).replace(/٫/g, ".").replace(/[,٬\s]/g, "")
const STEPS = [-3, -1, 1, 3]

/** "Tell me by SMS when this price reaches …" */
export function AlertButton({ q, variant = "icon", className }: { q: Pick<Quote, "slug" | "name" | "price" | "unit" | "decimals">; variant?: "icon" | "full"; className?: string }) {
  const token = useSession((s) => s.token)
  const router = useRouter()
  const path = usePathname()
  const qc = useQueryClient()
  const [open, setOpen] = useState(false)
  const [value, setValue] = useState("")
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [saved, setSaved] = useState<string | null>(null)

  const target = Number(toLatin(value))
  const valid = target > 0 && target !== q.price
  const dir = target > q.price ? "بالاتر" : "پایین‌تر"
  const round = (v: number) => (q.unit === "irt" ? Math.round(v / 1000) * 1000 : Number(v.toFixed(q.decimals)))

  const onOpenChange = (o: boolean) => {
    if (o && !token) {
      router.push(`/login?next=${encodeURIComponent(path)}`)
      return
    }
    setOpen(o)
    if (o) {
      setValue("")
      setError(null)
      setSaved(null)
    }
  }

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!valid) return
    setBusy(true)
    setError(null)
    try {
      const a = await growth.createAlert(q.slug, target)
      setSaved(a.direction === "above" ? "بالاتر" : "پایین‌تر")
      qc.invalidateQueries({ queryKey: ["alerts"] })
    } catch (err) {
      setError(err instanceof ApiError ? err.first() : "اتصال برقرار نشد.")
    } finally {
      setBusy(false)
    }
  }

  return (
    <Dialog.Root open={open} onOpenChange={onOpenChange}>
      <Dialog.Trigger
        aria-label={`هشدار قیمت ${q.name}`}
        className={cn(
          variant === "icon"
            ? "grid size-9 place-items-center rounded-lg text-mute transition hover:bg-gold-bg hover:text-gold-dark"
            : "inline-flex h-10 items-center gap-2 rounded-xl border border-line bg-card px-4 text-sm font-medium hover:border-gold",
          className,
        )}
      >
        <Bell className="size-4" />
        {variant === "full" && "هشدار قیمت"}
      </Dialog.Trigger>
      <Dialog.Portal>
        <Dialog.Backdrop className="fixed inset-0 z-50 bg-black/60 transition-opacity data-[ending-style]:opacity-0 data-[starting-style]:opacity-0" />
        <Dialog.Popup dir="rtl" className="fixed left-1/2 top-1/2 z-50 w-[min(92vw,420px)] -translate-x-1/2 -translate-y-1/2 rounded-[20px] bg-card p-6 shadow-2xl transition data-[ending-style]:scale-95 data-[ending-style]:opacity-0 data-[starting-style]:scale-95 data-[starting-style]:opacity-0">
          <div className="mb-4 flex items-start justify-between gap-3">
            <div>
              <Dialog.Title className="text-lg font-semibold">هشدار قیمت {q.name}</Dialog.Title>
              <Dialog.Description className="mt-1 text-sm text-sub">
                وقتی قیمت به عدد مورد نظر شما برسد، پیامک می‌گیرید. قیمت فعلی: <b className="num text-foreground">{formatQuote(q)}</b> {unitLabel(q.unit)}
              </Dialog.Description>
            </div>
            <Dialog.Close aria-label="بستن" className="grid size-9 shrink-0 place-items-center rounded-lg text-mute hover:bg-background"><X className="size-4" /></Dialog.Close>
          </div>

          {saved ? (
            <div className="rounded-xl bg-up/10 p-4 text-sm leading-7 text-up" role="status">
              <BellRing className="mb-1 size-5" />
              هشدار ثبت شد: وقتی قیمت به {formatPrice(target, q.unit === "irt" ? 0 : q.decimals)} یا {saved} برسد، به شما پیامک می‌دهیم. فهرست هشدارها در حساب کاربری شماست.
            </div>
          ) : (
            <form onSubmit={submit} noValidate>
              <label htmlFor={`alert-${q.slug}`} className="mb-1.5 block text-sm font-medium">قیمت هدف ({unitLabel(q.unit) || "عدد"})</label>
              <input
                id={`alert-${q.slug}`}
                dir="ltr"
                inputMode="decimal"
                autoFocus
                value={value}
                onChange={(e) => setValue(e.target.value)}
                className="h-12 w-full rounded-xl border border-line bg-background px-3.5 text-left text-lg font-medium outline-none focus:border-gold focus:ring-2 focus:ring-gold/25"
              />
              <div className="mt-2 flex flex-wrap gap-1.5">
                {STEPS.map((p) => (
                  <button key={p} type="button" onClick={() => setValue(String(round(q.price * (1 + p / 100))))} className="h-8 rounded-lg border border-line px-2.5 text-xs font-medium text-sub hover:border-gold hover:text-foreground">
                    <span dir="ltr">{p > 0 ? "+" : "−"}{toFaDigits(Math.abs(p))}٪</span>
                  </button>
                ))}
              </div>
              {valid && <p className="mt-3 text-sm text-sub">وقتی قیمت <b>{dir}</b> از {formatPrice(target, q.unit === "irt" ? 0 : q.decimals)} برود، خبرتان می‌کنیم.</p>}
              {error && <p role="alert" className="mt-3 text-sm font-medium text-down">{error}</p>}
              <button type="submit" disabled={!valid || busy} className="mt-4 h-12 w-full rounded-lg bg-gold font-medium text-on-gold hover:bg-gold-light active:translate-y-px disabled:opacity-50">
                {busy ? "در حال ثبت…" : "ثبت هشدار"}
              </button>
            </form>
          )}
        </Dialog.Popup>
      </Dialog.Portal>
    </Dialog.Root>
  )
}

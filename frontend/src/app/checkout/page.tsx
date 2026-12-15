"use client"

import Link from "next/link"
import { useRouter } from "next/navigation"
import { useCallback, useEffect, useRef, useState } from "react"
import { Clock, Lock as LockIcon, RefreshCw } from "lucide-react"
import { ApiError, goToGateway, shop, type Lock } from "@/lib/shop"
import { useCart, useHydrated, useSession } from "@/lib/session"
import { formatPrice, toFaDigits } from "@/lib/format"
import { Field, inputClass } from "@/components/shop/field"
import { cn } from "@/lib/utils"

type Form = { recipient_name: string; recipient_mobile: string; national_code: string; delivery_method: "pickup" | "post"; address: string; postal_code: string; note: string }

export default function CheckoutPage() {
  const hydrated = useHydrated()
  const router = useRouter()
  const lines = useCart((s) => s.lines)
  const { token, user } = useSession()
  const [lock, setLock] = useState<Lock | null>(null)
  const [lockError, setLockError] = useState<string | null>(null)
  const [notice, setNotice] = useState<string | null>(null)
  const [locking, setLocking] = useState(false)
  const [left, setLeft] = useState(0)
  const [form, setForm] = useState<Form>({ recipient_name: "", recipient_mobile: "", national_code: "", delivery_method: "pickup", address: "", postal_code: "", note: "" })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [sending, setSending] = useState(false)
  const started = useRef(false)

  const doLock = useCallback(async () => {
    setLocking(true)
    setLockError(null)
    try {
      const l = await shop.lock(useCart.getState().lines.map((x) => ({ product_id: x.product_id, quantity: x.quantity })))
      setLock(l)
      setLeft(l.seconds_left)
    } catch (e) {
      if (e instanceof ApiError && e.status === 401) return router.replace("/login?next=/checkout")
      setLock(null)
      setLockError(e instanceof ApiError ? e.first() : "اتصال برقرار نشد. دوباره تلاش کنید.")
    } finally {
      setLocking(false)
    }
  }, [router])

  useEffect(() => {
    if (!hydrated || started.current) return
    if (!token) return router.replace("/login?next=/checkout")
    if (lines.length === 0) return router.replace("/cart")
    started.current = true
    const prefill = (u: typeof user) => setForm((f) => ({ ...f, recipient_name: f.recipient_name || (u?.name ?? ""), recipient_mobile: f.recipient_mobile || (u?.mobile ?? ""), national_code: f.national_code || (u?.national_code ?? "") }))
    prefill(user)
    shop.me().then((u) => { useSession.getState().setUser(u); prefill(u) }).catch(() => null)
    void doLock()
  }, [hydrated, token, lines.length, user, router, doLock])

  // Countdown from the server's expiry.
  useEffect(() => {
    if (!lock) return
    const end = Date.now() + lock.seconds_left * 1000
    const id = setInterval(() => setLeft(Math.max(0, Math.round((end - Date.now()) / 1000))), 1000)
    return () => clearInterval(id)
  }, [lock])

  const set = (k: keyof Form) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => setForm((f) => ({ ...f, [k]: e.target.value }))

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!lock) return
    setSending(true)
    setErrors({})
    setNotice(null)
    try {
      const res = await shop.placeOrder({ ...form, lock_id: lock.lock_id })
      goToGateway(res.payment)
    } catch (err) {
      setSending(false)
      if (!(err instanceof ApiError)) return setNotice("اتصال برقرار نشد. دوباره تلاش کنید.")
      if (err.status === 401) return router.replace("/login?next=/checkout")
      if (err.code === "price_moved" || err.errors.lock_id) {
        setNotice(err.code === "price_moved" ? err.message : err.first())
        return doLock()
      }
      if (err.status === 422) {
        setErrors(Object.fromEntries(Object.entries(err.errors).map(([k, v]) => [k, v[0]])))
        return
      }
      setNotice(err.message)
    }
  }

  if (!hydrated || (!lock && !lockError)) {
    return <Shell><p className="py-16 text-center text-sub" aria-live="polite">در حال قیمت‌گذاری و قفل قیمت سبد شما…</p></Shell>
  }

  const expired = lock !== null && left <= 0
  const mm = toFaDigits(`${Math.floor(left / 60)}:${String(left % 60).padStart(2, "0")}`)

  return (
    <Shell>
      {notice && <p role="alert" className="mb-4 rounded-xl border border-gold/40 bg-gold-bg px-4 py-3 text-sm font-medium text-gold-text">{notice}</p>}
      <div className="grid gap-6 lg:grid-cols-[1fr_380px] [&>*]:min-w-0">
        <form id="checkout" onSubmit={submit} noValidate className="space-y-5 rounded-[20px] border border-line bg-card p-5 sm:p-6">
          <h2 className="font-bold">مشخصات خریدار</h2>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field id="name" label="نام و نام خانوادگی" error={errors.recipient_name}>
              <input id="name" autoComplete="name" required value={form.recipient_name} onChange={set("recipient_name")} className={inputClass(!!errors.recipient_name)} aria-invalid={!!errors.recipient_name} />
            </Field>
            <Field id="mobile" label="موبایل" error={errors.recipient_mobile}>
              <input id="mobile" dir="ltr" inputMode="tel" autoComplete="tel" required value={form.recipient_mobile} onChange={set("recipient_mobile")} placeholder="09xxxxxxxxx" className={cn(inputClass(!!errors.recipient_mobile), "text-left")} aria-invalid={!!errors.recipient_mobile} />
            </Field>
            <Field id="nc" label="کد ملی" error={errors.national_code} hint="برای صدور فاکتور رسمی لازم است.">
              <input id="nc" dir="ltr" inputMode="numeric" maxLength={10} required value={form.national_code} onChange={set("national_code")} className={cn(inputClass(!!errors.national_code), "text-left")} aria-invalid={!!errors.national_code} />
            </Field>
          </div>

          <fieldset>
            <legend className="mb-2 font-bold">روش تحویل</legend>
            <div className="grid gap-3 sm:grid-cols-2">
              {([["pickup", "تحویل حضوری", "دفتر عیار، بازار بزرگ حکیم اصفهان"], ["post", "ارسال پستی بیمه‌شده", "به سراسر ایران"]] as const).map(([v, t, d]) => (
                <label key={v} className={cn("flex cursor-pointer gap-3 rounded-xl border p-3.5 transition", form.delivery_method === v ? "border-gold bg-gold-bg" : "border-line hover:border-gold/50")}>
                  <input type="radio" name="delivery" value={v} checked={form.delivery_method === v} onChange={() => setForm((f) => ({ ...f, delivery_method: v }))} className="mt-1 accent-[var(--gold-dark)]" />
                  <span><b className="block text-sm">{t}</b><span className="text-[12.5px] text-sub">{d}</span></span>
                </label>
              ))}
            </div>
          </fieldset>

          {form.delivery_method === "post" && (
            <div className="grid gap-4 sm:grid-cols-[1fr_180px]">
              <Field id="address" label="آدرس کامل" error={errors.address}>
                <textarea id="address" autoComplete="street-address" rows={3} value={form.address} onChange={set("address")} className={cn(inputClass(!!errors.address), "h-auto py-3")} aria-invalid={!!errors.address} />
              </Field>
              <Field id="postal" label="کد پستی" error={errors.postal_code}>
                <input id="postal" dir="ltr" inputMode="numeric" maxLength={10} autoComplete="postal-code" value={form.postal_code} onChange={set("postal_code")} className={cn(inputClass(!!errors.postal_code), "text-left")} aria-invalid={!!errors.postal_code} />
              </Field>
            </div>
          )}

          <Field id="note" label="توضیح (اختیاری)" error={errors.note}>
            <input id="note" value={form.note} onChange={set("note")} className={inputClass(!!errors.note)} />
          </Field>
        </form>

        <aside className="h-fit rounded-[20px] bg-ink p-5 text-white lg:sticky lg:top-24">
          {lockError ? (
            <div>
              <p role="alert" className="text-sm leading-7 text-[#F5B4B4]">{lockError}</p>
              <div className="mt-4 flex gap-2">
                <button type="button" onClick={doLock} disabled={locking} className="h-11 flex-1 rounded-xl bg-gold text-sm font-bold text-ink disabled:opacity-50">دوباره تلاش کنید</button>
                <Link href="/cart" className="grid h-11 flex-1 place-items-center rounded-xl border border-edge text-sm">ویرایش سبد</Link>
              </div>
            </div>
          ) : lock && (
            <>
              <div className={cn("flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm", expired ? "bg-down/15 text-[#F5B4B4]" : "bg-gold/10 text-gold-light")} aria-live="polite">
                {expired ? <Clock className="size-4 shrink-0" /> : <LockIcon className="size-4 shrink-0" />}
                {expired ? "مهلت قیمت تمام شد." : <>قیمت برای شما قفل است: <b className="num mr-auto text-base" dir="ltr">{mm}</b></>}
              </div>
              <ul className="mt-4 space-y-2.5 text-sm">
                {lock.items.map((i) => (
                  <li key={i.product_id} className="flex justify-between gap-3">
                    <span className="text-[#CFC7B8]">{i.name} <span className="text-[#8C8476]">× {toFaDigits(i.quantity)}</span></span>
                    <span className="num whitespace-nowrap">{formatPrice(i.line_total)}</span>
                  </li>
                ))}
              </ul>
              <div className="mt-4 flex items-baseline justify-between border-t border-[#2E2A24] pt-4">
                <span className="text-sm text-[#BDB4A4]">مبلغ قابل پرداخت</span>
                <span className="text-[24px] font-black text-gold-light"><span className="num">{formatPrice(lock.total)}</span> <small className="text-xs font-medium text-[#BDB4A4]">تومان</small></span>
              </div>
              {expired ? (
                <button type="button" onClick={doLock} disabled={locking} className="mt-4 flex h-[50px] w-full items-center justify-center gap-2 rounded-xl bg-gold text-[15px] font-bold text-ink hover:bg-gold-light disabled:opacity-50">
                  <RefreshCw className={cn("size-4", locking && "animate-spin")} /> دریافت قیمت جدید
                </button>
              ) : (
                <button type="submit" form="checkout" disabled={sending || locking} className="mt-4 h-[50px] w-full rounded-xl bg-gold text-[15px] font-bold text-ink hover:bg-gold-light disabled:opacity-50">
                  {sending ? "در حال اتصال به درگاه…" : "پرداخت آنلاین"}
                </button>
              )}
              <p className="mt-3 text-[12px] leading-6 text-[#8C8476]">پرداخت از درگاه امن بانکی انجام می‌شود و سفارش فقط پس از تأیید بانک ثبت قطعی می‌شود.</p>
            </>
          )}
        </aside>
      </div>
    </Shell>
  )
}

function Shell({ children }: { children: React.ReactNode }) {
  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <h1 className="mb-6 text-[26px] font-black">تکمیل خرید</h1>
      {children}
    </div>
  )
}

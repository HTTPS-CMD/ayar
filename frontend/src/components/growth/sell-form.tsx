"use client"

import { useEffect, useState } from "react"
import { CheckCircle2 } from "lucide-react"
import { usePrices } from "@/hooks/use-prices"
import { growth } from "@/lib/growth"
import { ApiError } from "@/lib/shop"
import { useSession } from "@/lib/session"
import { formatPrice, toFaDigits } from "@/lib/format"
import { Field, inputClass } from "@/components/shop/field"
import { cn } from "@/lib/utils"

const FORMS = [["bar", "شمش"], ["shot", "ساچمه"], ["scrap", "آبشده یا خرده"], ["jewelry", "زیورآلات"], ["other", "سایر"]] as const
const toLatin = (s: string) => s.replace(/[۰-۹]/g, (d) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(d))).replace(/٫/g, ".")

export function SellForm() {
  const user = useSession((s) => s.user)
  const { data: prices } = usePrices()
  const [f, setF] = useState({ name: user?.name ?? "", mobile: user?.mobile ?? "", metal: "silver", form: "bar", weight: "", purity: "", city: "", note: "", website: "" })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState<string | null>(null)
  // The session is read from storage after the first render: fill in what we know, never over what was typed.
  useEffect(() => {
    if (user) setF((s) => ({ ...s, name: s.name || (user.name ?? ""), mobile: s.mobile || user.mobile }))
  }, [user])
  const [error, setError] = useState<string | null>(null)

  const set = (k: keyof typeof f) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => setF((s) => ({ ...s, [k]: e.target.value }))
  const grams = Number(toLatin(f.weight)) || 0
  const rate = prices?.quotes[f.metal === "gold" ? "gold-18" : "silver-999-9"]?.price
  // A rough figure at the 999.9 / 18k rate; the real price depends on the assayed purity.
  const estimate = rate && grams > 0 ? Math.round((grams * rate) / 1000) * 1000 : null

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    setBusy(true)
    setErrors({})
    setError(null)
    try {
      const r = await growth.sellRequest({
        name: f.name, mobile: toLatin(f.mobile), metal: f.metal, form: f.form, weight_grams: grams || f.weight,
        purity: f.purity || null, city: f.city || null, note: f.note || null, website: f.website || undefined,
      })
      setDone(r.code)
    } catch (err) {
      if (err instanceof ApiError && err.status === 422) {
        setErrors(Object.fromEntries(Object.entries(err.errors).map(([k, v]) => [k === "weight_grams" ? "weight" : k, v[0]])))
      } else setError(err instanceof ApiError ? err.message : "اتصال برقرار نشد. دوباره تلاش کنید.")
    } finally {
      setBusy(false)
    }
  }

  if (done) {
    return (
      <div className="h-fit rounded-[20px] border border-line bg-card p-8 text-center" role="status">
        <CheckCircle2 className="mx-auto size-12 text-up" />
        <h2 className="mt-3 text-xl font-semibold">درخواست شما ثبت شد</h2>
        <p className="mt-2 text-sm leading-7 text-sub">شمارهٔ پیگیری: <b className="num text-foreground" dir="ltr">{done}</b><br />همکاران ما در ساعات کاری با شما تماس می‌گیرند.</p>
      </div>
    )
  }

  return (
    <form onSubmit={submit} noValidate className="relative h-fit space-y-4 rounded-[20px] border border-line bg-card p-5 sm:p-6">
      <h2 className="text-lg font-semibold">درخواست فروش</h2>
      <fieldset>
        <legend className="mb-1.5 text-sm font-medium">فلز</legend>
        <div className="grid grid-cols-2 gap-2">
          {[["silver", "نقره"], ["gold", "طلا"]].map(([v, l]) => (
            <label key={v} className={cn("flex h-11 cursor-pointer items-center justify-center rounded-xl border text-sm font-medium transition", f.metal === v ? "border-gold bg-gold-bg text-gold-text" : "border-line hover:border-gold/50")}>
              <input type="radio" name="metal" value={v} checked={f.metal === v} onChange={set("metal")} className="sr-only" />{l}
            </label>
          ))}
        </div>
      </fieldset>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="form" label="نوع" error={errors.form}>
          <select id="form" value={f.form} onChange={set("form")} className={inputClass(!!errors.form)}>
            {FORMS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
          </select>
        </Field>
        <Field id="weight" label="وزن تقریبی (گرم)" error={errors.weight}>
          <input id="weight" dir="ltr" inputMode="decimal" value={f.weight} onChange={set("weight")} className={cn(inputClass(!!errors.weight), "text-left")} aria-invalid={!!errors.weight} />
        </Field>
        <Field id="purity" label="عیار (اگر می‌دانید)" error={errors.purity}>
          <input id="purity" dir="ltr" value={f.purity} onChange={set("purity")} placeholder="999.9" className={cn(inputClass(!!errors.purity), "text-left")} />
        </Field>
        <Field id="city" label="شهر" error={errors.city}>
          <input id="city" value={f.city} onChange={set("city")} autoComplete="address-level2" className={inputClass(!!errors.city)} />
        </Field>
        <Field id="name" label="نام" error={errors.name}>
          <input id="name" value={f.name} onChange={set("name")} autoComplete="name" className={inputClass(!!errors.name)} aria-invalid={!!errors.name} />
        </Field>
        <Field id="mobile" label="موبایل" error={errors.mobile}>
          <input id="mobile" dir="ltr" inputMode="tel" autoComplete="tel" value={f.mobile} onChange={set("mobile")} placeholder="09xxxxxxxxx" className={cn(inputClass(!!errors.mobile), "text-left")} aria-invalid={!!errors.mobile} />
        </Field>
      </div>
      <Field id="note" label="توضیح (اختیاری)" error={errors.note}>
        <textarea id="note" rows={2} value={f.note} onChange={set("note")} className={cn(inputClass(!!errors.note), "h-auto py-3")} />
      </Field>
      {/* Honeypot: hidden from people; bots that fill every field are rejected. */}
      <div aria-hidden="true" className="absolute size-0 overflow-hidden opacity-0">
        <label>وب‌سایت<input type="text" name="website" value={f.website} onChange={set("website")} tabIndex={-1} autoComplete="off" /></label>
      </div>

      {estimate !== null && (
        <p className="rounded-xl bg-sand px-4 py-3 text-[13px] leading-6 text-sub" aria-live="polite">
          ارزش {toFaDigits(grams)} گرم {f.metal === "gold" ? "طلای ۱۸ عیار" : "نقرهٔ ۹۹۹٫۹"} با نرخ همین لحظه حدود <b className="num text-foreground">{formatPrice(estimate)}</b> تومان است. قیمت نهایی پس از عیارسنجی اعلام می‌شود.
        </p>
      )}
      {error && <p role="alert" className="text-sm font-medium text-down">{error}</p>}
      <button type="submit" disabled={busy} className="h-12 w-full rounded-lg bg-gold font-medium text-on-gold hover:bg-gold-light active:translate-y-px disabled:opacity-50">
        {busy ? "در حال ثبت…" : "ثبت درخواست فروش"}
      </button>
    </form>
  )
}

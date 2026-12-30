"use client"

import { useRouter, useSearchParams } from "next/navigation"
import { Suspense, useEffect, useRef, useState } from "react"
import { ApiError, shop } from "@/lib/shop"
import { useSession } from "@/lib/session"
import { toFaDigits } from "@/lib/format"
import { Field, inputClass } from "@/components/shop/field"
import { cn } from "@/lib/utils"

const toLatin = (s: string) => s.replace(/[۰-۹]/g, (d) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(d))).replace(/[٠-٩]/g, (d) => String("٠١٢٣٤٥٦٧٨٩".indexOf(d)))

function Login() {
  const router = useRouter()
  const next = useSearchParams().get("next")
  const safeNext = next && next.startsWith("/") && !next.startsWith("//") ? next : "/account"
  const signIn = useSession((s) => s.signIn)
  const [step, setStep] = useState<"mobile" | "code">("mobile")
  const [mobile, setMobile] = useState("")
  const [code, setCode] = useState("")
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [wait, setWait] = useState(0)
  const codeRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    if (wait <= 0) return
    const id = setTimeout(() => setWait((w) => w - 1), 1000)
    return () => clearTimeout(id)
  }, [wait])

  const send = async (e?: React.FormEvent) => {
    e?.preventDefault()
    setBusy(true)
    setError(null)
    try {
      const r = await shop.sendCode(toLatin(mobile))
      setMobile(r.mobile)
      setStep("code")
      setWait(r.retry_after)
      setTimeout(() => codeRef.current?.focus(), 50)
    } catch (err) {
      setError(err instanceof ApiError ? err.first() : "اتصال برقرار نشد.")
      if (err instanceof ApiError && err.status === 429) setStep((s) => s)
    } finally {
      setBusy(false)
    }
  }

  const verify = async (value = code) => {
    setBusy(true)
    setError(null)
    try {
      const r = await shop.verify(mobile, toLatin(value))
      signIn(r.token, r.user)
      router.replace(safeNext)
    } catch (err) {
      setError(err instanceof ApiError ? err.first() : "اتصال برقرار نشد.")
      setCode("")
      setBusy(false)
    }
  }

  return (
    <div className="mx-auto max-w-md rounded-[20px] border border-line bg-card p-6 sm:p-8">
      <h1 className="text-[22px] font-semibold">ورود یا ثبت‌نام</h1>
      {step === "mobile" ? (
        <form onSubmit={send} className="mt-5 space-y-4" noValidate>
          <p className="text-sm leading-7 text-sub">شمارهٔ موبایل خود را وارد کنید تا کد ورود برایتان پیامک شود.</p>
          <Field id="mobile" label="شمارهٔ موبایل" error={error ?? undefined}>
            <input id="mobile" dir="ltr" inputMode="tel" autoComplete="tel" autoFocus placeholder="09xxxxxxxxx" value={mobile} onChange={(e) => setMobile(e.target.value)} className={cn(inputClass(!!error), "text-left text-lg tracking-wider")} aria-invalid={!!error} />
          </Field>
          <button type="submit" disabled={busy || toLatin(mobile).replace(/\D/g, "").length < 10} className="h-12 w-full rounded-lg bg-gold font-medium text-on-gold hover:bg-gold-light active:translate-y-px disabled:opacity-50">
            {busy ? "در حال ارسال…" : "دریافت کد"}
          </button>
        </form>
      ) : (
        <form onSubmit={(e) => { e.preventDefault(); void verify() }} className="mt-5 space-y-4" noValidate>
          <p className="text-sm leading-7 text-sub">
            کد ۵ رقمی ارسال‌شده به <b className="num text-foreground" dir="ltr">{toFaDigits(mobile)}</b> را وارد کنید.{" "}
            <button type="button" onClick={() => { setStep("mobile"); setCode(""); setError(null) }} className="font-medium text-gold-dark hover:underline">تغییر شماره</button>
          </p>
          <Field id="code" label="کد ورود" error={error ?? undefined}>
            <input
              ref={codeRef}
              id="code"
              dir="ltr"
              inputMode="numeric"
              autoComplete="one-time-code"
              maxLength={5}
              value={code}
              onChange={(e) => {
                const v = toLatin(e.target.value).replace(/\D/g, "").slice(0, 5)
                setCode(v)
                if (v.length === 5) void verify(v)
              }}
              className={cn(inputClass(!!error), "text-center text-2xl tracking-[0.6em]")}
              aria-invalid={!!error}
            />
          </Field>
          <button type="submit" disabled={busy || code.length !== 5} className="h-12 w-full rounded-lg bg-gold font-medium text-on-gold hover:bg-gold-light active:translate-y-px disabled:opacity-50">
            {busy ? "در حال بررسی…" : "ورود"}
          </button>
          <p className="text-center text-sm text-sub">
            {wait > 0 ? <>ارسال دوباره تا {toFaDigits(wait)} ثانیهٔ دیگر</> : <button type="button" onClick={() => send()} disabled={busy} className="font-medium text-gold-dark hover:underline">ارسال دوبارهٔ کد</button>}
          </p>
        </form>
      )}
    </div>
  )
}

export default function LoginPage() {
  return (
    <div className="wrap pb-6 pt-10 sm:pt-16">
      <Suspense><Login /></Suspense>
    </div>
  )
}

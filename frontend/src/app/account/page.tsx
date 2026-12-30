"use client"

import Link from "next/link"
import { useRouter } from "next/navigation"
import { useState } from "react"
import { useQuery, useQueryClient } from "@tanstack/react-query"
import { ApiError, shop } from "@/lib/shop"
import { useSession } from "@/lib/session"
import { formatPrice, jalaliDate, toFaDigits } from "@/lib/format"
import { Field, inputClass } from "@/components/shop/field"
import { RequireSession } from "@/components/shop/require-session"
import { statusTone } from "./status"
import { AlertsList } from "@/components/growth/alerts-list"
import { cn } from "@/lib/utils"

export default function AccountPage() {
  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <RequireSession><Account /></RequireSession>
    </div>
  )
}

function Account() {
  const router = useRouter()
  const { user, setUser, signOut } = useSession()
  const qc = useQueryClient()
  const orders = useQuery({ queryKey: ["orders"], queryFn: shop.orders })
  const [name, setName] = useState(user?.name ?? "")
  const [nc, setNc] = useState(user?.national_code ?? "")
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [saved, setSaved] = useState(false)

  const save = async (e: React.FormEvent) => {
    e.preventDefault()
    setErrors({})
    setSaved(false)
    try {
      setUser(await shop.updateMe({ name, national_code: nc || null }))
      setSaved(true)
    } catch (err) {
      if (err instanceof ApiError) setErrors(Object.fromEntries(Object.entries(err.errors).map(([k, v]) => [k, v[0]])))
    }
  }

  const logout = async () => {
    await shop.logout().catch(() => null)
    signOut()
    qc.clear()
    router.replace("/")
  }

  return (
    <>
      <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-[26px] font-semibold">حساب کاربری</h1>
          <p className="mt-1 text-sm text-sub num" dir="ltr">{toFaDigits(user?.mobile ?? "")}</p>
        </div>
        <button type="button" onClick={logout} className="h-10 rounded-xl border border-line px-4 text-sm font-medium text-sub hover:border-down hover:text-down">خروج</button>
      </div>

      <div className="grid gap-6 lg:grid-cols-[1.5fr_1fr] [&>*]:min-w-0">
        <section aria-labelledby="orders-title" className="rounded-[20px] border border-line bg-card p-5">
          <h2 id="orders-title" className="mb-4 font-medium">سفارش‌های من</h2>
          {orders.isPending ? (
            <p className="text-sm text-sub">در حال بارگذاری…</p>
          ) : orders.isError ? (
            <p className="text-sm text-down">فهرست سفارش‌ها در دسترس نیست.</p>
          ) : orders.data.length === 0 ? (
            <p className="text-sm text-sub">هنوز سفارشی ثبت نکرده‌اید. <Link href="/shop" className="font-medium text-gold-dark hover:underline">فروشگاه</Link></p>
          ) : (
            <ul className="divide-y divide-line">
              {orders.data.map((o) => (
                <li key={o.code}>
                  <Link href={`/account/orders/${o.code}`} className="flex flex-wrap items-center justify-between gap-2 py-3.5 hover:text-gold-dark">
                    <span>
                      <b className="num block" dir="ltr">{o.code}</b>
                      <span className="text-[12.5px] text-sub">{jalaliDate(o.created_at, true)} · {toFaDigits(o.items_count)} قلم</span>
                    </span>
                    <span className="flex items-center gap-3">
                      <span className={cn("rounded-md px-2 py-0.5 text-[12px] font-medium", statusTone(o.status))}>{o.status_label}</span>
                      <span className="num font-medium">{formatPrice(o.total)}</span>
                    </span>
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </section>

        <div className="space-y-6">
        <form onSubmit={save} className="h-fit space-y-4 rounded-[20px] border border-line bg-card p-5" noValidate>
          <h2 className="font-medium">مشخصات</h2>
          <Field id="name" label="نام و نام خانوادگی" error={errors.name}>
            <input id="name" value={name} onChange={(e) => setName(e.target.value)} autoComplete="name" className={inputClass(!!errors.name)} />
          </Field>
          <Field id="nc" label="کد ملی" error={errors.national_code}>
            <input id="nc" dir="ltr" inputMode="numeric" maxLength={10} value={nc} onChange={(e) => setNc(e.target.value)} className={cn(inputClass(!!errors.national_code), "text-left")} />
          </Field>
          <button type="submit" className="h-11 w-full rounded-lg bg-gold text-sm font-medium text-on-gold hover:bg-gold-light active:translate-y-px">ذخیره</button>
          {saved && <p role="status" className="text-center text-sm text-up">ذخیره شد.</p>}
        </form>
        <AlertsList />
        </div>
      </div>
    </>
  )
}

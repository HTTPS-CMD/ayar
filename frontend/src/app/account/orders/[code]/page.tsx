"use client"

import Link from "next/link"
import { use, useState } from "react"
import { useQuery } from "@tanstack/react-query"
import { FileText } from "lucide-react"
import { shop } from "@/lib/shop"
import { formatPrice, jalaliDate, tehranTime, toFaDigits } from "@/lib/format"
import { RequireSession } from "@/components/shop/require-session"
import { statusTone } from "../../status"
import { cn } from "@/lib/utils"

export default function OrderPage({ params }: { params: Promise<{ code: string }> }) {
  const { code } = use(params)
  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <RequireSession><OrderView code={code} /></RequireSession>
    </div>
  )
}

function OrderView({ code }: { code: string }) {
  const { data: o, isPending, isError } = useQuery({ queryKey: ["order", code], queryFn: () => shop.order(code) })
  const [invoiceError, setInvoiceError] = useState<string | null>(null)

  if (isPending) return <p className="py-16 text-center text-sub">در حال بارگذاری…</p>
  if (isError || !o) return <p className="py-16 text-center text-sub">این سفارش پیدا نشد. <Link href="/account" className="font-medium text-gold-dark">بازگشت</Link></p>

  return (
    <>
      <nav aria-label="مسیر" className="mb-4 text-[13px] text-sub"><Link href="/account" className="hover:text-gold-dark">حساب کاربری</Link><span className="mx-2 text-mute">/</span>سفارش</nav>
      <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="num text-[24px] font-semibold" dir="ltr">{o.code}</h1>
          <p className="mt-1 text-sm text-sub">{jalaliDate(o.created_at, true)}، ساعت {tehranTime(o.created_at).slice(0, 5)}</p>
        </div>
        <div className="flex items-center gap-3">
          <span className={cn("rounded-lg px-3 py-1 text-sm font-medium", statusTone(o.status))}>{o.status_label}</span>
          {o.paid && (
            <button type="button" onClick={() => shop.openInvoice(o.code).catch((e) => setInvoiceError(e.message))} className="inline-flex h-10 items-center gap-2 rounded-lg bg-gold px-4 text-sm font-medium text-on-gold hover:bg-gold-light active:translate-y-px">
              <FileText className="size-4" /> فاکتور رسمی
            </button>
          )}
        </div>
      </div>
      {invoiceError && <p role="alert" className="mb-4 text-sm text-down">{invoiceError}</p>}

      <div className="grid gap-6 lg:grid-cols-[1.6fr_1fr] [&>*]:min-w-0">
        <section className="overflow-x-auto rounded-[20px] border border-line bg-card p-5">
          <h2 className="mb-3 font-medium">اقلام</h2>
          <table className="w-full min-w-[520px] text-sm">
            <thead className="text-right text-[12.5px] text-sub">
              <tr className="border-b border-line"><th className="py-2 font-medium">کالا</th><th className="px-3 font-medium">تعداد</th><th className="px-3 font-medium">نرخ هر گرم در لحظهٔ خرید</th><th className="text-left font-medium">جمع (تومان)</th></tr>
            </thead>
            <tbody>
              {o.items.map((i, n) => (
                <tr key={n} className="border-b border-line last:border-0">
                  <td className="py-3 font-medium">{i.name}</td>
                  <td className="px-3">{toFaDigits(i.quantity)}</td>
                  <td className="px-3"><span className="num">{formatPrice(i.base_rate)}</span></td>
                  <td className="text-left font-medium"><span className="num">{formatPrice(i.line_total)}</span></td>
                </tr>
              ))}
            </tbody>
            <tfoot><tr><td colSpan={3} className="pt-3 font-medium">مبلغ کل</td><td className="pt-3 text-left text-lg font-semibold"><span className="num">{formatPrice(o.total)}</span></td></tr></tfoot>
          </table>
        </section>

        <section className="h-fit space-y-3 rounded-[20px] border border-line bg-card p-5 text-sm">
          <h2 className="font-medium">تحویل</h2>
          <p>{o.delivery_label}</p>
          <p className="text-sub">{o.recipient_name} · <span className="num" dir="ltr">{toFaDigits(o.recipient_mobile)}</span></p>
          {o.address && <p className="leading-7 text-sub">{o.address}{o.postal_code && ` — کد پستی ${toFaDigits(o.postal_code)}`}</p>}
          {o.reference_id && <p className="border-t border-line pt-3 text-sub">کد پیگیری پرداخت: <b className="num text-foreground" dir="ltr">{o.reference_id}</b></p>}
        </section>
      </div>
    </>
  )
}

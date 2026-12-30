"use client"

import { useQuery, useQueryClient } from "@tanstack/react-query"
import Link from "next/link"
import { Trash2 } from "lucide-react"
import { growth } from "@/lib/growth"
import { formatPrice, jalaliDate } from "@/lib/format"
import { cn } from "@/lib/utils"

export function AlertsList() {
  const qc = useQueryClient()
  const { data, isPending, isError } = useQuery({ queryKey: ["alerts"], queryFn: growth.alerts })
  const remove = async (id: number) => {
    await growth.deleteAlert(id).catch(() => null)
    qc.invalidateQueries({ queryKey: ["alerts"] })
  }

  return (
    <section aria-labelledby="alerts-title" className="rounded-[20px] border border-line bg-card p-5">
      <h2 id="alerts-title" className="mb-1 font-medium">هشدارهای قیمت</h2>
      <p className="mb-4 text-[12.5px] text-sub">از صفحهٔ <Link href="/prices" className="font-medium text-gold-dark hover:underline">قیمت‌ها</Link> با دکمهٔ زنگوله هشدار بسازید. هر هشدار یک بار پیامک می‌شود.</p>
      {isPending ? (
        <p className="text-sm text-sub">در حال بارگذاری…</p>
      ) : isError ? (
        <p className="text-sm text-down">فهرست هشدارها در دسترس نیست.</p>
      ) : data.length === 0 ? (
        <p className="text-sm text-sub">هشداری ندارید.</p>
      ) : (
        <ul className="divide-y divide-line">
          {data.map((a) => {
            const d = a.unit === "irt" ? 0 : a.decimals
            return (
              <li key={a.id} className={cn("flex items-center justify-between gap-3 py-3", !a.active && "opacity-60")}>
                <div className="min-w-0 text-sm">
                  <b>{a.name}</b>
                  <span className="text-sub"> {a.direction === "above" ? "بالاتر از" : "پایین‌تر از"} </span>
                  <b className="num">{formatPrice(a.target, d)}</b>
                  <div className="text-[12px] text-mute">
                    {a.active ? `ثبت ${jalaliDate(a.created_at)}` : `پیامک شد ${a.triggered_at ? jalaliDate(a.triggered_at) : ""} با قیمت ${a.triggered_price !== null ? formatPrice(a.triggered_price, d) : ""}`}
                  </div>
                </div>
                <div className="flex shrink-0 items-center gap-1">
                  <span className={cn("rounded-md px-2 py-0.5 text-[12px] font-medium", a.active ? "bg-gold-bg text-gold-text" : "bg-background text-sub")}>{a.active ? "فعال" : "ارسال‌شده"}</span>
                  <button type="button" onClick={() => remove(a.id)} aria-label="حذف هشدار" className="grid size-9 place-items-center rounded-lg text-mute hover:bg-background hover:text-down"><Trash2 className="size-4" /></button>
                </div>
              </li>
            )
          })}
        </ul>
      )}
    </section>
  )
}

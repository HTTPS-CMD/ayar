import type { Metadata } from "next"
import { SellForm } from "@/components/growth/sell-form"
import { PHONE } from "@/components/site/header"
import { JsonLd, breadcrumbs } from "@/components/site/json-ld"

export const metadata: Metadata = {
  title: "فروش طلا و نقره به عیار",
  description: "شمش، ساچمه، آبشده یا نقرهٔ متفرقهٔ خود را با قیمت روز به عیار بفروشید. عیارسنجی در دفتر بازار بزرگ حکیم اصفهان و تسویهٔ سریع.",
  alternates: { canonical: "/sell" },
}

const STEPS = [
  ["فرم را پر کنید یا تماس بگیرید", "نوع فلز، وزن تقریبی و عیار اگر می‌دانید."],
  ["هماهنگی و عیارسنجی", "در دفتر عیار در بازار بزرگ حکیم، عیار و وزن دقیق جلوی خودتان سنجیده می‌شود."],
  ["اعلام قیمت با نرخ لحظه‌ای", "قیمت نهایی بر اساس عیار واقعی و نرخ همان لحظه اعلام می‌شود."],
  ["تسویهٔ سریع", "پس از توافق، مبلغ همان روز پرداخت می‌شود."],
]

export default function SellPage() {
  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <JsonLd data={breadcrumbs([["خانه", "/"], ["فروش به عیار", "/sell"]])} />
      <div className="grid gap-8 lg:grid-cols-[1fr_440px] lg:gap-12 [&>*]:min-w-0">
        <div>
          <h1 className="t-h2">
            طلا و نقرهٔ خود را <span className="text-gold-dark">با قیمت روز</span> به عیار بفروشید
          </h1>
          <p className="mt-3 max-w-xl leading-8 text-sub">
            شمش، ساچمه، آبشده، خرده یا نقرهٔ متفرقه را می‌خریم. قیمت نهایی پس از عیارسنجی و با نرخ لحظه‌ای همان روز اعلام می‌شود.
          </p>
          <ol className="mt-8 grid gap-3">
            {STEPS.map(([t, d], i) => (
              <li key={t} className="flex gap-4 rounded-xl border border-line bg-card p-4">
                <span className="grid size-9 flex-none place-items-center rounded-lg bg-gold text-sm font-semibold text-on-gold" aria-hidden="true">{"۱۲۳۴"[i]}</span>
                <span><b className="block">{t}</b><span className="text-sm leading-7 text-sub">{d}</span></span>
              </li>
            ))}
          </ol>
          <p className="mt-6 text-sm text-sub">
            ترجیح می‌دهید تلفنی صحبت کنید؟ <a href={`tel:${PHONE.tel}`} className="font-medium text-gold-dark hover:underline">{PHONE.display}</a>
          </p>
        </div>
        <SellForm />
      </div>
    </div>
  )
}

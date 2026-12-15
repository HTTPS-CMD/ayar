import type { Metadata } from "next"
import { Suspense } from "react"
import { ChartPage } from "./chart-page"
import { SectionHead } from "@/components/site/section-head"

export const metadata: Metadata = {
  title: "نمودار قیمت نقره و طلا",
  description: "نمودار شمعی و خطی قیمت نقرهٔ ۹۹۹٫۹، طلای ۱۸ عیار، اونس جهانی و تتر با تاریخ شمسی؛ از آذر ۱۴۰۲ تا امروز.",
  alternates: { canonical: "/chart" },
}

export default function Page() {
  return (
    <div className="wrap pt-10 sm:pt-14">
      <SectionHead kicker="نمودار" title="نمودار قیمت" sub="کندل روزانه از آذر ۱۴۰۲؛ در بازهٔ یک‌هفته‌ای کندل ساعتی." />
      <Suspense>
        <ChartPage />
      </Suspense>
    </div>
  )
}

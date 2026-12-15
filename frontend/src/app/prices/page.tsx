import type { Metadata } from "next"
import { getInitialPrices } from "@/lib/api"
import { PricesTable } from "@/components/prices/prices-table"
import { SectionHead } from "@/components/site/section-head"

export const revalidate = 10

export const metadata: Metadata = {
  title: "قیمت لحظه‌ای طلا، نقره، اونس و ارز",
  description: "جدول کامل قیمت لحظه‌ای نقرهٔ ۹۹۹٫۹، ۹۹۵، ۹۹۰ و ۹۲۵، طلای ۱۸ و ۲۴ عیار، سکهٔ امامی، اونس جهانی، حواله، ساچمه و ارز.",
  alternates: { canonical: "/prices" },
}

export default async function PricesPage() {
  const prices = await getInitialPrices()
  return (
    <div className="wrap pt-10 sm:pt-14">
      <SectionHead kicker="قیمت لحظه‌ای" title="قیمت طلا، نقره، اونس و ارز" sub="قیمت‌ها هر چند ثانیه به‌روز می‌شوند. کنار هر قیمت نوشته شده چقدر پیش به‌روز شده است." />
      <PricesTable initial={prices} />
      <p className="mt-6 text-xs leading-6 text-mute">
        قیمت نقرهٔ ایران از «اونس جهانی × نرخ تتر ÷ ۳۱٫۱۰۳۵» و حباب بازار ساخته می‌شود و ممکن است با مظنهٔ بازار تهران و اصفهان کمی فرق کند.
        قیمت‌هایی که با «اعلامی عیار» مشخص شده‌اند را عیار دستی تنظیم کرده است. قیمت نهایی معامله هنگام خرید اعلام می‌شود.
      </p>
    </div>
  )
}

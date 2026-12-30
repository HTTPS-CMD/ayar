import type { Metadata, Viewport } from "next"
import localFont from "next/font/local"
import { Providers } from "@/components/providers"
import { Header } from "@/components/site/header"
import { Footer } from "@/components/site/footer"
import { Ticker } from "@/components/site/ticker"
import { SeasonFx } from "@/components/season/season-fx"
import { getInitialPrices } from "@/lib/api"
import { JsonLd, organization } from "@/components/site/json-ld"
import { THEME_SCRIPT } from "@/lib/theme-script"
import { RevealObserver } from "@/components/site/reveal"
import "./globals.css"

const vazirmatn = localFont({
  src: "../fonts/Vazirmatn-Variable.woff2",
  weight: "100 900",
  variable: "--font-vazirmatn",
  display: "swap",
})

export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL ?? "https://ayarshemsh.ir"),
  title: { default: "عیار | قیمت لحظه‌ای طلا و نقره", template: "%s | عیار" },
  description: "قیمت لحظه‌ای نقرهٔ ۹۹۹٫۹، طلای ۱۸ عیار، اونس جهانی و حواله؛ نمودار و ماشین‌حساب ارزش. زر سیم عیار دماوند، اصفهان، بازار بزرگ حکیم.",
  openGraph: { locale: "fa_IR", siteName: "عیار", type: "website" },
}

export const viewport: Viewport = {
  themeColor: [
    { media: "(prefers-color-scheme: light)", color: "#FBFAF7" },
    { media: "(prefers-color-scheme: dark)", color: "#0A0908" },
  ],
}

export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  const prices = await getInitialPrices()
  return (
    <html lang="fa" dir="rtl" className={vazirmatn.variable} suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: THEME_SCRIPT }} />
      </head>
      <body>
        <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:right-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-gold focus:px-4 focus:py-2 focus:font-medium focus:text-on-gold">
          رفتن به محتوا
        </a>
        <JsonLd data={organization} />
        <Providers>
          <Ticker initial={prices} />
          <Header />
          <main id="main">{children}</main>
          <Footer />
          <RevealObserver />
          <SeasonFx />
        </Providers>
      </body>
    </html>
  )
}

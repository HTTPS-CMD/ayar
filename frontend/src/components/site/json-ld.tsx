/** schema.org structured data. `<` is escaped so content can never close the script tag. */
export function JsonLd({ data }: { data: object | object[] }) {
  return <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(data).replace(/</g, "\\u003c") }} />
}

export const SITE = process.env.NEXT_PUBLIC_SITE_URL ?? "https://ayarshemsh.ir"
export const abs = (path: string) => new URL(path, SITE).toString()

export function breadcrumbs(items: [string, string][]) {
  return {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: items.map(([name, path], i) => ({ "@type": "ListItem", position: i + 1, name, item: abs(path) })),
  }
}

/** The business, on every page. */
export const organization = {
  "@context": "https://schema.org",
  "@type": "Store",
  "@id": abs("/#org"),
  name: "عیار — زر سیم عیار دماوند",
  alternateName: "Ayar",
  url: SITE,
  logo: abs("/icon"),
  telephone: "+989120760857",
  description: "خرید و فروش طلا و نقرهٔ خام، تخلیص و ریفاینری، تولید شمش طلا و نقره با عیار تضمین‌شده.",
  address: {
    "@type": "PostalAddress",
    streetAddress: "خیابان حکیم، بازار بزرگ حکیم، ورودی اول، طبقهٔ اول، واحد ۳۱۴",
    addressLocality: "اصفهان",
    addressCountry: "IR",
  },
  currenciesAccepted: "IRR",
}

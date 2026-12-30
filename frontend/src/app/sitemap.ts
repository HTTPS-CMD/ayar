import type { MetadataRoute } from "next"
import { SITE } from "@/components/site/json-ld"
import { CHARTABLE } from "@/lib/chartable"
import { shop } from "@/lib/shop"
import { growth } from "@/lib/growth"

export const dynamic = "force-static"
export const revalidate = 3600

/** Public pages, every product and every published article. */
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [products, posts] = await Promise.all([
    shop.products({}, { next: { revalidate: 3600 } }).catch(() => []),
    growth.sitemapPosts({ next: { revalidate: 3600 } }).catch(() => []),
  ])
  const page = (path: string, changeFrequency: MetadataRoute.Sitemap[number]["changeFrequency"], priority: number, lastModified?: string) =>
    ({ url: `${SITE}${path}`, changeFrequency, priority, lastModified: lastModified ?? new Date().toISOString() })

  return [
    page("/", "always", 1),
    page("/prices", "always", 0.9),
    page("/shop", "hourly", 0.9),
    page("/chart", "daily", 0.7),
    ...CHARTABLE.filter((c) => c.value !== "silver-999-9").map((c) => page(`/chart?slug=${c.value}`, "daily", 0.5)),
    page("/sell", "monthly", 0.7),
    page("/mag", "weekly", 0.6),
    ...products.map((p) => page(`/shop/${p.slug}`, "hourly", 0.8)),
    ...posts.map((p) => page(`/mag/${p.slug}`, "monthly", 0.6, p.updated_at)),
  ]
}

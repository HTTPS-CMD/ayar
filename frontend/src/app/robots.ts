import type { MetadataRoute } from "next"
import { SITE } from "@/components/site/json-ld"

export default function robots(): MetadataRoute.Robots {
  return {
    rules: [{ userAgent: "*", allow: "/", disallow: ["/account", "/cart", "/checkout", "/login"] }],
    sitemap: `${SITE}/sitemap.xml`,
    host: SITE,
  }
}

export const dynamic = "force-static"

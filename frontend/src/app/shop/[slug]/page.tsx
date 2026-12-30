import type { Metadata } from "next"
import { notFound } from "next/navigation"
import { ApiError, shop } from "@/lib/shop"
import { ProductView } from "./product-view"
import { JsonLd, abs, breadcrumbs } from "@/components/site/json-ld"

export const revalidate = 10

// Static export: one page per product, read from the API at build time.
export async function generateStaticParams() {
  const products = await shop.products({}).catch(() => [])
  return products.map((p) => ({ slug: p.slug }))
}

async function load(slug: string) {
  try {
    return await shop.product(slug, { next: { revalidate: 10 } })
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound()
    return null
  }
}

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const p = await load((await params).slug)
  return p
    ? { title: p.name, description: `${p.name}، ${p.weight_label}، عیار ${p.purity}، ${p.make_label}. قیمت لحظه‌ای و خرید آنلاین از عیار.`, alternates: { canonical: `/shop/${p.slug}` } }
    : {}
}

export default async function ProductPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params
  const product = await load(slug)
  return (
    <>
      {product && (
        <JsonLd data={[
          {
            "@context": "https://schema.org",
            "@type": "Product",
            name: product.name,
            sku: product.slug,
            description: product.description ?? `${product.name}، ${product.weight_label}، عیار ${product.purity}`,
            image: product.images.length ? product.images : undefined,
            brand: product.brand ? { "@type": "Brand", name: product.brand.name } : undefined,
            material: product.metal === "gold" ? "طلا" : "نقره",
            weight: { "@type": "QuantitativeValue", value: product.weight_grams, unitCode: "GRM" },
            offers: product.price !== null ? {
              "@type": "Offer",
              url: abs(`/shop/${product.slug}`),
              price: product.price * 10,   // schema.org needs an ISO currency: toman × 10 = rial
              priceCurrency: "IRR",
              priceValidUntil: new Date(Date.now() + 86_400_000).toISOString().slice(0, 10),
              availability: product.in_stock ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
              seller: { "@id": abs("/#org") },
            } : undefined,
          },
          breadcrumbs([["خانه", "/"], ["فروشگاه", "/shop"], [product.name, `/shop/${product.slug}`]]),
        ]} />
      )}
      <ProductView slug={slug} initial={product} />
    </>
  )
}

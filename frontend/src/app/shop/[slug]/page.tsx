import type { Metadata } from "next"
import { notFound } from "next/navigation"
import { ApiError, shop } from "@/lib/shop"
import { ProductView } from "./product-view"

export const revalidate = 10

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
  return p ? { title: p.name, description: `${p.name}، ${p.weight_label}، عیار ${p.purity}، ${p.make_label}. قیمت لحظه‌ای و خرید آنلاین از عیار.` } : {}
}

export default async function ProductPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params
  const product = await load(slug)
  return <ProductView slug={slug} initial={product} />
}

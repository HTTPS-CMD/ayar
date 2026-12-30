import type { Metadata } from "next"
import Link from "next/link"
import { growth } from "@/lib/growth"
import { PostCard } from "@/components/growth/post-card"
import { JsonLd, breadcrumbs } from "@/components/site/json-ld"
import { toFaDigits } from "@/lib/format"
import { cn } from "@/lib/utils"

export const revalidate = 60

// Static export (GitHub Pages) has no request, so the page can't read query strings.
// It shows the newest posts without the category filter or pagination.
const STATIC = process.env.STATIC_EXPORT === "1"
type Query = { category?: string; page?: string }

export async function generateMetadata({ searchParams }: { searchParams: Promise<Query> }): Promise<Metadata> {
  const { category, page }: Query = STATIC ? {} : await searchParams
  return {
    title: "مجلهٔ عیار: آموزش و تحلیل بازار طلا و نقره",
    description: "راهنمای خرید شمش، عیار نقره و طلا، روش قیمت‌گذاری و تحلیل بازار طلا و نقره از تحریریهٔ عیار.",
    alternates: { canonical: category ? `/mag?category=${category}` : "/mag" },
    robots: page && page !== "1" ? { index: false, follow: true } : undefined,
  }
}

export default async function MagPage({ searchParams }: { searchParams: Promise<Query> }) {
  const { category, page }: Query = STATIC ? {} : await searchParams
  const data = await growth.posts({ category, page: Number(page) || 1 }, { next: { revalidate: 60 } }).catch(() => null)
  const href = (c?: string, p?: number) => {
    const q = new URLSearchParams()
    if (c) q.set("category", c)
    if (p && p > 1) q.set("page", String(p))
    return `/mag${q.size ? `?${q}` : ""}`
  }

  return (
    <div className="wrap pb-6 pt-8 sm:pt-12">
      <JsonLd data={breadcrumbs([["خانه", "/"], ["مجله", "/mag"]])} />
      <h1 className="t-h2">آموزش و تحلیل بازار طلا و نقره</h1>

      {!data ? (
        <p className="mt-8 rounded-xl border border-line bg-card p-8 text-center text-sub">مجله در دسترس نیست. چند لحظهٔ دیگر دوباره امتحان کنید.</p>
      ) : (
        <>
          {!STATIC && data.categories.length > 0 && (
            <nav aria-label="دسته‌ها" className="mb-6 mt-5 flex flex-wrap gap-2">
              {[{ slug: "", name: "همه" }, ...data.categories].map((c) => {
                const on = (category ?? "") === c.slug
                return (
                  <Link key={c.slug} href={href(c.slug || undefined)} aria-current={on ? "page" : undefined}
                    className={cn("h-9 rounded-full border px-4 text-sm font-medium leading-9 transition", on ? "border-gold bg-gold text-on-gold" : "border-line bg-card text-sub hover:border-gold")}>
                    {c.name}
                  </Link>
                )
              })}
            </nav>
          )}
          {data.posts.length === 0 ? (
            <p className="rounded-xl border border-line bg-card p-8 text-center text-sub">هنوز مقاله‌ای در این دسته منتشر نشده است.</p>
          ) : (
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{data.posts.map((p) => <PostCard key={p.slug} p={p} />)}</div>
          )}
          {!STATIC && data.last_page > 1 && (
            <nav aria-label="صفحه‌ها" className="mt-8 flex justify-center gap-2">
              {Array.from({ length: data.last_page }, (_, i) => i + 1).map((n) => (
                <Link key={n} href={href(category, n)} aria-current={n === data.page ? "page" : undefined}
                  className={cn("grid size-10 place-items-center rounded-xl border text-sm font-medium", n === data.page ? "border-gold bg-gold text-on-gold" : "border-line bg-card hover:border-gold")}>
                  {toFaDigits(n)}
                </Link>
              ))}
            </nav>
          )}
        </>
      )}
    </div>
  )
}

import type { Metadata } from "next"
import Image from "next/image"
import Link from "next/link"
import { notFound } from "next/navigation"
import { growth } from "@/lib/growth"
import { ApiError } from "@/lib/shop"
import { jalaliDate, toFaDigits } from "@/lib/format"
import { PostCard } from "@/components/growth/post-card"
import { RelatedPrices } from "@/components/growth/related-prices"
import { JsonLd, SITE, abs, breadcrumbs } from "@/components/site/json-ld"

export const revalidate = 60

// Static export: one page per published post, read from the API at build time.
export async function generateStaticParams() {
  const posts = await growth.sitemapPosts().catch(() => [])
  return posts.map((p) => ({ slug: p.slug }))
}

async function load(slug: string) {
  try {
    return await growth.post(slug, { next: { revalidate: 60 } })
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound()
    throw e
  }
}

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const p = await load((await params).slug)
  const description = p.seo_description ?? p.excerpt
  return {
    title: p.seo_title ?? p.title,
    description,
    alternates: { canonical: `/mag/${p.slug}` },
    openGraph: { type: "article", title: p.title, description, publishedTime: p.published_at, modifiedTime: p.updated_at, images: p.cover ? [p.cover] : undefined },
  }
}

export default async function ArticlePage({ params }: { params: Promise<{ slug: string }> }) {
  const p = await load((await params).slug)
  const url = `/mag/${p.slug}`

  return (
    <article className="wrap pb-6 pt-6 sm:pt-10">
      <JsonLd data={[
        {
          "@context": "https://schema.org",
          "@type": "Article",
          headline: p.title,
          description: p.seo_description ?? p.excerpt,
          datePublished: p.published_at,
          dateModified: p.updated_at,
          inLanguage: "fa-IR",
          mainEntityOfPage: abs(url),
          image: p.cover ?? undefined,
          author: { "@type": "Organization", name: p.author, url: SITE },
          publisher: { "@id": abs("/#org") },
        },
        breadcrumbs([["خانه", "/"], ["مجله", "/mag"], [p.title, url]]),
      ]} />

      <nav aria-label="مسیر" className="mb-4 text-[13px] text-sub">
        <Link href="/mag" className="hover:text-gold-dark">مجله</Link>
        {p.category && <><span className="mx-2 text-mute">/</span><Link href={`/mag?category=${p.category.slug}`} className="hover:text-gold-dark">{p.category.name}</Link></>}
      </nav>

      <header className="max-w-3xl">
        <h1 className="t-h2">{p.title}</h1>
        <p className="mt-3 text-[13px] text-mute">
          {p.author} · <time dateTime={p.published_at}>{jalaliDate(p.published_at, true)}</time> · {toFaDigits(p.reading_minutes)} دقیقه مطالعه
        </p>
      </header>

      {p.cover && (
        <div className="relative mt-6 aspect-[21/9] overflow-hidden rounded-[20px]">
          <Image src={p.cover} alt="" fill priority sizes="100vw" className="object-cover" unoptimized />
        </div>
      )}

      <div className="mt-8 grid gap-10 lg:grid-cols-[1fr_300px] [&>*]:min-w-0">
        <div className="article max-w-3xl" dangerouslySetInnerHTML={{ __html: p.body }} />
        <aside className="space-y-5 lg:sticky lg:top-24 lg:h-fit">
          {p.toc.length > 1 && (
            <nav aria-labelledby="toc-title" className="rounded-xl border border-line bg-card p-4">
              <h2 id="toc-title" className="mb-2 text-sm font-medium">در این مقاله</h2>
              <ol className="space-y-1.5 text-sm">
                {p.toc.map((t) => (
                  <li key={t.id} className={t.level === 3 ? "pr-3" : ""}><a href={`#${t.id}`} className="text-sub hover:text-gold-dark">{t.text}</a></li>
                ))}
              </ol>
            </nav>
          )}
          {p.related_instruments.length > 0 && <RelatedPrices slugs={p.related_instruments} />}
          <div className="rounded-xl bg-sand p-4 text-sm text-sub">
            <b className="block">شمش با قیمت لحظه‌ای</b>
            <span className="mt-1 block leading-7">قیمت هر شمش با نرخ همین لحظه و فرمول شفاف.</span>
            <Link href="/shop" className="mt-3 inline-flex h-10 items-center rounded-xl bg-gold px-4 font-medium text-on-gold hover:bg-gold-light">فروشگاه عیار</Link>
          </div>
        </aside>
      </div>

      {p.related.length > 0 && (
        <section aria-labelledby="related-title" className="mt-14">
          <h2 id="related-title" className="mb-5 text-xl font-semibold">مقاله‌های مرتبط</h2>
          <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{p.related.map((r) => <PostCard key={r.slug} p={r} />)}</div>
        </section>
      )}
    </article>
  )
}

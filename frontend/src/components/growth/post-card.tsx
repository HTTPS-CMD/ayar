import Image from "next/image"
import Link from "next/link"
import type { PostCard as Card } from "@/lib/growth"
import { jalaliDate, toFaDigits } from "@/lib/format"
import { Mountains } from "@/components/site/mountains"

export function PostCard({ p }: { p: Card }) {
  return (
    <Link href={`/mag/${p.slug}`} className="card-base group flex flex-col overflow-hidden">
      <div className="photo-zoom relative aspect-[16/9] overflow-hidden bg-sand">
        {p.cover ? (
          <Image src={p.cover} alt="" fill sizes="(min-width: 1024px) 33vw, 100vw" className="object-cover" unoptimized />
        ) : (
          <Mountains className="absolute inset-0 size-full" />
        )}
        {p.category && <span className="absolute right-3 top-3 rounded-[7px] bg-gold px-2.5 py-1 text-[12px] font-medium text-on-gold">{p.category.name}</span>}
      </div>
      <div className="flex flex-1 flex-col p-5">
        <h3 className="text-[18px] font-medium leading-8">{p.title}</h3>
        <p className="mt-1 line-clamp-3 shrink-0 text-[15px] leading-7 text-sub">{p.excerpt}</p>
        <p className="mt-auto shrink-0 pt-3 text-[13px] text-mute">{jalaliDate(p.published_at, true)} · {toFaDigits(p.reading_minutes)} دقیقه مطالعه</p>
      </div>
    </Link>
  )
}

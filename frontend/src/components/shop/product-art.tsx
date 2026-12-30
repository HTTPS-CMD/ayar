import Image from "next/image"
import type { Product } from "@/lib/shop"
import { cn } from "@/lib/utils"
import { toFaDigits } from "@/lib/format"

type ArtProduct = Pick<Product, "metal" | "weight_grams" | "purity" | "make" | "images" | "name" | "badge">

/** 1000 → "1 KG", 31.1 → "31.1 G": the way a weight is stamped on a bar. */
export function stampWeight(grams: number) {
  return grams >= 1000 ? `${+(grams / 1000).toFixed(2)} KG` : `${+grams.toFixed(2)} G`
}

/** The product photo, or a drawn bar (silver or gold) until real photos are uploaded. */
export function ProductArt({ p, className, large = false }: { p: ArtProduct; className?: string; large?: boolean }) {
  const photo = p.images[0]
  const gold = p.metal === "gold"
  const wide = p.make === "cast"
  return (
    <div className={cn("relative grid place-items-center overflow-hidden bg-[radial-gradient(70%_70%_at_50%_38%,var(--art-a),var(--art-b))]", className)}>
      {photo ? (
        <Image src={photo} alt={p.name} fill sizes={large ? "(min-width: 1024px) 50vw, 100vw" : "(min-width: 1024px) 25vw, 50vw"} className="object-cover" unoptimized />
      ) : p.make === "shot" ? (
        <div aria-hidden="true" className={cn("grid grid-cols-6 gap-1.5", large && "scale-[1.7]")}>
          {Array.from({ length: 24 }, (_, i) => (
            <span
              key={i}
              className={cn("size-3.5 rounded-full shadow-[0_3px_6px_rgba(0,0,0,.35),inset_0_0_0_1px_rgba(255,255,255,.35)]", gold ? "bg-[radial-gradient(circle_at_35%_30%,#FFF1C4,#C38A1E)]" : "bg-[radial-gradient(circle_at_35%_30%,#FDFEFF,#9FAABA)]")}
              style={{ transform: `translate(${(i * 7) % 5}px, ${(i * 3) % 4}px)` }}
            />
          ))}
        </div>
      ) : (
        <div
          aria-hidden="true"
          dir="ltr"
          className={cn(
            "bar-art grid place-items-center rounded-[10px] text-center shadow-[0_18px_30px_-8px_rgba(0,0,0,.5),inset_0_0_0_1px_rgba(255,255,255,.55),inset_0_0_0_5px_rgba(255,255,255,.14)]",
            wide ? "h-[62px] w-[102px] sm:h-[92px] sm:w-[152px]" : "h-[96px] w-[70px] sm:h-[146px] sm:w-[106px]",
            large && (wide ? "!h-40 !w-[260px]" : "!h-[250px] !w-[180px]"),
            gold
              ? "bg-[linear-gradient(135deg,#FFF1C4_0%,#F2C45A_35%,#C38A1E_62%,#F7D985_82%,#D9A43A_100%)] text-[#6B4A0C]"
              : "bg-[linear-gradient(135deg,#FDFEFF_0%,#D9E0E8_35%,#9FAABA_60%,#E9EEF3_80%,#B4BECB_100%)] text-[#3A4658]",
          )}
        >
          <span className={cn("font-bold leading-tight", large ? "text-xl" : "text-[11px] sm:text-[13px]")}>
            <span className="block tracking-[.28em] [margin-right:-.28em]">AYAR</span>
            <span className={cn("mt-1 block font-semibold opacity-80", large ? "text-sm" : "text-[9px] sm:text-[10.5px]")}>{stampWeight(p.weight_grams)} · {p.purity}</span>
          </span>
        </div>
      )}
      {p.badge && <span className="absolute right-3 top-3 rounded-full bg-gold px-2.5 py-1 text-[12px] font-semibold text-on-gold">{p.badge}</span>}
    </div>
  )
}

export function purityLabel(purity: number) {
  return toFaDigits(String(purity)).replace(".", "٫")
}

import Image from "next/image"
import type { Product } from "@/lib/shop"
import { cn } from "@/lib/utils"
import { toFaDigits } from "@/lib/format"

/** The product photo, or a drawn bar (silver or gold) until real photos are uploaded. */
export function ProductArt({ p, className, large = false }: { p: Pick<Product, "metal" | "weight_label" | "purity" | "make" | "images" | "name" | "badge">; className?: string; large?: boolean }) {
  const photo = p.images[0]
  const gold = p.metal === "gold"
  const wide = p.make === "cast"
  return (
    <div className={cn("relative grid place-items-center overflow-hidden bg-[radial-gradient(260px_160px_at_50%_40%,#3A342C,var(--ink))]", className)}>
      {photo ? (
        <Image src={photo} alt={p.name} fill sizes={large ? "(min-width: 1024px) 50vw, 100vw" : "(min-width: 1024px) 25vw, 50vw"} className="object-cover" unoptimized />
      ) : p.make === "shot" ? (
        <div aria-hidden className={cn("grid grid-cols-5 gap-1.5", large && "scale-150")}>
          {Array.from({ length: 20 }, (_, i) => (
            <span key={i} className={cn("size-4 rounded-full shadow-[0_4px_8px_rgba(0,0,0,.5),inset_0_0_0_2px_rgba(255,255,255,.3)]", gold ? "bg-[radial-gradient(circle_at_35%_30%,#FFF1C4,#C38A1E)]" : "bg-[radial-gradient(circle_at_35%_30%,#FDFEFF,#9FAABA)]")} style={{ transform: `translate(${(i * 7) % 5}px, ${(i * 3) % 4}px)` }} />
          ))}
        </div>
      ) : (
        <div
          aria-hidden
          dir="ltr"
          className={cn(
            "grid place-items-center rounded-xl text-center font-black leading-relaxed shadow-[0_18px_30px_rgba(0,0,0,.5),inset_0_0_0_4px_rgba(255,255,255,.3)]",
            wide ? "h-20 w-[124px] sm:h-24 sm:w-[150px]" : "h-[124px] w-[90px] sm:h-[150px] sm:w-[110px]",
            large && (wide ? "h-40 w-[250px] text-lg" : "h-[250px] w-[180px] text-lg"),
            gold
              ? "bg-[linear-gradient(135deg,#FFF1C4_0%,#F2C45A_35%,#C38A1E_62%,#F7D985_82%,#D9A43A_100%)] text-[#6B4A0C]"
              : "bg-[linear-gradient(135deg,#FDFEFF_0%,#D9E0E8_35%,#9FAABA_60%,#E9EEF3_80%,#B4BECB_100%)] text-[#3A4658]",
            large ? "" : "text-[11px] sm:text-[13px]",
          )}
        >
          <span>
            AYAR
            <br />
            {gold ? "GOLD" : "SILVER"} {p.purity}
          </span>
        </div>
      )}
      {p.badge && <span className="absolute right-3 top-3 rounded-[7px] bg-gold px-2.5 py-1 text-[11px] font-bold text-ink">{p.badge}</span>}
    </div>
  )
}

export function purityLabel(purity: number) {
  return toFaDigits(String(purity)).replace(".", "٫")
}

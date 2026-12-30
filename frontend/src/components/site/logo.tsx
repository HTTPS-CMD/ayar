import Link from "next/link"

/** Temporary mark until the final «عیار» SVG logo arrives: the gold tile and the Latin wordmark. */
export function Logo({ tone = "light" }: { tone?: "light" | "dark" }) {
  return (
    <Link href="/" className="group flex items-center gap-3" aria-label="عیار، صفحهٔ اصلی">
      <span className="grid size-10 place-items-center rounded-xl bg-[linear-gradient(160deg,var(--gold-light),var(--gold))] text-[15px] font-bold text-on-gold shadow-[inset_0_1px_0_rgba(255,255,255,.4)] transition-transform duration-300 group-hover:-rotate-6 sm:size-11">عیار</span>
      <span className="max-[359px]:hidden">
        <svg viewBox="0 0 200 40" className={`block h-[15px] w-auto sm:h-[17px] ${tone === "dark" ? "text-white" : "text-ink"}`} aria-hidden="true">
          <g fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="square" strokeLinejoin="miter">
            <path d="M2 38 L22 2 L42 38" />
            <path d="M58 2 L74 20 L90 2 M74 20 L74 38" />
            <path d="M106 38 L126 2 L146 38" />
            <path d="M164 38 V2 H180 a9 9 0 0 1 0 18 H164 M178 20 L194 38" />
          </g>
        </svg>
        <span className={`mt-1 hidden text-[10.5px] leading-none sm:block ${tone === "dark" ? "text-[#A8A49B]" : "text-mute"}`}>شرکت زر سیم عیار دماوند (سهامی خاص)</span>
      </span>
    </Link>
  )
}

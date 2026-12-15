import Link from "next/link"

/** Temporary mark until the final «عیار» SVG logo arrives. */
export function Logo({ subtitle = true }: { subtitle?: boolean }) {
  return (
    <Link href="/" className="flex items-center gap-3" aria-label="عیار — صفحهٔ اصلی">
      <span className="grid size-10 place-items-center rounded-xl bg-[linear-gradient(150deg,var(--gold-light),var(--gold)_55%,var(--gold-dark))] text-base font-black text-ink shadow-[0_6px_18px_rgba(232,176,70,.25)] sm:size-[46px] sm:text-[19px]">
        عیار
      </span>
      <span>
        <svg viewBox="0 0 200 40" className="block h-[18px] w-auto text-white sm:h-[22px]" aria-hidden="true">
          <g fill="none" stroke="currentColor" strokeWidth="3.2" strokeLinecap="square" strokeLinejoin="miter">
            <path d="M2 38 L22 2 L42 38" />
            <path d="M58 2 L74 20 L90 2 M74 20 L74 38" />
            <path d="M106 38 L126 2 L146 38" />
            <path d="M164 38 V2 H180 a9 9 0 0 1 0 18 H164 M178 20 L194 38" />
          </g>
        </svg>
        {subtitle && <small className="mt-1.5 hidden whitespace-nowrap text-[11px] text-mute sm:block">شرکت زر سیم عیار دماوند (سهامی خاص)</small>}
      </span>
    </Link>
  )
}

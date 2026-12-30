/** Small round marks for the ticker: a flag for each currency, a struck disc for metals and coins. */

type Mark = { kind: "flag"; flag: keyof typeof FLAGS } | { kind: "disc"; text: string; tone: "gold" | "silver" | "teal" | "violet" | "slate" }

const MARKS: Record<string, Mark> = {
  "silver-999-9": { kind: "disc", text: "Ag", tone: "silver" },
  "xag-usd": { kind: "disc", text: "Ag", tone: "silver" },
  "gold-18": { kind: "disc", text: "18", tone: "gold" },
  "gold-24": { kind: "disc", text: "24", tone: "gold" },
  "xau-usd": { kind: "disc", text: "Au", tone: "gold" },
  "gold-silver-ratio": { kind: "disc", text: "÷", tone: "slate" },
  "coin-emami": { kind: "disc", text: "ام", tone: "gold" },
  "coin-bahar": { kind: "disc", text: "ب", tone: "gold" },
  "coin-nim": { kind: "disc", text: "½", tone: "gold" },
  "coin-rob": { kind: "disc", text: "¼", tone: "gold" },
  "coin-gerami": { kind: "disc", text: "۱g", tone: "gold" },
  "parsian-200": { kind: "disc", text: "پ", tone: "gold" },
  "parsian-500": { kind: "disc", text: "پ", tone: "gold" },
  usd: { kind: "flag", flag: "us" },
  euro: { kind: "flag", flag: "eu" },
  gbp: { kind: "flag", flag: "gb" },
  aed: { kind: "flag", flag: "ae" },
  try: { kind: "flag", flag: "tr" },
  cny: { kind: "flag", flag: "cn" },
  usdt: { kind: "disc", text: "₮", tone: "teal" },
  btc: { kind: "disc", text: "₿", tone: "gold" },
  eth: { kind: "disc", text: "Ξ", tone: "slate" },
}

const TONES = {
  gold: "linear-gradient(145deg,#F6D27A,#C38A1E)",
  silver: "linear-gradient(145deg,#F1F1EE,#9A9C9F)",
  teal: "linear-gradient(145deg,#5ED3B4,#1F8F72)",
  violet: "linear-gradient(145deg,#A9B4FF,#5866C9)",
  slate: "linear-gradient(145deg,#C9CED6,#6B7380)",
}

// 24×24 drawings, clipped to a circle by the wrapper.
const FLAGS = {
  us: (
    <>
      {Array.from({ length: 7 }, (_, i) => <rect key={i} y={i * 3.43} width="24" height="1.72" fill="#B22234" />)}
      <rect width="11" height="12" fill="#3C3B6E" />
      {[2, 5, 8].map((x) => [2.5, 6, 9.5].map((y) => <circle key={`${x}-${y}`} cx={x + 0.5} cy={y} r=".7" fill="#fff" />))}
    </>
  ),
  eu: (
    <>
      <rect width="24" height="24" fill="#003399" />
      {Array.from({ length: 12 }, (_, i) => {
        const a = (i / 12) * Math.PI * 2
        return <circle key={i} cx={(12 + 6.5 * Math.cos(a)).toFixed(2)} cy={(12 + 6.5 * Math.sin(a)).toFixed(2)} r="1" fill="#FFCC00" />
      })}
    </>
  ),
  gb: (
    <>
      <rect width="24" height="24" fill="#012169" />
      <path d="M0 0 24 24M24 0 0 24" stroke="#fff" strokeWidth="5" />
      <path d="M0 0 24 24M24 0 0 24" stroke="#C8102E" strokeWidth="1.6" />
      <path d="M12 0v24M0 12h24" stroke="#fff" strokeWidth="7" />
      <path d="M12 0v24M0 12h24" stroke="#C8102E" strokeWidth="4" />
    </>
  ),
  ae: (
    <>
      <rect width="24" height="8" fill="#00732F" />
      <rect y="8" width="24" height="8" fill="#fff" />
      <rect y="16" width="24" height="8" fill="#000" />
      <rect width="7" height="24" fill="#FF0000" />
    </>
  ),
  tr: (
    <>
      <rect width="24" height="24" fill="#E30A17" />
      <circle cx="10" cy="12" r="6" fill="#fff" />
      <circle cx="11.5" cy="12" r="4.8" fill="#E30A17" />
      <path d="m17.6 12-3.1 1 1.9-2.6v3.2l-1.9-2.6z" fill="#fff" />
    </>
  ),
  cn: (
    <>
      <rect width="24" height="24" fill="#EE1C25" />
      <path d="m8 4.5 1.3 4h4.2l-3.4 2.5 1.3 4L8 12.5 4.6 15l1.3-4L2.5 8.5h4.2z" fill="#FFFF00" />
    </>
  ),
}

export function TickerBadge({ slug }: { slug: string }) {
  const m = MARKS[slug] ?? ({ kind: "disc", text: "•", tone: "slate" } as Mark)
  if (m.kind === "flag") {
    return (
      <span aria-hidden className="size-5 shrink-0 overflow-hidden rounded-full ring-1 ring-white/15">
        <svg viewBox="0 0 24 24" className="size-full" preserveAspectRatio="xMidYMid slice">
          <rect width="24" height="24" fill="#fff" />
          {FLAGS[m.flag]}
        </svg>
      </span>
    )
  }
  return (
    <span
      aria-hidden
      className="grid size-5 shrink-0 place-items-center rounded-full text-[9.5px] font-bold leading-none text-[#1C1A17] ring-1 ring-black/20 [box-shadow:inset_0_1px_0_rgba(255,255,255,.5)]"
      style={{ background: TONES[m.tone] }}
    >
      {m.text}
    </span>
  )
}

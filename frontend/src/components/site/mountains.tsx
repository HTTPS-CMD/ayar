/** The Damavand ridge behind the hero and the sell band, drawn in the theme's own greys. */
export function Mountains({ className }: { className?: string }) {
  return (
    <svg viewBox="0 0 1440 500" preserveAspectRatio="xMidYMax slice" className={className} aria-hidden="true">
      <path d="M0 500 L0 380 L140 330 L260 360 L380 290 L470 320 L560 240 L640 180 L700 120 L720 100 L745 118 L800 170 L880 230 L960 260 L1050 300 L1160 270 L1280 330 L1440 300 L1440 500Z" fill="var(--mt-1)" className="season-mt-1" />
      <path d="M700 120 L720 100 L745 118 L770 140 L752 146 L738 132 L726 150 L712 138 L698 150 L686 140Z" fill="var(--mt-2)" className="season-mt-cap" />
      <g fill="none" stroke="var(--mt-2)" strokeWidth="1.2">
        <path d="M720 100 L690 210 L660 300" /><path d="M720 100 L750 200 L790 290" /><path d="M640 180 L610 280" /><path d="M800 170 L840 260" />
        <path d="M380 290 L360 370" /><path d="M1160 270 L1140 350" /><path d="M560 240 L530 330" /><path d="M880 230 L910 320" />
      </g>
      <path d="M0 500 L0 430 L200 400 L330 420 L470 380 L600 410 L760 370 L900 405 L1040 380 L1200 415 L1330 395 L1440 410 L1440 500Z" fill="var(--mt-3)" className="season-mt-3" />
    </svg>
  )
}

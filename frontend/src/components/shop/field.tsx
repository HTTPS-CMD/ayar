import { cn } from "@/lib/utils"

/** Label + input + error, accessible. */
export function Field({ label, error, hint, className, children, id }: { label: string; error?: string; hint?: string; className?: string; children: React.ReactElement; id: string }) {
  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1.5 block text-sm font-medium">{label}</label>
      {children}
      {error ? <p id={`${id}-error`} role="alert" className="mt-1 text-[12.5px] font-medium text-down">{error}</p> : hint && <p className="mt-1 text-[12px] text-mute">{hint}</p>}
    </div>
  )
}

export const inputClass = (invalid?: boolean) =>
  cn("h-12 w-full rounded-lg border bg-card px-3.5 text-base outline-none transition-[border-color,box-shadow] placeholder:text-mute focus:border-gold focus:ring-2 focus:ring-gold/25", invalid ? "border-down" : "border-line")

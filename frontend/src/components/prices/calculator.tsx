"use client"

import { useEffect, useState } from "react"
import { useForm, useWatch } from "react-hook-form"
import { zodResolver } from "@hookform/resolvers/zod"
import { z } from "zod"
import { useQuery } from "@tanstack/react-query"
import { api } from "@/lib/api"
import { formatPrice } from "@/lib/format"
import { Segmented } from "./segmented"

const SILVER = [
  { value: "silver-999-9", label: "۹۹۹٫۹" },
  { value: "silver-995", label: "۹۹۵" },
  { value: "silver-990", label: "۹۹۰" },
  { value: "silver-925", label: "۹۲۵" },
]
const GOLD = [
  { value: "gold-24", label: "۲۴ عیار" },
  { value: "gold-18", label: "۱۸ عیار" },
]
const WEIGHTS = [
  { value: "10", label: "۱۰ گرم" },
  { value: "31.1035", label: "۱ اونس" },
  { value: "100", label: "۱۰۰ گرم" },
  { value: "250", label: "۲۵۰ گرم" },
  { value: "1000", label: "۱ کیلو" },
]

const schema = z.object({
  grams: z.coerce.number({ message: "وزن را به عدد وارد کنید" }).positive("وزن باید بیشتر از صفر باشد").max(1_000_000, "وزن خیلی زیاد است"),
})

/** Value of metal at the live rate. The server computes the number (GET /calculator). */
export function Calculator() {
  const [metal, setMetal] = useState<"silver" | "gold">("silver")
  const [slug, setSlug] = useState("silver-999-9")
  const { register, setValue, control, formState: { errors } } = useForm<z.input<typeof schema>, unknown, z.output<typeof schema>>({
    resolver: zodResolver(schema),
    mode: "onChange",
    defaultValues: { grams: 100 },
  })
  const raw = useWatch({ control, name: "grams" })
  const parsed = schema.safeParse({ grams: typeof raw === "string" ? raw.replace(/[۰-۹]/g, (d) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(d))) : raw })
  const grams = useDebounced(parsed.success ? parsed.data.grams : null, 300)

  const { data, isFetching, isError } = useQuery({
    queryKey: ["calc", slug, grams],
    queryFn: () => api.calculate(slug, grams!),
    enabled: grams !== null,
    placeholderData: (prev) => prev,
    refetchInterval: 30_000,
  })

  const purities = metal === "silver" ? SILVER : GOLD

  return (
    <form className="rounded-[22px] border border-line bg-white p-5 sm:p-[22px]" onSubmit={(e) => e.preventDefault()} aria-labelledby="calc-title">
      <h3 id="calc-title" className="font-bold">ماشین‌حساب ارزش طلا و نقره</h3>

      <Field label="فلز">
        <Segmented label="فلز" tone="chips" value={metal} onChange={(m) => { setMetal(m); setSlug(m === "silver" ? "silver-999-9" : "gold-18") }}
          options={[{ value: "silver", label: "نقره" }, { value: "gold", label: "طلا" }]} />
      </Field>
      <Field label="عیار">
        <Segmented label="عیار" tone="chips" value={slug} onChange={setSlug} options={purities} />
      </Field>
      <Field label="وزن آماده">
        <Segmented label="وزن آماده" tone="chips" value={String(raw)} onChange={(w) => setValue("grams", w, { shouldValidate: true })} options={WEIGHTS} />
      </Field>

      <label htmlFor="calc-grams" className="mb-1.5 mt-3.5 block text-[13px] font-semibold text-sub">وزن دلخواه (گرم)</label>
      <div className="flex h-12 items-center justify-between rounded-xl border border-line bg-[#FCFBF8] px-3.5 focus-within:border-gold-dark">
        <input
          id="calc-grams"
          inputMode="decimal"
          autoComplete="off"
          dir="ltr"
          className="num w-full bg-transparent text-left font-semibold outline-none"
          aria-invalid={!!errors.grams}
          aria-describedby={errors.grams ? "calc-error" : undefined}
          {...register("grams")}
        />
        <span className="mr-2 text-[13px] text-sub">گرم</span>
      </div>
      {errors.grams && <p id="calc-error" className="mt-1.5 text-[13px] text-down">{errors.grams.message}</p>}

      <div className="mt-[18px] rounded-2xl border-r-4 border-gold bg-ink p-[18px] text-white" aria-live="polite" aria-busy={isFetching}>
        <span className="text-[13px] text-[#A89F8F]">ارزش تقریبی فلز با نرخ همین لحظه</span>
        <b className="mt-1 block text-[26px] font-black sm:text-[30px]">
          {data && grams !== null ? <span className="num">{formatPrice(data.value)}</span> : "—"}{" "}
          <small className="text-sm font-medium text-[#A89F8F]">تومان</small>
        </b>
        <small className="text-[12.5px] text-[#A89F8F]">
          {isError ? "قیمت در دسترس نیست؛ دوباره تلاش می‌شود." : data ? (
            <>نرخ هر گرم <span className="num">{formatPrice(data.rate)}</span> · ≈ <span className="num">{data.fine_ounces}</span> اونس خالص{data.global_usd !== null && <> · ارزش جهانی ≈ <span className="num">{formatPrice(data.global_usd)}$</span></>}</>
          ) : " "}
        </small>
      </div>
      <p className="mt-3 text-xs leading-6 text-mute">این عدد ارزش فلز خام است؛ اجرت ساخت شمش و هزینهٔ عیارسنجی جداست.</p>
    </form>
  )
}

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div>
      <div className="mb-1.5 mt-3.5 text-[13px] font-semibold text-sub" aria-hidden="true">{label}</div>
      {children}
    </div>
  )
}

function useDebounced<T>(value: T, ms: number): T {
  const [v, setV] = useState(value)
  useEffect(() => {
    const id = setTimeout(() => setV(value), ms)
    return () => clearTimeout(id)
  }, [value, ms])
  return v
}

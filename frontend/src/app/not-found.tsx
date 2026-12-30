import Link from "next/link"

export default function NotFound() {
  return (
    <div className="wrap py-24 text-center">
      <h1 className="text-2xl font-semibold">این صفحه پیدا نشد</h1>
      <p className="mt-3 text-sub">شاید آدرس اشتباه است یا صفحه هنوز ساخته نشده.</p>
      <Link href="/" className="mt-6 inline-flex h-[46px] items-center rounded-xl bg-gold px-[22px] text-sm font-medium text-on-gold">بازگشت به خانه</Link>
    </div>
  )
}

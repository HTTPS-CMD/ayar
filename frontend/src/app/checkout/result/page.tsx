"use client"

import Link from "next/link"
import { useSearchParams } from "next/navigation"
import { Suspense, useEffect } from "react"
import { CheckCircle2, Hourglass, XCircle } from "lucide-react"
import { useCart } from "@/lib/session"
import { toFaDigits } from "@/lib/format"

function Result() {
  const params = useSearchParams()
  const status = params.get("status")
  const order = params.get("order")
  const paid = status === "paid"
  const review = status === "review"

  useEffect(() => {
    if (paid) useCart.getState().clear()
  }, [paid])

  return (
    <div className="mx-auto max-w-lg rounded-[20px] border border-line bg-card p-8 text-center">
      {paid ? <CheckCircle2 className="mx-auto size-14 text-up" /> : review ? <Hourglass className="mx-auto size-14 text-gold-dark" /> : <XCircle className="mx-auto size-14 text-down" />}
      <h1 className="mt-4 text-[22px] font-semibold">{paid ? "پرداخت موفق بود" : review ? "پرداخت در حال بررسی است" : "پرداخت انجام نشد"}</h1>
      {order && <p className="mt-2 text-sm text-sub">شمارهٔ سفارش: <b className="num text-foreground" dir="ltr">{order}</b></p>}
      <p className="mt-3 text-sm leading-7 text-sub">
        {review
          ? "پاسخ بانک هنوز به ما نرسیده است. سفارش و موجودی برای شما نگه داشته شده و همکاران ما پرداخت را بررسی می‌کنند و با شما تماس می‌گیرند."
          : paid
          ? "سفارش شما ثبت شد و پیامک تأیید برایتان ارسال می‌شود. فاکتور رسمی در حساب کاربری شما در دسترس است."
          : status === "unknown"
            ? "این پرداخت پیدا نشد. اگر مبلغی از حساب شما کم شده، طی ۷۲ ساعت به حسابتان برمی‌گردد."
            : "اگر مبلغی از حساب شما کم شده، طی ۷۲ ساعت به حسابتان برمی‌گردد. می‌توانید دوباره خرید کنید."}
      </p>
      <div className="mt-6 flex flex-wrap justify-center gap-3">
        {paid && order ? (
          <Link href={`/account/orders/${order}`} className="inline-flex h-[46px] items-center rounded-xl bg-gold px-6 text-sm font-medium text-on-gold hover:bg-gold-light">مشاهدهٔ سفارش</Link>
        ) : (
          <Link href="/cart" className="inline-flex h-[46px] items-center rounded-xl bg-gold px-6 text-sm font-medium text-on-gold hover:bg-gold-light">بازگشت به سبد</Link>
        )}
        <a href="tel:09120760857" className="inline-flex h-[46px] items-center rounded-xl border border-line px-6 text-sm font-medium">پشتیبانی: {toFaDigits("0912-076-0857")}</a>
      </div>
    </div>
  )
}

export default function ResultPage() {
  return (
    <div className="wrap pb-6 pt-10 sm:pt-16">
      <Suspense><Result /></Suspense>
    </div>
  )
}

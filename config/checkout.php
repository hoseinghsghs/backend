<?php

return [
    // مدت نگهداری رزرو موجودی سفارش پرداخت‌نشده
    'reservation_minutes' => max(1, (int) env('CHECKOUT_RESERVATION_MINUTES', 15)),

    // مبلغ ثابت ارسال به تومان؛ تا زمان تعیین تعرفه کسب‌وکار صفر می‌ماند.
    'shipping_fee' => max(0, (int) env('SHIPPING_FEE_TOMAN', 0)),
];

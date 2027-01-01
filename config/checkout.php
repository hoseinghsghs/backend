<?php

return [
    // زمان نگهداری رزرو موجودی برای سفارش پرداخت‌نشده
    'reservation_minutes' => max(1, (int) env('CHECKOUT_RESERVATION_MINUTES', 15)),
];

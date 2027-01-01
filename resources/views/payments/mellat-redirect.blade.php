<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>انتقال به درگاه پرداخت</title></head>
<body>
<main>
<p>در حال انتقال امن به درگاه پرداخت بانک ملت...</p>
<form id="mellat-payment-form" method="post" action="{{ $startPayUrl }}">
<input type="hidden" name="RefId" value="{{ $token }}">
<noscript><button type="submit">ادامه به درگاه پرداخت</button></noscript>
</form>
</main>
<script>document.getElementById('mellat-payment-form').submit();</script>
</body></html>

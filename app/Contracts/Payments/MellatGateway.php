<?php
namespace App\Contracts\Payments;
interface MellatGateway {
    public function requestPayment(int $amountInRials, int $orderId, string $callbackUrl): string;
    public function verifyPayment(int $orderId, int $saleOrderId, int $saleReferenceId): string;
    public function settlePayment(int $orderId, int $saleOrderId, int $saleReferenceId): string;
    public function startPayUrl(): string;
}

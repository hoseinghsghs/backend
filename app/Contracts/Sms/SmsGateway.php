<?php
namespace App\Contracts\Sms;
interface SmsGateway { public function sendOtp(string $recipient, string $code): void; }

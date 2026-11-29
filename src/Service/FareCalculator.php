<?php

namespace App\Service;

use App\Entity\Flight;

// Tính giá vé: giá chuyến bay, hạng ghế (theo hàng), thuế phí và hành lý.
// Controller chỉ cần khai báo "tôi cần FareCalculator", Symfony tự tạo và đưa vào (autowiring).
final class FareCalculator
{
    public const BUSINESS_ROWS = 3;      // hàng 1 đến 3 là hạng thương gia
    public const BUSINESS_MULTIPLIER = 2.2;
    public const TAX_RATE = 0.10;        // thuế và phí 10%
    public const BAGGAGE = [0 => 0, 20 => 150000, 30 => 250000]; // kg => phí (đồng)

    public function isBusiness(string $seat): bool
    {
        return (int) $seat > 0 && (int) $seat <= self::BUSINESS_ROWS;
    }

    /** @return array{fare:int, tax:int, baggage:int, total:int} */
    public function breakdown(Flight $flight, ?string $seat, int $baggageKg): array
    {
        $fare = (int) round($flight->getPrice() * ($seat && $this->isBusiness($seat) ? self::BUSINESS_MULTIPLIER : 1));
        $tax = (int) round($fare * self::TAX_RATE);
        $baggage = self::BAGGAGE[$baggageKg] ?? 0;

        return ['fare' => $fare, 'tax' => $tax, 'baggage' => $baggage, 'total' => $fare + $tax + $baggage];
    }
}

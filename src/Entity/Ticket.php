<?php

namespace App\Entity;

use App\Repository\TicketRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// Một vé máy bay: chuyến bay + hành khách + ghế + hành lý. Mỗi vé một hành khách, một ghế.
#[ORM\Entity(repositoryClass: TicketRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_flight_seat', columns: ['flight_id', 'seat'])]
// Thông báo lỗi là mã dịch (xem translations/validators.vi.yaml và validators.en.yaml), Validator tự dịch theo ngôn ngữ
#[UniqueEntity(fields: ['flight', 'seat'], message: 'ticket.seat.taken', errorPath: 'seat')]
class Ticket
{
    // Giá trị là mã dịch (messages.*.yaml, mục baggage), template và form tự dịch khi hiển thị
    public const BAGGAGE_OPTIONS = [0 => 'baggage.0', 20 => 'baggage.20', 30 => 'baggage.30'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Flight $flight = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'ticket.name.required')]
    #[Assert\Length(max: 100)]
    private ?string $passengerName = null;

    // Số ghế, ví dụ "12A"
    #[ORM\Column(length: 4)]
    #[Assert\NotBlank(message: 'ticket.seat.required')]
    #[Assert\Regex(pattern: '/^\d{1,2}[A-F]$/', message: 'ticket.seat.invalid')]
    private ?string $seat = null;

    #[ORM\Column]
    private int $baggageKg = 0;

    // Tổng tiền, do FareCalculator tính lúc lưu vé
    #[ORM\Column]
    private int $totalPrice = 0;

    // Mã đặt chỗ (PNR), ví dụ "K7Q2ZM"
    #[ORM\Column(length: 6, unique: true)]
    private string $code;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $owner = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getFlight(): ?Flight { return $this->flight; }
    public function setFlight(?Flight $flight): static { $this->flight = $flight; return $this; }

    public function getPassengerName(): ?string { return $this->passengerName; }
    public function setPassengerName(?string $name): static { $this->passengerName = $name; return $this; }

    public function getSeat(): ?string { return $this->seat; }
    public function setSeat(?string $seat): static { $this->seat = $seat ? strtoupper($seat) : $seat; return $this; }

    public function getBaggageKg(): int { return $this->baggageKg; }
    public function setBaggageKg(int $kg): static { $this->baggageKg = $kg; return $this; }

    public function getTotalPrice(): int { return $this->totalPrice; }
    public function setTotalPrice(int $total): static { $this->totalPrice = $total; return $this; }

    public function getOwner(): ?User { return $this->owner; }
    public function setOwner(?User $owner): static { $this->owner = $owner; return $this; }

    public function isBusiness(): bool
    {
        return (int) $this->seat > 0 && (int) $this->seat <= \App\Service\FareCalculator::BUSINESS_ROWS;
    }

    public function getCabinLabel(): string
    {
        // Trả về mã dịch; template dịch bằng |trans
        return $this->isBusiness() ? 'cabin.business' : 'cabin.economy';
    }
}

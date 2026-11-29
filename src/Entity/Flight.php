<?php

namespace App\Entity;

use App\Repository\FlightRepository;
use Doctrine\ORM\Mapping as ORM;

// Một chuyến bay. Hãng và tên sân bay trong dữ liệu mẫu là tên tự đặt.
#[ORM\Entity(repositoryClass: FlightRepository::class)]
class Flight
{
    // Mã sân bay => tên thành phố
    public const AIRPORTS = [
        'SGN' => 'TP. Hồ Chí Minh',
        'HAN' => 'Hà Nội',
        'DAD' => 'Đà Nẵng',
        'PQC' => 'Phú Quốc',
        'CXR' => 'Nha Trang',
        'DLI' => 'Đà Lạt',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8)]
    private string $flightNumber = '';

    #[ORM\Column(length: 60)]
    private string $airline = '';

    #[ORM\Column(length: 3)]
    private string $origin = 'SGN';

    #[ORM\Column(length: 3)]
    private string $destination = 'HAN';

    #[ORM\Column]
    private ?\DateTimeImmutable $departureAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $arrivalAt = null;

    // Giá vé phổ thông cơ bản (đồng)
    #[ORM\Column]
    private int $price = 1000000;

    #[ORM\Column(length: 12)]
    private string $aircraft = 'A321';

    #[ORM\Column(length: 4)]
    private string $gate = 'A1';

    public function getId(): ?int { return $this->id; }
    public function getFlightNumber(): string { return $this->flightNumber; }
    public function setFlightNumber(string $v): static { $this->flightNumber = $v; return $this; }
    public function getAirline(): string { return $this->airline; }
    public function setAirline(string $v): static { $this->airline = $v; return $this; }
    public function getOrigin(): string { return $this->origin; }
    public function setOrigin(string $v): static { $this->origin = $v; return $this; }
    public function getDestination(): string { return $this->destination; }
    public function setDestination(string $v): static { $this->destination = $v; return $this; }
    public function getDepartureAt(): ?\DateTimeImmutable { return $this->departureAt; }
    public function setDepartureAt(\DateTimeImmutable $v): static { $this->departureAt = $v; return $this; }
    public function getArrivalAt(): ?\DateTimeImmutable { return $this->arrivalAt; }
    public function setArrivalAt(\DateTimeImmutable $v): static { $this->arrivalAt = $v; return $this; }
    public function getPrice(): int { return $this->price; }
    public function setPrice(int $v): static { $this->price = $v; return $this; }
    public function getAircraft(): string { return $this->aircraft; }
    public function setAircraft(string $v): static { $this->aircraft = $v; return $this; }
    public function getGate(): string { return $this->gate; }
    public function setGate(string $v): static { $this->gate = $v; return $this; }

    public function getOriginCity(): string { return self::AIRPORTS[$this->origin] ?? $this->origin; }
    public function getDestinationCity(): string { return self::AIRPORTS[$this->destination] ?? $this->destination; }

    public function getDurationMinutes(): int
    {
        return (int) (($this->arrivalAt->getTimestamp() - $this->departureAt->getTimestamp()) / 60);
    }

    public function getDurationLabel(): string
    {
        $m = $this->getDurationMinutes();

        return intdiv($m, 60).'h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT).'m';
    }
}

<?php

namespace App\DataFixtures;

use App\Entity\Flight;
use App\Entity\Ticket;
use App\Entity\User;
use App\Service\FareCalculator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Dữ liệu mẫu chỉ dùng cho demo trên máy local. Tên hãng bay là tên tự đặt, không phải hãng có thật.
class AppFixtures extends Fixture
{
    private const AIRLINES = [['SA', 'Sen Air'], ['MB', 'Mây Bay'], ['LH', 'Lạc Hồng Air']];
    private const TIMES = ['06:15', '11:40', '17:30', '20:45'];
    // [đi, đến, số phút bay, giá cơ bản]
    private const ROUTES = [
        ['SGN', 'HAN', 125, 1650000], ['HAN', 'SGN', 125, 1650000],
        ['SGN', 'DAD', 80, 1100000], ['DAD', 'SGN', 80, 1100000],
        ['SGN', 'PQC', 60, 850000], ['PQC', 'SGN', 60, 850000],
        ['HAN', 'DAD', 80, 990000], ['SGN', 'CXR', 65, 790000],
        ['SGN', 'DLI', 55, 720000], ['HAN', 'PQC', 135, 1850000],
    ];

    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private FareCalculator $fares,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = $this->makeUser($manager, 'admin@demo.test', 'Quản trị viên', ['ROLE_ADMIN']);
        $an = $this->makeUser($manager, 'an@demo.test', 'Nguyễn Văn An', []);
        $binh = $this->makeUser($manager, 'binh@demo.test', 'Trần Thị Bình', []);

        $flights = [];
        $n = 100;
        foreach (range(0, 74) as $day) {
            foreach (self::ROUTES as $r => [$from, $to, $minutes, $price]) {
                foreach (self::TIMES as $t => $time) {
                    [$code, $airline] = self::AIRLINES[($r + $t) % 3];
                    $dep = (new \DateTimeImmutable("today +$day days"))->modify($time);
                    // Giá thay đổi nhẹ theo giờ bay: sáng sớm và khuya rẻ hơn
                    $factor = [0.9, 1.0, 1.15, 0.95][$t];
                    $flight = (new Flight())
                        ->setFlightNumber($code.($n++))
                        ->setAirline($airline)
                        ->setOrigin($from)->setDestination($to)
                        ->setDepartureAt($dep)->setArrivalAt($dep->modify("+$minutes minutes"))
                        ->setPrice((int) (round($price * $factor / 10000) * 10000))
                        ->setAircraft(['A321', 'A320', 'B787'][($r + $t) % 3])
                        ->setGate(chr(65 + ($r + $t) % 4).(1 + ($n % 9)));
                    $manager->persist($flight);
                    $flights[$day][$from.$to][$t] = $flight;
                }
            }
        }

        $this->makeTicket($manager, $flights[1]['SGNHAN'][1], 'NGUYEN VAN AN', '12A', 20, $an);
        $this->makeTicket($manager, $flights[2]['SGNPQC'][0], 'NGUYEN VAN AN', '2C', 0, $an);
        $this->makeTicket($manager, $flights[1]['SGNHAN'][1], 'TRAN THI BINH', '12B', 30, $binh);
        $this->makeTicket($manager, $flights[3]['HANDAD'][2], 'QUAN TRI VIEN', '7F', 0, $admin);

        $manager->flush();
    }

    private function makeUser(ObjectManager $manager, string $email, string $name, array $roles): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setName($name);
        $user->setRoles($roles);
        $user->setPassword($this->hasher->hashPassword($user, 'demo1234'));
        $manager->persist($user);

        return $user;
    }

    private function makeTicket(ObjectManager $manager, Flight $flight, string $passenger, string $seat, int $baggage, User $owner): void
    {
        $ticket = (new Ticket())->setFlight($flight)->setPassengerName($passenger)->setSeat($seat)->setBaggageKg($baggage)->setOwner($owner);
        $ticket->setTotalPrice($this->fares->breakdown($flight, $seat, $baggage)['total']);
        $manager->persist($ticket);
    }
}

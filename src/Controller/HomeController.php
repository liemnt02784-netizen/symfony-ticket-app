<?php

namespace App\Controller;

use App\Entity\Flight;
use App\Repository\FlightRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Trang chủ công khai: tìm chuyến bay. Đặt vé mới cần đăng nhập.
final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(Request $request, FlightRepository $flights): Response
    {
        $from = $request->query->getString('from');
        $to = $request->query->getString('to');
        $date = $request->query->getString('date');

        $day = null;
        if ($date) {
            try {
                $day = new \DateTimeImmutable($date);
            } catch (\Exception) {
                $day = null;
            }
        }

        return $this->render('home/index.html.twig', [
            'flights' => $flights->search($from ?: null, $to ?: null, $day),
            'airports' => Flight::AIRPORTS,
            'filters' => ['from' => $from, 'to' => $to, 'date' => $date],
        ]);
    }
}

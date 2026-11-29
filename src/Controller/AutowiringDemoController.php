<?php

namespace App\Controller;

use App\Entity\Flight;
use App\Service\FareCalculator;
use App\Service\TicketNumberGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AutowiringDemoController extends AbstractController
{
    // Hai tham số dưới đây không có dòng "new" nào: Symfony đọc kiểu rồi tự tạo và đưa vào (autowiring).
    #[Route('/demo/autowiring', name: 'app_demo_autowiring')]
    public function index(TicketNumberGenerator $generator, FareCalculator $fares): Response
    {
        $code = $generator->next();

        // Chuyến bay mẫu (không lưu CSDL) để cho thấy FareCalculator tính giá
        $sample = (new Flight())->setPrice(1650000);

        return $this->render('demo/autowiring.html.twig', [
            'ticket_code' => $code,
            'economy' => $fares->breakdown($sample, '12A', 20),
            'business' => $fares->breakdown($sample, '2C', 20),
        ]);
    }
}

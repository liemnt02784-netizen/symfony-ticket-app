<?php

namespace App\Controller;

use App\Entity\Ticket;
use App\Form\TicketType;
use App\Repository\FlightRepository;
use App\Repository\TicketRepository;
use App\Service\FareCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/ticket')]
final class TicketController extends AbstractController
{
    #[Route(name: 'app_ticket_index', methods: ['GET'])]
    public function index(TicketRepository $repository): Response
    {
        return $this->render('ticket/index.html.twig', [
            'tickets' => $repository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_ticket_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, FlightRepository $flights, TicketRepository $tickets, FareCalculator $fares, TranslatorInterface $translator): Response
    {
        // Từ trang chủ bấm "Chọn" ở một chuyến: /ticket/new?flight=12
        $flight = $flights->find($request->query->getInt('flight'));
        if (!$flight) {
            return $this->redirectToRoute('app_home');
        }

        $ticket = (new Ticket())->setFlight($flight);
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticket->setOwner($this->getUser());
            $ticket->setTotalPrice($fares->breakdown($flight, $ticket->getSeat(), $ticket->getBaggageKg())['total']);
            $entityManager->persist($ticket);
            $entityManager->flush();
            $this->addFlash('success', $translator->trans('flash.booked', ['%code%' => $ticket->getCode()]));

            return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ticket/new.html.twig', [
            'ticket' => $ticket,
            'flight' => $flight,
            'form' => $form,
            'taken' => $tickets->takenSeats($flight, $ticket),
            'fare' => $this->fareConfig($flight),
        ]);
    }

    #[Route('/{id}', name: 'app_ticket_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Ticket $ticket, FareCalculator $fares): Response
    {
        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
            'bill' => $fares->breakdown($ticket->getFlight(), $ticket->getSeat(), $ticket->getBaggageKg()),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_ticket_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('TICKET_EDIT', 'ticket')]
    public function edit(Request $request, Ticket $ticket, EntityManagerInterface $entityManager, TicketRepository $tickets, FareCalculator $fares, TranslatorInterface $translator): Response
    {
        $form = $this->createForm(TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticket->setTotalPrice($fares->breakdown($ticket->getFlight(), $ticket->getSeat(), $ticket->getBaggageKg())['total']);
            $entityManager->flush();
            $this->addFlash('success', $translator->trans('flash.updated', ['%code%' => $ticket->getCode()]));

            return $this->redirectToRoute('app_ticket_show', ['id' => $ticket->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ticket/edit.html.twig', [
            'ticket' => $ticket,
            'flight' => $ticket->getFlight(),
            'form' => $form,
            'taken' => $tickets->takenSeats($ticket->getFlight(), $ticket),
            'fare' => $this->fareConfig($ticket->getFlight()),
        ]);
    }

    #[Route('/{id}', name: 'app_ticket_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('TICKET_DELETE', 'ticket')]
    public function delete(Request $request, Ticket $ticket, EntityManagerInterface $entityManager, TranslatorInterface $translator): Response
    {
        if ($this->isCsrfTokenValid('delete'.$ticket->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($ticket);
            $entityManager->flush();
            $this->addFlash('success', $translator->trans('flash.cancelled'));
        }

        return $this->redirectToRoute('app_ticket_index', [], Response::HTTP_SEE_OTHER);
    }

    // Thông số giá gửi cho JavaScript để hiện tổng tiền ngay khi chọn ghế (server vẫn tính lại khi lưu)
    private function fareConfig(\App\Entity\Flight $flight): array
    {
        return [
            'price' => $flight->getPrice(),
            'businessRows' => FareCalculator::BUSINESS_ROWS,
            'businessMultiplier' => FareCalculator::BUSINESS_MULTIPLIER,
            'taxRate' => FareCalculator::TAX_RATE,
            'baggage' => FareCalculator::BAGGAGE,
        ];
    }
}

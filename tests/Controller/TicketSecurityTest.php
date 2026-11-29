<?php

namespace App\Tests\Controller;

use App\Entity\Flight;
use App\Entity\Ticket;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class TicketSecurityTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $admin;
    private User $an;
    private User $binh;
    private Flight $flight;
    private Ticket $anTicket;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $suffix = bin2hex(random_bytes(4));
        $this->admin = $this->makeUser("admin-$suffix@test", ['ROLE_ADMIN']);
        $this->an = $this->makeUser("an-$suffix@test", []);
        $this->binh = $this->makeUser("binh-$suffix@test", []);

        $dep = new \DateTimeImmutable('+2 days 10:00');
        $this->flight = (new Flight())->setFlightNumber('TS'.random_int(100, 999))->setAirline('Hãng Thử')
            ->setOrigin('SGN')->setDestination('HAN')->setDepartureAt($dep)->setArrivalAt($dep->modify('+2 hours'))->setPrice(1000000);
        $this->em->persist($this->flight);

        $this->anTicket = $this->makeTicket($this->flight, '12A', $this->an);
        $this->em->flush();
    }

    private function makeUser(string $email, array $roles): User
    {
        $user = (new User())->setEmail($email)->setRoles($roles)->setPassword('not-used');
        $this->em->persist($user);

        return $user;
    }

    private function makeTicket(Flight $flight, string $seat, User $owner): Ticket
    {
        $ticket = (new Ticket())->setFlight($flight)->setPassengerName('NGUYEN VAN AN')->setSeat($seat)->setOwner($owner)->setTotalPrice(1100000);
        $this->em->persist($ticket);

        return $ticket;
    }

    private function editUrl(): string
    {
        return '/ticket/'.$this->anTicket->getId().'/edit';
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/ticket');

        $this->assertResponseRedirects('/login');
    }

    public function testHomePageIsPublic(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form.search');
    }

    public function testOwnerCanEditOwnTicket(): void
    {
        $this->client->loginUser($this->an);
        $this->client->request('GET', $this->editUrl());

        $this->assertResponseIsSuccessful();
    }

    public function testListAndDetailPagesRender(): void
    {
        $this->client->loginUser($this->binh);

        $this->client->request('GET', '/ticket');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Vé của tôi');

        $this->client->request('GET', '/ticket/'.$this->anTicket->getId());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.bp-grid', 'NGUYEN VAN AN');
    }

    public function testEditLinkHiddenForNonOwner(): void
    {
        $this->client->loginUser($this->binh);
        $this->client->request('GET', '/ticket/'.$this->anTicket->getId());

        $this->assertSelectorNotExists('a[href="'.$this->editUrl().'"]');
    }

    public function testOtherUserCannotEdit(): void
    {
        $this->client->loginUser($this->binh);
        $this->client->request('GET', $this->editUrl());

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanEditAnyTicket(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('GET', $this->editUrl());

        $this->assertResponseIsSuccessful();
    }

    public function testOtherUserCannotDelete(): void
    {
        $this->client->loginUser($this->binh);
        $this->client->request('POST', '/ticket/'.$this->anTicket->getId());

        $this->assertResponseStatusCodeSame(403);
    }

    public function testBookingFlowCreatesTicketWithServerSidePrice(): void
    {
        $this->client->loginUser($this->binh);
        $crawler = $this->client->request('GET', '/ticket/new?flight='.$this->flight->getId());
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Xác nhận đặt vé')->form([
            'ticket[passengerName]' => 'TRAN THI BINH',
            'ticket[baggageKg]' => '20',
            'ticket[seat]' => '2C',
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects();
        $this->em->clear();
        $ticket = $this->em->getRepository(Ticket::class)->findOneBy(['seat' => '2C', 'flight' => $this->flight->getId()]);
        $this->assertNotNull($ticket);
        // Hạng thương gia: 1.000.000 x 2,2 = 2.200.000, thuế 10% = 220.000, hành lý 20kg = 150.000
        $this->assertSame(2570000, $ticket->getTotalPrice());
    }

    public function testSameSeatCannotBeBookedTwice(): void
    {
        $duplicate = (new Ticket())->setFlight($this->flight)->setPassengerName('NGUOI KHAC')->setSeat('12A');
        $violations = static::getContainer()->get(ValidatorInterface::class)->validate($duplicate);

        $this->assertGreaterThan(0, count($violations));
        $this->assertStringContainsString('đã có người đặt', (string) $violations);
    }
}

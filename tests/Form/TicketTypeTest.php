<?php

namespace App\Tests\Form;

use App\Entity\Ticket;
use App\Form\TicketType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

class TicketTypeTest extends KernelTestCase
{
    private const OK = ['passengerName' => 'NGUYEN VAN AN', 'baggageKg' => '20', 'seat' => '12A'];

    private function submit(array $data): \Symfony\Component\Form\FormInterface
    {
        self::bootKernel();
        $factory = static::getContainer()->get(FormFactoryInterface::class);
        $form = $factory->create(TicketType::class, new Ticket(), ['csrf_protection' => false]);
        $form->submit($data);

        return $form;
    }

    public function testBlankPassengerNameIsRejectedByServerValidation(): void
    {
        $form = $this->submit(['passengerName' => ''] + self::OK);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->get('passengerName')->getErrors());
    }

    public function testWhitespaceOnlyNameIsTrimmedThenRejected(): void
    {
        $form = $this->submit(['passengerName' => '   '] + self::OK);

        $this->assertFalse($form->isValid());
    }

    public function testNoSeatIsRejected(): void
    {
        $form = $this->submit(['seat' => ''] + self::OK);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->get('seat')->getErrors());
    }

    public function testMalformedSeatIsRejected(): void
    {
        $form = $this->submit(['seat' => 'ZZ99'] + self::OK);

        $this->assertFalse($form->isValid());
    }

    public function testInvalidBaggageIsRejected(): void
    {
        $form = $this->submit(['baggageKg' => '999'] + self::OK);

        $this->assertFalse($form->isValid());
    }
}

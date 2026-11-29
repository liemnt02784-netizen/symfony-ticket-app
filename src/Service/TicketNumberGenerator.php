<?php

namespace App\Service;

class TicketNumberGenerator
{
private int $lastTicketNumber = 0;
    public function next(): string
    {
        $this->lastTicketNumber++;
        return 'TK-' . str_pad($this->lastTicketNumber, 4, '0', STR_PAD_LEFT);
    }
}

<?php

namespace model\Mapping;

use model\Abstract\AbstractMapping;

class DokuLogGraphMapping extends AbstractMapping
{
    private string $period;
    private int $visits;

    public function getPeriod(): string
    {
        return $this->period;
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period;
    }

    public function getVisits(): int
    {
        return $this->visits;
    }

    public function setVisits(int $visits): void
    {
        $this->visits = $visits;
    }


}
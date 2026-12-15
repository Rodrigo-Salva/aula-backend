<?php

namespace App\Support\Tenancy;

use App\Models\School;
use LogicException;

class TenantContext
{
    private ?School $school = null;

    public function set(School $school): void
    {
        $this->school = $school;
        date_default_timezone_set($school->timezone);
    }

    public function clear(): void
    {
        $this->school = null;
    }

    public function school(): ?School
    {
        return $this->school;
    }

    public function requireSchool(): School
    {
        return $this->school ?? throw new LogicException('No hay un colegio activo en el contexto actual.');
    }

    public function id(): ?int
    {
        return $this->school?->getKey();
    }
}

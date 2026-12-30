<?php

namespace App\Services\Discovery\Ai;

/** A model that can return JSON for a schema. Add one by implementing this and naming it in Analyst. */
interface AnalysisProvider
{
    /** @return array decoded JSON. Throw on any failure; the job records it and the report stands without it. */
    public function complete(string $system, string $input, array $schema): array;
}

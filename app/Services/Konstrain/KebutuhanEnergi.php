<?php

namespace App\Services\Konstrain;

readonly class KebutuhanEnergi
{
    public function __construct(
        public float $bmr,
        public float $tee,
        public float $faktorAktivitas,
        public float $faktorStres,
    ) {}
}

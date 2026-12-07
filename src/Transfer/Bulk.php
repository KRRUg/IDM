<?php

namespace App\Transfer;

use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

class Bulk
{
    #[OA\Property(type: 'array', items: new OA\Items(type: 'string'))]
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Uuid(strict: false),
    ])]
    public array $uuid = [];
}

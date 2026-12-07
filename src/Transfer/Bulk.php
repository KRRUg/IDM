<?php

namespace App\Transfer;

use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Annotations as OA;

class Bulk
{
    /**
     * @OA\Property(type="array", @OA\Items(type="string"))
     */
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Uuid(strict: false),
    ])]
    public array $uuid = [];
}

<?php

namespace App\Transfer;

use Symfony\Component\Validator\Constraints as Assert;

final class Search
{
    /**
     * @var array|null
     */
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Uuid(strict: false),
    ])]
    public $uuid = [];

    /**
     * @var string
     */
    #[Assert\Type(type: 'string')]
    #[Assert\NotBlank(allowNull: true)]
    public $nickname;

    /**
     * @var bool|null
     */
    #[Assert\Type(type: 'boolean')]
    public $superadmin;

    /**
     * @var bool|null
     */
    #[Assert\Type(type: 'boolean')]
    public $newsletter;
}

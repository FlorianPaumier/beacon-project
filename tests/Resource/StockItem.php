<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class StockItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $name = '50%';

    #[ORM\Column]
    public StockStatus $status = StockStatus::Active;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $arrival = null;

    #[ORM\Column(unique: true, nullable: true)]
    public ?string $publicKey = null;

    #[ORM\Column]
    public string $passwordHash = '';

    #[ORM\Column(nullable: true)]
    #[\Symfony\Component\Validator\Constraints\Email]
    public ?string $contact = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    public ?string $unitPrice = null;

    public function __construct(
        #[ORM\Column]
        public int $tenant
    ) {
    }
}

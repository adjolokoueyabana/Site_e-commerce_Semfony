<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price = null;

    #[ORM\Column(length: 255)]
    private ?string $image = null;

    #[ORM\Column]
    private bool $isFeatured = false;

    #[ORM\Column]
    private int $stockXs = 2;

    #[ORM\Column]
    private int $stockS = 2;

    #[ORM\Column]
    private int $stockM = 2;

    #[ORM\Column]
    private int $stockL = 2;

    #[ORM\Column]
    private int $stockXl = 2;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function setIsFeatured(bool $isFeatured): static
    {
        $this->isFeatured = $isFeatured;

        return $this;
    }

    public function getStockXs(): int
    {
        return $this->stockXs;
    }

    public function setStockXs(int $stockXs): static
    {
        $this->stockXs = $stockXs;

        return $this;
    }

    public function getStockS(): int
    {
        return $this->stockS;
    }

    public function setStockS(int $stockS): static
    {
        $this->stockS = $stockS;

        return $this;
    }

    public function getStockM(): int
    {
        return $this->stockM;
    }

    public function setStockM(int $stockM): static
    {
        $this->stockM = $stockM;

        return $this;
    }

    public function getStockL(): int
    {
        return $this->stockL;
    }

    public function setStockL(int $stockL): static
    {
        $this->stockL = $stockL;

        return $this;
    }

    public function getStockXl(): int
    {
        return $this->stockXl;
    }

    public function setStockXl(int $stockXl): static
    {
        $this->stockXl = $stockXl;

        return $this;
    }

    public function getStockForSize(string $size): int
    {
        return match (strtoupper($size)) {
            'XS' => $this->stockXs,
            'S' => $this->stockS,
            'M' => $this->stockM,
            'L' => $this->stockL,
            'XL' => $this->stockXl,
            default => 0,
        };
    }

    public function decreaseStockForSize(
        string $size,
        int $quantity = 1
    ): void {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException(
                'La quantité doit être supérieure à zéro.'
            );
        }

        $size = strtoupper($size);

        $currentStock = $this->getStockForSize($size);

        if ($currentStock < $quantity) {
            throw new \RuntimeException(
                sprintf(
                    'Stock insuffisant pour %s en taille %s.',
                    $this->name,
                    $size
                )
            );
        }

        match ($size) {
            'XS' => $this->stockXs -= $quantity,
            'S' => $this->stockS -= $quantity,
            'M' => $this->stockM -= $quantity,
            'L' => $this->stockL -= $quantity,
            'XL' => $this->stockXl -= $quantity,

            default => throw new \InvalidArgumentException(
                'Taille invalide.'
            ),
        };
    }
}
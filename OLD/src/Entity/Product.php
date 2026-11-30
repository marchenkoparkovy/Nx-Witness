<?php

// src/Entity/Product.php
namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;

// #[ORM\Table(name:'fonts')]
#[ORM\Entity(repositoryClass: ProductRepository::class)]


class Product
{

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column]
    private int $price;

    #[ORM\Column(length: 255)]
    //private ?string $name1 = null;

    #[ORM\Column(length: 255)]
    //private ?string $price1 = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    // ... getter and setter methods


    public function getName(): ?string
    {
        return $this->name;
    }


    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }


    //public function getPrice1(): ?string
    //{
    //    return $this->price1;
    //}


    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }


}
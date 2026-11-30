<?php

// src/Entity/DataCamera.php
namespace App\Entity;

use Symfony\Component\Validator\Constraints as Assert;

class DataCamera
{

    protected $cam_id;

    #[Assert\Length(min: 5)]
    // #[Assert\EqualTo('Mary')]
    protected $cam_name;

    #[Assert\Length(min: 5)]
    protected $cam_ip;

    #[Assert\Length(min: 2)]
    protected $cam_port;

    #[Assert\Length(min: 4)]
    protected $cam_login;

    #[Assert\Length(min: 4)]
    protected $cam_password;

    public function getCamId(): string
    {
        return $this->cam_id;
    }

    public function setCamId(string $cam_id): void
    {
        $this->cam_id = $cam_id;
    }

    public function getCamName(): string
    {
        return $this->cam_name;
    }

    public function setCamName(string $cam_name): void
    {
        $this->cam_name = $cam_name;
    }

    public function getCamIp(): string
    {
        return $this->cam_ip;
    }

    public function setCamIp(string $cam_ip): void
    {
        $this->cam_ip = $cam_ip;
    }

    public function getCamPort(): string
    {
        return $this->cam_port;
    }

    public function setCamPort(string $cam_port): void
    {
        $this->cam_port = $cam_port;
    }

    public function getCamLogin(): string
    {
        return $this->cam_login;
    }

    public function setCamLogin(string $cam_login): void
    {
        $this->cam_login = $cam_login;
    }

    public function getCamPassword(): string
    {
        return $this->cam_password;
    }

    public function setCamPassword(string $cam_password): void
    {
        $this->cam_password = $cam_password;
    }
}
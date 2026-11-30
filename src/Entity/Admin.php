<?php

namespace App\Entity;

use Symfony\Component\Validator\Constraints as Assert;

class Admin
{

    #[Assert\Length(min: 5)]
    protected $admin_login;

    #[Assert\Length(min: 4)]
    protected $admin_pass;


    public function getAdminLogin(): string
    {
        return $this->admin_login;
    }

    public function setAdminLogin(string $admin_login): void
    {
        $this->admin_login = $admin_login;
    }

    public function getAdminPass(): string
    {
        return $this->admin_pass;
    }

    public function setAdminPass(string $admin_pass): void
    {
        $this->admin_pass = $admin_pass;
    }
}
<?php

namespace App\Entity;

use Symfony\Component\Validator\Constraints as Assert;

class User
{
    protected $user_id;

    #[Assert\Length(min: 4)]
    protected $user_login;

    #[Assert\Length(min: 4)]
    protected $user_pass;

    protected $user_sub_role;

    protected $user_list_type_1;

    protected $user_list_type_2;


    public function getUserId(): string
    {
        return $this->user_id;
    }

    public function setUserId(string $user_id): void
    {
        $this->user_id = $user_id;
    }


    public function getUserLogin(): string
    {
        return $this->user_login;
    }

    public function setUserLogin(string $user_login): void
    {
        $this->user_login = $user_login;
    }

    public function getUserPass(): string
    {
        return $this->user_pass;
    }

    public function setUserPass(string $user_pass): void
    {
        $this->user_pass = $user_pass;
    }

    public function getUserSubRole(): string
    {
        return $this->user_sub_role;
    }

    public function setUserSubRole(string $user_sub_role): void
    {
        $this->user_sub_role = $user_sub_role;
    }


    public function getUserListType1(): string
    {
        return $this->user_list_type_1;
    }

    public function setUserListType1(string $user_list_type_1): void
    {
        $this->user_list_type_1 = $user_list_type_1;
    }

    public function getUserListType2(): string
    {
        return $this->user_list_type_2;
    }

    public function setUserListType2(string $user_list_type_2): void
    {
        $this->user_list_type_2 = $user_list_type_2;
    }
}
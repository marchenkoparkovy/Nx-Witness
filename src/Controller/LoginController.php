<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

//use Symfony\Component\Security\Core\Security;

class LoginController extends AbstractController
{

    #[Route('/login', name: 'app_login')]
    //public function index(): Response
    public function index(AuthenticationUtils $authenticationUtils): Response
    {

        // проверка, если пользователь УЖЕ аутентифицирован
        // для запрета случайного перехода на страницу login
        if($this->getUser()){
            // редирект на стартовую страницу
            return $this->redirectToRoute("start_page");
        }


        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        //dd($error);

        return $this->render('login/_login.html.twig', [
            'controller_name' => 'LoginController',
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

}

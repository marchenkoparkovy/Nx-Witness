<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;

use Symfony\Component\Routing\Annotation\Route;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
//use Symfony\Component\HttpFoundation\RedirectResponse;

use Symfony\Component\Security\Core\Security;


class StartController extends AbstractController
{

    private $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    // точка входа на стартовую страницу ( временно )!!!!!!!!!
    #[Route("/", name: 'start_page', methods: ['GET'])]
    public function index(): Response
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            //dd("ROLE_ADMIN");
            return $this->redirectToRoute("cameras_all");
        }
        elseif($this->security->isGranted('ROLE_USER')){
            //dd("ROLE_USER");
            return $this->redirectToRoute("numbers_all");
        }
        elseif($this->security->isGranted('ROLE_LOOKER')){
            return $this->redirectToRoute("numbers_show_all");
        }
        else{
            return $this->redirectToRoute("app_login");
        }

        //return new Response('<html><body>START PAGE</body></html>');
        //return $this->redirectToRoute("blog_list");
    }



}
<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use Symfony\Component\Routing\Annotation\Route;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
//use Symfony\Component\HttpFoundation\RedirectResponse;

use Symfony\Component\Security\Core\Security;

use Symfony\Component\HttpFoundation\Session\Session;

use Symfony\Component\Filesystem\Filesystem;


class StartController extends AbstractController
{

    private $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    // точка входа на стартовую страницу ( временно )!!!!!!!!!
    #[Route("/", name: 'start_page', methods: ['GET'])]
    public function index(Request $request): Response
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            //dd("ROLE_ADMIN");

            // если это админ ...
            if($this->getUser()->getUserIdentifier() == "admin" && !$request->getSession()->get("license")){

                $f_content = file_get_contents("../var/storage-license-key/license-status.log");
                //dd($f_content);

                $arr_license_status = json_decode($f_content, true);
                //dump($arr_license_status["license_status"]);

                // если лицензия уже была подтверждена
                if($arr_license_status["license_status"]){
                    // записать в сессию, что лицензия у польз. есть
                    $session = new Session();
                    $session->set("license", true);
                    return $this->redirectToRoute("cameras_all");
                }
                else{
                    // редирект на пустую страницу для ввода лицензии
                    return $this->redirectToRoute("empty_page");
                }
            }
            // иначе ( если это sk-dev или другой админ не нуждающийся в лицензии ) ...
            else{
                // записать в сессию, что лицензия у польз. есть
                $session = new Session();
                $session->set("license", true);
                //dd("not admin");

                return $this->redirectToRoute("cameras_all");
            }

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


    // пустая страница для админа без лицензии
    #[Route("/license-key/confirm", name: 'empty_page', methods: ['GET'])]
    public function emptyPage(Request $request): Response
    {
        /*
        $arr = array("license_status" => true);
        $js = json_encode($arr);
        dump($js);
        $filesystem = new Filesystem();
        // добавляет новое содержимое в конец файла
        $filesystem->dumpFile("../var/storage-license-key/license-status.log", $js);
        dd("license-status");
        */

        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // если ЛИЦЕНЗИЯ есть или НЕ нужна ...
        if( $request->getSession()->get("license") ){
            // редирект на пустую страницу для ввода лицензии
            return $this->redirectToRoute("cameras_all");
        }
        else{
            return $this->render("_empty.html.twig");
        }
    }


}
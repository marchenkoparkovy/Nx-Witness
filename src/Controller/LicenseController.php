<?php
// src/Controller/LuckyController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Component\Filesystem\Filesystem;

use Symfony\Component\HttpFoundation\Session\Session;

#[IsGranted('ROLE_ADMIN')]
class LicenseController extends AbstractController
{

    #[Route("/license-key/get", name: "license_get", methods: ["POST"])]
    public function getLicenseKey(Request $request): Response
    {

        //dump($request->request->get("license"));
        $license_key = trim($request->request->get("license"));

        $license_key_hash = hash("sha256", $license_key);

        $f_license_content = file_get_contents("../var/storage-license-key/license-key.log", true);

        $session = new Session();

        if($f_license_content){
            //dump($license_key_hash, $f_license_content);

            if($f_license_content ===  $license_key_hash){
                //dump("yes");
                $session->set("license", true);

                $filesystem = new Filesystem();
                // добавляет новое содержимое в конец файла
                $filesystem->dumpFile("../var/storage-license-key/license-status.log", json_encode(["license_status" => true]));
            }
            else{
                //dump("not");
                $session->set("license", false);

                $this->addFlash("error_license_key", true );
            }
        }
        //dd("stop");

        return $this->redirectToRoute("start_page");
    }
}
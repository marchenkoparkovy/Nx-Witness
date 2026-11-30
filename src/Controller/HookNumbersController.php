<?php
// src/Controller/HookNumbersController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;

use App\Services\CameraApiService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Yaml\Yaml;

use Psr\Log\LoggerInterface;


///////// //#[IsGranted('ROLE_ADMIN')]
class HookNumbersController extends AbstractController
{

    #[Route('/hook-number-create', name: 'hook_number_create', methods: ['GET'])]
    public function data(): Response
    {
        //dd('hook_number_create');
        return $this->render("numbers/_hook-number-create.html.twig", ['numbers' => 12 ]);
    }


    #[Route('/hook-number-store', name: 'hook_number_store', methods: ['POST'])]
    public function getNumberHook(Request $request, LoggerInterface $logger): JsonResponse
    {

        $request_data = $request->getContent();
        //$request_data = $request->request->all();
        //dd($request_data);

        $arr_request_data = json_decode($request_data, true);

        /*
        $logger->error("name -- " . $arr_request_data["name"]);
        $logger->error("password -- " . $arr_request_data["password"]);
        $logger->error("number -- " . $arr_request_data["number"]);
        $logger->error("list_type -- " . $arr_request_data["list_type"]);
        $logger->error("note -- " . $arr_request_data["note"]);
        dd("stop");
        */

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dd($all_users);

        // перебор пользователей
        foreach($all_users as $key => $user){

            // если польз. с таким логинои-паролем есть
            if( $key == trim($arr_request_data["name"]) && $user["password"] == trim($arr_request_data["password"]) ){

                // установить обязательные параметры массива
                $queryParams = [
                    'action' => 'add.lprlist.plate',
                    'plate_type' => $arr_request_data["list_type"],
                    //"plate_license" => trim($arr_request_data["number"]),
                    // удалить все символы, кроме латиницы и цифр
                    "plate_license" => preg_replace( "/[^a-zA-Z0-9]/u", "", $arr_request_data["number"]),
                    "note" => trim($arr_request_data["note"])
                ];
                //dd($queryParams);

                $cameras_params = array();
                $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
                //dd($files);
                foreach ($files as $file) {
                    $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
                    //dd($f_content);
                    $arr_data_camera = json_decode($f_content, true);
                    //dd($arr_data_camera);
                    if($arr_data_camera){
                        $cameras_params[] = $arr_data_camera;
                    }
                }
                //dump($cameras_params);

                // запрос к АПИ-сервису всех камер сразу
                $cameraService = new CameraApiService();
                $cameras_response = $cameraService->sendMultiNumber($cameras_params , $queryParams);
                //dump($cameras_response);
                //dd("YES");

                return $this->json(['status' => 'success']);

            }
        }

        //dd("stop");
        return $this->json(['status' => 'error']);

    }




}
<?php
// src/Controller/CameraController.php
namespace App\Controller;

use App\Entity\DataCamera;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use App\Form\Type\DataCameraType;

use Symfony\Component\Routing\Annotation\Route;
//use Doctrine\Persistence\ManagerRegistry;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;


class CameraController extends AbstractController
{

    #[Route('/cameras/all', name: 'cameras_all')]
    public function index(Request $request): Response
    {

        //$user = $this->getUser();
        //dd($user->getRoles());

        // ... for ROLE_ADMIN
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        //$this->denyAccessUnlessGranted('ROLE_USER');


        $arr_res = array();

        //$files = scandir("../var/storage/");

        $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));

        //dd($files);

        foreach ($files as $file) {

            $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
            //dd($f_content);

            $arr_data_camera = json_decode($f_content, true);

            //dd($arr_data_camera);

            if($arr_data_camera){
                $arr_res[] = $arr_data_camera;
            }

            //dd($arr_res);

        }

        return $this->render("camera/_cameras-all.html.twig", ['cameras' => $arr_res]);

    }


    #[Route('/camera/create', name: 'camera_create')]
    public function create( Request $request): Response
    {
        // ... for ROLE_ADMIN
        $this->denyAccessUnlessGranted('ROLE_ADMIN');


        $data_camera = new DataCamera();
        //dd($data_camera);

        $form_camera = $this->createForm(DataCameraType::class, $data_camera);
        //dd($form_camera);

        // обработка данных формы
        $form_camera->handleRequest($request);

        if ($form_camera->isSubmitted() && $form_camera->isValid()) {

            // $form->getData() holds the submitted values
            // but, the original $form_camera variable has also been updated
            $form_request = $form_camera->getData();

            //dd($form_request->getCamName());

            // получить массив id номеров существующих камер
            $cameras_ids = $this->getCamerasIds();
            //dd($cameras_ids);

            // сгенерировать новый id камеры
            $temp_id = rand(1000, 9999);
            $camera_new_id = 1000;
            // пока сгенерированный номер id совпадает с одним из уже существующих
            // продолжитать генерировать новый id
            while (in_array($temp_id, $cameras_ids)) {
                $temp_id = rand(1000, 9999);
                //dump("loop");
            }
            $camera_new_id = $temp_id;

            //dd($temp_id, $cameras_ids, $camera_new_id);

            $date_store = date("Y-m-d H:i:s");

            $arr_data_cam = [ "id" => $camera_new_id ,
                "name" => $form_request->getCamName() ,
                "ip" => $form_request->getCamIp() ,
                "port" => $form_request->getCamPort() ,
                "login" => $form_request->getCamLogin(),
                "password" => $form_request->getCamPassword(),
                "date_created" => $date_store ,
                "date_updated" => $date_store ];

            $json_data_cam = json_encode($arr_data_cam);
            //dd($json_data_cam);

            // sk - блок сохранения в файл
            $filesystem = new Filesystem();

            $filesystem->dumpFile("../var/storage-cameras/cam-" . $camera_new_id . ".log", $json_data_cam );

            $this->addFlash('saved', true );

            return $this->redirectToRoute("cameras_all");
        }


        return $this->renderForm('camera/_camera-form.html.twig', [
            'form_camera' => $form_camera,
        ]);

    }



    //#[Route('/camera/update/{id?}', name: 'camera_update')]
    //public function update(?string $id , Request $request): Response

    #[Route('/camera/update/{id}', name: 'camera_update')]
    public function update(string $id , Request $request): Response
    {
        // ... for ROLE_ADMIN
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        //dd($id);

        //dd($name);
        // если это редактирование и в запросе передано id камеры ....
        if($id){

            if (file_exists('../var/storage-cameras/cam-' . $id . ".log")) {

                $f_content = file_get_contents('../var/storage-cameras/cam-' . $id . ".log", true);
                //dd($f_content);

                $arr_data_camera = json_decode($f_content, true);
                //dd($arr_data_camera);

                $data_camera = new DataCamera();
                //dd($data_camera);

                $data_camera->setCamId($arr_data_camera["id"]);
                $data_camera->setCamName($arr_data_camera["name"]);
                $data_camera->setCamIp($arr_data_camera["ip"]);
                $data_camera->setCamPort($arr_data_camera["port"]);
                $data_camera->setCamLogin($arr_data_camera["login"]);
                $data_camera->setCamPassword($arr_data_camera["password"]);

                $camera_date_created = $arr_data_camera["date_created"];
                //dd($arr_camera_dates);
            }
            else{
                return $this->redirectToRoute("cameras_all");
            }


            $form_camera = $this->createForm(DataCameraType::class, $data_camera);
            //dd($form_camera);

            // обработка данных формы
            $form_camera->handleRequest($request);

            if ($form_camera->isSubmitted() && $form_camera->isValid()) {

                // $form->getData() holds the submitted values
                // but, the original `$task` variable has also been updated
                $form_request = $form_camera->getData();
                //dd($form_request);


                $arr_data_cam = ["id" => $form_request->getCamId(),
                    "name" => $form_request->getCamName(),
                    "ip" => $form_request->getCamIp(),
                    "port" => $form_request->getCamPort(),
                    "login" => $form_request->getCamLogin(),
                    "password" => $form_request->getCamPassword(),
                    "date_created" => $camera_date_created,
                    "date_updated" => date("Y-m-d H:i:s") ];

                $json_data_cam = json_encode($arr_data_cam);

                //dd($json_data_cam);


                // sk - блок сохранения
                $filesystem = new Filesystem();

                $filesystem->dumpFile("../var/storage-cameras/cam-" . $id . ".log", $json_data_cam);

                // добавить в ответ флеш-сессию сообщение сохранения
                $this->addFlash('saved', true );

                return $this->redirectToRoute("cameras_all");
            }

            return $this->renderForm('camera/_camera-form.html.twig', [
                'form_camera' => $form_camera,
            ]);

        }

        return $this->redirectToRoute("cameras_all");

    }


    // внутренняя функция получает массив id уже существующих камер
    private function getCamerasIds()
    {
        $arr_res = array();

        $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
        //dd($files);

        foreach ($files as $file) {
            // Возвращает подстроку, содержащую id каждой камеры
            $rest = substr($file, 4, 4);
            $arr_res[] = intval($rest);
        }

        return $arr_res;
    }


    #[Route('/camera/delete/{id}', name: "camera_delete", methods: ['GET'])]
    public function delete(string $id): Response
    {
        //dd($id);
        unlink("../var/storage-cameras/cam-" . $id . ".log");

        // добавить в ответ флеш-сессию сообщение сохранения
        $this->addFlash('saved', true );

        return $this->redirectToRoute("cameras_all");
    }


}
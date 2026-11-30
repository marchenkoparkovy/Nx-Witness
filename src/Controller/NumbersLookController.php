<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


use App\Services\CameraApiService;
//use Symfony\Component\Filesystem\Filesystem;
//use Symfony\Component\Filesystem\Path;

//use App\Entity\DataNumberCamera;
//use App\Form\Type\DataNumberCameraType;


#[IsGranted('ROLE_LOOKER')]
class NumbersLookController extends AbstractController
{

    #[Route('/numbers/show-all', name: 'numbers_show_all', methods: ['GET'])]
    public function index(Request $request): Response
    {

        // запрос открытия реле по API
        //$cameraService = new CameraApiService();
        //$camera_response = $cameraService->sendOpenRelay([1111], [3333]);
        //dd($camera_response);


        $user = $this->getUser();
        //dd($user->getUserIdentifier());

        $arr_user_cams = ["cams" => [], "relay_time" => 0];
        $arr_user_cams_ids = array();


        $f_user_cams = "../var/storage-user-cams/" . $user->getUserIdentifier() . ".log";

        if(file_exists($f_user_cams)){
            $f_content_user_cams = file_get_contents('../var/storage-user-cams/' . $user->getUserIdentifier() . ".log", true);
            $arr_user_cams = json_decode($f_content_user_cams, true);
            //dd($arr_user_cams);
            $arr_user_cams_ids = $arr_user_cams["cams"];
            //dd($arr_user_cams_ids);
        }



        $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
        //dd($files);

        // результирующий массив со всех камер
        $arr_numbers = array();
        // массив камер доступных польз.
        $arr_cams_relay = array();

        foreach($files as $file) {
            $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
            //dd($f_content);
            $arr_data_camera = json_decode($f_content, true);
            //dump($arr_data_camera);


            if( in_array($arr_data_camera["id"], $arr_user_cams_ids) ) {
                //dump("yes");
                //dd($arr_data_camera);
                $arr_cams_relay[] = $arr_data_camera;

                // url запроса для API-сервиса
                $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
                    . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
                    . "/cgi-bin/operator/operator.cgi?action=get.lpr.list&start=0&end=9999";
                //dump($url_cam);

                // запрос камеры по API
                $cameraService = new CameraApiService();
                $camera_response = $cameraService->requestCamera($url_cam);
                //dump($camera_response);

                if ($camera_response) {
                    // разбить полученную строку ответа в массив
                    $arr_1 = explode("\r\n", trim($camera_response));
                    //dump($arr_1);

                    // если существует второй эл. массива ...
                    if (isset($arr_1[1])) {

                        $char_need = array("lpr_list=", "{", "}", "[", "]");
                        // удаление(замена на пустые) всех ненужных символов в строке
                        $str_cleaned = str_replace($char_need, "", $arr_1[1]);
                        //dump($str_cleaned);

                        // разбить очищенную строку ответа в массив по разделителю ","
                        $arr_cleaned = explode(",", $str_cleaned);
                        //dump($arr_cleaned);

                        // временный массив для результатов обработки данных с текущей камеры
                        $arr_n_00 = array();

                        // перебор массива ответов
                        foreach ($arr_cleaned as $key => $value) {

                            // разбить элемент ответа в массив по разделителю ":"
                            $arr_temp = explode(":", $value);
                            //dump($value, $arr_temp);

                            // проверка на роль польз. для доступа к белому списка
                            // ... и это "чёрный" список
                            if (in_array('ROLE_WHITE_LIST', $this->getUser()->getRoles(), true) && $arr_temp[0] == 1) {
                                // ... пропустить этот номер
                                continue;
                            }
                            // проверка на роль польз. для доступа к чёрному списка
                            // ... и это "белый" список
                            if (in_array("ROLE_BLACK_LIST", $this->getUser()->getRoles(), true) && $arr_temp[0] == 2) {
                                continue;
                            }

                            // перобразовать элементы в новый массив
                            $arr_n_00[$key] = [
                                "cam_id" => $arr_data_camera["id"],
                                "cam_name" => $arr_data_camera["name"],
                                "cam_ip" => $arr_data_camera["ip"],
                                "data_0" => $arr_temp[0],
                                "number" => $arr_temp[1],
                                "date_start" => "",
                                "date_end" => "",
                                // последнее значение исходного массива
                                "note" => urldecode($arr_temp[array_key_last($arr_temp)])];

                            // если ответ содержит даты ( он длиннее 7 элементов ) ...
                            if (count($arr_temp) > 7) {
                                //dump($arr_temp);

                                // перобразовать элементы дат в новые элементы массива
                                $arr_n_00[$key]["date_start"] = $arr_temp[4] . ":" . $arr_temp[5] . ":" . $arr_temp[6];
                                $arr_n_00[$key]["date_end"] = $arr_temp[7] . ":" . $arr_temp[8] . ":" . $arr_temp[9];
                            }

                            $arr_numbers[] = $arr_n_00[$key];
                        }
                        //dump($arr_n_00);
                        //$arr_numbers[] = $arr_n_00;
                    }
                }
            }
        }
        //dd($arr_numbers);
        //dd($arr_cams_relay);

        return $this->render("numbers/_numbers-show-all.html.twig",
            ['numbers' => $arr_numbers , "arr_cams_relay" => $arr_cams_relay ]);

    }








}
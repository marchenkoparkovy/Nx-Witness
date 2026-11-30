<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

use App\Services\CameraApiService;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

use App\Entity\DataNumberCamera;
use App\Form\Type\DataNumberCameraType;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SharedDate;


#[IsGranted('ROLE_USER')]
class NumbersActionController extends AbstractController
{

    #[Route('/numbers/all', name: 'numbers_all', methods: ['GET'])]
    public function index(Request $request): Response
    {

        //dd($this->getUser()->getRoles());


        //return $this->json(['test_request' => 222]);
        //dd($request->getPathInfo());

        $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
        //dump($files);

        // массив со всех камер для формы
        $arr_cameras = array();

        // результирующий массив со всех камер
        $arr_numbers = array();


        foreach ($files as $file) {

            $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
            //dd($f_content);

            $arr_data_camera = json_decode($f_content, true);
            //dd($arr_data_camera);

            // заполнение массива камер для формы
            $arr_cameras[] = [ "id" => $arr_data_camera["id"], "name" => $arr_data_camera["name"] ];

            // url запроса для API-сервиса
            $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
                . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
                . "/cgi-bin/operator/operator.cgi?action=get.lpr.list&start=0&end=9999";

            //dump($url_cam);

            // запрос камеры по API
            $cameraService = new CameraApiService();
            $camera_response = $cameraService->requestCamera($url_cam);
            //dump($camera_response);

            if($camera_response){
                // разбить полученную строку ответа в массив
                $arr_1 = explode("\r\n", trim($camera_response));
                //dump($arr_1);

                // если существует второй эл. массива ...
                if(isset($arr_1[1])){

                    $char_need = array("lpr_list=", "{", "}", "[", "]");
                    // удаление(замена на пустые) всех ненужных символов в строке
                    $str_cleaned = str_replace($char_need, "", $arr_1[1]);
                    //dump($str_cleaned);

                    // разбить очищенную строку ответа в массив по разделителю ","
                    $arr_cleaned = explode(",", $str_cleaned);
                    //dd($arr_cleaned);

                    // временный массив для результатов обработки данных с текущей камеры
                    $arr_n_00 = array();

                    // перебор массива ответов
                    foreach($arr_cleaned as $key => $value){

                        // разбить элемент ответа в массив по разделителю ":"
                        $arr_temp = explode(":", $value);
                        //dump($value, $arr_temp);


                        // проверка на роль польз. для доступа к белому списка
                        // ... и это "чёрный" список
                        if (in_array('ROLE_WHITE_LIST', $this->getUser()->getRoles(), true) && $arr_temp[0] == 1 ){
                            // ... пропустить этот номер
                            continue;
                        }
                        // проверка на роль польз. для доступа к чёрному списка
                        // ... и это "белый" список
                        if (in_array("ROLE_BLACK_LIST", $this->getUser()->getRoles(), true) && $arr_temp[0] == 2){
                            continue;
                        }

                        // перобразовать элементы в новый массив
                        $arr_n_00[$key] = [
                            "cam_id" => $arr_data_camera["id"],
                            "cam_name" => $arr_data_camera["name"],
                            "cam_ip" => $arr_data_camera["ip"],
                            "data_0" => $arr_temp[0],
                            "number" => $arr_temp[1],
                            //"data_2" => $arr_temp[2],
                            //"data_3" => $arr_temp[3],
                            "date_start" => "" ,
                            "date_end" => "" ,
                            // последнее значение исходного массива
                            "note" => urldecode($arr_temp[array_key_last($arr_temp)]) ];

                        // если ответ содержит даты ( он длиннее 7 элементов ) ...
                        if(count($arr_temp) > 7){
                            //dump($arr_temp);

                            // перобразовать элементы дат в новые элементы массива
                            $arr_n_00[$key]["date_start"] = $arr_temp[4] . ":" . $arr_temp[5] . ":" . $arr_temp[6] ;
                            $arr_n_00[$key]["date_end"] = $arr_temp[7] . ":" . $arr_temp[8] . ":" . $arr_temp[9] ;
                        }

                        $arr_numbers[] = $arr_n_00[$key];

                    }
                    //dump($arr_n_00);
                    //$arr_numbers[] = $arr_n_00;
                }
            }

        }
        //dd($arr_numbers);
        //dd($arr_cameras);


        return $this->render("numbers/_numbers-all.html.twig",
            ['numbers' => $arr_numbers , "arr_cameras" => $arr_cameras ]);

    }


    #[Route('/number/store', name: 'number_store', methods: ['POST'])]
    public function storeNumber(Request $request): Response
    {
        //dd( $request->request->all());

        $number = $request->request->get("number");
        // удалить все символы, кроме латиницы и цифр
        $number_replace = preg_replace( "/[^a-zA-Z0-9]/u", "", $number);
        //dd($number, $string);

        //$camera_id = $request->request->get("camera_id");
        $list_type = $request->request->get("list_type");
        $date_start = $request->request->get("dateTimeStart");
        $date_end = $request->request->get("dateTimeEnd");
        $note = $request->request->get("note");

        // get() Метод не поддерживает возврат массивов
        // поэтому all() ....
        $cameras_ids = $request->request->all("camera_id");
        //dd($cameras_ids);


        $plate_type = "1";
        // уст. знач. черн./бел. список
        if($list_type == "white"){
            $plate_type = "2";
        }

        // установить обязательные параметры массива
        $queryParams = [
            'action' => 'add.lprlist.plate',
            'plate_type' => $plate_type,
            "plate_license" => $number_replace,
        ];

        // если выбраны обе даты ...
        if( empty($date_start) || empty($date_end) ) {
            $queryParams["validtype"] = 0;
        }
        else{
            // переформатирование дат
            $timeStart = date("Y-m-d H:i:s", strtotime($date_start));
            $timeEnd = date("Y-m-d H:i:s", strtotime($date_end));
            //dump($date_start , $date_end , $timeStart, $timeEnd);

            if ($timeEnd > $timeStart) {
                $queryParams["validtype"] = 1;
                $queryParams["validtimestart"] = $timeStart;
                $queryParams["validtimeend"] = $timeEnd;
            }
            else{
                $queryParams["validtype"] = 0;
            }
        }

        // если заметка не пустая, то записать её в массив
        if( ! empty(trim($note)) ){
            $queryParams["note"] = trim($note);
        }
        //dump($queryParams);

        // объвления сбороного массива параметров всех камер для мульти-курла
        $cameras_params = array();

        foreach($cameras_ids as $camera_id){
            //dump($camera_id);

            $f_content = file_get_contents('../var/storage-cameras/cam-' . $camera_id . ".log", true);
            //dd($f_content);

            $arr_data_camera = json_decode($f_content, true);
            //dump($arr_data_camera);

            $cameras_params[] = $arr_data_camera;
        }


        // запрос к АПИ-сервису всех камер сразу
        $cameraService = new CameraApiService();
        $cameras_response = $cameraService->sendMultiNumber($cameras_params , $queryParams);
        //dump($cameras_response);

        $saved_number_result = true;
        // перебор с целью проверить добавился ли номер хотя бы на одну камеру
        foreach($cameras_response as $key => $camera_response){
            if( $camera_response != "result=success" ){
                $saved_number_result = false;
                break;
            }
        }

        // если ответ API правильный то добавить флеш-сообщение о добавлении номера
        if($saved_number_result) {
            $this->addFlash('saved_number', $number_replace );
        }
        // если ответ API негативный, добавить флеш-сообщение об ошибке
        else{
            $this->addFlash('error_saved_number', true );
        }

        // ... логировать неуспешно добавленый номер и камеры
        $this->numberFailReport( $number_replace, $cameras_response );

        //dd("stop save or not save");

        return $this->redirectToRoute("numbers_all");
    }


    // внутренняя функция - логирование неуспешного добавления номера
    private function numberFailReport($number, $cameras_response = [])
    {
        //dd($this->getUser()->getUserIdentifier());
        //dump($cameras_response);

        // объявление массива камер, на которые номер не добавился
        $arr_cameras_failed = array();

        foreach($cameras_response as $key => $cam_response){
            if($cam_response != "result=success") {
                //dump($cam_response);

                $f_content = file_get_contents('../var/storage-cameras/cam-' . $key . ".log", true);
                //dd($f_content);
                $arr_data_camera = json_decode($f_content, true);
                //dd($arr_data_camera);

                // если ответ АПИ негативный, то добавить камеру в массиа
                $arr_cameras_failed[] = $arr_data_camera["name"];
            }
        }

        // если массив камер с ошибками не пустой ...
        if(count($arr_cameras_failed) !== 0) {
            $new_content = "#[". date("Y-m-d H:i:s") . "] Помилка при додаванні номера: " . $number . " для камер: "
                . implode(", ", $arr_cameras_failed) . "\r\n";

            $filesystem = new Filesystem();
            // добавляет новое содержимое в конец файла
            $filesystem->appendToFile("../var/storage-reports/numbers-cameras-fail-report.log", $new_content);
        }

        //dd("stop numberFailReport");
        return true;
    }


    // AJAX метод для запроса журнала ошибок при добавлении номера
    #[Route('/numbers/fail-report/get', name: 'numbers_fail_report_get', methods: ['POST'])]
    public function getNumberFailReport(): Response
    {
        $report_content = file_get_contents("../var/storage-reports/numbers-cameras-fail-report.log", true);
        //dd($f_content);

        return $this->json(['fail_report' => $report_content]);
    }


    #[Route('/number/delete', name: 'number_delete', methods: ['GET'])]
    public function deleteNumber(Request $request): Response
    {
        $reques_query = $request->query->all();
        //dd($reques_query);

        $f_camera = file_get_contents('../var/storage-cameras/cam-' . $reques_query["camera_id"] . ".log", true);
        //dd($f_camera);
        $arr_data_camera = json_decode($f_camera, true);

        // запрос камеры по API
        $cameraService = new CameraApiService();
        $camera_response = $cameraService->deleteNumberFromCamera($reques_query["number"], $arr_data_camera);
        //dd($camera_response);

        if($camera_response) {
            $this->addFlash('delete_number', "Номер " . $reques_query["number"] . " видалено з камери " . $arr_data_camera["name"]  );
        }

        return $this->redirectToRoute("numbers_all");
    }


    #[Route('/number/delete-global', name: 'number_delete_global', methods: ['GET'])]
    public function deleteNumberGlobal(Request $request): Response
    {

        //$request_number = $request->query->get("number");

        $request_all = $request->query->all();
        //dump($request_all["number"]);


        if (isset($request_all["number"])) {

            $query_params = ["action" => "del.lprlist.plate", "del_plate_license" => $request_all["number"]];
            //dump($query_params);

            $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
            //dd($files);

            // массив всех камер для передачи в Api Service
            $cameras_params = array();

            foreach ($files as $file) {

                $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
                //dd($f_content);

                $arr_data_camera = json_decode($f_content, true);
                //dd($arr_data_camera);

                $cameras_params[] = $arr_data_camera;
            }
            //dump($cameras_params);


            // запрос к АПИ-сервису всех камер сразу
            $cameraService = new CameraApiService();
            $cameras_response = $cameraService->deleteMultiNumber($cameras_params , $query_params);
            //dump($cameras_response);


            $deleted_number_result = true;
            // перебор с целью проверить НЕ удалился ли номер хотя бы с одной камеры
            foreach($cameras_response as $key => $camera_response){
                if( $camera_response == "" ){
                    $deleted_number_result = false;
                    break;
                }
            }

            // если ответ API правильный то добавить флеш-сообщение об удалении номера
            if($deleted_number_result) {
                $this->addFlash('deleted_global_number', "Номер " . $request_all["number"] . " видалено з усіх камер"  );
            }
            // если ответ API негативный, добавить флеш-сообщение об ошибке
            else{
                $this->addFlash('error_deleted_global_number', true );
            }

            // ... логировать неуспешно удалённый номер и камеры
            $this->deletedFailReport( $request_all["number"], $cameras_response );

        }

        return $this->redirectToRoute("numbers_all");
    }


    // внутренняя функция - логирование неуспешного удаления номера
    private function deletedFailReport($number, $cameras_response = [])
    {
        //dd($cameras_response);
        // объявление массива камер, с которых номер не удалился
        $arr_cameras_failed = array();

        foreach($cameras_response as $key => $cam_response){
            if($cam_response == "") {
                //dump($cam_response);

                $f_content = file_get_contents('../var/storage-cameras/cam-' . $key . ".log", true);
                //dd($f_content);
                $arr_data_camera = json_decode($f_content, true);
                //dd($arr_data_camera);

                // если ответ АПИ негативный, то добавить камеру в массиа
                $arr_cameras_failed[] = $arr_data_camera["name"];
            }
        }

        // если массив камер с ошибками не пустой ...
        if(count($arr_cameras_failed) !== 0) {
            $new_content = "#[". date("Y-m-d H:i:s") . "] Видалення номера: " . $number . "; помилка для камер: "
                . implode(", ", $arr_cameras_failed) . "\r\n";

            $filesystem = new Filesystem();
            // добавляет новое содержимое в конец файла
            $filesystem->appendToFile("../var/storage-reports/numbers-cameras-fail-report.log", $new_content);
        }

        //dd("stop numberFailReport");
        return true;
    }


    #[Route('/number/update', name: 'number_update', methods: ['POST'])]
    public function updateNumber(Request $request): Response
    {
        //dump( $request->request->all());

        $camera_id = $request->request->get("camera_id");
        $number_old = $request->request->get("number_old");
        $number_new = $request->request->get("number");

        // удалить все символы, кроме латиницы и цифр
        $number_new_replace = preg_replace( "/[^a-zA-Z0-9]/u", "", $number_new);
        //dd($number_new_replace);

        $list_type_old = $request->request->get("list_type_old");
        $list_type_new = $request->request->get("list_type");
        //$date_start_old = $request->request->get("date_time_start_old");
        $date_start_new = $request->request->get("date_time_start");
        //$date_end_old = $request->request->get("date_time_old");
        $date_end_new = $request->request->get("date_time_end");
        //$note_old = $request->request->get("note_old");
        $note_new = $request->request->get("note");

        // установить обязательные параметры массива
        $queryParams = [
            "action" => "update.lprlist.plate",
            "old_plate_type" => $list_type_old,
            "old_plate_license" => trim($number_old),
            "new_plate_type" => $list_type_new,
            //"new_plate_license" => trim($number_new),
            "new_plate_license" => $number_new_replace,
        ];

        // если выбраны обе даты ...
        if( empty($date_start_new) || empty($date_end_new) ) {
            $queryParams["validtype"] = 0;
        }
        else{
            // переформатирование дат
            $timeStart = date("Y-m-d H:i:s", strtotime($date_start_new));
            $timeEnd = date("Y-m-d H:i:s", strtotime($date_end_new));
            //dump($date_start , $date_end , $timeStart, $timeEnd);

            if ($timeEnd > $timeStart) {
                $queryParams["validtype"] = 1;
                $queryParams["validtimestart"] = $timeStart;
                $queryParams["validtimeend"] = $timeEnd;
            }
            else{
                $queryParams["validtype"] = 0;
            }
        }

        // если заметка не пустая, то записать её в массив
        if( ! empty(trim($note_new)) ){
            $queryParams["note"] = trim($note_new);
        }
        //dump($queryParams);

        $f_content = file_get_contents('../var/storage-cameras/cam-' . $camera_id . ".log", true);
        //dd($f_content);

        $arr_data_camera = json_decode($f_content, true);
        //dump($arr_data_camera);

        // запрос к АПИ-сервису
        $cameraService = new CameraApiService();
        $camera_response = $cameraService->sendEditableNumber($arr_data_camera , $queryParams);
        //dump($camera_response);
        //dd("stop");

        // если ответ API правильный то добавить флеш-сообщение о добавлении номера
        if( $camera_response != "result=success" ){
            //$this->addFlash('saved_number', trim($number_new) );
            $this->addFlash('saved_number', $number_new_replace );
        }
        // если ответ API негативный, добавить флеш-сообщение об ошибке
        else{
            $this->addFlash('error_saved_number', true );
        }

        // ... логировать неуспешно добавленый номер и камеры
        //$this->numberFailReport( trim($number), $cameras_response );
        //dd("stop save or not save");

        return $this->redirectToRoute("numbers_all");
    }


    // страница для добавления номеров из файла
    #[Route('/numbers/add-from-file', name: 'numbers_add_from_file', methods: ['GET'])]
    public function numbersAddFromFile(): Response
    {
        //$this->addFlash('numbers_added', true );
        return $this->render("numbers/_numbers-file-add.html.twig");
    }


    #[Route('/numbers/get-file', name: 'numbers_get_file', methods: ['POST'])]
    public function getNumbersFile(Request $request): Response
    {
        //dd( $request->files->get("fileToUpload") );

        // удалить все старые файлы из папки
        $files = array_diff(scandir("../var/storage-numbers-file/"), array('.', '..'));
        //dd($files);
        foreach ($files as $file) {
            unlink("../var/storage-numbers-file/" . $file);
        }

        // сохранение файла в папку
        $file_request = $request->files->get("fileToUpload");

        $originalFilename = pathinfo($file_request->getClientOriginalName(), PATHINFO_FILENAME);
        // this is needed to safely include the file name as part of the URL
        //$safeFilename = $slugger->slug($originalFilename);
        //$newFilename = $safeFilename.'-'.uniqid().'.'.$brochureFile->guessExtension();

        $file_full_name = ($originalFilename . '.'.$file_request->guessExtension());

        $file_request->move("../var/storage-numbers-file/", $file_full_name);


        // запуск чтения файла
        $inputFileType = 'Xlsx';
        //$inputFileName = '../var/test-3.xlsx';
        $inputFileName = '../var/storage-numbers-file/' . $file_full_name;
        //dd($inputFileName);

        //  Create a new Reader of the type defined in $inputFileType
        $reader = IOFactory::createReader($inputFileType);

        //  Advise the Reader that we only want to load cell's that contain actual content
        //$reader->setReadEmptyCells(false);

        //  Advise the Reader that we only want to load cell data
        $reader->setReadDataOnly(true);


        $spreadsheet = $reader->load($inputFileName);
        //dump($spreadsheet);

        $worksheet = $spreadsheet->getActiveSheet();
        //dump($worksheet);

        // объявление массива для записи данных номеров из файла xlsx
        $arr_result = array();

        $rowIterator = $worksheet->getRowIterator();
        foreach ($rowIterator as $key_row => $row) {
            //dump($row->getRowIndex());

            // пропустить первую строку с названиями колонок
            if ($row->getRowIndex() == 1) { //
                continue;
            }

            $columnIterator = $row->getCellIterator();
            // итератор ячеек setIterateOnlyExistingCells() true.
            // Это заставляет итератор циклически проходить по ячейкам в диапазоне листа,
            // которые были установлены.
            $columnIterator->setIterateOnlyExistingCells(true);
            //dd($columnIterator);

            foreach ($columnIterator as $key_cell => $cell) {
                switch ($key_cell) {
                    case "A":
                        $arr_result[$key_row]["number"] = $cell->getValue();
                        break;
                    case "B":
                        $arr_result[$key_row]["list_type"] = intval($cell->getValue());
                        break;
                    case "C":
                        $date = SharedDate::excelToDateTimeObject($cell->getValue());
                        $arr_result[$key_row]["date_start"] = $date->format("Y-m-d H:i:s");
                        break;
                    case "D":
                        $date = SharedDate::excelToDateTimeObject($cell->getValue());
                        $arr_result[$key_row]["date_end"] = $date->format("Y-m-d H:i:s");
                        break;
                    case "E":
                        $arr_result[$key_row]["note"] = $cell->getValue();
                        break;
                }
            }
        }
        //dump($arr_result);

        // выбор всех камер для массового назначения номеров
        $files = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
        //dump($files);
        // объвления сбороного массива параметров всех камер для мульти-курла
        $cameras_params = array();
        foreach ($files as $file) {
            $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
            //dd($f_content);
            $arr_data_camera = json_decode($f_content, true);
            //dd($arr_data_camera);
            $cameras_params[] = $arr_data_camera;
        }


        // объявление переменной для вывода сообщения о результатах добавления номера
        $saved_number_result = false;
        // объявление переменной для списка добавленных номеров
        $saved_number_list = "";

        // подготовка данных и запросы мультикурла для каждого номера из файла
        foreach($arr_result as $key => $number_data){

            // если в существует номер авто и элемент массива правильный
            if(isset($number_data["number"])){

                // удалить все символы, кроме латиницы и цифр
                $number_replace = preg_replace("/[^a-zA-Z0-9]/u", "", $number_data["number"]);

                //$saved_number_list .= $number_data["number"] . "<br>";
                $saved_number_list .= $number_replace . "<br>";

                // установить обязательные параметры массива
                $queryParams = [
                    'action' => 'add.lprlist.plate',
                    'plate_type' => $number_data["list_type"],
                    //"plate_license" => $number_data["number"],
                    "plate_license" => $number_replace
                ];

                // если выбраны обе даты ...
                if (empty($number_data["date_start"]) || empty($number_data["date_end"])) {
                    $queryParams["validtype"] = 0;
                } else {
                    // переформатирование дат
                    $timeStart = $number_data["date_start"];
                    $timeEnd = $number_data["date_end"];
                    //dump($date_start , $date_end , $timeStart, $timeEnd);

                    if ($timeEnd > $timeStart) {
                        $queryParams["validtype"] = 1;
                        $queryParams["validtimestart"] = $timeStart;
                        $queryParams["validtimeend"] = $timeEnd;
                    } else {
                        $queryParams["validtype"] = 0;
                    }
                }

                // если заметка не пустая, то записать её в массив
                if (!empty(trim($number_data["note"]))) {
                    $queryParams["note"] = trim($number_data["note"]);
                }
                //dump($queryParams);


                // запрос к АПИ-сервису всех камер сразу
                $cameraService = new CameraApiService();
                $cameras_response = $cameraService->sendMultiNumber($cameras_params, $queryParams);
                //dump($cameras_response);


                // перебор с целью проверить добавился ли номер хотя бы на одну камеру
                foreach ($cameras_response as $camera_response) {
                    if ($camera_response == "result=success") {
                        $saved_number_result = true;
                        break;
                    }
                }

                // ... логировать неуспешно добавленый номер и камеры
                //$this->numberFailReport( $number_data["number"], $cameras_response );
                $this->numberFailReport($number_replace, $cameras_response);

            }
        }

        //dd($saved_number_list );
        //dd("stop");

        // вывод сообщения если какой-то номер добавлен успешно
        if($saved_number_result) {
            $this->addFlash('numbers_added', $saved_number_list);
        }

        return $this->redirectToRoute("numbers_add_from_file");

    }


}
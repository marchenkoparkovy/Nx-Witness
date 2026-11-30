<?php

namespace App\Services;


class CameraApiService
{

    public function requestCamera(string $url_cam)
    {
        $ch = curl_init($url_cam);

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/plain'));
        //curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json , charset=UTF-8'));

        // CURLOPT_RETURNTRANSFER— true
        // вернуть перевод как string возвращаемое значение curl_execв
        // место его непосредственного вывода.
        // без этой опции выводит в браузер !!!
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);

        curl_setopt($ch, CURLOPT_TIMEOUT, 1);

        $return_data = curl_exec($ch);

        curl_close($ch);

        //dd($return_data);
        //dump($return_data);

        return $return_data;

    }


    // метод НЕ используется, вместо него sendMultiNumber
    // public function sendNumber(string $url_cam, array $queryParams)
    // ---------------------------------------------------------------
    // запрос на редактирование номерa 1 камеры
    public function sendEditableNumber(array $camera_params, array $query_params)
    {
        //dump($camera_params, $query_params);

        $url_cam = "http://" . rawurlencode($camera_params["login"]) . ":" . rawurlencode($camera_params["password"])
            . "@" . $camera_params["ip"] . ":" . $camera_params["port"]
            . "/cgi-bin/operator/operator.cgi";

        $url = $url_cam . '?' . http_build_query($query_params);
        //dump($url);

        /*
        //$url_edit =  "http://admin:Mega1377@192.168.1.191/cgi-bin/operator/operator.cgi?action=update.lprlist.plate&old_plate_type=1&old_plate_license=KA2313HK&new_plate_type=2&new_plate_license=KA2315HK&validtype=1&validtimestart=2021-04-1900:00:00&validtimeend=2021-05-01 00:00:00&note=test"
        //$url = 'http://admin:Mega1377@83.142.232.131:8585/cgi-bin/operator/operator.cgi';
        */

        // Инициализация сеанса curl
        $ch = curl_init();
        // Установка URL
        curl_setopt($ch, CURLOPT_URL, $url );
        // Установка CURLOPT_RETURNTRANSFER (вернуть ответ в виде строки)
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 2);

        $output = curl_exec($ch);
        // закрытие сеанса curl
        curl_close($ch);

        //dd($output);
        return $output;

    }


    // multi - отправка номера на все камеры одновреманно
    public function sendMultiNumber(array $cameras_params, array $query_params)
    {
        //dump($cameras_params, $query_params);

        // Возвращает новый мультидескриптор модуля cURL
        $multi = curl_multi_init();
        $arr_channels = array();
        // массив заданий для мультикурла
        $arr_response = array();

        foreach($cameras_params as $camera_params){

            $url_cam = "http://" . rawurlencode($camera_params["login"]) . ":" . rawurlencode($camera_params["password"])
                . "@" . $camera_params["ip"] . ":" . $camera_params["port"]
                . "/cgi-bin/operator/operator.cgi";


            $url = $url_cam . '?' . http_build_query($query_params);
            //dd($url);

            // Инициализация сеанса curl
            $ch = curl_init();
            // Установка URL
            curl_setopt($ch, CURLOPT_URL, $url );
            // Установка CURLOPT_RETURNTRANSFER (вернуть ответ в виде строки)
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_TIMEOUT, 5);

            // Добавляет обычный cURL-дескриптор к набору cURL-дескрипторов
            curl_multi_add_handle($multi, $ch);

            $arr_channels[$camera_params["id"]] = $ch;

        }

        //dump($arr_channels);
        //dd($arr_devices_current);

        // количество активных потоков
        $active = null;
        // Выполняем все запросы одновременно
        do {
            $status = curl_multi_exec($multi, $active);
            // Ждёт, пока хотя в одном соединении мультидескриптора cURL
            // не станут возможными считывание или запись данных
            curl_multi_select($multi);
        } while ($active && $status == CURLM_OK);


        foreach ($arr_channels as $id => $channel) {

            $return_data = curl_multi_getcontent($channel);

            //$return_data_status = json_decode($return_data, true);
            $arr_response[$id] = trim($return_data) ;
            /// sk
            // "result=exist" - ответ, если такой номер у камеры уже есть

            // удаляем поток из мультикурла
            curl_multi_remove_handle($multi, $channel);
        }

        //dd($arr_response);
        return $arr_response;
    }


    // запрос на удаление номерa с 1 камеры
    public function deleteNumberFromCamera(string $number, array $arr_data_camera)
    {
        $str_query = http_build_query([ "action" => "del.lprlist.plate" , "del_plate_license" => $number ]);

        // url запроса для API-сервиса
        $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
            . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
            . "/cgi-bin/operator/operator.cgi?" . $str_query;
        //dd($url_cam);

        $ch = curl_init($url_cam);

        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/plain'));
        //curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json , charset=UTF-8'));

        // CURLOPT_RETURNTRANSFER— true
        // вернуть перевод как string возвращаемое значение curl_execв
        // место его непосредственного вывода.
        // без этой опции выводит в браузер !!!
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);

        curl_setopt($ch, CURLOPT_TIMEOUT, 2);

        $return_data = curl_exec($ch);

        curl_close($ch);

        //dd($return_data);

        return $return_data;

    }


    // multi - удаление номера со всех камер одновреманно
    public function deleteMultiNumber(array $cameras_params, array $query_params)
    {
        //dd($cameras_params, $query_params);

        // Возвращает новый мультидескриптор модуля cURL
        $multi = curl_multi_init();
        $arr_channels = array();
        // массив заданий для мультикурла
        $arr_response = array();

        foreach($cameras_params as $camera_params){

            $url_cam = "http://" . $camera_params["login"] . ":" . $camera_params["password"]
                . "@" . $camera_params["ip"] . ":" . $camera_params["port"]
                . "/cgi-bin/operator/operator.cgi?" . http_build_query($query_params);
            //dump($url);

            // Инициализация сеанса curl
            $ch = curl_init();
            // Установка URL
            curl_setopt($ch, CURLOPT_URL, $url_cam );
            // Установка CURLOPT_RETURNTRANSFER (вернуть ответ в виде строки)
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_TIMEOUT, 5);

            // Добавляет обычный cURL-дескриптор к набору cURL-дескрипторов
            curl_multi_add_handle($multi, $ch);

            $arr_channels[$camera_params["id"]] = $ch;

        }

        //dump($arr_channels);
        //dd($arr_devices_current);

        // количество активных потоков
        $active = null;
        // Выполняем все запросы одновременно
        do {
            $status = curl_multi_exec($multi, $active);
            // Ждёт, пока хотя в одном соединении мультидескриптора cURL
            // не станут возможными считывание или запись данных
            curl_multi_select($multi);
        } while ($active && $status == CURLM_OK);


        foreach ($arr_channels as $id => $channel) {

            $return_data = curl_multi_getcontent($channel);

            //$return_data_status = json_decode($return_data, true);
            $arr_response[$id] = $return_data ;

            // удаляем поток из мультикурла
            curl_multi_remove_handle($multi, $channel);
        }

        //dd($arr_response);
        return $arr_response;
    }





    public function sendOpenRelay(array $arr_data_camera, array $query_params)
    {
        //dump($arr_data_camera, $query_params);
        //$url_cam = "http://admin:Mega1377@83.142.232.131:8586/cgi-bin/operator/operator.cgi?action=set.event.io&format=json";

        $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
            . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
            . "/cgi-bin/operator/operator.cgi?action=set.event.io&format=json";

        /*
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,       // Basic Auth
            CURLOPT_USERPWD => "admin:Mega1377",      // Логин:пароль
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Content-Length: " . strlen($payload)
            ]
        ]);
        $response = curl_exec($ch);
        if(curl_errno($ch)) {
            echo "Ошибка: " . curl_error($ch);
        } else {
            echo "Ответ:\n" . $response;
        }
        curl_close($ch);
        dd( $response);
        */


        $header = [
            "Content-Type: application/json",
            //"Content-Length: " . strlen($payload)
        ];

        $ch = curl_init($url_cam);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_POST, 1);

        $payload = json_encode($query_params);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload );

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);

        $return_curl = curl_exec($ch);
        //dd($return_curl , json_decode($return_curl, true));

        if( $return_curl ){
            //dd("all ok");
            $arr_return_curl = json_decode($return_curl, true);
            if( isset($arr_return_curl["setState"]) ) {
                if ($arr_return_curl["setState"] == "succeed") {
                    return true;
                }
            }
        }

        return false;

    }

}
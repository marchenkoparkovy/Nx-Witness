<?php

// src/Command/CreateTestCommand.php
namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use Psr\Log\LoggerInterface;
use App\Services\CameraApiService;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;


class RemoveOldNumbersCommand extends Command
{
    private $logger;
    private $cameraService;
    private $parameterBag;

    public function __construct(
        LoggerInterface $logger,
        CameraApiService $cameraService,
        ParameterBagInterface $parameterBag)
    {
        $this->logger = $logger;
        $this->cameraService = $cameraService;
        $this->parameterBag = $parameterBag;

        parent::__construct();
    }


    // the name of the command (the part after "bin/console")
    protected static $defaultName = "app:remove-old-numbers";

    //// php bin/console app:remove-old-numbers
    //// ***** php C:\OpenServer\domains\symfony-6-01\bin\console app:remove-old-numbers



    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $app_dir = $this->parameterBag->get('kernel.project_dir');
        //$this->logger->error("CRON DIR " );

        $files = array_diff(scandir($app_dir . "/var/storage-cameras/"), array('.', '..'));
        //dd($files);

        // результирующий массив со всех камер
        $arr_numbers = array();

        foreach ($files as $file) {

            $f_content = file_get_contents($app_dir . '/var/storage-cameras/' . $file, true);
            //dd($f_content);

            $arr_data_camera = json_decode($f_content, true);
            //dd($arr_data_camera);

            // url запроса для API-сервиса
            $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
                . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
                . "/cgi-bin/operator/operator.cgi?action=get.lpr.list&start=0&end=9999";
            //dump($url_cam);

            // запрос каждой камеры по API
            $camera_response = $this->cameraService->requestCamera($url_cam);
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


                    // перебор массива ответов
                    foreach($arr_cleaned as $key => $value){

                        // разбить элемент ответа в массив по разделителю ":"
                        $arr_temp = explode(":", $value);
                        //dump($value, $arr_temp);

                        // выбрать только если ответ содержит даты ( он длиннее 7 элементов ) ...
                        if(count($arr_temp) > 7){
                            //dump($arr_temp);
                            $arr_numbers[] = [
                                "cam_id" => $arr_data_camera["id"],
                                "number" => $arr_temp[1],
                                // перобразовать элементы дат
                                "date_start" => $arr_temp[4] . ":" . $arr_temp[5] . ":" . $arr_temp[6],
                                "date_end" => $arr_temp[7] . ":" . $arr_temp[8] . ":" . $arr_temp[9]
                            ];
                        }
                    }
                    //$arr_numbers[] = $arr_n_00;
                }
            }

        }
        //dump($arr_numbers);


        // установить дату-время сейчас
        $date_now = date("Y-m-d H:i:s");

        foreach($arr_numbers as $one_number){

            // если СЕЙЧАС больше времени, чем окончание срока дата-время для номера ...
            if($date_now >= $one_number["date_end"]) {
                //dump($one_number);


                $f_camera = file_get_contents($app_dir . '/var/storage-cameras/cam-' . $one_number["cam_id"] . ".log", true);
                //dd($f_camera);
                $arr_data_camera = json_decode($f_camera, true);

                // запрос камеры по API для удаления номера
                $camera_response = $this->cameraService->deleteNumberFromCamera($one_number["number"], $arr_data_camera);
                //dump($camera_response);

            }
        }

        // для тестирования в логах
        //$this->logger->error("CRON worked at " . date("Y-m-d H:i:s"));

        // для вывода в терминале
        //$output->write('create as sk');

        // return this if there was no problem running the command
        // (it's equivalent to returning int(0))
        return Command::SUCCESS;

    }
}
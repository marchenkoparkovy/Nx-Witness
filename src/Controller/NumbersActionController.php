<?php

namespace App\Controller;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

use Psr\Log\LoggerInterface;


#[IsGranted('ROLE_USER')]
class NumbersActionController extends AbstractController
{
/*
    #[Route('/numbers/all', name: 'numbers_all', methods: ['GET'])]
    public function index(Request $request, LoggerInterface $logger): Response
    {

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

        // массив со всех камер для формы
        $arr_cameras = array();

        // результирующий массив со всех камер
        $arr_numbers = array();
        // массив камер доступных польз.
        $arr_cams_relay = array();


        foreach($files as $file){

            $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
            //dd($f_content);

            $arr_data_camera = json_decode($f_content, true);
            //dd($arr_data_camera);

            if( in_array($arr_data_camera["id"], $arr_user_cams_ids) ) {

                $arr_cams_relay[] = $arr_data_camera;

                // заполнение массива камер для формы
                $arr_cameras[] = ["id" => $arr_data_camera["id"], "name" => $arr_data_camera["name"]];

                // url запроса для API-сервиса
                $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
                    . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
                    . "/cgi-bin/operator/operator.cgi?action=get.lpr.list&start=0&end=9999";
                //dump($url_cam);

                // запрос камеры по API
                $cameraService = new CameraApiService();
                $camera_response = $cameraService->requestCamera($url_cam);

                //$camera_response = "total_list_num=170 lpr_list={[2:KI7578AB:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%92%D0%BE%D1%80%D0%BE%D1%89%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%86%D0%9C%2D%D0%94%D0%B8%D1%81%D0%BF%D0%B5%D1%87%D0%B5%D1%80%20%D0%9F%D0%BE%D0%B6%2E%D0%9F%D0%BE%D1%81%D1%82],[2:KA9973KI:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA9828EB:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%9A%D0%BE%D0%B2%D0%BB%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%90],[2:KA9607AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA9554PI:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9A%D0%BE%D1%86%D1%8E%D0%B1%D0%B0%D0%B9%D0%BB%D0%BE%20%D0%9E],[2:KA9527MA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA9245HE:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92%2D%D0%9E%D0%A4%D0%86%D0%A1%20%D0%BA%D0%BE%D0%BC%D0%BF%D0%B0%D0%BD%D1%96%D1%97],[2:KA9209MI:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%A1%D0%BB%D1%83%D0%B6%D0%B1%D0%BE%D0%B2%D0%B8%D0%B9],[2:KA9152HK:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A2%D0%B5%D1%85%2D%D0%A1%D0%B0%D0%BD%D0%BE%D1%86%D1%8C%D0%BA%D0%B8%D0%B9%20%D0%92%D0%93],[2:KA9149AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA9018ME:0:0:::%D0%A1%D0%9C%D0%90%D0%A0%D0%A2%20%D0%A2%D0%95%D0%A5%D0%9D%D0%9E],[2:KA8796MP:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D0%BB%D1%83%D0%B6%D0%B1%D0%BE%D0%B2%D0%B8%D0%B9%202],[2:KA8622IC:0:0:::%D0%92%D0%BA%D0%B0%D0%B7%D1%96%D0%B2%D0%BA%D0%B0%20%2D%D0%9C%D0%9E%D0%92%20%2D%D0%93%D0%A1%D0%90],[2:KA8606PC:0:0:::%D0%A1%D0%9E%D0%9B%D0%90%D0%A0%2D%D0%A1%D0%B0%D1%80%D0%B0%D0%B6%D0%B0%20%D0%A1%D0%92],[2:KA8438ME:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%20%2D%20%D0%93%D0%B5%D1%80%D0%B0%D1%81%D0%B8%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9C],[2:KA8337TC:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%A4%D1%96%D0%BD%D1%8C%D0%BA%D0%BE%20%D0%90%D0%9E],[2:KA8337PC:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%A4%D1%96%D0%BD%D1%8C%D0%BA%D0%BE%20%D0%90%D0%9E],[2:KA8337AO:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%A4%D1%96%D0%BD%D1%8C%D0%BA%D0%BE%20%D0%90%D0%9E],[2:KA8100CC:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D1%84%D1%96%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%A1%D0%9C%2D%D0%97%D0%B0%D1%81%D1%82%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80%D0%B0],[2:KA8083BE:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9A%D0%BE%D0%BC%D0%B0%D1%80%D0%B5%D1%83%D1%81%20%D0%92%D0%92%2D%D0%A2%D0%B5%D1%85%2D%D0%92%D1%96%D0%B4%D0%B4%D1%96%D0%BB],[2:KA7748BI:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:KA7715PM:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9B%D0%B0%D0%B2%D1%80%D1%96%D0%BD%D0%BE%D0%B2%D0%B0%20%D0%A2],[2:KA7641MP:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9C%D0%B0%D0%B3%D0%B4%D0%B8%D1%87%20%D0%9E%D0%92%2D%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80],[2:KA7536XM:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA7523XT:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA7432PC:0:0:::%D0%9D%D0%B0%D0%B3%D0%BE%D1%80%D0%BD%D1%8E%D0%BA%2D%D0%94%D0%B0%D0%BD%D0%B8%D0%BB%D1%8E%D0%BA%20%D0%9E],[2:KA7382EP:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9C%D0%BE%D1%88%D0%BA%D0%BE%20%D0%92],[2:KA7324AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA7181ET:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA7076CO:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:KA7034MM:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%AF%D1%80%D0%B5%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9C%D0%94%2D%D0%9C%D0%B5%D0%BD%D0%B5%D0%B4%D0%B6%D0%B5%D1%80%D0%90%D0%B4%D0%BC%D1%96%D0%BD%D0%94%D1%96%D1%8F%D0%BB],[2:KA6791AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA6757KK:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA6755PX:0:0:::CH%2D%D0%A2%D0%BA%D0%B0%D1%87%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9C],[2:KA6654OO:0:0:::%D0%9D%D0%B0%D1%83%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9E%D0%90],[2:KA6644AO:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9B%D0%BE%D0%BA%D0%BE%D1%82%D0%B0%20%D0%90],[2:KA6624AM:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:KA6456PC:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A2%D1%80%D0%B0%D0%BD%D0%B4%D0%B0%D1%84%D1%96%D0%BB%D0%BE%D0%B2%20%D0%84%D0%A1%2D%D0%97%D0%B0%D1%81%D1%82%2D%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80%D0%B0],[2:KA6388PI:0:0:::%D0%A1%D0%BE%D0%BB%D0%B0%D1%80%2D%D0%9B%D1%96%D1%81%D0%BD%D1%96%D1%87%D1%83%D0%BA%20%D0%93%D0%93],[2:KA6248MC:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D1%82%D0%B5%D0%BF%D0%B0%D0%BD%D1%87%D1%83%D0%BA%20%D0%92%D0%9F%2D%D1%82%D0%B5%D1%85%2D%D0%B2%D1%96%D0%B4%D0%B4%D1%96%D0%BB],[2:KA6174IB:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D0%BB%D1%83%D0%B6%D0%B1%D0%BE%D0%B2%D0%B8%D0%B9%2D%D0%A7%D0%B5%D1%80%D1%96%D0%B4%D0%BD%D0%B8%D1%87%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9C%D0%9F],[2:KA5895PE:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D0%B2%D1%96%D1%82%D0%BB%D0%B0%D0%BA%D0%BE%D0%B2%20%D0%9E%D0%A1%2D%D0%BE%D1%84%D1%96%D1%86%D1%96%D0%B0%D0%BD%D1%82],[2:KA5861PT:0:0:::%D0%91%2D2%20%2D%D0%84%D0%B2%D0%BC%D1%96%D0%BD%20%D0%90%D0%9C],[2:KA5838PH:0:0:::%D0%91%2D2%20%2D%20%D0%90%D1%81%D0%B0%D0%B4%D1%87%D0%B5%D0%B2%20%D0%AE],[2:KA5827TB:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%91%D0%9C%D0%92],[2:KA5812II:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D0%BB%D0%BE%D0%B1%D0%BE%D0%B4%D1%8F%D0%BD%D0%B8%D0%BA%20%D0%AE%D0%9F%2D%D1%82%D0%B5%D1%85%20%2D%D0%B2%D1%96%D0%B4%D0%B4%D1%96%D0%BB],[2:KA5638EO:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%9A%D0%BE%D0%B2%D0%BB%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%90],[2:KA5421MB:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA5259PA:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%92%D0%B5%D1%80%D0%B3%D0%B5%D0%BB%D0%B0%20%D0%A1%D0%9F%2D%D0%B4%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80%20%D0%B7%20%D0%BF%D1%80%D0%BE%D0%B4%D0%B0%D0%B6%D1%83],[2:KA5160KE:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9A%D0%BE%D0%BB%D0%B5%D1%81%D0%BD%D1%96%D0%BA%20%D0%92],[2:KA4922KX:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:KA4909PC:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%A5%D0%BE%D0%BF%D0%B5%D1%80%D1%96%D1%8F%20%D0%90],[2:KA4900OO:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA4856HT:0:0:::%D0%A1%D0%9D%2D%D0%A8%D0%B8%D0%BD%D0%BA%D0%B0%D1%80%20%D0%92%D0%A1],[2:KA4619AC:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%A5%D0%BE%D0%BF%D0%B5%D1%80%D1%96%D1%8F%20%D0%90],[2:KA4588OT:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA4559IC:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA4521TH:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA4497CE:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90%2D%D0%9F%D0%95%D0%A2%D0%A0%D0%9E],[2:KA4203AP:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90%2D%D0%9F%D0%95%D0%A2%D0%A0%D0%9E],[2:KA4201EI:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA4136IP:0:0:::%D0%91%2D2%20%20%20%D0%84%D0%B2%D0%BC%D1%96%D0%BD%20%D0%90%D0%9C%2D%D0%A1%D0%BB%D1%83%D0%B6%D0%B1%D0%BE%D0%B2%D0%B0],[2:KA3853PM:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:KA3632IP:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%93%D0%92%D0%AE%2D%D0%A1%D0%BB%D1%83%D0%B6%D0%B1%D0%BE%D0%B2%D0%B0],[2:KA3630CI:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA3628IP:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C%2D%D0%91%D0%A3%D0%A1],[2:KA3142KK:0:0:::%D0%A1%D0%9E%D0%9B%D0%90%D0%A0%2D%D0%9A%D1%83%D1%80%D0%B0%D0%B9%20%D0%86%D0%9E],[2:KA3090ET:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA2600KK:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:KA2600EE:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:KA2494IA:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%92%D0%B0%D0%BB%D1%8E%D1%85%20%D0%A1%D0%AE%2D%D0%B0%D0%B4%D0%BC%D1%96%D0%BD%D1%96%D1%81%D1%82%D1%80%D0%B0%D1%82%D0%BE%D1%80],[2:KA2304MP:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA2273CX:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA2171MT:0:0:::%D0%9D%D0%B0%D1%83%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9E%D0%90],[2:KA2043XT:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA1844IK:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9C%D0%BE%D1%82%D1%83%D0%B7%D0%BE%D0%B2%20%D0%9C],[2:KA1758TE:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA1697KB:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA1451IT:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA1292PC:0:0:::%D0%A1%D0%9D%2D%D0%A1%D0%BE%D1%80%D0%BE%D0%BA%D1%83%D0%BD%20%D0%90%2D90%D0%9F%D0%9C],[2:KA1259CH:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%93%D1%80%D0%B8%D1%86%D1%83%D0%BD%20%D0%84%D0%9C%2D%D0%A2%D0%B5%D1%85%2E%20%D0%B4%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80],[2:KA1234AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA1170MO:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0929EB:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2DC%D0%BB%D1%83%D0%B6%D0%B1%D0%BE%D0%B2%D0%B8%D0%B9],[2:KA0854MO:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9C%D1%83%D1%85%D1%96%D0%BD%D0%B0%20%D0%92%D0%9C%2D%D0%91%D1%83%D1%85%D0%B3%D0%B0%D0%BB%D1%82%D0%B5%D1%80],[2:KA0731OX:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0666HP:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0634BP:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0275BT:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0088TC:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%9C%D0%BE%D1%80%D0%BE%D0%B7%D0%BE%D0%B2%20%D0%91],[2:KA0086MH:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0079CC:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0055KK:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0055BI:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0009BC:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0009AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0008HI:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:KA0003TM:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:GT53AMG:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%92%D0%B5%D1%80%D0%B3%D0%B5%D0%BB%D0%B0%20%D0%A1%D0%9F%2D%D0%B4%D0%B8%D1%80%2E%D0%B7%20%D0%BF%D1%80%D0%BE%D0%B4%D0%B0%D0%B6%D1%83],[2:DP324006:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:CB8370BH:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%91%D0%BE%D0%B6%D0%BA%D0%BE%20%D0%A1],[2:BM4183CI:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9F%D0%BE%D0%BF%D0%B5%D1%80%D0%B5%D1%87%D0%BD%D0%B8%D0%B9%20%D0%90%D0%9F%2D%D0%BE%D1%84%D1%96%D1%86%D1%96%D0%B0%D0%BD%D1%82],[2:BK3391IT:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9B%D0%B0%D0%B3%D0%B5%D1%80%D0%A5%D0%B0%D1%83%D1%81],[2:BI1215BX:0:0:::%D0%A1%D0%9D%2D%D0%A8%D0%B8%D0%BD%D0%BA%D0%B0%D1%80%D1%8C%20%D0%92%D0%A1],[2:BH6906TP:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%9C%D0%B0%D0%BA%D0%B5%D1%94%D0%B2%20%D0%9E],[2:BC3101TP:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9F%D0%BE%D0%B7%D0%BD%D1%8F%D0%BA%20%D0%92],[2:BA1954CO:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%93%D1%80%D0%B5%D0%B1%D0%B5%D0%BB%D1%8C%D0%BD%D0%B8%D0%BA%20%D0%94],[2:AX7289ME:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%94%D0%B5%D1%88%D0%B5%D0%B2%D0%B8%D1%85%20%D0%A0%D0%90%2D%D0%B0%D0%B4%D0%BC%D1%96%D0%BD%D1%96%D1%81%D1%82%D1%80%D0%B0%D1%82%D0%BE%D1%80],[2:AP5331IM:0:0:::%D0%A1%D0%9E%D0%9B%D0%90%D0%A0%2D%D0%92%D1%96%D0%B4%D1%8F%D1%81%D0%BE%D0%B2%20%D0%9E%D0%9A],[2:AO8064IE:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:AO7663IH:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:AO6838IB:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92%2D%D0%9E%D0%A4%D0%86%D0%A1%20%D0%BA%D0%BE%D0%BC%D0%BF%D0%B0%D0%BD%D1%96%D1%97],[2:AO5455CT:0:0:::%D0%A1%D0%9E%D0%9B%D0%90%D0%A0%2D%D0%84%D1%80%D0%B5%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%92%D0%BB%D0%B0%D0%B4%D0%B8%D1%81%D0%BB%D0%B0%D0%B2%2D%D0%9D%D0%AE%D0%90],[2:AO0559HO:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:AO0002CK:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:AO0002BX:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:AO0002BH:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D0%9C%D0%92],[2:AI9197ME:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%AF%D1%86%D1%83%D0%BA%20%D0%92],[2:AI7008MH:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%92%D0%BE%D0%B9%D1%82%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%9C%D0%92%2D%D0%97%D0%9D%D0%92%20%D0%BA%D0%BB%D1%96%D0%BD%D1%96%D0%BD%D0%B3%D1%83],[2:AI6611HC:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%91%D1%83%D1%80%D1%8F%D0%BA%20%D0%9E%2E%20%D0%9C%2E%2D%D0%9F%D0%BE%D0%B6%D0%B5%D0%B6%D0%BD%D0%B0%20%D0%B1%D0%B5%D0%B7%D0%BF%D0%B5%D0%BA%D0%B0],[2:AI6389HI:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:AI3307TI:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%90%D0%BB%D0%B5%D0%BA%D1%81%D0%B5%D1%94%D0%B2%D0%B0%20%D0%90],[2:AI2998YB:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%A8%D1%83%D0%BB%D1%8F%D0%BA%20%D0%90],[2:AI1216HB:0:0:::%D0%A1%D0%9D%2D%D0%9A%D0%BE%D1%80%D0%BD%D1%96%D1%94%D0%BD%D0%BA%D0%BE%20%D0%9E%D0%A1%2D%D0%A3%D0%94%D0%9E],[2:AI0810TA:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%93%D1%80%D0%B8%D1%86%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%92],[2:AH8144KA:0:0:::%D0%91%D0%BE%D0%BD%D0%B4%D0%B0%D1%80%D0%B5%D0%BD%D0%BA%D0%BE%20%20%D0%AE],[2:AH3907MH:0:0:::%D0%91%2D2%20%D0%84%D0%B2%D0%BC%D1%96%D0%BD%20%D0%92%D0%9C],[2:AH0563IC:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A0%D0%B5%D1%83%D1%86%D1%8C%D0%BA%D0%B8%D0%B9%20%D0%9E%D0%92%2D%D0%97%D0%B0%D1%81%D1%82%D0%A2%D0%B5%D1%85%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80%D0%B0],[2:AA9943PP:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:AA9699KT:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D0%BE%D0%BB%D0%BE%D0%B2%D0%B9%D0%BE%D0%B2%D0%B0%20%D0%96%D0%9C%2D%D0%9D%D0%92%20%D0%BA%D0%BB%D1%96%D0%BD%D1%96%D0%BD%D0%B3%D1%83],[2:AA9627YB:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9F%D0%BE%D0%BD%D0%BE%D0%BC%D0%B0%D1%80%D1%8C%D0%BE%D0%B2%20%D0%A1],[2:AA9419AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:AA8815TO:0:0:::%D0%A0%D0%9D%D0%91%D0%9E%2D%D0%A6%D0%9F%D0%94%2D%D0%9A%D1%83%D1%85%D0%B0%D1%80%20%D0%9E],[2:AA8435YB:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A1%D1%82%D1%80%D0%B0%D1%88%D0%BA%D0%BE%20%D0%9B%D0%9E%2D%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80],[2:AA8424YC:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9C%D0%B0%D0%B9%D1%81%D1%82%D1%80%D0%B5%D0%BD%D0%BA%D0%BE%D0%90%D0%90%2D%D0%97%D0%B0%D1%81%D1%82%D1%83%D0%BF%D0%BD%D0%B8%D0%BA%20%D0%B4%D0%B8%D1%80%D0%B5%D0%BA%D1%82],[2:AA7702AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:AA7700OT:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%84%D1%84%D1%96%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%A1%D0%9C%2D%D0%97%D0%B0%D1%81%D1%82%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80%D0%B0],[2:AA7695AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:AA7678IK:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%94%D0%B5%D0%B3%D1%82%D1%8F%D1%80%20%D0%AE],[2:AA7292AA:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:AA6886MT:0:0:::%D0%A1%D0%9E%D0%9B%D0%90%D0%A0%2D%D0%9C%D0%BE%D1%81%D1%82%D0%B5%D0%BD%D0%B5%D1%86%D1%8C%20%D0%9D%D0%92],[2:AA6624AM:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:AA6398YD:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%9F%D0%BE%D0%BD%D0%BE%D0%BC%D0%B0%D1%80%D1%8C%D0%BE%D0%B2%20%D0%A1],[2:AA5543KT:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%90%D0%B2%D1%80%D0%B0%D0%BC%D1%87%D1%83%D0%BA%20%D0%AF],[2:AA5090MT:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A8%D0%B8%D1%88%D0%BA%D0%BE%D0%B2%D1%81%D1%8C%D0%BA%D0%B8%D0%B9%20%D0%9E%D0%86%2D%D0%A2%D0%B5%D1%85%20%D0%B2%D1%96%D0%B4%D0%B4%D1%96%D0%BB],[2:AA4967OH:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9C%D0%BE%D1%88%D0%BA%D0%BE%20%D0%92],[2:AA4044OA:0:0:::%D0%9A%D0%92%D0%A6%2DCatering%2D%D0%A1%D0%B2%D1%96%D0%B4%D0%B5%D1%80%D1%81%D1%8C%D0%BA%D0%B8%D0%B9%20%D0%86],[2:AA4043BP:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%93%D0%92%D0%AE],[2:AA3883OA:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:AA3853PM:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%A3%D0%A1],[2:AA3833XH:0:0:::%D0%91%2D2%20%D0%84%D0%B2%D0%BC%D1%96%D0%BD%20%D0%90%D0%9C],[2:AA3649MH:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%92%D1%96%D0%B4%D0%B4%D1%96%D0%BB%20%D0%BE%D1%85%D0%BE%D1%80%D0%BE%D0%BD%D0%B8%2D%D0%9D%D0%B3%D0%BE%D1%80%D0%BD%D1%8E%D0%BA%20%D0%92%D0%92],[2:AA3501MT:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%9D%D0%B0%D1%83%D0%BC%D0%B5%D0%BD%D0%BA%D0%BE%20%D0%AE%2E%D0%90%2D%D0%94%D0%B8%D1%80%D0%B5%D0%BA%D1%82%D0%BE%D1%80],[2:AA3428YD:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%96%D0%B0%D0%BA%D0%BE%D0%B2%D1%81%D1%8C%D0%BA%D0%B0%20%D0%94%D0%92%2D%D0%BC%D0%B5%D0%BD%D0%B5%D0%B4%D0%B6%D0%B5%D1%80],[2:AA2477OB:0:0:::%D0%94%D0%BE%D0%BD%D0%B1%D0%B0%D1%81%2D%D0%91%D0%95%D0%9C],[2:AA2440OO:0:0:::%D0%9A%D0%92%D0%A6%2D%D0%A0%D1%8F%D0%B1%D1%87%D1%83%D0%BA%20%D0%90%D0%9E%2D%D0%86%D0%A2],[2:AA2403XT:0:0:::%D0%9C%D0%92%D0%97%2D%D0%90],[2:AA2325EK:0:0:::%D0%94%D0%BE%D0%BD%D0}   [] []";
                //dump($camera_response);
                //$logger->error("url_cam => " . $url_cam . " ; camera_respons => " . $camera_response);

                if($camera_response){
                    //echo $camera_response;

                    // разбить полученную строку ответа в массив
                    //$arr_1 = explode("\r\n", trim($camera_response));
                    //$arr_1 = explode(" ", trim($camera_response));
                    // PREG_SPLIT_NO_EMPTY убрать пустые элементы, если было два пробела подряд
                    $arr_1 = preg_split('/[\r\n\s]+/', trim($camera_response), -1, PREG_SPLIT_NO_EMPTY);
                    //dd($arr_1);

                    // если существует второй эл. массива и он содержит lpr_list
                    if( isset($arr_1[1]) && str_contains( $arr_1[1], "lpr_list" ) ){

                        //$char_need = array("lpr_list=", "{", "}", "[", "]");
                        // удаление(замена на пустые) всех ненужных символов в строке
                        //$str_cleaned = str_replace($char_need, "", $arr_1[1]);
                        $str_cleaned = preg_replace('/lpr_list=|[\{\}\[\]]/', "", $arr_1[1] );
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
                    }

                    //dd("stop");
                }
            }

        }
        //dd($arr_numbers);
        //dd($arr_cameras);
        //dd($arr_cams_relay);


        return $this->render("numbers/_numbers-all.html.twig",
            ['numbers' => $arr_numbers , "arr_cameras" => $arr_cameras, "arr_cams_relay" => $arr_cams_relay ]);

    }
*/


#[Route('/numbers/all', name: 'numbers_all', methods: ['GET'])]
    public function index(Request $request, LoggerInterface $logger): Response
    {
        $data = $this->collectCamerasData();

        return $this->render("numbers/_numbers-all.html.twig", [
            'numbers' => $data['numbers'],
            'arr_cameras' => $data['arr_cameras'],
            'arr_cams_relay' => $data['arr_cams_relay'],
        ]);
    }

    #[Route('/numbers/export-to-file', name: 'numbers_export_to_file', methods: ['GET'])]
    public function exportNumbersToFile(): Response
    {
        $data = $this->collectCamerasData();
        $arr_numbers = $data['numbers'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Заголовки (відповідають структурі імпорту A-E + додаткова інформація про камеру F-G)
        $sheet->setCellValue('A1', 'Номер');
        $sheet->setCellValue('B1', 'Тип списку (1 - білий, 2 - чорний)');
        $sheet->setCellValue('C1', 'Дата початку');
        $sheet->setCellValue('D1', 'Дата закінчення');
        $sheet->setCellValue('E1', 'Примітка');
        $sheet->setCellValue('F1', 'Назва камери');
        //$sheet->setCellValue('G1', 'IP камери');

        $rowIndex = 2;
        foreach ($arr_numbers as $item) {
            $sheet->setCellValue('A' . $rowIndex, $item['number']);
            $sheet->setCellValue('B' . $rowIndex, $item['data_0']);
            $sheet->setCellValue('C' . $rowIndex, $item['date_start']);
            $sheet->setCellValue('D' . $rowIndex, $item['date_end']);
            $sheet->setCellValue('E' . $rowIndex, $item['note']);
            $sheet->setCellValue('F' . $rowIndex, $item['cam_name']);
            //$sheet->setCellValue('G' . $rowIndex, $item['cam_ip']);
            $rowIndex++;
        }

        // Автоширина колонок для зручного перегляду
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'numbers_export_' . date('Y-m-d_H-i') . '.xlsx';

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    private function collectCamerasData(): array
    {
        $user = $this->getUser();

        $arr_user_cams = ["cams" => [], "relay_time" => 0];
        $arr_user_cams_ids = [];

        $f_user_cams = "../var/storage-user-cams/" . $user->getUserIdentifier() . ".log";

        if (file_exists($f_user_cams)) {
            $f_content_user_cams = file_get_contents($f_user_cams, true);
            $arr_user_cams = json_decode($f_content_user_cams, true);
            $arr_user_cams_ids = $arr_user_cams["cams"] ?? [];
        }

        $files = array_diff(scandir("../var/storage-cameras/"), ['.', '..']);

        $arr_cameras = [];
        $arr_numbers = [];
        $arr_cams_relay = [];

        foreach ($files as $file) {
            $f_content = file_get_contents('../var/storage-cameras/' . $file, true);
            $arr_data_camera = json_decode($f_content, true);

            if (in_array($arr_data_camera["id"], $arr_user_cams_ids)) {
                $arr_cams_relay[] = $arr_data_camera;
                $arr_cameras[] = ["id" => $arr_data_camera["id"], "name" => $arr_data_camera["name"]];

                $url_cam = "http://" . $arr_data_camera["login"] . ":" . $arr_data_camera["password"]
                    . "@" . $arr_data_camera["ip"] . ":" . $arr_data_camera["port"]
                    . "/cgi-bin/operator/operator.cgi?action=get.lpr.list&start=0&end=9999";

                $cameraService = new CameraApiService();
                $camera_response = $cameraService->requestCamera($url_cam);

                if ($camera_response) {
                    $arr_1 = preg_split('/[\r\n\s]+/', trim($camera_response), -1, PREG_SPLIT_NO_EMPTY);

                    if (isset($arr_1[1]) && str_contains($arr_1[1], "lpr_list")) {
                        $str_cleaned = preg_replace('/lpr_list=|[\{\}\[\]]/', "", $arr_1[1]);
                        $arr_cleaned = explode(",", $str_cleaned);
                        $arr_n_00 = [];

                        foreach ($arr_cleaned as $key => $value) {
                            $arr_temp = explode(":", $value);

                            if (count($arr_temp) < 2) {
                                continue;
                            }

                            if (in_array('ROLE_WHITE_LIST', $this->getUser()->getRoles(), true) && $arr_temp[0] == 1) {
                                continue;
                            }
                            if (in_array("ROLE_BLACK_LIST", $this->getUser()->getRoles(), true) && $arr_temp[0] == 2) {
                                continue;
                            }

                            $lastKey = array_key_last($arr_temp);

                            $arr_n_00[$key] = [
                                "cam_id"     => $arr_data_camera["id"],
                                "cam_name"   => $arr_data_camera["name"],
                                "cam_ip"     => $arr_data_camera["ip"],
                                "data_0"     => $arr_temp[0],
                                "number"     => $arr_temp[1],
                                "date_start" => "",
                                "date_end"   => "",
                                "note"       => $lastKey !== null ? urldecode((string) $arr_temp[$lastKey]) : "",
                            ];

                            if (count($arr_temp) > 7) {
                                $arr_n_00[$key]["date_start"] = $arr_temp[4] . ":" . $arr_temp[5] . ":" . $arr_temp[6];
                                $arr_n_00[$key]["date_end"] = $arr_temp[7] . ":" . $arr_temp[8] . ":" . $arr_temp[9];
                            }

                            $arr_numbers[] = $arr_n_00[$key];
                        }
                    }
                }
            }
        }

        return [
            'numbers' => $arr_numbers,
            'arr_cameras' => $arr_cameras,
            'arr_cams_relay' => $arr_cams_relay,
        ];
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
            //"plate_license" => $number_replace,
            "plate_license" => mb_strtoupper($number_replace, 'UTF-8')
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
            //"new_plate_license" => $number_new_replace,
            "new_plate_license" => mb_strtoupper($number_new_replace, 'UTF-8')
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



        //перебор массива с целью выявления неправильного переданого номера
        foreach($arr_result as $key => $number_data) {
            // если в существует номер авто и элемент массива правильный
            if (isset($number_data["number"])) {

                // если все латинские буквы и цифры
                if (preg_match("/^[a-zA-Z0-9]+$/", $number_data["number"])) {
                    // пропустить итерацию
                    continue;
                }
                // иначе редирект назад с сообщением
                else{
                    $this->addFlash("incorrect_file", true);

                    return $this->redirectToRoute("numbers_add_from_file");

                    break;
                }
            }
        }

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
                //$number_replace = preg_replace("/[^a-zA-Z0-9]/u", "", $number_data["number"]);

                if(preg_match("/^[a-zA-Z0-9]+$/", $number_data["number"])){

                    //dump("содержит только латинские буквы и цифры");

                    //$saved_number_list .= $number_replace . "<br>";
                    $saved_number_list .= $number_data["number"] . "<br>";

                    // установить обязательные параметры массива
                    $queryParams = [
                        'action' => 'add.lprlist.plate',
                        'plate_type' => $number_data["list_type"],
                        "plate_license" => $number_data["number"],
                        //"plate_license" => $number_replace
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
                    $this->numberFailReport( $number_data["number"], $cameras_response );
                    //$this->numberFailReport($number_replace, $cameras_response);


                } else {
                    //dump("содержит недопустимые символы");
                }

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
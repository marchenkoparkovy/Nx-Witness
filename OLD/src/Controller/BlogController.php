<?php
// src/Controller/BlogController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

use Symfony\Component\HttpFoundation\JsonResponse;

////////
//use Symfony\Component\Yaml\Parser;

use Symfony\Component\Yaml\Yaml;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SharedDate;


class BlogController extends AbstractController
{
    #[Route('/blog', name: 'blog_list', methods: ['GET'])]
    public function data(): Response
    {
        //// ... for ROLE_ADMIN
        $this->denyAccessUnlessGranted('ROLE_USER');

        $data_return = "Not Auth User";

        $user = $this->getUser();

        //dd($user->getRoles());

        if (isset($user)) {
            $data_return = $user->getUserIdentifier() . " --> " . json_encode($user->getRoles());
        }

        //dd($user->getUserIdentifier());
        //dd($user->getPassword());
        //dd($user->getRoles());


        return new Response('<html><body>User data: ' . $data_return . '</body></html>');


        //return $this->render('blog/_blog_data.html.twig', ['data' => $data_return]);

    }


    #[Route('/blog/form', name: 'blog_form')]
    public function blogForm(Request $request): Response
    {
        //// ... for ROLE_ADMIN
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('blog/_blog_form.html.twig', ['data' => 101]);
    }



    #[Route('/phpOffice-test', name: 'phpOffice_test', methods: ['GET'])]
    public function phpOfficeTest(Request $request): Response
    {
        //// ... for ROLE_ADMIN
        $this->denyAccessUnlessGranted('ROLE_ADMIN');


        //$spreadsheet = IOFactory::load("../var/test-1.xlsx");


        $inputFileType = 'Xlsx';
        $inputFileName = '../var/test-3.xlsx';

        /**  Create a new Reader of the type defined in $inputFileType  **/
        $reader = IOFactory::createReader($inputFileType);

        /**  Advise the Reader that we only want to load cell's that contain actual content  **/
        //$reader->setReadEmptyCells(false);

        /**  Advise the Reader that we only want to load cell data  **/
        $reader->setReadDataOnly(true);


        $spreadsheet = $reader->load($inputFileName);
        //dump($spreadsheet);

        $worksheet = $spreadsheet->getActiveSheet();
        //dump($worksheet);

        $arr_result = array();


        $rowIterator = $worksheet->getRowIterator();
        foreach ($rowIterator as $key_row => $row) {

            //dump($row->getRowIndex());

            // пропустить первую строку с названиями колонок
            if ($row->getRowIndex() == 1) { //
                continue;
            }

            $columnIterator = $row->getCellIterator();

            //  итератор ячеек setIterateOnlyExistingCells() true.
            // Это заставляет итератор циклически проходить по ячейкам в диапазоне листа,
            // которые были установлены.
            $columnIterator->setIterateOnlyExistingCells(true);
            foreach ($columnIterator as $key_cell => $cell) {
                //dump($cell->getValue());

                if( $key_cell == "C" || $key_cell == "D" ){
                    $date = SharedDate::excelToDateTimeObject($cell->getValue());

                    //2021-05-01 00:00:00
                    $arr_result[$key_row][$key_cell] = $date->format("Y-m-d H:i:s");

                }
                else{

                    $arr_result[$key_row][$key_cell] = $cell->getValue();

                }
            }

        }

        dump($arr_result);

        //$sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        //$sheetData = $worksheet->toArray();

        //dump($sheetData);

        dd("phpOfficeTest");
    }


}
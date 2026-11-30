<?php
// src/Controller/UserController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

use App\Entity\User;
use App\Form\Type\UserFormType;

use Symfony\Component\Yaml\Yaml;

use App\Entity\Admin;
use App\Form\Type\AdminFormType;

use Symfony\Component\HttpFoundation\RequestStack;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{

    private $is_license;

    public function __construct(RequestStack $requestStack)
    {
        $this->is_license = $requestStack->getSession()->get("license");
    }

    #[Route("/users/all", name: "users_show", methods: ['GET'])]
    public function showUsers(): Response
    {
        //dd($this->getUser()->getPassword());

        if(!$this->is_license){
            return $this->redirectToRoute("empty_page");
        }

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dd($all_users);

        // получить все камеры
        $arr_cams = array();
        $files_cam = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
        //dd($files);
        foreach($files_cam as $file_cam) {
            $f_content = file_get_contents('../var/storage-cameras/' . $file_cam, true);
            //dd($f_content);
            $arr_data_camera = json_decode($f_content, true);
            //dd($arr_data_camera);
            if ($arr_data_camera) {
                $arr_cams[] = $arr_data_camera;
            }
        }
        //dump($arr_cams);

        $return_users = array();
        foreach($all_users as $key=>$user){
            //dd($user["roles"]);

            if ( in_array("ROLE_USER", $user["roles"]) || in_array("ROLE_LOOKER", $user["roles"])) {

                $role = "Спостерігач";
                if($user["roles"][0] == "ROLE_USER"){
                    $role = "Користувач";
                }

                $list_types = "Всі списки";
                if(isset($user["roles"][1])) {
                    if ($user["roles"][1] == "ROLE_WHITE_LIST") {
                        $list_types = "Список 1";
                    }elseif ($user["roles"][1] == "ROLE_BLACK_LIST") {
                        $list_types = "Список 2";
                    }
                }

                $arr_user_cams_names = array();

                $arr_user_cams = ["cams" => [], "relay_time" => 0];
                $f_user_cams = "../var/storage-user-cams/" . $key . ".log";

                if(file_exists($f_user_cams)) {
                    $f_content_user_cams = file_get_contents('../var/storage-user-cams/' . $key . ".log", true);
                    //dd($f_content);
                    $arr_user_cams = json_decode($f_content_user_cams, true);
                    //dump($arr_user_cams);

                    foreach($arr_user_cams["cams"] as $cam_id){
                        //dump($cam_id);

                        foreach($arr_cams as $one_cam){
                            if($one_cam["id"] == $cam_id){
                                $arr_user_cams_names[] = $one_cam["name"];
                            }
                        }
                    }
                }


                $return_users[] = [
                    "login" => $key ,
                    "password" => $user["password"],
                    "role" => $role,
                    "cams" => $arr_user_cams_names,
                    "relay_time" => $arr_user_cams["relay_time"],
                    "lists" => $list_types
                ];
            }
        }
        //dd($return_users);

        return $this->render("user/_users-all.html.twig", ['users' => $return_users]);
    }


    #[Route("/user/create", name: "user_create")]
    public function createUsers( Request $request ): Response
    {
        if(!$this->is_license){
            return $this->redirectToRoute("empty_page");
        }

        $data_user = new User();
        $data_user->check_1 = false;
        $data_user->check_2 = false;

        // получить все камеры
        $arr_cams = array();
        $files_cam = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
        //dd($files);
        foreach ($files_cam as $file_cam) {
            $f_content = file_get_contents('../var/storage-cameras/' . $file_cam, true);
            //dd($f_content);
            $arr_data_camera = json_decode($f_content, true);
            //dd($arr_data_camera);
            if ($arr_data_camera) {
                $arr_cams[] = $arr_data_camera;
            }
        }

        $form_user = $this->createForm(UserFormType::class, $data_user);
        //dd($form_user);

        // обработка данных формы
        $form_user->handleRequest($request);

        if ($form_user->isSubmitted() && $form_user->isValid()) {

            // $form->getData() holds the submitted values
            $form_request = $form_user->getData();

            //dd($form_request->getUserSubRole());
            //dd($form_request->getUserLogin(), $form_request->getUserPass());

            // получение польз. из yaml файла
            $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

            // получить всех существующих польз.
            $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];

            // если польз. с таким именем уже есть то не сохранять и вернуть назад с ответом флеш
            if(array_key_exists($form_request->getUserLogin(), $all_users)){
                $this->addFlash('login_isset', true );
            }
            else {
                $list_type_1 = $form_request->getUserListType1();
                $list_type_2 = $form_request->getUserListType2();
                //dump($list_type_1, $list_type_2);

                // добавление роли польз. если выбран только ОДИН список
                if($list_type_1 && !$list_type_2){
                    $roles = [$form_request->getUserSubRole() , "ROLE_WHITE_LIST"];
                }
                elseif(!$list_type_1 && $list_type_2){
                    $roles = [$form_request->getUserSubRole() , "ROLE_BLACK_LIST"];
                }
                else{
                    $roles = [$form_request->getUserSubRole()];
                }
                //dd($user_role_list);

                // сохранение данных нового польз. в yaml файл
                $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"][$form_request->getUserLogin()] =
                    ["password" => $form_request->getUserPass(), "roles" => $roles ];
                //dd($arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"]);

                $yaml_new = Yaml::dump($arr_yaml, 6);

                file_put_contents('../config/packages/security.yaml', $yaml_new);


                $arr_cam_request = $request->request->all("cam");
                //dd($arr_cam_request , json_encode($arr_cam_request));
                $relay_time = $request->request->get("time");
                //dd($relay_time);
                $arr_result_cams = [ "cams" => $arr_cam_request , "relay_time" => $relay_time ];

                //if( !empty($arr_cam_request)) {
                // sk - сохранения в файл
                $filesystem = new Filesystem();
                $filesystem->dumpFile("../var/storage-user-cams/" . $form_request->getUserLogin() . ".log", json_encode($arr_result_cams) );
                //}

                $this->addFlash('saved', true );

                return $this->redirectToRoute("user_update", ["login" => $form_request->getUserLogin()]);
            }
        }


        return $this->renderForm('user/_user-create-form.html.twig', [
            'form_user' => $form_user,
            "arr_cams" => $arr_cams,
        ]);

    }



    #[Route("/user/update/{login}", name: "user_update")]
    public function updateUsers( string $login ,Request $request ): Response
    {
        //dd($login);

        if(!$this->is_license){
            return $this->redirectToRoute("empty_page");
        }

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dd($all_users);

        // если такой пользователь существует в массиве yaml
        if( isset($all_users[$login]) ){
            //dd(1);

            $current_user = $all_users[$login];

            $data_user = new User();
            $data_user->setUserLogin($login);
            $data_user->setUserPass($current_user["password"]);
            $data_user->setUserSubRole($current_user["roles"][0]);

            // получить все камеры
            $arr_cams = array();
            $files_cam = array_diff(scandir("../var/storage-cameras/"), array('.', '..'));
            //dd($files);
            foreach ($files_cam as $file_cam) {
                $f_content = file_get_contents('../var/storage-cameras/' . $file_cam, true);
                //dd($f_content);
                $arr_data_camera = json_decode($f_content, true);
                //dd($arr_data_camera);
                if($arr_data_camera) {
                    $arr_cams[] = $arr_data_camera;
                }
            }
            //dump($arr_cams);

            //dd($data_user->getUserLogin());

            $arr_user_cams = ["cams" => [], "relay_time" => 0];
            $f_user_cams = "../var/storage-user-cams/" . $data_user->getUserLogin() . ".log";

            if(file_exists($f_user_cams)) {

                $f_content_user_cams = file_get_contents('../var/storage-user-cams/' . $data_user->getUserLogin() . ".log", true);
                //dd($f_content);
                $arr_user_cams = json_decode($f_content_user_cams, true);
                //dd($arr_user_cams);
            }


            foreach($arr_cams as $key => $cam){
                //dump($cam["id"]);
                $arr_cams[$key]["used"] = false;
                if (in_array($cam["id"], $arr_user_cams["cams"])) {
                    $arr_cams[$key]["used"] = true;
                }
            }
            //dd($arr_cams);


            $data_user->check_1 = true;
            $data_user->check_2 = true;
            if(isset($current_user["roles"][1])) {
                if ($current_user["roles"][1] == "ROLE_WHITE_LIST") {
                    $data_user->check_1 = true;
                    $data_user->check_2 = false;
                } elseif ($current_user["roles"][1] == "ROLE_BLACK_LIST") {
                    $data_user->check_1 = false;
                    $data_user->check_2 = true;
                }
            }
            //dump($data_user);

            $form_user = $this->createForm(UserFormType::class, $data_user);

            // обработка данных формы
            $form_user->handleRequest($request);

            if ($form_user->isSubmitted() && $form_user->isValid()) {

                // $form->getData() holds the submitted values
                $form_request = $form_user->getData();
                //dd($form_request);

                // получение польз. из yaml файла
                $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');
                //dd($arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"]["sk-dev"]);

                // получить всех существующих польз.
                $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
                //dd($all_users);

                // если польз. с таким именем уже есть ...
                if(array_key_exists($form_request->getUserLogin(), $all_users)){

                    $list_type_1 = $form_request->getUserListType1();
                    $list_type_2 = $form_request->getUserListType2();
                    //dump($list_type_1, $list_type_2);

                    // добавление роли польз. если выбран только ОДИН список
                    if($list_type_1 && !$list_type_2){
                        $roles = [$form_request->getUserSubRole() , "ROLE_WHITE_LIST"];
                    }
                    elseif(!$list_type_1 && $list_type_2){
                        $roles = [$form_request->getUserSubRole() , "ROLE_BLACK_LIST"];
                    }
                    else{
                        $roles = [$form_request->getUserSubRole()];
                    }
                    //dd($user_role_list);


                    // пере-сохранение данных польз. в yaml файл
                    $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"][$form_request->getUserLogin()] =
                        [
                            "password" => $form_request->getUserPass(),
                            "roles" => $roles
                        ];

                    $yaml_new = Yaml::dump($arr_yaml, 6);

                    file_put_contents('../config/packages/security.yaml', $yaml_new);


                    //dd($request->request->all("user_form"));
                    //dd($form_request->getUserLogin());

                    $arr_cam_request = $request->request->all("cam");
                    //dd($arr_cam_request , json_encode($arr_cam_request));

                    $relay_time = $request->request->get("time");
                    //dd($relay_time);

                    $arr_result_cams = [ "cams" => $arr_cam_request , "relay_time" => $relay_time ];

                    //if( !empty($arr_cam_request)) {
                        // sk - сохранения в файл
                    $filesystem = new Filesystem();
                    $filesystem->dumpFile("../var/storage-user-cams/" . $form_request->getUserLogin() . ".log", json_encode($arr_result_cams) );
                    //}


                    $this->addFlash('saved', true );

                    return $this->redirectToRoute("users_show");
                }
                else {
                    return $this->redirectToRoute("users_show");
                }

            }

            return $this->renderForm('user/_user-edit-form.html.twig', [
                'form_user' => $form_user,
                "arr_cams" => $arr_cams,
                "relay_time" => $arr_user_cams["relay_time"]
            ]);
        }
        else{
            return $this->redirectToRoute("users_show");
        }
    }


    #[Route("/user/delete/{login}", name: "user_delete", methods: ['GET'])]
    public function deleteUser( string $login, Request $request ): Response
    {
        //dd($login);

        if(!$this->is_license){
            return $this->redirectToRoute("empty_page");
        }

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dump($all_users);

        // если такой пользователь существует в массиве yaml
        if( isset($all_users[$login]) ){

            $current_user = $all_users[$login];
            //dd($login);

            // объявление переменной для проверки всех ролей польз.
            $current_user_is_admin = false;
            foreach($current_user["roles"] as $role){
                // если одна из ролей польз. ROLE_ADMIN , то польз admin и прервать цикл
                if($role == "ROLE_ADMIN"){
                    $current_user_is_admin = true;
                    break;
                }
            }
            //dd($current_user_is_admin);

            // если польз. не имеет роли admin , то удалить его и переписать файл security.yaml
            if(!$current_user_is_admin){
                // удалить этого польз. из массива
                unset($arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"][$login]);
                $yaml_new = Yaml::dump($arr_yaml, 6);
                file_put_contents('../config/packages/security.yaml', $yaml_new);
                $this->addFlash('saved', true );
            }


            $f_user_cams = "../var/storage-user-cams/" . $login . ".log";
            if(file_exists($f_user_cams)) {
                // удалить файл с данными какмер для польз.
                unlink($f_user_cams);
            }
        }

        return $this->redirectToRoute("users_show");
    }


    // метод для изменения пароля admin
    #[Route("/admin/update", name: "admin_update")]
    public function updateAdmin(Request $request): Response
    {
        //dd("admin");

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dd($all_users);

        // если такой пользователь существует в массиве yaml
        if( isset($all_users["admin"]) ) {
            //dd($all_users["admin"]);

            $admin = new Admin();
            $admin->setAdminLogin("admin");
            $admin->setAdminPass($all_users["admin"]["password"]);

            $form_admin = $this->createForm(AdminFormType::class, $admin);

            // обработка данных формы
            $form_admin->handleRequest($request);

            if ($form_admin->isSubmitted() && $form_admin->isValid()) {

                // $form->getData() holds the submitted values
                $form_request = $form_admin->getData();
                //dump($form_request);

                // получение польз. из yaml файла
                $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');
                //dd($arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"]["sk-dev"]);

                // получить всех существующих польз.
                $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
                //dump($all_users);

                // если польз. с таким именем уже есть ...
                if(array_key_exists("admin", $all_users)){

                    // пере-сохранение данных польз. в yaml файл
                    $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"]["admin"] =
                        [
                            "password" => $form_request->getAdminPass(),
                            "roles" => $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"]["admin"]["roles"]
                        ];
                    //dd($arr_yaml);

                    $yaml_new = Yaml::dump($arr_yaml, 6);

                    file_put_contents('../config/packages/security.yaml', $yaml_new);

                    $this->addFlash('saved', true );

                    return $this->redirectToRoute("admin_update");
                }
            }

            return $this->renderForm("user/_admin-edit-form.html.twig", ['form_admin' => $form_admin]);
        }
        else{
            return $this->redirectToRoute("start_page");
        }
    }

}
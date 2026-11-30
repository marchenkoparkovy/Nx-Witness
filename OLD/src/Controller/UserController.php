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

#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{

    #[Route("/users/all", name: "users_show", methods: ['GET'])]
    public function showUsers(): Response
    {
        //dd($this->getUser()->getPassword());

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dd($all_users);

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

                $return_users[] = [
                    "login" => $key ,
                    "password" => $user["password"],
                    "role" => $role,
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
        $data_user = new User();
        $data_user->check_1 = false;
        $data_user->check_2 = false;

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

                $this->addFlash('saved', true );

                return $this->redirectToRoute("users_show");
            }
        }


        return $this->renderForm('user/_user-create-form.html.twig', [
            'form_user' => $form_user,
        ]);

    }



    #[Route("/user/update/{login}", name: "user_update")]
    public function updateUsers( string $login ,Request $request ): Response
    {
        //dd($login);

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

                    $this->addFlash('saved', true );

                    return $this->redirectToRoute("users_show");
                }
                else {
                    return $this->redirectToRoute("users_show");
                }

            }

            return $this->renderForm('user/_user-edit-form.html.twig', [
                'form_user' => $form_user,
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

        // получение польз. из yaml файла
        $arr_yaml = Yaml::parseFile('../config/packages/security.yaml');

        // получить всех существующих польз.
        $all_users = $arr_yaml["security"]["providers"]["users_in_memory"]["memory"]["users"];
        //dump($all_users);

        // если такой пользователь существует в массиве yaml
        if( isset($all_users[$login]) ){

            $current_user = $all_users[$login];
            //dump($current_user["roles"]);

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
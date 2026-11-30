<?php
// src/Controller/TaskController.php
namespace App\Controller;

use App\Entity\Task;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use App\Form\Type\TaskType;

use Symfony\Component\Routing\Annotation\Route;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Product;

class TaskController extends AbstractController
{

    #[Route('/task', name: 'create_task')]
    public function new(Request $request , ManagerRegistry $doctrine): Response
    {
        // creates a task object and initializes some data for this example
        $task = new Task();
        //$task->setTask("Введите свои данные");
        //$task->setDueDate(new \DateTime('tomorrow'));


        /*
        $form = $this->createFormBuilder($task)
            ->add('task', TextType::class)
            ->add('dueDate', DateType::class)
            ->add('save', SubmitType::class, ['label' => 'Create Task'])
            ->getForm();
        */

        $form = $this->createForm(TaskType::class, $task);



        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // $form->getData() holds the submitted values
            // but, the original `$task` variable has also been updated
            $task = $form->getData();

            //dd($task->getTask() , $task->getDueDate());

            $task_data = $task->getTask();
            $dueDate_data = $task->getDueDate();

            //dd($task_data, $dueDate_data);

            // sk - блок сохранения в БД
            $entityManager = $doctrine->getManager();

            $product = new Product();
            $product->setName($task_data);
            $product->setPrice($dueDate_data ?? 999);
            //$product->setDescription('Ergonomic and stylish!');

            // tell Doctrine you want to (eventually) save the Product (no queries yet)
            $entityManager->persist($product);

            // actually executes the queries (i.e. the INSERT query)
            $entityManager->flush();
            // ^^^^ sk - юлок сохранения в БД




            // ... perform some action, such as saving the task to the database

            return $this->redirectToRoute('blog_list');
        }



        return $this->renderForm('task/new.html.twig', [
            'form' => $form,
        ]);

        // ...
    }
}
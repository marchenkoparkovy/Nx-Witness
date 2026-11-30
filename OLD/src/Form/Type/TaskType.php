<?php
// src/Form/Type/TaskType.php
namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add("task", TextType::class, [
                'label' => "Task",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'новая задача',
                    "class" => "form-control",
                ],
                'row_attr' => [
                    'class' => "mb-3",
                ],
                'required' => true,
            ])
            ->add('dueDate', TextType::class, [
                'label' => "DueDate",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'новая DueDate',
                    "class" => "form-control",
                ],
                'row_attr' => [
                    'class' => "mb-3",
                ],
                'required' => false,
            ])
            ->add('Save', SubmitType::class, ['attr' => ["class" => "btn btn-primary"]])
        ;
    }
}
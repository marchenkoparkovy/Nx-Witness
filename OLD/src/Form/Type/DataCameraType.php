<?php
// src/Form/Type/DataCameraType.php
namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class DataCameraType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add("cam_id", HiddenType::class, [
                'required' => false,
            ])
            ->add("cam_name", TextType::class, [
                'label' => "Назва камери*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'назва камери',
                    "class" => "form-control",
                    "pattern" => "[^@:]+",
                    "title" => "Неприпустимі символи: @ , :"
                ],
                'row_attr' => [
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add("cam_ip", TextType::class, [
                'label' => "IP камери*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'ip',
                    "class" => "form-control",
                    "pattern" => "[^@:]+",
                    "title" => "Неприпустимі символи: @ , :"
                ],
                'row_attr' => [
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('cam_port', TextType::class, [
                'label' => "Порт камери*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'порт',
                    "class" => "form-control",
                    "pattern" => "[^@:]+",
                    "title" => "Неприпустимі символи: @ , :"
                ],
                'row_attr' => [
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('cam_login', TextType::class, [
                'label' => "Логін камери*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'логін',
                    "class" => "form-control",
                    "pattern" => "[^@:]+",
                    "title" => "Неприпустимі символи: @ , :"
                ],
                'row_attr' => [
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('cam_password', TextType::class, [
                'label' => "Пароль камери*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'пароль',
                    "class" => "form-control",
                    "pattern" => "[^@:]+",
                    "title" => "Неприпустимі символи: @ , :"
                ],
                'row_attr' => [
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add("save", SubmitType::class,
                ['label' => "Зберегти" , 'attr' => ["class" => "btn btn-success btn-sm"] ])
        ;
    }
}

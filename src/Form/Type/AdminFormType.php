<?php

namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;


class AdminFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {

        $builder
            ->add('admin_login', TextType::class, [
                'label' => "Логін",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'логін',
                    "class" => "form-control",
                    'readonly' => true
                ],
                'row_attr' => [
                    'class' => "mb-4 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('admin_pass', TextType::class, [
                'label' => "Пароль*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'пароль',
                    "class" => "form-control",
                ],
                'row_attr' => [
                    'class' => "mb-4 text-danger-error",
                ],
                'required' => true,
            ])
            ->add("save", SubmitType::class, [
                'label' => "Змiнити" ,
                'attr' => ["class" => "btn btn-success btn-sm"],
                'row_attr' => [
                    "class" => "mb-4",
                ],
            ])
        ;
    }
}

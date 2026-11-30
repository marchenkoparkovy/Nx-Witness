<?php

namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class UserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        //dd($options["data"]->getUserListType1());

        $builder
            ->add("user_id", HiddenType::class, [
                'required' => false,
            ])
            ->add('user_login', TextType::class, [
                'label' => "Логін*",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'attr' => [
                    'placeholder' => 'логін',
                    "class" => "form-control",
                ],
                'row_attr' => [
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('user_pass', TextType::class, [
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
                    'class' => "mb-3 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('user_sub_role', ChoiceType::class, [
                'label' => "Pоль користувача",
                'label_attr' => [
                    'class' => "form-label",
                    'required' => false,
                ],
                'choices'  => [
                    'Користувач' => "ROLE_USER",
                    'Спостерігач' => "ROLE_LOOKER",
                ],
                'placeholder' => 'Вибрати роль',
                'attr' => [
                    "class" => "form-control",
                ],
                'row_attr' => [
                    'class' => "mb-4 text-danger-error",
                ],
                'required' => true,
            ])
            ->add('user_list_type_1', CheckboxType::class, [
                'label' => 'Список Охорона',
                'label_attr' => [
                    'class' => "form-label"
                ],
                'attr' => [
                    "class" => "form-check-input",
                    'checked' => $options["data"]->check_1
                ],
                //'data' => $options["data"]->check_1,
                'row_attr' => [
                    'class' => "mb-4 form-check form-check-inline",
                ],
                'required' => false
            ])
            ->add('user_list_type_2', CheckboxType::class, [
                'label' => 'Список Продажі',
                'label_attr' => [
                    'class' => "form-label",
                ],
                'attr' => [
                    "class" => "form-check-input",
                    'checked' => $options["data"]->check_2
                ],
                'data' => $options["data"]->check_2,
                'row_attr' => [
                    'class' => "mb-4 form-check form-check-inline",
                ],
                'required' => false
            ])
            ->add("save", SubmitType::class,
                ['label' => "Зберегти" , 'attr' => ["class" => "btn btn-success btn-sm"] ])
        ;

        $builder->get('user_list_type_1')->setData( true );
    }
}

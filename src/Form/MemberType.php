<?php

namespace App\Form;

use App\Entity\Member;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MemberType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'label' => 'Utilisateur associé',
                'attr' => ['class' => 'form-select']
            ])
            ->add('studentId', TextType::class, [
                'label' => 'Numéro étudiant',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('faculty', TextType::class, [
                'label' => 'Faculté',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('department', TextType::class, [
                'label' => 'Département',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('membershipType', ChoiceType::class, [
                'label' => 'Type de membre',
                'choices' => [
                    'Étudiant' => 'student',
                    'Enseignant' => 'teacher',
                    'Personnel' => 'staff'
                ],
                'attr' => ['class' => 'form-select']
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => 'active',
                    'Inactif' => 'inactive',
                    'Suspendu' => 'suspended'
                ],
                'attr' => ['class' => 'form-select']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Member::class,
        ]);
    }
}
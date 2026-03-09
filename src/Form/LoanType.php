<?php

namespace App\Form;

use App\Entity\Loan;
use App\Entity\Book;
use App\Entity\Member;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LoanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('book', EntityType::class, [
                'class' => Book::class,
                'choice_label' => function(Book $book) {
                    return $book->getTitle() . ' (' . $book->getIsbn() . ') - ' . 
                           ($book->isAvailable() ? 'Disponible' : 'Indisponible');
                },
                'label' => 'Livre',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Choisir un livre'
            ])
            ->add('member', EntityType::class, [
                'class' => Member::class,
                'choice_label' => function(Member $member) {
                    return $member->getFullName() . ' (' . $member->getEmail() . ')';
                },
                'label' => 'Membre',
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Choisir un membre'
            ])
            ->add('dueDate', DateType::class, [
                'label' => 'Date de retour prévue',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'En attente' => 'pending',
                    'Actif' => 'active',
                    'Retourné' => 'returned',
                    'En retard' => 'overdue',
                    'Annulé' => 'cancelled'
                ],
                'attr' => ['class' => 'form-select']
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes',
                'required' => false,
                'attr' => ['class' => 'form-control', 'rows' => 3]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Loan::class,
        ]);
    }
}
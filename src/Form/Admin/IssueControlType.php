<?php

namespace App\Form\Admin;

use App\Entity\IssueCategory;
use App\Model\Admin\IssueControlled;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IssueControlType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'admin.issue.issueTitle',
                'required' => false,
            ])
            ->add('category', EntityType::class, [
                'label' => 'admin.issue.category',
                'class' => IssueCategory::class,
                'choice_label' => 'libelle',
                'query_builder' => fn (EntityRepository $repository) => $repository->createQueryBuilder('c')
                    ->where('c.archived = false')
                    ->orderBy('c.libelle', 'ASC'),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => IssueControlled::class,
        ]);
    }
}

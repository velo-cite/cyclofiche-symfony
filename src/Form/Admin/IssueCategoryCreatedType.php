<?php

namespace App\Form\Admin;

use App\Model\Admin\IssueCategoryCreated;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IssueCategoryCreatedType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('libelle', TextType::class, ['label' => 'Libellé'])
            ->add('hint', TextareaType::class, [
                'label' => 'admin.category.hint',
                'required' => false,
                'help' => 'admin.category.hintHelp',
            ])
            ->add('heatmap', CheckboxType::class, [
                'label' => 'admin.category.heatmap',
                'required' => false,
                'help' => 'admin.category.heatmapHelp',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => IssueCategoryCreated::class,
        ]);
    }
}

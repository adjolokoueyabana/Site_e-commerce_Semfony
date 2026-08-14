<?php

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

class ProductType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'constraints' => [
                    new NotBlank(
                        message: 'Le nom du produit est obligatoire.'
                    ),
                ],
            ])

            ->add('price', MoneyType::class, [
                'label' => 'Prix',
                'currency' => 'EUR',
                'scale' => 2,
                'constraints' => [
                    new Positive(
                        message: 'Le prix doit être supérieur à 0.'
                    ),
                ],
            ])

            ->add('image', TextType::class, [
                'label' => 'Image',
                'help' => 'Exemple : 1.jpeg',
                'constraints' => [
                    new NotBlank(
                        message: 'Le nom du fichier image est obligatoire.'
                    ),
                ],
            ])

            ->add('isFeatured', CheckboxType::class, [
                'label' => 'Mis en avant',
                'required' => false,
            ])

            ->add('stockXs', IntegerType::class, [
                'label' => 'Stock XS',
                'constraints' => [
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'Le stock ne peut pas être négatif.'
                    ),
                ],
            ])

            ->add('stockS', IntegerType::class, [
                'label' => 'Stock S',
                'constraints' => [
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'Le stock ne peut pas être négatif.'
                    ),
                ],
            ])

            ->add('stockM', IntegerType::class, [
                'label' => 'Stock M',
                'constraints' => [
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'Le stock ne peut pas être négatif.'
                    ),
                ],
            ])

            ->add('stockL', IntegerType::class, [
                'label' => 'Stock L',
                'constraints' => [
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'Le stock ne peut pas être négatif.'
                    ),
                ],
            ])

            ->add('stockXl', IntegerType::class, [
                'label' => 'Stock XL',
                'constraints' => [
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'Le stock ne peut pas être négatif.'
                    ),
                ],
            ])

            ->add('save', SubmitType::class, [
                'label' => $options['submit_label'],
                'attr' => [
                    'class' => 'button admin-save-button',
                ],
            ]);
    }

    public function configureOptions(
        OptionsResolver $resolver
    ): void {
        $resolver->setDefaults([
            'data_class' => Product::class,
            'submit_label' => 'Enregistrer',
        ]);

        $resolver->setAllowedTypes(
            'submit_label',
            'string'
        );
    }
}
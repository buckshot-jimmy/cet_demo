<?php

namespace App\Form;

use App\Entity\Pacient;
use App\Validator\PacientConstraints;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class PacientFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nume', TextType::class, [
                'label' => 'firstName',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control', 'placeholder' => 'firstName'],
                'translation_domain' => 'forms',
            ])
            ->add('prenume', TextType::class, [
                'label' => 'lastName',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control', 'placeholder' => 'lastName'],
                'translation_domain' => 'forms',
            ])
            ->add('tara', ChoiceType::class, [
                'label' => 'country',
                'choices' => $this->buildValueChoices($options['tari']),
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control'],
                'translation_domain' => 'forms',
            ])
            ->add('cnp', TextType::class, [
                'label' => 'CNP / ID *',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control', 'placeholder' => 'CNP / ID'],
            ])
            ->add('ci', TextType::class, [
                'label' => 'C.I.',
                'required' => false,
                'attr' => ['class' => 'form-control date-or-time'],
            ])
            ->add('ciEliberat', TextType::class, [
                'label' => 'issuedBy',
                'required' => false,
                'attr' => ['class' => 'form-control'],
                'translation_domain' => 'forms',
            ])
            ->add('varsta', TextType::class, [
                'label' => 'age',
                'mapped' => false,
                'required' => false,
                'data' => $options['varsta'],
                'attr' => ['class' => 'form-control', 'placeholder' => 'age', 'readonly' => 'readonly'],
                'translation_domain' => 'forms',
            ])
            ->add('judet', ChoiceType::class, [
                'label' => 'county',
                'choices' => ['---' => ''] + $this->buildValueChoices($options['judete']),
                'required' => false,
                'attr' => ['class' => 'form-control select2-search'],
                'translation_domain' => 'forms',
            ])
            ->add('localitate', TextType::class, [
                'label' => 'locality',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control', 'placeholder' => 'locality'],
                'translation_domain' => 'forms',
            ])
            ->add('adresa', TextType::class, [
                'label' => 'address',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control', 'placeholder' => 'address'],
                'translation_domain' => 'forms',
            ])
            ->add('telefon', TextType::class, [
                'label' => 'phone',
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control', 'placeholder' => 'phone'],
                'translation_domain' => 'forms',
            ])
            ->add('telefon2', TextType::class, [
                'label' => 'phone2',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'phone2'],
                'translation_domain' => 'forms',
            ])
            ->add('email', TextType::class, [
                'label' => 'Email',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'Email'],
            ])
            ->add('ocupatie', TextType::class, [
                'label' => 'occupation',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'occupation'],
                'translation_domain' => 'forms',
            ])
            ->add('locMunca', TextType::class, [
                'label' => 'workplace',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'workplace'],
                'translation_domain' => 'forms',
            ])
            ->add('stareCivila', ChoiceType::class, [
                'label' => 'maritalStatus',
                'choices' => array_flip($options['stariCivile']),
                'constraints' => [new NotBlank()],
                'attr' => ['class' => 'form-control'],
                'translation_domain' => 'forms',
            ])
            ->add('observatii', TextareaType::class, [
                'label' => 'observations',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'observations'],
                'translation_domain' => 'forms',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Pacient::class,
            'constraints' => [new PacientConstraints()],
            'csrf_token_id' => 'pacient',
            'tari' => [],
            'judete' => [],
            'stariCivile' => [],
            'varsta' => '',
        ]);

        $resolver->setAllowedTypes('tari', 'array');
        $resolver->setAllowedTypes('judete', 'array');
        $resolver->setAllowedTypes('stariCivile', 'array');
        $resolver->setAllowedTypes('varsta', ['string', 'int', 'null']);
    }

    private function buildValueChoices(array $values): array
    {
        return array_combine($values, $values) ?: [];
    }
}

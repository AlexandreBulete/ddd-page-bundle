<?php

declare(strict_types=1);

namespace AlexandreBulete\DddPageBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddPageBundle\Infrastructure\Sylius\Resource\PageResource;
use AlexandreBulete\DddPageBundle\Infrastructure\Symfony\Controller\TranslatePageAction;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Not a field: the page's versions in the site's languages, and a button per
 * language it is not written in yet. Read from the page being edited.
 */
final class PageVersionsType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $page = $form->getParent()?->getData();
        $view->vars['page_id'] = $page instanceof PageResource && $page->id !== null ? (string) $page->id : null;
        $view->vars['versions'] = $page instanceof PageResource ? $page->versions : [];
        $view->vars['missing_locales'] = $page instanceof PageResource ? $page->missingLocales : [];
        $view->vars['csrf_id'] = TranslatePageAction::CSRF_ID;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'required' => false,
            'label' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'ddd_page_versions';
    }
}

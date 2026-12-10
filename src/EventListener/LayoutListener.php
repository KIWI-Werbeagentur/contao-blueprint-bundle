<?php

namespace Kiwi\Contao\BlueprintsBundle\EventListener;

use Contao\CoreBundle\Event\LayoutEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/*
 * Modern (Twig) layouts, Contao 5.7+: counterpart of GeneratePageListener, which only runs for legacy layouts.
 * The layout template reads the asset globals when it is rendered, after this event.
 * */
#[AsEventListener(LayoutEvent::class)]
class LayoutListener
{
    public function __invoke(LayoutEvent $event): void
    {
        if (!$event->getPage()->isBlueprintPreview) {
            return;
        }

        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/kiwiblueprints/blueprint_preview.js';
        $GLOBALS['TL_CSS'][] = 'bundles/kiwiblueprints/blueprint.css';
    }
}

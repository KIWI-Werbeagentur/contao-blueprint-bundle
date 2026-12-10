<?php

namespace Kiwi\Contao\BlueprintsBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\LayoutModel;
use Contao\PageModel;
use Contao\PageRegular;

#[AsHook('generatePage')]
class GeneratePageListener
{
    /*
     * Add the preview assets once the page's response context is set up, which resets the asset globals
     * */
    public function __invoke(PageModel $objPage, LayoutModel $objLayout, PageRegular $objPageRegular): void
    {
        if (!$objPage->isBlueprintPreview) {
            return;
        }

        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/kiwiblueprints/blueprint_preview.js';
        $GLOBALS['TL_CSS'][] = 'bundles/kiwiblueprints/blueprint.css';
    }
}

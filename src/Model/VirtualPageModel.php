<?php

namespace Kiwi\Contao\BlueprintsBundle\Model;

use Contao\Database;
use Contao\PageModel;

//Enables you to initialize a non-existent page without throwing errors because of a missing root page
class VirtualPageModel extends PageModel{
    /*
     * A virtual page with the tl_page column defaults: modern layouts pass the page row to the layout template,
     * and with strict variables (debug mode) every page field the template reads has to exist
     * */
    public static function createWithDefaults(): self
    {
        $arrDefaults = [];

        foreach (Database::getInstance()->listFields('tl_page') as $arrField) {
            if ('index' === $arrField['type']) {
                continue;
            }

            $arrDefaults[$arrField['name']] = $arrField['default'];
        }

        $objPage = new self();
        $objPage->setRow($arrDefaults);

        return $objPage;
    }

    public function loadDetails()
    {
        // The virtual page is its own root, modules like the breadcrumb need the trail
        $this->trail = [$this->id];

        return $this;
    }
}

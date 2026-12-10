<?php

namespace Kiwi\Contao\BlueprintsBundle\Model;

use Contao\PageModel;

//Enables you to initialize a non-existent page without throwing errors because of a missing root page
class VirtualPageModel extends PageModel{
    public function loadDetails()
    {
        // The virtual page is its own root, modules like the breadcrumb need the trail
        $this->trail = [$this->id];

        return $this;
    }
}
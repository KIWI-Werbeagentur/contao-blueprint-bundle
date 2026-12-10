<?php

namespace Kiwi\Contao\BlueprintsBundle;

use Contao\ArticleModel;
use Contao\CoreBundle\ContentComposition\ContentComposition;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\LayoutModel;
use Contao\PageModel;
use Contao\System;
use Kiwi\Contao\BlueprintsBundle\Drivers\DC_Table_Blueprint;
use Kiwi\Contao\BlueprintsBundle\Model\BlueprintArticleModel;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\Input;
use Contao\PageRegular;
use Kiwi\Contao\BlueprintsBundle\Model\VirtualPageModel;
use Symfony\Component\HttpFoundation\Response;

class Blueprint
{
    /**
     * @param ContentComposition|null $contentComposition renders modern (Twig) layouts, available since Contao 5.7
     */
    public function __construct(
        private readonly ContentComposition|null $contentComposition,
        private readonly ResponseContextAccessor $responseContextAccessor,
    ) {
    }

    /*
     * Create pseudo-page when in Blueprint-Preview mode
     * */
    public function preview()
    {
        global $objPage;

        if(Input::get('page')){
            $objPage = PageModel::findByPk(Input::get('page'));
        }
        elseif(Input::get('layout')) {
            $objPage = VirtualPageModel::createWithDefaults();
            $objPage->id = 0;
            $objPage->type = 'root';
            $objPage->title = "Blueprint Preview";
            $objPage->alias = "Preview";
            $objPage->layout = Input::get('layout');
            $objPage->includeLayout = Input::get('layout');
            $objPage->layoutId = Input::get('layout');
            $objPage->language = $GLOBALS['TL_LANGUAGE'];
            $objPage->noSearch = true;
            $objPage->protected = false;
        }

        if (!$objPage) {
            throw new \RuntimeException('No page or layout provided for blueprint preview.');
        }

        $objPage->loadDetails();
        $objPage->isBlueprintPreview = 1;

        $requestStack = System::getContainer()->get('request_stack');
        $currentRequest = $requestStack->getCurrentRequest();
        $currentRequest->attributes->set('pageModel', $objPage);

        throw new ResponseException($this->renderPreviewPage($objPage));
    }

    /*
     * Render the preview like the page controller does: modern layouts through the content composition,
     * legacy layouts through PageRegular
     * */
    private function renderPreviewPage(PageModel $objPage): Response
    {
        $objLayout = LayoutModel::findById($objPage->layout);

        if (null === $this->contentComposition || null === $objLayout || 'modern' !== $objLayout->type) {
            return (new PageRegular())->getResponse($objPage);
        }

        $response = $this->contentComposition
            ->createContentCompositionBuilder($objPage)
            ->buildLayoutTemplate()
            ->getResponse()
        ;

        $this->responseContextAccessor->finalizeCurrentContext($response);

        return $response;
    }

    /*
     * Copy chosen blueprint article into tl_article
     * */
    public function insertBlueprint(): void
    {
        $intBlueprint = Input::get('id');
        $objBlueprint = BlueprintArticleModel::findById($intBlueprint);

        if (!$objBlueprint) {
            throw new \RuntimeException(sprintf('Blueprint article with ID %s not found.', $intBlueprint));
        }

        $objBlueprint->pid = Input::get('pid');
        (new DC_Table_Blueprint('tl_article', $objBlueprint->row()))->copyBlueprint(true);
    }

    public function insertArticle($id, $blnRedirect = false){
        $objArticle = ArticleModel::findByPk($id);

        if (!$objArticle) {
            throw new \RuntimeException(sprintf('Article with ID %s not found.', $id));
        }

        $objArticle->pid = intval(Input::get('pid'));
        return (new DC_Table_Blueprint('tl_blueprint_article', $objArticle->row()))->copyArticle($id, $blnRedirect);
    }

    public function insertArticles():void
    {
        $objSession = System::getContainer()->get('request_stack')->getSession();
        $arrClipboard = $objSession->get('CLIPBOARD');

        if($arrClipboard['tl_article'] ?? false){
            if(!is_array($arrClipboard['tl_article']['id'])){
                $objDc = $this->insertArticle($arrClipboard['tl_article']['id'], true);
            }
            else{
                $arrArticles = $arrClipboard['tl_article']['id'];
                $lastId = null;
                foreach ($arrArticles as $id) {
                    $arrClipboard['tl_article']['id'] = $id;
                    $objSession->set('CLIPBOARD', $arrClipboard);
                    $objDc = $this->insertArticle($id);
                    $lastId = $id;
                }
                $objSession->set('CLIPBOARD', []);
                $objDc->redirect($objDc::getReferer($lastId) . "&do=blueprint_article");
            }
        }
    }
}

<?php

namespace Kiwi\Contao\BlueprintsBundle\DataContainer;

use Contao\ArticleModel;
use Contao\ContentModel;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\LayoutModel;
use Contao\PageModel;
use Contao\StringUtil;
use Kiwi\Contao\BlueprintsBundle\Model\BlueprintArticleCategoryModel;
use Kiwi\Contao\BlueprintsBundle\Model\BlueprintArticleModel;
use Contao\Backend;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Input;
use Contao\System;

class Article
{
    #[AsCallback(table: 'tl_article', target: 'config.oncopy')]
    public function onCopyListener($intID, DataContainer $objDca)
    {
        $objArticle = ArticleModel::findByPk($intID);

        if(!$objArticle) return;

        $objArticle->template = 0;
        $objArticle->save();
    }

    /*
     * Initialize Pasting Mode for Blueprints
     * Add Preview
     * */
    public function initPasting()
    {
        $objSession = System::getContainer()->get('request_stack')->getSession();
        $arrClipboard = $objSession->get('CLIPBOARD');

        // Load preview JavaScript (required for Turbo navigation)
        $objLayoutCollection = LayoutModel::findAll();
        $arrIFrames = [];
        foreach ($objLayoutCollection as $objLayout) {
            $objIFrame = new \stdClass();
            $objIFrame->url = "/preview.php/kiwi/blueprints/article?do=blueprint_article&key=blueprint_article_preview&layout={$objLayout->id}";
            $objIFrame->layout = $objLayout->id;
            $arrIFrames[] = json_encode($objIFrame);
        }
        echo "<script>var strBlueprintPreview = '/preview.php/kiwi/blueprints/article?do=blueprint_article&key=blueprint_article_preview';</script>";
        echo "<script>var arrBlueprintPreviewSrcSet = [" . implode(",", $arrIFrames) . "];</script>";
        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/kiwiblueprints/blueprint_insert.js|static';

        if (Input::get('key') == 'blueprint_article_insert' || ($arrClipboard['tl_article']['type'] ?? false) == 'blueprint') {
            $arrClipboard['tl_article'] = [
                'id' => 0,
                'type' => 'blueprint',
                'mode' => 'create'
            ];

            $objSession->set('CLIPBOARD', $arrClipboard);

            $GLOBALS['TL_DCA']['tl_article']['list']['sorting']['paste_button_callback'] = [Article::class, 'addBlueprintArticlePasteButton'];
        }
    }

    /*
     * Alter Pasting Button
    */
    public function addBlueprintArticlePasteButton(\Contao\DataContainer $objDc, array $arrData, string|null $strTable, bool $isCircular, array $arrClipboard, array|null $arrChildren, string|null $strPrev, string|null $strNext)
    {
        $security = System::getContainer()->get('security.helper');
        if ($strTable != 'tl_article' && !$security->isGranted(ContaoCorePermissions::DC_PREFIX . 'tl_article', new CreateAction('tl_article', ['pid' => $arrData['id'], 'sorting' => $arrData['sorting']]))) {
            return;
        }

        $objBlueprintArticleCategoryCollection = BlueprintArticleCategoryModel::findBy('published', 1, ['order' => 'sorting']);

        if (null === $objBlueprintArticleCategoryCollection) {
            return '';
        }

        $query = [
            'do' => 'blueprint_article',
            'mode' => $strTable == 'tl_article' ? 1 : 2,
            'key' => 'blueprint_article_insert',
            'pid' => $arrData['id'],
        ];

        // Add Child entries with Blueprints
        foreach ($objBlueprintArticleCategoryCollection as $objBlueprintArticleCategory) {
            $objBlueprintArticleCollection = BlueprintArticleModel::findPublishedByPidAndTable($objBlueprintArticleCategory->id, ['order' => 'sorting']);

            if (!$objBlueprintArticleCollection) {
                $objBlueprintArticleCategory->blueprints = [];
                continue;
            }

            foreach ($objBlueprintArticleCollection as $objBlueprintArticle) {
                // Contao 5 encodes the ampersands, Contao 6 does not; the template escapes the raw URL
                $objBlueprintArticle->href = StringUtil::ampersand(Backend::addToUrl(http_build_query([...$query, 'id' => $objBlueprintArticle->id]), true), false);
            }

            $objBlueprintArticleCategory->blueprints = $objBlueprintArticleCollection;
        }

        $objPage = PageModel::findById($arrData['pid']);
        $intLayout = null !== $objPage ? $objPage->loadDetails()->layout : 0;

        return System::getContainer()->get('twig')->render('@KiwiBlueprints/backend/blueprint_article_insert.html.twig', [
            'categories' => $objBlueprintArticleCategoryCollection,
            'layout' => $intLayout,
            'page' => $strTable == 'tl_article' ? $arrData['pid']:$arrData['id'],
            'icon' => $strTable == 'tl_article' ? "bundles/kiwiblueprints/pasteinto.svg" : "bundles/kiwiblueprints/pastenextto.svg",
            'table' => $strTable,
            // Deprecated, only for template overrides that still build the insert link themselves
            'href' => Backend::addToUrl(''),
            'mode' => $strTable == 'tl_article' ? 1 : 2,
            'record' => $arrData,
        ]);
    }
}

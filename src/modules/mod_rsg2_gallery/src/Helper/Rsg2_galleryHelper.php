<?php


/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Module\Rsg2_gallery\Site\Helper;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Registry\Registry;
use Rsgallery2\Component\Rsgallery2\Site\Model\Galleryj3xModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') || die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_rsg2_gallery
 *
 * @since      5.1.0
 */
class Rsg2_galleryHelper implements DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    /* @var Pagination */
    public $pagination;

    /* @var Galleryj3xModel */
    protected $galleryModel;

    public function __construct(array $data)
    {
        // boot component only once Model('Gallery', 'Site')

        $app = $data['app'];

        // ToDo: add params, app to local vars

        // SiteApplication $app
        $this->galleryModel = $app
            ->bootComponent('com_rsgallery2')
            ->getMVCFactory()
            // ->createModel('Gallery', 'Site', ['ignore_request' => true]);
            ->createModel('Galleryj3x', 'Site', ['ignore_request' => true]);
    }

    /**
     * @param   int  $gid
     *
     * @return mixed
     *
     * @since  5.1.0
     */
    public function getGalleryData(int $gid)
    {
        return $this->galleryModel->galleryData($gid);
    }

    /**
     * Get a list of the gallery images from the gallery model.     *
     *
     * @param   Registry        $params  The module parameters
     * @param   CMSApplication  $app     The application
     *
     * @return  array
     *
     * @since  5.1.0
     */
    public function getImagesOfGallery(int $gid, Registry $params, SiteApplication $app)
    {
        $images = [];

        try {
            /* @var Galleryj3xModel $model */
            $model = $this->galleryModel;

            //--- state -------------------------------------------------

            $state = $model->getState();

            // Set application parameters in model
            // $appParams = $app->getParams();

            $model->setState('params', $params);

            $model->setState('filter.published', 1);

            $offset = $app->input->get('limitstart', 0, 'uint');
            $model->setState('list.start', $offset);

            $limit = $params->get('max_thumbs_in_images_view_j3x');
            $model->setState('list.limit', $limit);

            // This module does not use tags data
            $model->setState('load_tags', false);

            //--- state gid -------------------------------------------------

            $model->setState('gallery.id', $gid);
            // ToDo: remove ?
            $model->setState('gid', $gid);

            //--- images -----------------------------------------------------------------------

//             $this->galleryModel->populateState();

            // $images= $this->galleryModel->get('Items');
            $images = $this->galleryModel->getItems();

            if (!empty($images)) {
                // Add image paths, image params ...
                $data = $this->galleryModel->AddLayoutData($images);
            }

            //--- pagination -------------------------------------------------

            $this->pagination = $model->getPagination();

            // Flag indicates to not add limitstart=0 to URL
            $this->pagination->hideEmptyLimitstart = true;
        } catch (\RuntimeException $e) {
            // ToDO: Message more explicit
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
        }

        return $images;
    }



//    /**
//   * Get a list of the gallery images from the gallery model.     *
//     *
//   * @param   Registry        $params  The module parameters
//   * @param   CMSApplication  $app     The application
//   *
//   * @return  array
//   */
//    public function getImagesOfGallery(Registry $params, SiteApplication $app, int $gid)
//    {
//        $images = [];
//
//        /** @var \Joomla\Component\Content\Site\Model\ArticlesModel $model */
//
////        $this->galleryId = $params['gid'];
////
////        // Set application parameters in model
////        $appParams = $app->getParams();
////        $model->setState('params', $appParams);
////
////        $model->setState('list.start', 0);
////
////        $model->setState('filter.published', 1);
////
////        // Set the filters based on the module params
////        $model->setState('list.limit', (int) $params->get('count', 5));
////
////        // This module does not use tags data
////        $model->setState('load_tags', false);
////
////        // Access filter
////        $access     = !ComponentHelper::getParams('com_content')->get('show_noauth');
////        $authorised = Access::getAuthorisedViewLevels($app->getIdentity() ? $app->getIdentity()->id : 0);
////        $model->setState('filter.access', $access);
////
////        // Category filter
////        $model->setState('filter.category_id', $params->get('catid', []));
////
////        // Filter by language
////        $model->setState('filter.language', $app->getLanguageFilter());
////
////        // Filter by tag
////        $model->setState('filter.tag', $params->get('tag', []));
////
////        // Featured switch
////        $featured = $params->get('show_featured', '');
////
////        if ($featured === '') {
////            $model->setState('filter.featured', 'show');
////        } elseif ($featured) {
////            $model->setState('filter.featured', 'only');
////        } else {
////            $model->setState('filter.featured', 'hide');
////        }
////
////        $input = $app->getInput();
////
////        // Filter by id in case it should be excluded
////        if (
////            $params->get('exclude_current', true)
////            && $input->get('option') === 'com_content'
////            && $input->get('view') === 'article'
////        ) {
////            // Exclude the current article from displaying in this module
////            $model->setState('filter.article_id', $input->get('id', 0, 'UINT'));
////            $model->setState('filter.article_id.include', false);
////        }
////
////        // Set ordering
////        $ordering = $params->get('ordering', 'a.publish_up');
////        $model->setState('list.ordering', $ordering);
////
////        if (trim($ordering) === 'rand()') {
////            $model->setState('list.ordering', $this->getDatabase()->createQuery()->rand());
////        } else {
////            $direction = $params->get('direction', 1) ? 'DESC' : 'ASC';
////            $model->setState('list.direction', $direction);
////            $model->setState('list.ordering', $ordering);
////        }
////
////        // Check if we should trigger additional plugin events
////        $triggerEvents = $params->get('triggerevents', 1);
////
////        // Retrieve Content
////        $items = $model->getItems();
////
////        foreach ($items as &$item) {
////            $item->readmore = \strlen(trim($item->fulltext));
////            $item->slug     = $item->id . ':' . $item->alias;
////
////            if ($access || \in_array($item->access, $authorised)) {
////                // We know that user has the privilege to view the article
////                $item->link     = Route::_(RouteHelper::getArticleRoute($item->slug, $item->catid, $item->language));
////                $item->linkText = Text::_('MOD_ARTICLES_NEWS_READMORE');
////            } else {
////                $item->link = new Uri(Route::_('index.php?option=com_users&view=login', false));
////                $item->link->setVar('return', base64_encode(RouteHelper::getArticleRoute($item->slug, $item->catid, $item->language)));
////                $item->linkText = Text::_('MOD_ARTICLES_NEWS_READMORE_REGISTER');
////            }
////
////            $item->introtext = HTMLHelper::_('content.prepare', $item->introtext, '', 'mod_articles_news.content');
////
////            // Remove any images belongs to the text
////            if (!$params->get('image')) {
////                $item->introtext = preg_replace('/<img[^>]*>/', '', $item->introtext);
////            }
////
////            // Show the Intro/Full image field of the article
////            if ($params->get('img_intro_full') !== 'none') {
////                $images             = json_decode($item->images);
////                $item->imageSrc     = '';
////                $item->imageAlt     = '';
////                $item->imageCaption = '';
////
////                if ($params->get('img_intro_full') === 'intro' && !empty($images->image_intro)) {
////                    $item->imageSrc = htmlspecialchars($images->image_intro, ENT_COMPAT, 'UTF-8');
////                    $item->imageAlt = htmlspecialchars($images->image_intro_alt, ENT_COMPAT, 'UTF-8');
////
////                    if ($images->image_intro_caption) {
////                        $item->imageCaption = htmlspecialchars($images->image_intro_caption, ENT_COMPAT, 'UTF-8');
////                    }
////                } elseif ($params->get('img_intro_full') === 'full' && !empty($images->image_fulltext)) {
////                    $item->imageSrc = htmlspecialchars($images->image_fulltext, ENT_COMPAT, 'UTF-8');
////                    $item->imageAlt = htmlspecialchars($images->image_fulltext_alt, ENT_COMPAT, 'UTF-8');
////
////                    if ($images->image_intro_caption) {
////                        $item->imageCaption = htmlspecialchars($images->image_fulltext_caption, ENT_COMPAT, 'UTF-8');
////                    }
////                }
////            }
////
////            if ($triggerEvents) {
////                $item->text = '';
////                $app->triggerEvent('onContentPrepare', ['com_content.article', &$item, &$params, 0]);
////
////                $results                 = $app->triggerEvent('onContentAfterTitle', ['com_content.article', &$item, &$params, 0]);
////                $item->afterDisplayTitle = trim(implode("\n", $results));
////
////                $results                    = $app->triggerEvent('onContentBeforeDisplay', ['com_content.article', &$item, &$params, 0]);
////                $item->beforeDisplayContent = trim(implode("\n", $results));
////
////                $results                   = $app->triggerEvent('onContentAfterDisplay', ['com_content.article', &$item, &$params, 0]);
////                $item->afterDisplayContent = trim(implode("\n", $results));
////            } else {
////                $item->afterDisplayTitle    = '';
////                $item->beforeDisplayContent = '';
////                $item->afterDisplayContent  = '';
////            }
////        }
//
//        $this->items = $model->get('Items');
//
//        if ( ! empty($this->items)) {
//            // Add image paths, image params ...
//            $data = $model->AddLayoutData ($this->items);
//        }
//
//
//
//
//        return $images;
//    }
//

//    /**
//     *
//     * @return string
//     *
//     * @since  5.1.0
//     */
//    public function HtmlImages(): string
//    {
//        $msg = "    --- HtmlImages from Rsg2_gallery plugin    ----- \nxxx\n";
//
//        return $msg;
//    }

    /**
     * Exchange pagination parameter for galleryj3x view
     *
     * @since 5.0.1.0
     */
    private function patchPagination(int $gid)
    {
        $this->pagination->setAdditionalUrlParam('option', 'com_rsgallery2'); // option=com_rsgallery2&view=galleryj3x&id=8&Itemid=241
        $this->pagination->setAdditionalUrlParam('view', 'galleryj3x');        // option=com_rsgallery2&view=galleryj3&layout=blog&id=8&Itemid=101&limitstart=7
        $this->pagination->setAdditionalUrlParam('id', strval($gid));         // option=com_rsgallery2&view=galleryj3&id=8&Itemid=101&limitstart=7
        $this->pagination->setAdditionalUrlParam('layout', null); // layoutName = 'ImagesAreaJ3x.default';
    }
}

// by KI
//    public static function getItemsAjax() {
//        $app = Factory::getApplication();
//        $limitstart = $app->input->get('limitstart', 0, 'uint');
//        $limit = 5; // Oder aus $params laden
//
//        // Datenbank-Abfrage mit Limit
//        $db = Factory::getContainer()->get(DatabaseInterface::class);
//        $query = $db->createQuery()->select('*')->from('#__content');
//        $items = $db->setQuery($query, $limitstart, $limit)->loadObjectList();
//
//        // HTML-Output generieren (oder JSON zurückgeben)
//        $html = '';
//        foreach ($items as $item) {
//            $html .= '<li>' . $item->title . '</li>';
//        }
//
//        return $html;
//    }
// javascript
//// In deiner tmpl/default.php oder einer separaten JS-Datei
//async function loadPage(start) {
//    const url = `index.php?option=com_ajax&module=meinmodul&method=items&format=json&limitstart=${start}`;
//
//    try {
//        const response = await fetch(url);
//        const result = await response.json();
//
//        if (result.success) {
//            // Container mit neuem HTML füllen
//            document.getElementById('module-content-container').innerHTML = result.data;
//        }
//    } catch (error) {
//        console.error('Fehler beim Laden:', error);
//    }
//}
//tmpl/default.php
// <div id="mein-modul-wrapper">
//    <ul id="module-content-container">
//        <!-- Initiale Items hier laden -->
//        < ? php echo MeinModulHelper::getItemsAjax(); ? >
//    </ul>
//
//    <div class="ajax-pagination">
//        <button onclick="loadPage(0)">1</button>
//        <button onclick="loadPage(5)">2</button>
//        <button onclick="loadPage(10)">3</button>
//    </div>
//</div>
//


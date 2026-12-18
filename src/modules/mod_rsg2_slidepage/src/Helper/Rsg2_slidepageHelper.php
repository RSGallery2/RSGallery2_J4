<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2020-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Module\Rsg2_slidepage\Site\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Rsgallery2\Component\Rsgallery2\Site\Model\Slidepagej3xModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_rsg2_slidepage
 *
 * Uses the slide page model of the component for the image URLs (display,
 * original, download) and the gallery data. The images are selected here by
 * the gallery id of the module, as the model takes the gallery id from the
 * request (id of the page the module is shown on)
 *
 * @since  5.0.0
 */
class Rsg2_slidepageHelper implements DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    /**
     * Slide page model of the component (site)
     *
     * @var  Slidepagej3xModel
     */
    protected $slidePageModel;

    /**
     * @param   array  $data  Layout data of the dispatcher (app, module, params ...)
     *
     * @since   5.0.0
     */
    public function __construct(array $data)
    {
        $this->slidePageModel = $data['app']
            ->bootComponent('com_rsgallery2')
            ->getMVCFactory()
            ->createModel('Slidepagej3x', 'Site', ['ignore_request' => true]);
    }

    /**
     * Data of the gallery with URL of its slideshow
     *
     * @param   int  $gid  Gallery id
     *
     * @return  object|null
     *
     * @since   5.0.0
     */
    public function getGalleryData(int $gid)
    {
        $gallery = null;

        try {
            $gallery = $this->slidePageModel->galleryData($gid);

            if (!empty($gallery)) {
                $this->slidePageModel->assignSlideshowUrl($gallery);
            }
        } catch (\RuntimeException $e) {
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
        }

        return $gallery;
    }

    /**
     * Published images of the gallery in gallery order with image URLs
     *
     * @param   int  $gid  Gallery id
     *
     * @return  array
     *
     * @since   5.0.0
     */
    public function getImagesOfGallery(int $gid): array
    {
        $images = [];

        try {
            $db    = $this->getDatabase();
            $query = $db->createQuery()
                ->select('*')
                ->from($db->quoteName('#__rsg2_images'))
                ->where($db->quoteName('published') . ' = 1')
                ->where($db->quoteName('gallery_id') . ' = ' . $gid)
                ->order($db->quoteName('ordering') . ' ASC')
                ->order($db->quoteName('id') . ' ASC');

            $images = $db->setQuery($query)->loadObjectList();

            if (!empty($images)) {
                // Display, original and download URL like in the slide page view
                $this->slidePageModel->AddLayoutData($images);
            }
        } catch (\RuntimeException $e) {
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
        }

        return $images;
    }

    /**
     * Name of the URL parameter holding the index of the shown image.
     * One parameter per module instance, so several modules on a page
     * (and the page's own pagination) do not interfere
     *
     * @param   int  $moduleId  Id of the module instance
     *
     * @return  string
     *
     * @since   5.0.0
     */
    public function urlParamName(int $moduleId): string
    {
        return 'rsg2sp' . $moduleId;
    }

    /**
     * URL of the current page with the given image index for this module
     *
     * @param   string  $paramName  Name of the URL parameter of the module
     * @param   int     $imageIdx   Index of the image to show
     *
     * @return  string
     *
     * @since   5.0.0
     */
    public function navigationUrl(string $paramName, int $imageIdx): string
    {
        $uri = clone Uri::getInstance();
        $uri->setVar($paramName, $imageIdx);

        return $uri->toString(['path', 'query', 'fragment']);
    }
}

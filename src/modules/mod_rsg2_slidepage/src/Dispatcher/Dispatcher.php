<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2020-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Module\Rsg2_slidepage\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Rsgallery2\Module\Rsg2_slidepage\Site\Helper\Rsg2_slidepageHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispatcher class for mod_rsg2_slidepage
 *
 * Shows one image of a gallery with previous / next navigation like the
 * slide page view of the component. The index of the shown image is kept
 * in an own URL parameter per module instance (see Rsg2_slidepageHelper::urlParamName)
 *
 * @since  5.0.0
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data.
     *
     * @return  array
     *
     * @since   5.0.0
     */
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        /** @var Rsg2_slidepageHelper $helper */
        $helper = $this
            ->getHelperFactory()
            ->getHelper('Rsg2_slidepageHelper', $data);

        $moduleParams = $data['params'];
        $app          = $data['app'];

        //--- merge com_rsgallery2 parameters ----------------------------------

        // Component parameters (image sizes, debug flags ...) overwritten by module parameters
        $mergedParams = new Registry($app->getParams('com_rsgallery2'));
        $mergedParams->merge($moduleParams, true);

        $data['params'] = $mergedParams;

        $data['isDebugSite']   = $mergedParams->get('isDebugSite');
        $data['isDevelopSite'] = $mergedParams->get('isDevelop');

        //--- gallery ----------------------------------------------------------

        $gid         = (int) $moduleParams->get('gid', 0);
        $data['gid'] = $gid;

        if ($gid < 2) {
            // Root (1) or no gallery selected
            $data['msg'] = Text::_('MOD_RSG2_SLIDEPAGE_GALLERY_NOT_SPECIFIED');

            return $data;
        }

        $data['gallery'] = $helper->getGalleryData($gid);

        //--- images -----------------------------------------------------------

        $images = $helper->getImagesOfGallery($gid);

        if (empty($images)) {
            $data['msg'] = Text::_('MOD_RSG2_SLIDEPAGE_NO_IMAGES_IN_GALLERY');

            return $data;
        }

        //--- shown image and navigation ---------------------------------------

        $paramName = $helper->urlParamName((int) $data['module']->id);
        $count     = count($images);

        // Index of shown image from own URL parameter, kept in range
        $imageIdx = $app->getInput()->getInt($paramName, 0);
        $imageIdx = max(0, min($imageIdx, $count - 1));

        $data['image']    = $images[$imageIdx];
        $data['imageIdx'] = $imageIdx;
        $data['count']    = $count;

        $data['urlPrevious'] = $imageIdx > 0 ? $helper->navigationUrl($paramName, $imageIdx - 1) : '';
        $data['urlNext']     = $imageIdx < $count - 1 ? $helper->navigationUrl($paramName, $imageIdx + 1) : '';

        return $data;
    }
}

<?php

/**
 * @package        RSGallery2
 * @subpackage     mod_rsg2_dashboard
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2026-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Module\Rsg2_dashboard\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispatcher class for mod_rsg2_dashboard. The parameter 'type' selects
 * what is shown: statistics, latest_galleries or latest_images
 *
 * @since  5.0.0
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Valid values of the parameter 'type'
     *
     * @since  5.0.0
     */
    public const TYPES = ['statistics', 'latest_galleries', 'latest_images'];

    /**
     * Returns the layout data. False (nothing displayed) when the user
     * may not manage RSGallery2.
     *
     * @return  array|false
     *
     * @since   5.0.0
     */
    protected function getLayoutData()
    {
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_rsgallery2')) {
            return false;
        }

        $data   = parent::getLayoutData();
        $params = $data['params'];
        $helper = $this->getHelperFactory()->getHelper('DashboardHelper');

        $type = (string) $params->get('type', 'statistics');

        if (!\in_array($type, self::TYPES, true)) {
            $type = 'statistics';
        }

        $data['type'] = $type;
        $data['list'] = [];
        $data['stats'] = [];

        switch ($type) {
            case 'latest_galleries':
                $data['list'] = $helper->getLatestGalleries((int) $params->get('count', 5));
                break;

            case 'latest_images':
                $data['list'] = $helper->getLatestImages(
                    (int) $params->get('count', 5),
                    (bool) $params->get('show_thumbs', 1)
                );
                break;

            default:
                $data['stats'] = $helper->getStatistics();
                break;
        }

        return $data;
    }
}

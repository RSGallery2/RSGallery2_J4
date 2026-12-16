<?php

/**
 * @package        RSGallery2
 * @subpackage     mod_rsg2_dashboard
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2026-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Script file of mod_rsg2_dashboard (administrator module).
 * Places one instance per type on the RSGallery2 dashboard.
 *
 * @since  5.0.0
 */
class mod_rsg2_dashboardInstallerScript
{
    private const ELEMENT  = 'mod_rsg2_dashboard';
    private const POSITION = 'cpanel-rsgallery2';

    /**
     * Module instances placed on the dashboard (in this order)
     * title key, fallback title, params
     *
     * @since  5.0.0
     */
    private const INSTANCES = [
        [
            'MOD_RSG2_DASHBOARD_TITLE_STATISTICS',
            'RSGallery2 statistics',
            ['type' => 'statistics', 'bootstrap_size' => 12, 'header_tag' => 'h2'],
        ],
        [
            'MOD_RSG2_DASHBOARD_TITLE_LATEST_GALLERIES',
            'Latest galleries',
            ['type' => 'latest_galleries', 'count' => 5, 'bootstrap_size' => 12, 'header_tag' => 'h2'],
        ],
        [
            'MOD_RSG2_DASHBOARD_TITLE_LATEST_IMAGES',
            'Latest images',
            ['type' => 'latest_images', 'count' => 5, 'show_thumbs' => 1, 'bootstrap_size' => 12, 'header_tag' => 'h2'],
        ],
    ];

    /**
     * Function called after the module is installed/updated/uninstalled.
     * On first install the instances are placed on the dashboard. On update
     * they are placed only when no instance of the module exists at all (e.g.
     * all were deleted). Existing instances (unpublished, trashed or moved)
     * are kept as they are.
     *
     * @param   string            $type    install, update, discover_install or uninstall
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  boolean  True on success
     *
     * @since  5.0.0
     */
    public function postflight($type, $parent)
    {
        if (\in_array($type, ['install', 'discover_install', 'update'], true)) {
            $this->addToDashboard($type === 'update');
        }

        return true;
    }

    /**
     * Places one module instance per entry of INSTANCES in the dashboard
     * position when no module of this type is assigned there yet. The
     * unpublished instance Joomla creates on install is reused for the first
     * entry. Saving through the com_modules model also writes the
     * #__modules_menu assignment needed for display.
     *
     * @param   bool  $onlyIfNoInstance  Place only when no instance of the module exists anywhere (update)
     *
     * @return  void
     *
     * @since  5.0.0
     */
    private function addToDashboard(bool $onlyIfNoInstance): void
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            $countQuery = $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__modules'))
                ->where($db->quoteName('module') . ' = ' . $db->quote(self::ELEMENT))
                ->where($db->quoteName('client_id') . ' = 1');

            // Update: any instance (any position, also unpublished or trashed) -> keep as is
            if ($onlyIfNoInstance && (int) $db->setQuery($countQuery)->loadResult() > 0) {
                return;
            }

            // Already on the dashboard (also unpublished or trashed) -> keep as is
            $countQuery->where($db->quoteName('position') . ' = ' . $db->quote(self::POSITION));

            if ((int) $db->setQuery($countQuery)->loadResult() > 0) {
                return;
            }

            // Unpublished instance without position created by the installer
            $query = $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__modules'))
                ->where($db->quoteName('module') . ' = ' . $db->quote(self::ELEMENT))
                ->where($db->quoteName('client_id') . ' = 1')
                ->where($db->quoteName('position') . ' = ' . $db->quote(''))
                ->order($db->quoteName('id') . ' ASC');

            $reuseId = (int) $db->setQuery($query, 0, 1)->loadResult();

            $app    = Factory::getApplication();
            $access = (int) $app->get('access', 1);

            foreach (self::INSTANCES as $idx => [$titleKey, $fallbackTitle, $params]) {
                // A new model each time: the model keeps state of the saved item
                $model = $app->bootComponent('com_modules')->getMVCFactory()
                    ->createModel('Module', 'Administrator', ['ignore_request' => true]);

                $title = Text::_($titleKey);

                $module = [
                    'id'         => $idx === 0 ? $reuseId : 0,
                    'asset_id'   => 0,
                    'title'      => ($title === $titleKey) ? $fallbackTitle : $title,
                    'note'       => '',
                    'content'    => '',
                    'module'     => self::ELEMENT,
                    'position'   => self::POSITION,
                    'published'  => 1,
                    'showtitle'  => 1,
                    'client_id'  => 1,
                    'access'     => $access,
                    'language'   => '*',
                    'ordering'   => $idx + 1,
                    'assignment' => 0,
                    'params'     => $params,
                ];

                if (!$model->save($module)) {
                    Log::add(self::ELEMENT . ': placement of "' . $module['title'] . '" failed: ' . $model->getError(), Log::WARNING, 'rsg2');
                }
            }
        } catch (\Exception $e) {
            Log::add(self::ELEMENT . ': placement on dashboard failed: ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }
    }
}

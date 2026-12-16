<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2003-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

// wrong or not needed
// namespace Rsgallery2\Component\Rsgallery2;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Table\Module as ModuleTable;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Filesystem\Folder;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Script (install file of Rsgallery2 Component)
 *
 * @since 5.0.0
 *
 */
class Com_Rsgallery2InstallerScript extends InstallerScript
{
    protected $newRelease;
    protected $oldRelease;

    protected $oldManifestData;

    protected $minimumPhp = JOOMLA_MINIMUM_PHP; // '8.1.0'
    protected $minimumJoomla = '5.0.0';

    /**
     * Administrator modules shipped with the component (folder 'modules'
     * of the component). Installed/updated on component install/update,
     * uninstalled together with the component
     *
     * @since 5.3.4
     */
    protected const ADMIN_MODULES = ['mod_rsg2_dashboard'];

    protected $actualParams;
    protected $defaultParams;
    protected $mergedParams;

    /**
     * Extension script constructor.
     *
     * @since 5.0.0
     *
     */
    public function __construct()
    {
        // Check if the default log directory can be written to, add a logger for errors to use it
        if (is_writable(JPATH_ADMINISTRATOR . '/logs')) {
            // Get the date for log file name
            $date = Factory::getDate()->format('Y-m-d');

            $logOptions['format']    = '{DATE}\t{TIME}\t{LEVEL}\t{CODE}\t{MESSAGE}';
            $logOptions['text_file'] = 'rsg2_install.' . $date . '.php';
            $logType                 = Log::ALL;
            $logChannels             = ['rsg2']; //jerror ...
            Log::addLogger($logOptions, $logType, $logChannels);

            try {
                Log::add(Text::_('\n>>RSG2 Installer construct'), Log::INFO, 'rsg2');
            } catch (RuntimeException) {
                // Informational log only
            }
        }

        // Used by addDashboardMenu() for the title key COM_RSGALLERY2_DASHBOARD_RSGALLERY2_TITLE
        // (parent::preflight(), which would set it, is not called here)
        $this->extension = 'rsgallery2';

        // when component files are copied
        // $this->rsg2_basePath = JPATH_SITE . '/administrator/components/com_rsgallery2';
    }

    /*-------------------------------------------------------------------------
    preflight
    ---------------------------------------------------------------------------
    This is where most of the checking should be done before install, update
    or discover_install. Preflight is executed prior to any Joomla install,
    update or discover_install actions. Preflight is not executed on uninstall.
    A string denoting the type of action (install, update or discover_install)
    is passed to preflight in the $type operand. Your code can use this string
    to execute different checks and responses for the three cases.
    -------------------------------------------------------------------------*/

    /**
     * Function to act prior to installation process begins
     *
     * @param   string            $type    Which action is happening (install|uninstall|discover_install|update)
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  boolean  True on success
     *
     * @throws Exception
     * @since 5.0.0
     */
    public function preflight($type, $parent)
    {
        Log::add(Text::_('COM_RSGALLERY2_INSTALLERSCRIPT_PREFLIGHT') . ' >' . $type, Log::INFO, 'rsg2');

        if ($type !== 'uninstall') {
            // Check for the minimum PHP version before continuing
            if (version_compare(PHP_VERSION, $this->minimumPhp, '<')) {
                Log::add(Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', $this->minimumPhp), Log::WARNING, 'jerror');
                Factory::getApplication()->enqueueMessage(
                    Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', $this->minimumPhp)
                    . ' (' . PHP_VERSION . ')',
                    'error',
                );

                return false;
            }

            // Check for the minimum RSG/Joomla version before continuing
            if (version_compare(JVERSION, $this->minimumJoomla, '<=')) {
                Log::add(Text::sprintf('JLIB_INSTALLER_MINIMUM_JOOMLA', $this->minimumJoomla), Log::WARNING, 'jerror');
                Factory::getApplication()->enqueueMessage(
                    Text::sprintf('JLIB_INSTALLER_MINIMUM_JOOMLA', $this->minimumJoomla),
                    'error',
                );

                return false;
            }

            //--- new release version --------------------------------------

            $manifest         = $parent->getManifest();
            $this->newRelease = (string)$manifest->version;

            Log::add('newRelease:' . $this->newRelease, Log::INFO, 'rsg2');

            //--- old release version --------------------------------------

            $this->oldRelease = '';

            if ($type === 'update') {
                Log::add(Text::_('-> pre update'), Log::INFO, 'rsg2');

                // ToDo: use J4 $this->>oldManifestData->Version

                //--- Read manifest with old version ------------------------

                // could also be done by $xml=simplexml_load_file of manfiest on
                // 'old'==actual RSG2 admin path $this->oldRelease = $xml->version;

                $this->oldRelease = $this->getOldVersionFromManifestParam();

                // old release not found but rsgallery2 data still kept in database -> error message
                if (empty($this->oldRelease)) {
                    $outTxt = 'Can not install RSG2: Old Rsgallery2 data found in db or RSG2 folders. Please try to deinstall previous version or remove folder artifacts';
                    Factory::getApplication()->enqueueMessage($outTxt, 'error');
                    Log::add('oldRelease:' . $outTxt, Log::WARNING, 'rsg2');

                    // May be error on install ?
                    // return false;

                    $this->oldRelease = '%';
                }

                Log::add('oldRelease:' . $this->oldRelease, Log::INFO, 'rsg2');
            } else { // $type == 'install'
                Log::add('-> pre freshInstall', Log::DEBUG);
            }

            Log::add(Text::_('new release:') . $this->newRelease, Log::INFO, 'rsg2');

            if ($type === 'update') {

                // Is previous j3x version or similar
                if (version_compare($this->oldRelease, '5.0.0', 'lt')) {

                    //--- Remove lang files  ---------------------------------------------

                    // Remove old language files (RSG2 J3x) in joomla base lang folders
                    // Valid Lang files now only in the components folder
                    $this->removeAllOldLangFiles();

                    //--- delete not used files ------------------------------------------

                    $this->removeJ3xComponentFiles();
                }
            }
        } // ! uninstall

        Log::add(Text::_('exit preflight') . $this->newRelease, Log::INFO, 'rsg2');

        return true;
    }

    /*-------------------------------------------------------------------------
    install
    ---------------------------------------------------------------------------
    Install is executed after the Joomla install database scripts have
    completed. Returning 'false' will abort the install and undo any changes
    already made. It is cleaner to abort the install during preflight, if
    possible. Since fewer install actions have occurred at preflight, there
    is less risk that that their reversal may be done incorrectly.
    -------------------------------------------------------------------------*/
    /**
     * Method to install the extension
     *
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  boolean  True on success
     *
     * @since 5.0.0
     *
     */
    public function install($parent)
    {
        Log::add(Text::_('COM_RSGALLERY2_INSTALLERSCRIPT_INSTALL'), Log::INFO, 'rsg2');

        $this->addDashboardMenu('rsgallery2', 'rsgallery2');

        Log::add(Text::_('exit install'), Log::INFO, 'rsg2');

        return true;
    }

    /*-------------------------------------------------------------------------
    update
    ---------------------------------------------------------------------------
    Update is executed after the Joomla update database scripts have completed.
    Returning 'false' will abort the update and undo any changes already made.
    It is cleaner to abort the update during preflight, if possible. Since
    fewer update actions have occurred at preflight, there is less risk that
    that their reversal may be done incorrectly.
    -------------------------------------------------------------------------*/
    /**
     * Method to update the extension
     *
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  boolean  True on success
     *
     * @since 5.0.0
     *
     */
    public function update($parent)
    {
        Log::add(Text::_('COM_RSGALLERY2_INSTALLERSCRIPT_UPDATE'), Log::INFO, 'rsg2');

        // Formerly each update added another dashboard module -> keep only one
        $this->removeDuplicateDashboardMenus('rsgallery2');

        // Create the dashboard module only once
        if (!$this->isDashboardMenuExisting('rsgallery2')) {
            $this->addDashboardMenu('rsgallery2', 'rsgallery2');
        }

        Log::add(Text::_('exit update'), Log::INFO, 'rsg2');

        return true;
    }

    /*-------------------------------------------------------------------------
    postflight
    ---------------------------------------------------------------------------
    Postflight is executed after the Joomla install, update or discover_update
    actions have completed. It is not executed after uninstall. Postflight is
    executed after the extension is registered in the database. The type of
    action (install, update or discover_install) is passed to postflight in
    the $type operand. Postflight cannot cause an abort of the Joomla
    install, update or discover_install action.
    -------------------------------------------------------------------------*/
    /**
     * Function called after extension installation/update/removal procedure commences
     *
     * @param   string            $type    The type of change (install, update or discover_install, not uninstall)
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  boolean  True on success
     *
     * @since 5.0.0
     *
     */
    public function postflight($type, $parent)
    {
        Log::add(Text::_('COM_RSGALLERY2_INSTALLERSCRIPT_POSTFLIGHT') . ' >' . $type, Log::INFO, 'rsg2');

        // fall back
        $installMsg = '';

        switch ($type) {
            case 'install':
                Log::add('post->install: init gallery tree', Log::INFO, 'rsg2');

                // Nested gallery table needs a root item
                $isGalleryTreeCreated = $this->initGalleryTree();

                Log::add('post->install: updateDefaultParams', Log::INFO, 'rsg2');

                $this->updateDefaultParams($parent);

                Log::add('post->install: install message', Log::INFO, 'rsg2');

                //--- install message  ----------------------------------------------------

                $installMsg = $this->installMessage($type);

                //--- dashboard admin modules ----------------------------------------------

                Log::add('post->install: install admin modules', Log::INFO, 'rsg2');
                $this->installAdminModules();

                Log::add('post->install: finished', Log::INFO, 'rsg2');

                break;

            case 'update':
                Log::add('post->update: init gallery tree', Log::INFO, 'rsg2');

                // Nested gallery table needs a root item
                $isGalleryTreeCreated = $this->initGalleryTree();

                Log::add('post->update: updateDefaultParams', Log::INFO, 'rsg2');

                //--- include new default Parameter ----------------------------------------------------

                // Merge existing with default parameter
                $this->updateDefaultParams($parent);

                //--- Previous j3x version: ----------------------------------------------------

// Can't be used as boot rsg2 would be needed and is yet ? partly active ?
//              if (version_compare($this->oldRelease, '5.0.0', 'lt'))
//              {
//                  //--- Old J3x config (not galleries, not images) -------------------------------
//
//                  // Would like to update galleries and move images too, but it would be
//                  // time-consuming. So left out
//
//                  // copy J3xConfigParameter config (includes transfer to new names
//                  $isCopiedConfig = $this->copyJ3xDbConfigParameter ();
//
//              }

                //--- upgradeSql ----------------------------------------------------

                $hasError = $this->upgradeSql();
                if ($hasError) {
                    // The script failed, tell about it
                    throw new RuntimeException(
                        Text::_('RSG2 upgrade sql fails on install_rsg2. More see log file'),
                    );
                }

                // Merge existing with default parameter
                $this->updateDefaultParams($parent);

                //--- install message  ----------------------------------------------------

                Log::add('post->update: install message', Log::INFO, 'rsg2');
                $installMsg = $this->installMessage($type);

                //--- dashboard admin modules ----------------------------------------------

                Log::add('post->update: install/update admin modules', Log::INFO, 'rsg2');
                $this->installAdminModules();

                Log::add('post->update: finished', Log::INFO, 'rsg2');

                break;

            case 'uninstall':
                // Admin modules depend on component classes -> remove them too
                Log::add('post->uninstall: uninstall admin modules', Log::INFO, 'rsg2');
                $this->uninstallAdminModules();

                $outText = 'Uninstall of RSG2 finished. <br>'
                    . 'Configuration was deleted. <br>'
                    . 'Galleries and images table may still exist';
                Log::add('post->uninstall: ' . $outText, Log::INFO, 'rsg2');
                // ToDo: check existence of galleries/images table and then write
                /**
                 * echo 'Uninstall of RSG2 finished. <br>Configuration may be deleted. <br>'
                 * . 'Galleries and images table may still exist';
                 * // ToDo: uninstall Message
                 */
                Factory::getApplication()->enqueueMessage($outText, 'info');

                // $installMsg = $this->uninstallMessage);

                Log::add('post->uninstall: finished', Log::INFO, 'rsg2');

                echo $this->sadlyGoodByeHtml();

                break;

            case 'discover_install':
                Log::add('post->discover_install: updateDefaultParams', Log::INFO, 'rsg2');

                $this->updateDefaultParams($parent);

                Log::add('post->discover_install: init gallery tree', Log::INFO, 'rsg2');

                // Nested gallery table needs a root item
                $isGalleryTreeCreated = $this->initGalleryTree();

                Log::add('post->discover_install: install message', Log::INFO, 'rsg2');

                //--- install message  ----------------------------------------------------

                $installMsg = $this->installMessage($type);

                Log::add('post->discover_install: finished', Log::INFO, 'rsg2');

                break;

            default:
                break;
        }

        echo $installMsg;

        // wonderworld 'good bye' icons finnern ⊕∞ω
        // echo '<br><span style="font-size:32px;">⊕∞ω</span><br>';
        echo '<span style="font-size:32px;">⊕∞ω</span>';
        Log::add(Text::_('--- exit postflight ------------'), Log::INFO, 'rsg2');

        return true;
    }

//    /*-------------------------------------------------------------------------
//    uninstall
//    ---------------------------------------------------------------------------
//    The uninstall method is executed before any Joomla uninstall action,
//    such as file removal or database changes. Uninstall cannot cause an
//    abort of the Joomla uninstall action, so returning false would be a
//    waste of time
//    -------------------------------------------------------------------------*/
//    /**
//     * Method to uninstall the extension
//     *
//     * @param   InstallerAdapter  $parent  The class calling this method
//     *
//     * @return  boolean  True on success
//     *
//     * @since 5.0.0
//     *
//     */
//    public function uninstall($parent)
//    {
//        Log::add(Text::_('COM_RSGALLERY2_INSTALLERSCRIPT_UNINSTALL'), Log::INFO, 'rsg2');
//
//        // ToDo: enquire .. message to user
//        Factory::getApplication()->enqueueMessage(
//            Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', $this->minimumPhp),
//            'error',
//        );
//
//        Log::add(Text::_('exit uninstall'), Log::INFO, 'rsg2');
//
//        return true;
//    }

    /**
     * Installs (or updates) the administrator modules from the component folder
     * 'modules'. On first install each module places itself on the RSG2
     * dashboard (see install_mod.php of the module). A failing module install
     * is logged and shown as warning but does not stop the component install.
     *
     * @return  void
     *
     * @since 5.3.4
     */
    protected function installAdminModules(): void
    {
        $app = Factory::getApplication();

        foreach (self::ADMIN_MODULES as $module) {
            $path = JPATH_ADMINISTRATOR . '/components/com_rsgallery2/modules/' . $module;

            if (!is_dir($path)) {
                Log::add('installAdminModules: source folder missing: ' . $path, Log::WARNING, 'rsg2');
                continue;
            }

            try {
                // New instance: Installer::getInstance() is still busy with the component
                $installer = new Installer();
                $installer->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));

                if ($installer->install($path)) {
                    Log::add('installAdminModules: installed ' . $module, Log::INFO, 'rsg2');
                } else {
                    Log::add('installAdminModules: install failed ' . $module, Log::WARNING, 'rsg2');
                    $app->enqueueMessage('RSGallery2: install of admin module ' . $module . ' failed', 'warning');
                }
            } catch (\Throwable $e) {
                Log::add('installAdminModules: ' . $module . ': ' . $e->getMessage(), Log::WARNING, 'rsg2');
                $app->enqueueMessage('RSGallery2: install of admin module ' . $module . ' failed: ' . $e->getMessage(), 'warning');
            }
        }
    }

    /**
     * Uninstalls the administrator modules shipped with the component
     *
     * @return  void
     *
     * @since 5.3.4
     */
    protected function uninstallAdminModules(): void
    {
        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select($db->quoteName(['extension_id', 'element']))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('module'))
                ->where($db->quoteName('client_id') . ' = 1')
                ->whereIn($db->quoteName('element'), self::ADMIN_MODULES, ParameterType::STRING);

            $modules = $db->setQuery($query)->loadObjectList();

            foreach ($modules as $module) {
                $installer = new Installer();
                $installer->setDatabase($db);

                if ($installer->uninstall('module', (int) $module->extension_id)) {
                    Log::add('uninstallAdminModules: uninstalled ' . $module->element, Log::INFO, 'rsg2');
                } else {
                    Log::add('uninstallAdminModules: uninstall failed ' . $module->element, Log::WARNING, 'rsg2');
                }
            }
        } catch (\Throwable $e) {
            Log::add('uninstallAdminModules: ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }
    }

    /**
     * Removes duplicate dashboard menu modules (mod_submenu in position
     * 'cpanel-<dashboard>'), created by former updates. One module is kept:
     * the oldest published one, or the oldest at all when none is published.
     * Deleting through the module table also removes the asset entry, the
     * menu assignment (#__modules_menu) is deleted separately.
     *
     * @param   string  $dashboard  The name of the dashboard
     *
     * @return  void
     *
     * @since 5.3.4
     */
    protected function removeDuplicateDashboardMenus(string $dashboard): void
    {
        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__modules'))
                ->where($db->quoteName('module') . ' = ' . $db->quote('mod_submenu'))
                ->where($db->quoteName('client_id') . ' = 1')
                ->where($db->quoteName('position') . ' = ' . $db->quote('cpanel-' . $dashboard))
                // published first, then oldest
                ->order('(' . $db->quoteName('published') . ' = 1) DESC')
                ->order($db->quoteName('id') . ' ASC');

            $ids = $db->setQuery($query)->loadColumn();

            if (\count($ids) < 2) {
                return;
            }

            $keepId = (int) array_shift($ids);
            $table  = new ModuleTable($db);

            foreach ($ids as $id) {
                $id = (int) $id;

                if (!$table->delete($id)) {
                    Log::add('removeDuplicateDashboardMenus: delete failed id: ' . $id, Log::WARNING, 'rsg2');
                    continue;
                }

                $query = $db->createQuery()
                    ->delete($db->quoteName('#__modules_menu'))
                    ->where($db->quoteName('moduleid') . ' = ' . $id);
                $db->setQuery($query)->execute();
            }

            Log::add('removeDuplicateDashboardMenus: kept id ' . $keepId . ', removed ' . implode(', ', $ids), Log::INFO, 'rsg2');
        } catch (\Throwable $e) {
            Log::add('removeDuplicateDashboardMenus: ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }
    }

    /**
     * Checks if the dashboard menu module (mod_submenu in position 'cpanel-<dashboard>')
     * already exists. Unpublished or trashed modules count as existing.
     *
     * @param   string  $dashboard  The name of the dashboard
     *
     * @return  bool  True when at least one module exists
     *
     * @since 5.3.4
     */
    protected function isDashboardMenuExisting(string $dashboard): bool
    {
        $isExisting = false;

        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__modules'))
                ->where($db->quoteName('module') . ' = ' . $db->quote('mod_submenu'))
                ->where($db->quoteName('client_id') . ' = 1')
                ->where($db->quoteName('position') . ' = ' . $db->quote('cpanel-' . $dashboard));

            $isExisting = (int) $db->setQuery($query)->loadResult() > 0;
        } catch (\RuntimeException $e) {
            Log::add('isDashboardMenuExisting: ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }

        return $isExisting;
    }

    /**
     * InitGalleryTree
     * Initializes the nested tree with a root element if not already exists
     *
     * @return bool
     * @throws Exception
     *
     * @since 5.0.0
     */
    protected function initGalleryTree()
    {
        $isGalleryTreeCreated = false;

        try {
            Log::add('initGalleryTree: include TreeModel', Log::INFO, 'rsg2');

            $GalleryTreeModelFileName = JPATH_ADMINISTRATOR . '/components/com_rsgallery2/src/Model/GalleryTreeModel.php';
            Log::add(Text::_('upd (10.2) '), Log::INFO, 'rsg2');
            $GalleryTreeClassName = \Rsgallery2\Component\Rsgallery2\Administrator\Model\GalleryTreeModel::class;
            Log::add(Text::_('upd (10.3) '), Log::INFO, 'rsg2');
            JLoader::register($GalleryTreeClassName, $GalleryTreeModelFileName);

//          Log::add(Text::_('upd (10.4) '), Log::INFO, 'rsg2');
//          include($GalleryTreeModelFileName);

            Log::add(Text::_('upd (10.4) '), Log::INFO, 'rsg2');
            $galleryTreeModel = new Rsgallery2\Component\Rsgallery2\Administrator\Model\GalleryTreeModel();

            Log::add(Text::_('upd (10.5) '), Log::INFO, 'rsg2');
            Log::add('initGalleryTree: check for root item', Log::INFO, 'rsg2');

            // check for root item
            $isRootItemExisting = $galleryTreeModel->isRootItemExisting();

            if ($isRootItemExisting) {   // assume tree structure already built
                Log::add('initGalleryTree: Gallery table root record is already present', Log::INFO, 'rsg2');
                $isGalleryTreeCreated = true;
            } else {
                Log::add('initGalleryTree: init nested gallery root item', Log::INFO, 'rsg2');

                $isGalleryTreeCreated = $galleryTreeModel->reinitNestedGalleryTable();

                if ($isGalleryTreeCreated) {
                    $isGalleryTreeReset = true;
                    Log::add(
                        'initGalleryTree: Success writing tree root item into gallery database',
                        Log::INFO,
                        'rsg2',
                    );
                } else {
                    //Factory::getApplication()->enqueueMessage("Failed writing root into gallery database", 'error');
                    Log::add('initGalleryTree: Failed writing tree root item into gallery database', Log::INFO, 'rsg2');
                }
            }
        } catch (\Exception $e) {
            Log::add(
                Text::_('Exception in initGalleryTree: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );
            throw new RuntimeException($e->getMessage() . ' from initGalleryTree');
        }

        return $isGalleryTreeCreated;
    }

    /**
     * InstallMessage
     * Initializes the nested tree with a root element if not already exists
     *
     * @return bool
     * @throws Exception
     *
     * @since 5.0.0
     */
    protected function installMessage($type)
    {
        $installMsg = false;

        try {
            Log::add('installMessage: include Helper/InstallMessage', Log::INFO, 'rsg2');

            $installMsgHelperFileName  = JPATH_ADMINISTRATOR . '/components/com_rsgallery2/src/Helper/InstallMessage.php';
            $installMsgHelperClassName = \Rsgallery2\Component\Rsgallery2\Administrator\Helper\InstallMessage::class;
            JLoader::register($installMsgHelperClassName, $installMsgHelperFileName);

            $changeLogModelFileName  = JPATH_ADMINISTRATOR . '/components/com_rsgallery2/src/Model/ChangeLogModel.php';
            $changeLogModelClassName = \Rsgallery2\Component\Rsgallery2\Administrator\Model\ChangeLogModel::class;
            JLoader::register($changeLogModelClassName, $changeLogModelFileName);

            $InstallMessageHelper = new Rsgallery2\Component\Rsgallery2\Administrator\Helper\InstallMessage(
                $this->newRelease,
                $this->oldRelease,
            );

            Log::add('installMessage: create message', Log::INFO, 'rsg2');

            $installMsg = $InstallMessageHelper->installMessageText($type);
        } catch (\Exception $e) {
            Log::add(
                Text::_('Exception in installMessage: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );
            throw new RuntimeException($e->getMessage() . ' from installMessage');
        }

        return $installMsg;
    }

    /**
     *
     * Used in preflight update when the 'new' rsg2 files are not copied
     * Can not use standard function therefore
     *
     * @return mixed|string
     *
     * @throws Exception
     * @since 5.0.0
     */
    protected function getOldVersionFromManifestParam()
    {
        //$oldRelease = '1.0.0.999';
        $oldRelease = '';

        $this->oldManifestData = $this->readRsg2ExtensionManifest();
        if (!empty($this->oldManifestData['version'])) {
            return $this->oldManifestData['version'];
        }

        return $oldRelease;
    }

    /**
     * readRsg2ExtensionManifest
     * Used in preflight update when the 'new' rsg2 files are not copied
     * Can not use standard function therefore
     *
     * @return array
     *
     * @throws Exception
     * @since 5.0.0
     */
    protected function readRsg2ExtensionManifest()
    {
        $manifest = [];

        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);

            $query = $db
                ->createQuery()
                ->select('manifest_cache')
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_rsgallery2'));
            $db->setQuery($query);

            $jsonStr = $db->loadResult();

            if (!empty($jsonStr)) {
                $manifest = json_decode((string) $jsonStr, true);
            }
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception in readRsg2ExtensionManifest: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );

            $OutTxt = '';
            $OutTxt .= 'readRsg2ExtensionManifest: Error executing query: "' . "" . '"' . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $manifest;
    }

    /**
     * Remove old language files of RSG2 J3x stored within joomla
     * standard language folders. Keeping the old files would result in those
     * being loaded instead of the new ones.
     *
     * @since 5.1.0
     */
    protected function removeAllOldLangFiles(): void
    {
        try {
            Log::add(Text::_('start: removeAllOldLangFiles: '), Log::INFO, 'rsg2');

            //--- administrator\language path ---------------------------------

            $langPath = JPATH_ROOT . '/administrator/' . 'language';

            $isOneFileDeleted = $this->removeLangFilesInSubPaths($langPath);

            //--- site\language path ---------------------------------

            $langPath = JPATH_ROOT . '/' . 'language';

            $isOneFileDeleted = $this->removeLangFilesInSubPaths($langPath);
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception in removeAllOldLangFiles: ') . $e->getMessage()
                . ' \n' . $langPath,
                Log::INFO,
                'rsg2',
            );
        }

        return;
    }

    /**
     * Remove RSG2 language files in given folder or in subfolder
     * (recursive call)
     *
     * @param $langPath
     *
     *
     * @since 5.1.0
     */
    protected function removeLangFilesInSubPaths(string $langPath): bool
    {
        $isOneFileDeleted = false;

        try {
            Log::add(Text::_('start: removeLangFilesInSubPaths: ') . $langPath, Log::INFO, 'rsg2');

            //--- All matching files in actual folder -------------------

            $files = array_diff(array_filter(glob($langPath . '/*'), is_file(...)), ['.', '..']);

            foreach ($files as $fileName) {
                // A matching lang name ...
                if (!str_contains($fileName, 'com_rsgallery2')) {
                    continue;
                }
                // ... will be deleted
                if (!file_exists($fileName)) {
                    continue;
                }
                Log::add(Text::_('unlink: ') . $fileName, Log::INFO, 'rsg2');
                unlink($fileName);
                $isOneFileDeleted = true;
            }
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception in removeLangFilesInSubPaths (1): ') . $e->getMessage()
                . ' \n' . $langPath,
                Log::INFO,
                'rsg2',
            );
        }

        try {
            #--- Search in each sub folder -------------------------------------

            // don't search, there is no sub folder
            if (!$isOneFileDeleted) {
                // base folder may contain lang ID folders en-GB, de-DE

                $folders = array_diff(array_filter(glob($langPath . '/*'), is_dir(...)), ['.', '..']);

                foreach ($folders as $folderName) {
//              echo ('folder name: ' . $folderName . '<br>');

                    // $subFolder = $langPath . "/" . $folderName;
                    //$isOneFileDeleted = removeLangFilesInSubPaths($subFolder);

                    $isOneFileDeleted = $this->removeLangFilesInSubPaths($folderName);
                }
            }
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception in removeLangFilesInSubPaths (2): ') . $e->getMessage()
                . ' \n' . $langPath,
                Log::INFO,
                'rsg2',
            );
        }

        return $isOneFileDeleted;
    }

    /**
     * Remove old component files of j3x start with clean directories
     *
     * @since version
     */
    protected function removeJ3xComponentFiles(): void
    {
        try {
            Log::add(Text::_('start: removeJ3xComponentFiles: '), Log::INFO, 'rsg2');

            //--- administrator\language path ---------------------------------

            $adminRSG2_Path = JPATH_ROOT . '/administrator/components/' . 'com_rsgallery2';

            Log::add(Text::_('upd (50.1) '), Log::INFO, 'rsg2');

            if (is_dir($adminRSG2_Path)) {
                Log::add(Text::_('upd (50.2) '), Log::INFO, 'rsg2');
                Log::add(Text::_('del Folder: ') . $adminRSG2_Path, Log::INFO, 'rsg2');

                $isOk = Folder::delete($adminRSG2_Path);

                if (!$isOk) {
                    Log::add(Text::_('upd (50.3) RSG2 admin not deleted'), Log::INFO, 'rsg2');
                }

                Log::add(Text::_('upd (50.4) '), Log::INFO, 'rsg2');
            }

            //--- site\language path ---------------------------------

            $componentRSG2_Path = JPATH_ROOT . '/components/' . 'com_rsgallery2';

            Log::add(Text::_('upd (50.11) '), Log::INFO, 'rsg2');

            if (is_dir($componentRSG2_Path)) {
                Log::add(Text::_('upd (50.12) '), Log::INFO, 'rsg2');
                Log::add(Text::_('del Folder: ') . $componentRSG2_Path, Log::INFO, 'rsg2');

                $isOk = Folder::delete($componentRSG2_Path);

                if (!$isOk) {
                    Log::add(Text::_('upd (50.12) RSG2 component not deleted'), Log::INFO, 'rsg2');
                }

                Log::add(Text::_('upd (50.13) '), Log::INFO, 'rsg2');
            }
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('\n>> Exception: removeJ3xComponentFiles: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );
        }

        return;
    }

    protected function upgradeSql()
    {
        Log::add(Text::_('start: upgradeSql: '), Log::INFO, 'rsg2');

        $hasError = false;

        try {
            // Previous j3x version:
            if (version_compare($this->oldRelease, '5.0.12.999', 'lt')) {
                $hasError = $this->upgradeSql_j3x_tables();
            }
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception: upgradeSql: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );
        }

        Log::add(Text::_('Exit upgradeSql'), Log::INFO, 'rsg2');

        return $hasError;
    }

    /**
     * Following could not be done in stanadrd SQL script
     * IF (EXISTS (SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = `#__rsgallery2_galleries`))
     * so
     *
     *
     * @return bool
     * @throws Exception
     */
    protected function upgradeSql_j3x_tables()
    {
        Log::add(Text::_('start: upgradeSql_j3x_tables: '), Log::INFO, 'rsg2');

        $hasError = false;

        try {
            $db     = Factory::getContainer()->get(DatabaseInterface::class);

            $tables = $db->getTableList();
            $prefix = $db->getPrefix();

            if (in_array($prefix . 'rsgallery2_galleries', $tables)) {
                // #    UPDATE `#__rsgallery2_galleries` SET `checked_out_time` = '1980-01-01 00:00:00' WHERE `checked_out_time` = '0000-00-00 00:00:00';
                $hasError |= $this->j3x_tables_fix_datatime('#__rsgallery2_galleries', 'checked_out_time', $db);
                $hasError |= $this->j3x_tables_fix_datatime('#__rsgallery2_galleries', 'date', $db);

                // ALTER TABLE IF EXISTS `#__rsgallery2_galleries` MODIFY `checked_out_time` datetime NOT NULL;
                // Not needed ? ALTER TABLE `#__rsgallery2_galleries` MODIFY `created` datetime NOT NULL;
                // and below
            }

            if (in_array($prefix . 'rsgallery2_files', $tables)) {
                // #    UPDATE `#__rsgallery2_galleries` SET `checked_out_time` = '1980-01-01 00:00:00' WHERE `checked_out_time` = '0000-00-00 00:00:00';
                $hasError |= $this->j3x_tables_fix_datatime('#__rsgallery2_files', 'checked_out_time', $db);
                $hasError |= $this->j3x_tables_fix_datatime('#__rsgallery2_files', 'date', $db);
            }

            if (in_array($prefix . 'rsgallery2_comments', $tables)) {
                // #    UPDATE `#__rsgallery2_galleries` SET `checked_out_time` = '1980-01-01 00:00:00' WHERE `checked_out_time` = '0000-00-00 00:00:00';
                $hasError |= $this->j3x_tables_fix_datatime('#__rsgallery2_comments', 'checked_out_time', $db);
                $hasError |= $this->j3x_tables_fix_datatime('#__rsgallery2_comments', 'datetime', $db);
            }
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception: upgradeSql_j3x_tables: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );

            return true;
        }

        Log::add(Text::_('Exit upgradeSql_j3x_tables'), Log::INFO, 'rsg2');

        return $hasError;
    }

    /**
     * mysql fix for datetime NOT NULL default '0000-00-00 00:00:00' => '1980-01-01 00:00:00'
     *
     * @param   string  $tableName
     * @param   string $
     *
     * @return bool
     */
    protected function j3x_tables_fix_datatime(string $tableName, string $variableName, $db)
    {
        Log::add(Text::_('      * j3x_tables_fix_datatime: ' . $tableName . '.' . $variableName), Log::INFO, 'rsg2');

        $query = $db
            ->createQuery()
            ->update($db->quoteName($tableName))
            ->set($db->quoteName($variableName) . " = '1980-01-01 00:00:00'")
            ->where($db->quoteName($variableName) . " = '0000-00-00 00:00:00'");

        $db->setQuery($query);

        try {
            $db->execute();
        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception: j3x_tables_fix_datatime: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );

            $app = Factory::getApplication();
            $app->enqueueMessage($e->getMessage(), 'error');

            return true;
        }

        return false;
    }

    /**
     * First init or update new items from config.xml file
     * Existing items will be kept and not overwritten
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @since version
     */
    protected function updateDefaultParams($parent)
    {
        try {
            Log::add(
                Text::_('upd (20) rsg2ConfigPara (update default parameter) -----------------------'),
                Log::INFO,
                'rsg2',
            );

            Log::add(Text::_('upd (20.1) '), Log::INFO, 'rsg2');

            // load Helper class -----------------------------------------------------

            $rsg2ConfigParaFileName = JPATH_ADMINISTRATOR . '/components/com_rsgallery2/src/Helper/rsg2ConfigPara.php';
            Log::add(Text::_('upd (20.2) '), Log::INFO, 'rsg2');
            $Rsg2ExtensionClassName = \Rsgallery2\Component\Rsgallery2\Administrator\Helper\rsg2ConfigPara::class;
            Log::add(Text::_('upd (20.3) '), Log::INFO, 'rsg2');
            JLoader::register($Rsg2ExtensionClassName, $rsg2ConfigParaFileName);

            Log::add(Text::_('upd (20.4) '), Log::INFO, 'rsg2');
            $rsg2ConfigParaClass = new Rsgallery2\Component\Rsgallery2\Administrator\Helper\rsg2ConfigPara(JPATH_ADMINISTRATOR . '/components/com_rsgallery2/config.xml');

            //--- read config data config.xml merged with Db (component) -----------------------------------

            Log::add(Text::_('upd (20.5) '), Log::INFO, 'rsg2');
            $this->mergedParams = $rsg2ConfigParaClass->mergeXmlWithCompParam();

            //--- write as actual config data ------------------------------------------------

            Log::add(Text::_('upd (20.8) '), Log::INFO, 'rsg2');
            $rsg2ConfigParaClass->saveDbParams($this->mergedParams);

            Log::add(Text::_('upd (20.9) '), Log::INFO, 'rsg2');

        } catch (RuntimeException $e) {
            Log::add(
                Text::_('Exception: upgradeSql: ') . $e->getMessage(),
                Log::INFO,
                'rsg2',
            );
        }

        Log::add(Text::_('Exit updateDefaultParams'), Log::INFO, 'rsg2');

        return;
    }

    protected function sadlyGoodByeHtml()
    {
        //--- html output --------------------------------------------

        $html = <<<EOT
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-6 col-lg-5">
                        <div class="card text-white bg-success my-2 pt-4 text-center">

                            <i class="fa fa-heart-broken" style="font-size:48px;"></i>

                            <!--div class="card-header"-->
                            <!--/div-->

                            <h3 class="card-title text-white p-4 ">Sorry to see you go !<br>
                                    The RSGallery2 team</h3>
                            <p class="card-text">
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        EOT;

        return $html;
    }
} // class

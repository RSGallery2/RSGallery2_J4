<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Component\Rsgallery2\Administrator\View\MaintGalleryTree;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\Helpers\Sidebar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Rsgallery2\Component\Rsgallery2\Administrator\Helper\Rsgallery2Helper;
use Rsgallery2\Component\Rsgallery2\Administrator\Model\MaintgallerytreeModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * View showing the result of the gallery tree check (maintenance)
 *
 * @since      5.3.5
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The sidebar markup
     *
     * @var  string
     */
    protected $sidebar;

    /**
     * Result of the checks: ['name' => language key, 'ids' => int[]]
     *
     * @var  array
     */
    protected array $checks = [];

    /**
     * True when any check failed
     *
     * @var  bool
     */
    protected bool $hasIssues = false;

    protected $isDebugBackend;
    protected $isDevelop;

    /**
     * Method to display the view.
     *
     * @param   string  $tpl  A template file to load. [optional]
     *
     * @return  void
     *
     * @since   5.3.5
     */
    public function display($tpl = null)
    {
        //--- config --------------------------------------------------------------------

        $rsgConfig            = ComponentHelper::getComponent('com_rsgallery2')->getParams();
        $this->isDebugBackend = $rsgConfig->get('isDebugBackend');
        $this->isDevelop      = $rsgConfig->get('isDevelop');

        //--- checks --------------------------------------------------------------------

        /** @var MaintgallerytreeModel $model */
        $model        = $this->getModel();
        $this->checks = $model->checkTree();

        foreach ($this->checks as $check) {
            if (!empty($check['ids'])) {
                $this->hasIssues = true;
                break;
            }
        }

        //--- display settings ----------------------------------------------

        HTMLHelper::_('sidebar.setAction', 'index.php?option=com_rsgallery2&view=maintenance');
        Rsgallery2Helper::addSubmenu('maintenance');
        $this->sidebar = Sidebar::render();

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @return  void
     *
     * @since   5.3.5
     */
    protected function addToolbar()
    {
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(
            Text::_('COM_RSGALLERY2_CHECK_GALLERY_ORDER'),
            'icon-images icon-tree',
        );

        $toolbar->cancel('maintenance.cancel', 'JTOOLBAR_CLOSE');

        // Repeat the checks (reload of this view)
        $toolbar->linkButton('recheck', 'COM_RSGALLERY2_REPEAT_CHECKING')
            ->url(Route::_('index.php?option=com_rsgallery2&view=maintGalleryTree'))
            ->icon('icon-refresh');

        // Repair the gallery tree, greyed out when all checks passed
        $rebuildButton = $toolbar->standardButton('rebuild', 'COM_RSGALLERY2_REBUILD_GALLERY_ORDER', 'Galleries.rebuild')
            ->icon('icon-tree')
            ->listCheck(false);

        if (!$this->hasIssues) {
            $rebuildButton->attributes(['disabled' => 'disabled']);
        }

        // Options button.
        if ($this->getCurrentUser()->authorise('core.admin', 'com_rsgallery2')) {
            $toolbar->preferences('com_rsgallery2');
        }
    }
}

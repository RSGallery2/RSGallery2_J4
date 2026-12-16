<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Component\Rsgallery2\Administrator\View\Images;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\HTML\Helpers\Sidebar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Component\Content\Administrator\Extension\ContentComponent;
use Rsgallery2\Component\Rsgallery2\Administrator\Helper\Rsgallery2Helper;
use Rsgallery2\Component\Rsgallery2\Administrator\Model\ImageModel;
use Rsgallery2\Component\Rsgallery2\Administrator\Model\ImagePathsJ3xModel;
use Rsgallery2\Component\Rsgallery2\Administrator\Model\ImagePathsModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * View class for a list of rsgallery2.
 *
     * @since      5.1.0
 */
class HtmlView extends BaseHtmlView
{
    // ToDo: Use other rights instead of core.admin -> IsRoot ?
    // core.admin is the permission used to control access to
    // the global config

    protected $UserIsRoot;

    /**
     * An array of items
     *
     * @var  array
     */
    protected $items;

    /**
     * The model state
     *
     * @var  \stdClass
     */
    protected $state;

    /**
     * The pagination object
     *
     * @var    Pagination
     * @since  5.1.0     */
    protected $pagination;
    /**
     * Form object for search filters
     *
     * @var  Form
     */
    public $filterForm;

    /**
     * The active search filters
     *
     * @var  array
     */
    public $activeFilters;

    /**
     * The sidebar markup
     *
     * @var  string
     */
    protected $sidebar;

    /**
     * The actions the user is authorised to perform
     *
     * @var  \stdClass
     */
    protected $canDo;

    /**
     * Is there a content type associated with this gallery alias
     *
     * @var    boolean
     * @since  5.1.0     */
    protected $checkTags = false;

    protected $isDebugBackend;
    protected $isDevelop;

    protected $HtmlPathThumb;
    protected Form $form;
    /**
     * @var ImagePathsModel
     * @since 5.1.0
     */
    protected ImagePathsModel $ImagePath;
    /**
     * @var ImagePathsJ3xModel
     * @since 5.1.0
     */
    protected ImagePathsJ3xModel $ImagePathJ3x;

    protected $transitions;

    /**
     * Display the view.
     *
     * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
     *
     * @return  mixed  A string if successful, otherwise an Error object.
     *
     * @since   5.1.0     */
    public function display($tpl = null)
    {
        /** @var \Rsgallery2\Component\Rsgallery2\Administrator\Model\ImagesModel $model */
        $model = $this->getModel();
        //--- get needed form data ------------------------------------------

        // Check rights of user
//      $this->UserIsRoot = $this->CheckUserIsRoot();

        $this->items         = $model->getItems();
        $errors              = $model->getErrors();
        $this->filterForm    = $model->getFilterForm();
        $errors              = $model->getErrors();
        $this->pagination    = $model->getPagination();
        $errors              = $model->getErrors();
        $this->state         = $model->getState();
        $errors              = $model->getErrors();
        $this->activeFilters = $model->getActiveFilters();

        // for batch ToDo: remove

        $xmlFile    = JPATH_COMPONENT_ADMINISTRATOR . '/forms/images.xml';
        $this->form = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('images');

        if (!$this->form->loadFile($xmlFile)) {
            throw new \RuntimeException('Could not load form file: ' . $xmlFile);
        }

        // Check for errors.
        if (count($errors = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        // TODO: when is is set , used below
        $this->transitions = [];

        //$section = $this->state->get('gallery.section') ? $this->state->get('gallery.section') . '.' : '';
        //$this->canDo = ContentHelper::getActions($this->state->get('gallery.component'), $section . 'gallery', $this->item->id);
        //$this->canDo = ContentHelper::getActions('com_rsgallery2', 'category', $this->state->get('filter.category_id'));
        $this->canDo = ContentHelper::getActions('com_rsgallery2');
        //$this->assoc = $this->get('Assoc');

        //--- config --------------------------------------------------------------------

        $rsgConfig = ComponentHelper::getComponent('com_rsgallery2')->getParams();
        //$compo_params = ComponentHelper::getComponent('com_rsgallery2')->getParams();
        $this->isDebugBackend = $rsgConfig->get('isDebugBackend');
        $this->isDevelop      = $rsgConfig->get('isDevelop');

        // ToDo: Use function AddLayoutData / assignImageUrl
        // paths to image (over galleryid or j3x style)
        $this->ImagePath    = new ImagePathsModel();
        $this->ImagePathJ3x = new ImagePathsJ3xModel();

//      //--- thumb --------------------------------------------------------------------
//
//      // ToDo: HtmlPathThumb path must be taken from model (? file model ?)
//      $this->HtmlPathThumb = URI::base() . $rsgConfig->get('???imgPath_thumb') . '/';
//      ////echo 'ThumbPath: ' . JPATH_THUMB . '<br>';
//      ////echo 'ImagePathThumb: ' . $rsgConfig->imgPath_thumb . '<br>';
//      ////echo 'ImagePathThumb: ' . URI_SITE . $rsgConfig->get('imgPath_thumb') . '<br>';
//      //echo $this->HtmlPathThumb . '<br>';

        //--- sidebar --------------------------------------------------------------------

        $Layout = $this->getLayout();

        switch ($Layout) {
            case 'images_raw':
                /* @var ImageModel $imageModel */
                $imageModel  = $this->getModel();
                $this->items = $imageModel->allImages();

                break;

            default:
                break;
        }

        if ($Layout !== 'modal') {
            HTMLHelper::_('sidebar.setAction', 'index.php?option=com_rsgallery2&view=Upload');
            Rsgallery2Helper::addSubmenu('images');
            $this->sidebar = Sidebar::render();

            // $Layout = Factory::getApplication()->input->get('layout');
            $this->addToolbar($Layout);
        } else {
            /**
            // If we are forcing a language in modal (used for associations).
            if ($this->getLayout() === 'modal' && $forcedLanguage = Factory::getApplication()->input->get('forcedLanguage', '', 'cmd'))
            {
                // Set the language field to the forcedLanguage and disable changing it.
                $this->form->setValue('language', null, $forcedLanguage);
                $this->form->setFieldAttribute('language', 'readonly', 'true');

                // Only allow to select galleries with All language or with the forced language.
                $this->form->setFieldAttribute('parent_id', 'language', '*,' . $forcedLanguage);

                // Only allow to select tags with All language or with the forced language.
                $this->form->setFieldAttribute('tags', 'language', '*,' . $forcedLanguage);
            }
            /**/
        }

        //--- display --------------------------------------------------------------------

        parent::display($tpl);

        return;
    }

    /**
     * Add the page title and toolbar.
     *
     * @return  void
     *
     * @since   5.1.0     */
    protected function addToolbar($Layout = 'default')
    {
        $canDo = \Joomla\Component\Content\Administrator\Helper\ContentHelper::getActions('com_content', 'category', $this->state->get('filter.category_id'));
        //$user  = Factory::getContainer()->get(UserFactoryInterface::class);
        $user = $this->getCurrentUser();

        // Get the toolbar object instance
        $toolbar = $this->getDocument()->getToolbar();

        switch ($Layout) {
            case 'images_raw':
                // on develop show open tasks if existing
                if (!empty($this->isDevelop)) {
                    echo '<span style="color:red">'
                        . 'Tasks: <br>'
                        . '* Raw edit form<br>'
                        . '* Can do ...<br>'
                        . '* Add pagination<br>'
                        . '* Test: archived, trashed, (delete)<br>'
                        . '* Add delete function<br>'
                        //  . '* <br>'
                        //  . '* <br>'
                        //  . '* <br>'
                        . '</span><br><br>';
                }

                ToolBarHelper::title(Text::_('COM_RSGALLERY2_IMAGES_VIEW_RAW_DATA'), 'image');

                ToolBarHelper::editList('image.raw_edit');
                ToolBarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'image.delete', 'JTOOLBAR_EMPTY_TRASH');

                $toolbar->cancel('maintenance.cancel', 'JTOOLBAR_CLOSE');

                break;

            default:
                // on develop show open tasks if existing
                if (!empty($this->isDevelop)) {
                    echo '<span style="color:red">'
                        . 'Tasks: <br>'
                        . '* Batch: improve like menu ... process ...<br>'
                        . '* Ordering: Mouse move not working<br>'
                        . '* Delete images for real <br>'
                        . '* Batch : turn images, move .... <br>'
                        . '* params test write, read back -> json_enmcode registry<br>'
                        . '* ---<br>'
                        . '* Can do ...<br>'
                        . '* __associations <br>'
                        . '* HtmlPathThumb path must be taken from model (? file model ?) <br>'
                        . '* display thumb'
                        . '* column width by css<br>'
                        . '* Status (title and side text like article <br>'
                        . '* Delete function needs to delete watermarked too !<br>'
                        . '* Image not shown above title (data-original-title?)<br>'
                        . '* Vote and others only when user enabled<br>'
                        . '* Put gallery name beside alias. Only when sorting by galleris is otherwise possible<br>'
                        . '* On develop show order<br>'
                        //  . '* <br>'
                        //  . '* <br>'
                        //  . '* <br>'
                        //  . '* <br>'
                        //  . '* <br>'
                        . '</span><br><br>';
                }

                ToolBarHelper::title(Text::_('COM_RSGALLERY2_MANAGE_IMAGES'), 'image');

                //ToolBarHelper::addNew('image.add');

                if ($canDo->get('core.edit.state') || count($this->transitions)) {
                    $dropdown = $toolbar
                        ->dropdownButton('status-group')
                        ->text('JTOOLBAR_CHANGE_STATUS')
                        ->toggleSplit(false)
                        ->icon('fa fa-ellipsis-h')
                        ->buttonClass('btn btn-action')
                        ->listCheck(true);

                    $childBar = $dropdown->getChildToolbar();

                    if ($canDo->get('core.edit.state')) {
                        $childBar->publish('images.publish')->listCheck(true);

                        $childBar->unpublish('images.unpublish')->listCheck(true);

                        $childBar->archive('images.archive')->listCheck(true);

                        $childBar->checkin('images.checkin')->listCheck(true);

                        $childBar->trash('images.trash')->listCheck(true);

                        // $toolbar->standardButton('refresh')
                        //  ->text('JTOOLBAR_REBUILD')
                        //  ->task('image.rebuild');
                    }

                    // Add a batch button
                    if (
                        $user->authorise('core.create', 'com_content')
                        && $user->authorise('core.edit', 'com_content')
                        && $user->authorise('core.execute.transition', 'com_content')
                    ) {
                        $childBar
                            ->popupButton('batch')
                            ->text('JTOOLBAR_BATCH')
                            ->selector('collapseModal')
                            ->listCheck(true);
                    }

                    if (
                        $this->state->get('filter.published') == ContentComponent::CONDITION_TRASHED
                        && $canDo->get('core.delete')
                    ) {
                        $toolbar
                            ->delete('images.delete')
                            ->text('JTOOLBAR_EMPTY_TRASH')
                            ->message('JGLOBAL_CONFIRM_DELETE')
                            ->listCheck(true);
                    }

                    ToolBarHelper::custom('imagesProperties.PropertiesView', 'next', 'next', 'COM_RSGALLERY2_ADD_IMAGE_PROPERTIES', true);
                }

                $toolbar->cancel('config.cancel', 'JTOOLBAR_CLOSE');

                break;
        }

        // Options button.
        if (Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_rsgallery2')) {
            $toolbar->preferences('com_rsgallery2');
        }
        // $toolbar->help('JHELP_CONTENT_ARTICLE_MANAGER');
    }
}

<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Component\Rsgallery2\Administrator\View\Upload;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Helper\MediaHelper;
use Joomla\CMS\HTML\Helpers\Sidebar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Rsgallery2\Component\Rsgallery2\Administrator\Helper\Rsgallery2Helper;
use Rsgallery2\Component\Rsgallery2\Administrator\Model\UploadModel;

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
    /**
     * The sidebar markup
     *
     * @var  string
     * @since 5.1.0     */
    protected $sidebar;
    protected $form;

    protected $isDebugBackend;
    protected $isDevelop;

    protected $uploadLimit;
    protected $postMaxSize;
    protected $memoryLimit;
    protected $maxSize;

    protected $FtpUploadPath;
    // protected $LastUsedUploadZip;
    protected $is1GalleryExisting;

    /**
     * Method to display the view.
     *
     * @param   string  $tpl  A template file to load. [optional]
     *
     * @return  mixed  A string if successful, otherwise an \Exception object.
     *
     * @since   5.1.0     */
    public function display($tpl = null)
    {
        /** @var \Rsgallery2\Component\Rsgallery2\Administrator\Model\UploadModel $model */
        $model = $this->getModel();
        //--- config --------------------------------------------------------------------

        $rsgConfig = ComponentHelper::getComponent('com_rsgallery2')->getParams();
        //$compo_params = ComponentHelper::getComponent('com_rsgallery2')->getParams();
        $this->isDebugBackend = $rsgConfig->get('isDebugBackend');
        $this->isDevelop      = $rsgConfig->get('isDevelop');

        //--- Form --------------------------------------------------------------------

        $xmlFile = JPATH_COMPONENT_ADMINISTRATOR . '/forms/upload.xml';
        $form    = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('upload');

        if (!$form->loadFile($xmlFile)) {
            throw new \RuntimeException('Could not load form file: ' . $xmlFile);
        }

        // Check for errors.
        /* Must load form before */
        if ($errors = $model->getErrors()) {
            if (count($errors)) {
                throw new GenericDataException(implode("\n", $errors), 500);
            }
        }
        /**/

        //--- Limits --------------------------------------------------------------------

        // Limits php.ini, config, ...
        $this->limitsPhpConfig();

        //--- FtpUploadPath ------------------------

        // ToDo: subtract standard root path
        // ToDo: red/orange/lila when path does not exist
        // $app->input->get('install_directory', $app->get('tmp_path'))

        // Retrieve path from config
        $FtpUploadPath = $rsgConfig->get('ftp_path');
        // On empty use last successful
        if (empty($FtpUploadPath)) {
            $FtpUploadPath = $rsgConfig->get('last_used_ftp_path');
        }
        $this->FtpUploadPath = $FtpUploadPath;

        //--- LastUsedUploadZip ------------------------

        // Not possible to set input variable in HTML so it is not collected
        // $this->LastUploadedZip = $app->getUserState('com_rsgallery2.last_used_uploaded_zip');
        // $LastUsedUploadZip->getLastUsedUploadZip();

        // register 'upload_drag_and_drop', 'upload_zip_pc', 'upload_folder_server'
        //$this->ActiveSelection = $rsgConfig->getLastUpdateType();
        $this->ActiveSelection = $rsgConfig->get('last_update_type');
        if (empty($this->ActiveSelection)) {
            $this->ActiveSelection = 'upload_drag_and_drop';
        }

//      // 0: default, 1: enable, 2: disable
//      $isUseOneGalleryNameForAllImages = $rsgConfig->get('isUseOneGalleryNameForAllImages');
//      if (empty ($isUseOneGalleryNameForAllImages)) {
//          $isUseOneGalleryNameForAllImages = '1';
//      }
//      if ($isUseOneGalleryNameForAllImages == '2') {
//          $isUseOneGalleryNameForAllImages = '0';
//      }

        //--- Pre select latest gallery ?  ------------------------

        $IdGallerySelect = -1; //No selection

        $input = Factory::getApplication()->input;

        // coming from gallery edit -> new id
        $Id = $input->get('id', 0, 'INT');
        if (!empty($Id)) {
            $IdGallerySelect = $Id;
        }

        $isPreSelectLatestGallery = $rsgConfig->get('isPreSelectLatestGallery');
        if ($isPreSelectLatestGallery) {
            $IdGallerySelect = UploadModel::IdLatestGallery();
        }

        // upload_zip, upload_folder
        $formParam = [
            'SelectGallery' => $IdGallerySelect,
        ];

        $form->bind($formParam);

        $this->is1GalleryExisting = UploadModel::is1GalleryExisting();

        $this->form = $form;

        /**
        // Check for errors.
        if (count($errors = $this->getModel()->getErrors()))
        {
            throw new \RuntimeException(implode('<br />', $errors), 500);
        }
        /**/

        // Assign the Data
        // $this->form = $form;
        // $this->item = $item;

        //---  --------------------------------------------------------------------

        HTMLHelper::_('sidebar.setAction', 'index.php?option=com_rsgallery2&view=Upload');
        Rsgallery2Helper::addSubmenu('upload');
        $this->sidebar = Sidebar::render();

        //$Layout = Factory::getApplication()->input->get('layout');
        $this->addToolbar();

        parent::display($tpl);
        return;
    }

    /**
     * Add the page title and toolbar.
     *
     * @return  void
     *
     * @since   5.1.0     */
    protected function addToolbar()
    {
        // on develop show open tasks if existing
        if (!empty($this->isDevelop)) {
            echo '<span style="color:red">'
                . 'Tasks: <br>'
                . '* upload big batch (50) last is uploaded first<br>'
                . '* Remove bar of uploaded image after 3s when OK<br>'
                . '* Check b5 on card  on messages (error, ...)<br>'
                . '* !!! ---- more --------------<br>'
//                . '* <br>'
//              . '* check mime type<br>'
//              . '* Mime type: zip              <br>'
//              . '* Mime type: images           <br>'
//              . '* Mime type: zip -> images   <br>'
//              . '* Mime type: folder -> images<br>'
//              . '* Redesign upload list: flex<br>'
//              . '* typescript: redesign uplod list filling -> use php html prepared blocks and clone them<br>'
//              . '* status bar -> bootstrap ? + aria ...<br>'
//              . '* check image db for not set items <br>'
//              . '* touch ?<br>'
//              . '* use makeSafeUrlNameRSG2 see b_Release_4_5_1\admin\models\image.php<br>'
//              . '* GallerySelectField: a) Trashed deleted ?  b) ? published  <br>'
//              . '* Make /Maximum/ Element with title in hover<br>'
//              . '* <br>'
//              . '* <br>'
//              . '* <br>'
                . '</span><br>';
        }

        // Set the title
        ToolBarHelper::title(Text::_('COM_RSGALLERY2_DO_UPLOAD'), 'upload');
        $toolbar = $this->getDocument()->getToolbar();

        $toolbar->cancel('config.cancel', 'JTOOLBAR_CLOSE');

//      // Get the toolbar object instance
//      $toolbar = $this->getDocument()->getToolbar();

//      // Options button.
//      if (Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_rsgallery2'))
//      {
//          $toolbar->preferences('com_rsgallery2');
//      }
    }

    /**
     * Reads php.ini values to determine the minimum size for upload
     * The memory_limit for the php script was not reliable (0 on some systems)
     * so it is just shown
     *
     * On UploadMaxsize = 0 (from com_media) the php.ini limits are used
     *
     * @since 5.3.3
     */
    public function limitsPhpConfig(): void
    {
        $mediaHelper = new MediaHelper();

        // Maximum allowed size in MB
        $this->uploadLimit = round($mediaHelper->toBytes(\ini_get('upload_max_filesize')) / (1024 * 1024));
        $this->postMaxSize = round($mediaHelper->toBytes(\ini_get('post_max_size')) / (1024 * 1024));
        $this->memoryLimit = round($mediaHelper->toBytes(\ini_get('memory_limit')) / (1024 * 1024));

        $mediaParams        = ComponentHelper::getParams('com_media');
        $mediaUploadMaxsize = $mediaParams->get('upload_maxsize', 0);
        $this->mediaSize    = $mediaUploadMaxsize;

        //--- Max size to be used (previously defined by joomla function but ...) -------------------------

        // $uploadMaxSize=0 for no limit
        if(empty($mediaUploadMaxsize))
        {
            $this->maxSize = min($this->uploadLimit, $this->postMaxSize);
        }
        else
        {
            $this->maxSize = min($this->uploadLimit, $this->postMaxSize, $mediaUploadMaxsize);
        }
    }
}

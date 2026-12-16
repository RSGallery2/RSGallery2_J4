<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2016-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Component\Rsgallery2\Administrator\Model;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Path;
use Joomla\String\StringHelper;
use Joomla\Utilities\ArrayHelper;
use Rsgallery2\Component\Rsgallery2\Administrator\Helper\ImageExif;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * RSGallery2 Component Image Model
 *
 * @since      5.1.0
 */
//class ImageModel extends ListModel

/**
 * @package     Rsgallery2\Component\Rsgallery2\Administrator\Model
 *
 * @since       5.1.0
 */
class ImageModel extends AdminModel
{
    /**
     * The prefix to use with controller messages.
     *
     * @var    string
     * @since  5.1.0
     */
    protected $text_prefix = 'COM_RSGALLERY2';

    /**
     * The type alias for this content type. Used for content version history.
     *
     * @var      string
     * @since    5.1.0
     */
    public $typeAlias = 'com_rsgallery2.image';

    /**
     * The context used for the associations table
     *
     * @var      string
     * @since    5.1.0
     */
    protected $associationsContext = 'com_rsgallery2.image';

    /**
     * Override parent constructor.
     *
     * @param   array                $config   An optional associative array of configuration settings.
     * @param   MVCFactoryInterface  $factory  The factory.
     *
     * @see     \Joomla\CMS\MVC\Model\BaseDatabaseModel
     * @since   5.1.0
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
//      $extension = Factory::getApplication()->input->get('extension', 'com_rsgallery2');
//      $this->typeAlias = $extension . '.category';
//
//      // Add a new batch command
//      $this->batch_commands['flip_ordering'] = 'batchFlipordering';

        parent::__construct($config, $factory);
    }

    /**/
    public function getImagePathName_byId(int $imgId)
    {
        $ImagePathName = '';

        //--- image name and parent gallery id from image id --------------------------

        [$imgName, $galId] = $this->getImageNameGalleryId_byId($imgId);

        if (!empty ($imgName) && $galId > 1) {

            //--- get path by image name and gallery id -----------------------

            $rsgConfig        = ComponentHelper::getParams('com_rsgallery2');
            $use_j3x_location = $rsgConfig->get('useJ3xOldPaths');

            /** @var ImageFileModel $imgFileModel */
            $imgFileModel = Factory::getApplication()->bootComponent('com_rsgallery2')->getMVCFactory()
                ->createModel('ImageFile', 'Administrator', ['ignore_request' => true]);

            $imagePathFileNames = $imgFileModel->allFilePathsOf($imgName, $galId, $use_j3x_location);

            if (!empty ($imagePathFileNames)) {
                // original path
                $ImagePathName = $imagePathFileNames[0];
            }
        }

        return $ImagePathName;
    }

    /**
     * Method to test whether a record can be deleted.
     *
     * @param   object  $record  A record object.
     *
     * @return  boolean  True if allowed to delete the record. Defaults to the permission set in the component.
     *
     * @since   5.1.0
     */
    protected function canDelete($record)
    {
        if (empty($record->id) || $record->published != -2) {
            return false;
        }

        return Factory::getApplication()->getIdentity()->authorise('core.delete', $record->extension . '.category.' . (int)$record->id);
    }

    /**
     * Method to test whether a record can have its state changed.
     *
     * @param   object  $record  A record object.
     *
     * @return  boolean  True if allowed to change the state of the record. Defaults to the permission set in the component.
     *
     * @since   5.1.0
     */
    protected function canEditState($record)
    {
        $app  = Factory::getApplication();
        $user = $app->getIdentity();

        // Check for existing category.
        if (!empty($record->id)) {
            return $user->authorise('core.edit.state', $record->extension . '.category.' . (int)$record->id);
        }

        // New category, so check against the parent.
        if (!empty($record->parent_id)) {
            return $user->authorise('core.edit.state', $record->extension . '.category.' . (int)$record->parent_id);
        }

        // Default to component settings if neither category nor parent known.
        return $user->authorise('core.edit.state', $record->extension);
    }

    /**
     * Method to get a table object, load it if necessary.
     *
     * @param   string  $name     The table name. Optional.
     * @param   string  $prefix   The class prefix. Optional.
     * @param   array   $options  Configuration array for model. Optional.
     *
     * @return  Table  A Table object
     *
     * @since   5.1.0
     */
    public function getTable($name = 'Image', $prefix = 'Rsgallery2Table', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    /**
     * Auto-populate the model state.
     *
     * Note. Calling getState in this method will result in recursion.
     *
     * @return  void
     *
     * @since   5.1.0
     */
    protected function populateState()
    {
        $app = Factory::getApplication();

        $parentId = $app->getInput()->getInt('parent_id');
        $this->setState('category.parent_id', $parentId);

        // Load the User state.
        $pk = $app->getInput()->getInt('id');
        $this->setState($this->getName() . '.id', $pk);

        $extension = $app->getInput()->get('extension', 'com_rsgallery2');
        $this->setState('category.extension', $extension);
        $parts = explode('.', (string)$extension);

        // Extract the component name
        $this->setState('category.component', $parts[0]);

        // Extract the optional section name
        $this->setState('category.section', (count($parts) > 1) ? $parts[1] : null);

        // Load the parameters.
        $params = ComponentHelper::getParams('com_rsgallery2');
        $this->setState('params', $params);
    }

    /**
     * Method to get a single record.
     *
     * @param   integer  $pk  The id of the primary key.
     *
     * @return  mixed  Object on success, false on failure.
     *
     * @since   5.1.0
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        // Load associated foo items
        $assoc = Associations::isEnabled();

        if ($assoc) {
            $item->associations = [];

            if ($item->id != null) {
                $associations = Associations::getAssociations('com_foos', '#__foos_details', 'com_foos.item', $item->id, 'id', null);

                foreach ($associations as $tag => $association) {
                    $item->associations[$tag] = $association->id;
                }
            }
        }

        return $item;
    }

    /**
     * Method to get the row form.
     *
     * @param   array    $data      Data for the form.
     * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
     *
     * @return  Form|boolean  A Form object on success, false on failure
     *
     * @since   5.1.0
     */
    public function getForm($data = [], $loadData = true)
    {
        /**
         * $extension = $this->getState('category.extension');
         * $jinput = Factory::getApplication()->input;
         *
         * // A workaround to get the extension into the model for save requests.
         * if (empty($extension) && isset($data['extension']))
         * {
         * $extension = $data['extension'];
         * $parts = explode('.', $extension);
         *
         * $this->setState('category.extension', $extension);
         * $this->setState('category.component', $parts[0]);
         * $this->setState('category.section', @$parts[1]);
        * }
         * /**/
        // Get the form.
//      $form = $this->loadForm('com_rsgallery2.category' . $extension, 'category', array('control' => 'jform', 'load_data' => $loadData));
        $form = $this->loadForm('com_rsgallery2.image', 'image', ['control' => 'jform', 'load_data' => $loadData]);

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    /**
     * Method to get the data that should be injected in the form.
     *
     * @return  mixed  The data for the form.
     *
     * @since   5.1.0
     */
    protected function loadFormData()
    {
        // Check the session for previously entered form data.
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_rsgallery2.edit.' . $this->getName() . '.data', []);

        if (empty($data)) {
            $data = $this->getItem();

            // Pre-select some filters (Status, Language, Access) in edit form if those have been selected in Category Manager
            if (!$data->id) {
                // Check for which extension the Category Manager is used and get selected fields
                $extension = substr((string)$app->getUserState('com_rsgallery2.galleries.filter.extension'), 4);
                $filters   = (array)$app->getUserState('com_rsgallery2.galleries.' . $extension . '.filter');

                $data->set(
                    'published',
                    $app->getInput()->getInt(
                        'published',
                        ((isset($filters['published']) && $filters['published'] !== '') ? $filters['published'] : null),
                    ),
                );
//              $data->set('language', $app->input->getString('language', (!empty($filters['language']) ? $filters['language'] : null)));
                $data->set(
                    'access',
                    $app->getInput()->getInt('access', (!empty($filters['access']) ? $filters['access'] : $app->get('access'))),
                );
            }
        }

        //$this->preprocessData('com_rsgallery2.category', $data);
        $this->preprocessData('com_rsgallery2.image', $data);

        return $data;
    }

    /**
     * Transform some data before it is displayed ? Saved ?
     * extension development 129 bottom
     *
     * @param   Table  $table
     *
     * @since   5.1.0
     */
    /**/
    protected function prepareTable($table)
    {
        $date        = Factory::getDate()->toSql();
        $table->name = htmlspecialchars_decode((string)$table->name, ENT_QUOTES);

        if (empty($table->id)) {
            /**/
            // Set ordering to the last item if not set
            if (empty($table->ordering)) {
                $db    = $this->getDatabase();
                $query = $db
                    ->createQuery()
                    ->select('MAX(ordering)')
                    ->from($db->quoteName('#__rsg2_images'));
                $db->setQuery($query);
                $max = $db->loadResult();

                $table->ordering = $max + 1;

                // Set the values
                $table->date   = $date;
                $table->userid = Factory::getApplication()->getIdentity()->id;
            }
            /**/

            //$table->ordering = $table->getNextOrder('gallery_id = ' . (int) $table->gallery_id); // . ' AND state >= 0');

            // Set the values
            $table->created    = $date;
            $table->created_by = Factory::getApplication()->getIdentity()->id;
        } else {
            // Set the values
            $table->modified    = $date;
            $table->modified_by = Factory::getApplication()->getIdentity()->id;
        }

        // Set the publish date to now
        if ($table->published == Workflow::CONDITION_PUBLISHED && (int)$table->publish_up == 0) {
            $table->publish_up = Factory::getDate()->toSql();
        }

        if ($table->published == Workflow::CONDITION_PUBLISHED && intval($table->publish_down) == 0) {
            $table->publish_down = null;
        }

        // Increment the content version number.
        // $table->version++;

        // ToDo: Reorder the articles within the category so the new article is first
        if (empty($table->id)) {
            // state is wrong:
            // $table->reorder('gallery_id=' . (int) $table->gallery_id . ' AND state >= 0');
        }
    }
    /**/

    /**
     * A protected method to get a set of ordering conditions.
     *
     * @param   object  $table  A record object.
     *
     * @return  array   An array of conditions to add to add to ordering queries.
     *
     * @since   5.1.0
     */
    /**
     * protected function getReorderConditions($table)
     * {
     * $condition   = [];
     * $condition[] = 'gallery_id = ' . (int) $table->gallery_id;
     *
     * return $condition;
     * }
     * /**/

    /**
     * Method to save the form data.
     *
     * @param   array  $data  The form data.
     *
     * @return  boolean  True on success.
     *
     * @since   5.1.0
     */
    public function save($data)
    {
        $table = $this->getTable();
        $input = Factory::getApplication()->input;

        $pk      = (!empty($data['id'])) ? $data['id'] : (int)$this->getState($this->getName() . '.id');
        $isNew   = true;
        $context = $this->option . '.' . $this->name;

        if (!empty($data['tags']) && $data['tags'][0] != '') {
            $table->newTags = $data['tags'];
        }

//        Column 'checked_out_time' cannot be null

        /** -> table *
         * // no default value
         * if (empty($data['description']))
         * {
         * $data['description'] = '';
         * }
         *
         * // no default value
         * if (empty($data['params']))
         * {
         * $data['params'] = '';
         * }
         * /**/


        // Load the row if saving an existing category.
        if ($pk > 0) {
            $table->load($pk);
            $isNew = false;
        }

        /**
         * // Set the new parent id if parent id not matched OR while New/Save as Copy .
         * if ($table->parent_id != $data['parent_id'] || $data['id'] == 0)
         * {
         * $table->setLocation($data['parent_id'], 'last-child');
         * }
         * /**/

        // Automatic handling of alias for empty fields
        // if (in_array($input->get('task'), array('apply', 'save', 'save2new')) && (!isset($data['id']) || (int) $data['id'] == 0))
        //{
        if ($data['alias'] == null) {
            if (Factory::getApplication()->get('unicodeslugs') == 1) {
                $data['alias'] = \Joomla\CMS\Filter\OutputFilter::stringURLUnicodeSlug($data['title']);
            } else {
                $data['alias'] = \Joomla\CMS\Filter\OutputFilter::stringURLSafe($data['title']);
            }

//                $table_test = Table::getInstance('Content', '\\Joomla\\CMS\\Table\\');
//
//                if ($table_test->load(array('alias' => $data['alias'], 'title' => $data['title'])))
//                {
//                    $msg = Text::_('COM_CONTENT_SAVE_WARNING');
//                }

            [$title, $alias] = $this->generateNewTitle($data['catid'], $data['alias'], $data['title']);
            $data['alias'] = $alias;

            if (isset($msg)) {
                Factory::getApplication()->enqueueMessage($msg, 'warning');
            }
        }
        //}

        // Bind the data.
        if (!$table->bind($data)) {
            $this->setError($table->getError());

            return false;
        }

        // Bind the rules.
        if (isset($data['rules'])) {
            $rules = new Rules($data['rules']);
            $table->setRules($rules);
        }

        // Check the data.
        if (!$table->check()) {
            $this->setError($table->getError());

            return false;
        }

        // Trigger the before save event.
//      $result = Factory::getApplication()->triggerEvent($this->event_before_save, array($context, &$table, $isNew, $data));
//
//      if (in_array(false, $result, true))
//      {
//          $this->setError($table->getError());
//
//          return false;
//      }

        // Store the data.
        if (!$table->store()) {
            $this->setError($table->getError());

            return false;
        }

        /**
         * $assoc = $this->getAssoc();
         *
         * if ($assoc)
         * {
         * // Adding self to the association
         * $associations = $data['associations'] ?? [];
         *
         * // Unset any invalid associations
         * $associations = ArrayHelper::toInteger($associations);
         *
         * foreach ($associations as $tag => $id)
         * {
         * if (!$id)
         * {
         * unset($associations[$tag]);
         * }
         * }
         *
         * // Detecting all item menus
         * $allLanguage = $table->language == '*';
         *
         * if ($allLanguage && !empty($associations))
         * {
         * Factory::getApplication()->enqueueMessage(Text::_('COM_RSGALLERY2_ERROR_ALL_LANGUAGE_ASSOCIATED'), 'notice');
         * }
         *
         * // Get associationskey for edited item
         * $db    = $this->getContainer()->get(DatabaseInterface::class);
         * $query = $db->createQuery()
         * ->select($db->quoteName('key'))
         * ->from($db->quoteName('#__associations'))
         * ->where($db->quoteName('context') . ' = ' . $db->quote($this->associationsContext))
         * ->where($db->quoteName('id') . ' = ' . (int) $table->id);
         * $db->setQuery($query);
         * $oldKey = $db->loadResult();
         *
         * // Deleting old associations for the associated items
         * $query = $db->createQuery()
         * ->delete($db->quoteName('#__associations'))
         * ->where($db->quoteName('context') . ' = ' . $db->quote($this->associationsContext));
         *
         * if ($associations)
         * {
         * $query->where('(' . $db->quoteName('id') . ' IN (' . implode(',', $associations) . ') OR '
         * . $db->quoteName('key') . ' = ' . $db->quote($oldKey) . ')');
         * }
         * else
         * {
         * $query->where($db->quoteName('key') . ' = ' . $db->quote($oldKey));
         * }
         *
         * $db->setQuery($query);
         *
         * try
         * {
         * $db->execute();
         * }
         * catch (\RuntimeException $e)
         * {
         * $this->setError($e->getMessage());
         *
         * return false;
         * }
         *
         * // Adding self to the association
         * if (!$allLanguage)
         * {
         * $associations[$table->language] = (int) $table->id;
         * }
         *
         * if (count($associations) > 1)
         * {
         * // Adding new association for these items
         * $key = md5(json_encode($associations));
         * $query->clear()
         * ->insert('#__associations');
         *
         * foreach ($associations as $id)
         * {
         * $query->values(((int) $id) . ',' . $db->quote($this->associationsContext) . ',' . $db->quote($key));
         * }
         *
         * $db->setQuery($query);
         *
         * try
         * {
         * $db->execute();
         * }
         * catch (\RuntimeException $e)
         * {
         * $this->setError($e->getMessage());
         *
         * return false;
         * }
         * }
         * }
         * /**/

        /**
         * // Rebuild the path for the category:
         * if (!$table->rebuildPath($table->id))
         * {
         * $this->setError($table->getError());
         *
         * return false;
         * }
         * /**/

        /**
         * // Rebuild the paths of the category's children:
         * if (!$table->rebuild($table->id, $table->lft, $table->level, $table->path))
         * {
         * $this->setError($table->getError());
         *
         * return false;
         * }
         * /**/

        $this->setState($this->getName() . '.id', $table->id);

        // Clear the cache
        $this->cleanCache();

        if (parent::save($data)) {
            // Trigger the after save event.
            Factory::getApplication()->triggerEvent($this->event_after_save, [$context, &$table, $isNew, $data]);

            return true;
        }

        return false;
    }

    /**
     * Method to change the published state of one or more records.
     *
     * @param   array    &$pks    A list of the primary keys to change.
     * @param   integer   $value  The value of the published state.
     *
     * @return  boolean  True on success.
     *
     * @since   5.1.0
     */
    public function publish(&$pks, $value = 1)
    {
        if (parent::publish($pks, $value)) {
            $extension = Factory::getApplication()->input->get('extension');

//          // Include the content plugins for the change of category state event.
//          PluginHelper::importPlugin('content');

            // Trigger the onCategoryChangeState event.
            Factory::getApplication()->triggerEvent('onCategoryChangeState', [$extension, $pks, $value]);

            return true;
        }

        return false;
    }






    /**
     * Method to change the title & alias.
     *
     * @param   integer  $categoryId  Not used.
     * @param   string   $alias       The alias.
     * @param   string   $title       The title.
     *
     * @return    array  Contains the modified title and alias.
     *
     * @since     5.1.0
     */
    /**/
    protected function generateNewTitle($categoryId, $alias, $title)
    {
        // Alter the title & alias
        $table = $this->getTable();

        while ($table->load(['alias' => $alias])) {
            $title = StringHelper::increment($title);
            $alias = StringHelper::increment($alias, 'dash');
        }

        return [$title, $alias];
    }
    /**/

    /**
     * Method to retrieve unused image name from database
     *
     * @param   string  $name  image name.
     * @param   int     $galleryId
     *
     * @return string changed or not changed name
     *
     * @since  5.1.0
     */
    public function generateNewImageName($name, $galleryId = 0)
    {
        // Alter the title & alias
        $table = $this->getTable();

        while ($table->load(['name' => $name])) {
            $fileName = pathinfo($name, PATHINFO_FILENAME);
            $ext      = pathinfo($name, PATHINFO_EXTENSION);

            // change name
            $name = StringHelper::increment($fileName, 'dash');
            $name = $name . "." . $ext;
        }

        return $name;
    }

    /**
     * Create a new item in database for image
     *
     * @param $imageName
     *
     * @return bool true if successful
     *
     * @throws \Exception
     * @since  5.1.0
     */
    /**
     * public function createImageDbBaseItem($imageName)
     * {
     * $IsImageDbCreated = false;
     *
     * //--- Create new item -------------------
     *
     * $item = $this->getTable();
     * $item->load(0);
     *
     * //----------------------------------------------------
     * // image properties
     * //----------------------------------------------------
     *
     * //--- image name -------------------------------------
     *
     * $item->name = $imageName; // ToDo: check for unique or remove unique. It may already be there
     *
     * //--- unique image title and alias -------------------
     * $path_parts = pathinfo($imageName);
     * $fileName   = $path_parts['filename'];
     *
     * $item->title = $this->generateNewImageName($fileName, 0);
     * $item->alias = $item->title;
     * $this->alias = \Joomla\CMS\Filter\OutputFilter::stringURLSafe($this->alias);
     *
     * // Create unique alias and title
     * list($title, $alias) = $this->generateNewTitle(null, $item->alias, $item->title);
     * $item->title = $title;
     * $item->title = $title;
     * $item->alias = $alias;
     *
     * //--- date -------------------------------------------
     *
     * $date       = Factory::getDate();
     * $item->date = HTMLHelper::_('date', $date, 'Y-m-d H:i:s');
     *
     * //--- user id -------------------------------------------
     *
     * $user         = Factory::getApplication()->getIdentity();
     * $userId       = $user->id;
     * $item->userid = $userId;
     *
     * //---  -------------------------------------------
     *
     * $item->approved = 0; // dont know why, all images end up with zero ....
     *
     * //----------------------------------------------------
     * // save new object
     * //----------------------------------------------------
     *
     * // Lets store it!
     * $item->check();
     *
     * if (!$item->store())
     * {
     * // ToDo: collect erorrs and display over enque .... with errr type
     * $UsedNamesText = '<br>SrcImage: ' . $fileName . '<br>DstImage: ' . $item->name;
     * Factory::getApplication()->enqueueMessage(Text::_('copied image name could not be inseted in database') . $UsedNamesText, 'warning');
     *
     * // $IsImageDbCreated = false;
     *
     * $this->setError($this->_db->getErrorMsg());
     * }
     * else
     * {
     *
     * $IsImageDbCreated = true;
     * }
     *
     * return $IsImageDbCreated;
     * }
     * /**/

    /**
     * Create a new item in database for image
     *
     * @param   string  $imageName
     * @param   string  $title  Often left empty for the filename without extension
     * @param   int     $galleryId
     * @param   string  $description
     *
     * @return bool true if successful
     *
     * @since  5.1.0
     */
    /**/
    public function createImageDbItem($imageName, $title = '', $galleryId = 0, $description = '')
    {
        $ImageId = 0;

        //--- Create new item -------------------

        $table = $this->getTable();
        $table->load(0);

        //----------------------------------------------------
        // image properties
        //----------------------------------------------------

        //--- image name -------------------------------------

        $table->name = $imageName; // ToDo: check for unique or remove unique. It may already be there

        //--- unique image title and alias -------------------
        $path_parts = pathinfo($imageName);
        $fileName   = $path_parts['filename'];

        //--- title, alias -------------------------------------------

        if (!empty($title)) {
            $table->title = $title;
        } else {
            $table->title = $this->generateNewImageName($fileName);
        }
        $table->alias = $table->title;
        $table->alias = OutputFilter::stringURLSafe($table->alias);

        // Create unique alias and title
        [$title, $alias] = $this->generateNewTitle('dummy', $table->alias, $table->title);
        $table->title = $title;
        $table->alias = $alias;

        $this->prepareTable($table);

        //--- date -------------------------------------------

        $date = Factory::getDate()->toSql();
        //$item->date = HTMLHelper::_('date', $date, 'Y-m-d H:i:s');
        $table->created = HTMLHelper::_('date', $date, 'Y-m-d H:i:s');

        //--- gallery -------------------------------------------

        $table->gallery_id = $galleryId;

        //--- description ---------------------------------------

        $table->description = $description;

        //--- user id -------------------------------------------

        $user          = Factory::getApplication()->getIdentity();
        $userId        = $user->id;
        $table->userid = $userId;

        //--- ordering -------------------------------------------

        // $item->ordering = $item->getNextOrder('gallery_id = ' . (int) $item->gallery_id); // . ' AND state >= 0');

        //---  -------------------------------------------

        $table->approved = 0; // don't know why, all images end up with zero ....

        //----------------------------------------------------
        // save new object
        //----------------------------------------------------

        $table->check();

        if (!$table->store()) {
            // ToDo: collect erorrs and display over enque .... with errr type
            $UsedNamesText = '\nSrcImage: ' . $fileName . '<br>DstImage: ' . $table->name;
            $testError     = $table->getError();
            $errBase       = Text::_('Copied image name could not be inserted in database. ');
            $errBase       = $errBase . $UsedNamesText;

            if ($testError) {
                $errTxt = 'Error:' . $testError . '\n' . $errBase;
                Factory::getApplication()->enqueueMessage($errTxt, 'error');
//              $this->setError($testError);
            } else {
                $errTxt = Text::_(+'Copied image name could not be inserted in database. ');
                Factory::getApplication()->enqueueMessage($errBase, 'warning');
            }
        } else {
            $ImageId = $table->id;
        }

        return $ImageId;
    }
    /**/



    /**
     * Move images to a different gallery
     * in database and care for new ordering
     *
     * @param $newGalleryId
     * @param $cids
     *
     * @return int[] $copiedCount, $errorCount
     *
     * @throws \Exception
     * @since  5.1.0
     */
    public function moveImagesToGallery($newGalleryId, $cids): array // ToDo: Rename moveImagesToGallery (imageIds, galleryId)
    {
        $copiedCount = 0;
        $errorCount  = 0;

        try {
            // Destination gallery selected ?
            if ($newGalleryId > 1) {
                // Source images selected ?
                if (count($cids) > 0) {
                    //----------------------------------------------------
                    // Prepare
                    //----------------------------------------------------

                    $item = $this->getTable();

                    $rsgConfig        = ComponentHelper::getParams('com_rsgallery2');
                    $use_j3x_location = $rsgConfig->get('useJ3xOldPaths');

                    /** @var ImageFileModel $imgFileModel */
                    $imgFileModel = Factory::getApplication()->bootComponent('com_rsgallery2')->getMVCFactory()
                        ->createModel('ImageFile', 'Administrator', ['ignore_request' => true]);
                    //$imgFileModel = $this->getModel('imageFile');

                    //----------------------------------------------------
                    // All selected images
                    //----------------------------------------------------

                    foreach ($cids as $cid) {
                        //----------------------------------------------------
                        // db: Change gallery ID
                        //----------------------------------------------------

                        // load source from db
                        $item->load($cid);

                        /* Item is already in this gallery: */
                        if ($item->gallery_id == $newGalleryId) {
                            Factory::getApplication()->enqueueMessage(
                                Text::_('COM_RSGALLERY2_IMAGE_ALREADY_IN_GALLERY') . $item->title,
                                'warning',
                            );

                            $errorCount++;
                            continue;
                        }

                        //--- old gallery id ---------------------------------------------

                        $oldGalleryId = $item->gallery_id;

                        //--- new gallery id ---------------------------------------------

                        $item->gallery_id = $newGalleryId;
                        $item->ordering   = $this->nextOrdering($newGalleryId);

                        //--- save to db ---------------------------------------------

                        // Check the row.
                        if (!$item->check()) {
                            $this->setError($this->item->getError());

                            $errorCount++;
                            continue;
                        }

                        if (!$item->store()) {
                            // ToDo: collect errors and display over enqueue .... with err type

                            $this->setError($this->_db->getErrorMsg());

                            $errorCount++;
                            continue;
                        }

                        //----------------------------------------------------
                        // Move files
                        //----------------------------------------------------

                        // Create destination path if not exist

                        $isPathExisting = $imgFileModel->isPathsExisting($newGalleryId, $use_j3x_location);
                        if (empty($isPathExisting)) {
                            $imgFileModel->createAllPaths($newGalleryId, $use_j3x_location);
                        }

                        //--- original, thumbs, display (sizes) -------------------------------------

                        $srcFiles = $imgFileModel->allFilePathsOf($item->name, $oldGalleryId, $use_j3x_location);
                        $dstFiles = $imgFileModel->allFilePathsOf($item->name, $newGalleryId, $use_j3x_location);

                        $isNotCopied = false;

                        foreach ($srcFiles as $idx => $srcFile) {
                            $dstFile = $dstFiles[$idx];

                            try {
                                if (!empty($srcFile) && is_file($srcFile)) {
                                    if (!empty($dstFile) && Path::check($dstFile)) {
                                        //=== move =======================================

                                        rename($srcFile, $dstFile);

                                        //=== delete original ==================================

                                        unlink($srcFile);
                                    } else {
                                        $OutTxt = '';
                                        $OutTxt .= 'Error moving file: ' . '<br>';
                                        $OutTxt .= '   dst file: "' . $dstFile . '", gallery id: ' . $newGalleryId . '<br>';
                                        $OutTxt .= 'Error: source file not found' . '<br>';

                                        $app = Factory::getApplication();
                                        $app->enqueueMessage($OutTxt, 'error');

                                        $isNotCopied = true;
                                        $errorCount++;
                                    }
                                } else {
                                    $OutTxt = '';
                                    $OutTxt .= 'Error moving file: ' . '<br>';
                                    $OutTxt .= '   src file: "' . $srcFile . '", gallery id: ' . $oldGalleryId . '<br>';
                                    $OutTxt .= 'Error: source file not found' . '<br>';

                                    $app = Factory::getApplication();
                                    $app->enqueueMessage($OutTxt, 'error');

                                    $isNotCopied = true;
                                    $errorCount++;
                                }
                            } catch (\RuntimeException $e) {
                                $OutTxt = '';
                                $OutTxt .= 'Error moving file: ' . '<br>';
                                $OutTxt .= '   src file: "' . $srcFile . '", gallery id: ' . $oldGalleryId . '<br>';
                                $OutTxt .= '   dst file: "' . $dstFile . '", gallery id: ' . $newGalleryId . '<br>';
                                $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

                                $app = Factory::getApplication();
                                $app->enqueueMessage($OutTxt, 'error');

                                $errorCount++;
                                $isNotCopied = true;

                                // continue on next image

                                break;
                            }
                        }

                        if (!$isNotCopied) {
                            $copiedCount++;
                        }
                    }
                } else {
                    Factory::getApplication()->enqueueMessage(Text::_('*No valid image(s) selected'), 'warning');
                }
            } else {
                Factory::getApplication()->enqueueMessage(Text::_('*No valid gallery selected'), 'warning');
            }
        } catch
        (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing moveImagesTo: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return [$copiedCount, $errorCount];
    }
    /**/

    /**
     * Return the next ordering for a new image in selected galllery
     * (Max known ordering +1)
     *
     * @param $GalleryId
     *
     * @return int next ordering, 1 on error
     *
     * @since  5.1.0
     */
    /**/
    private function nextOrdering($GalleryId)
    {
        $max = 0;

        try {
            //$db    = $this->getContainer()->get(DatabaseInterface::class);
            $db = $this->getDatabase();

            $query = $db
                ->createQuery()
                ->select('MAX(ordering)')
                ->from($db->quoteName('#__rsg2_images'))
                ->where($db->quoteName('gallery_id') . ' = ' . $db->quote($GalleryId));
            $db->setQuery($query);
            $max = $db->loadResult();
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing nextOrdering for GalleryId: "' . $GalleryId . '"<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        $next = $max + 1;

        return $next;
    }
    /**/

    /**
     * Copy already defined images to a different gallery
     * Both database and image file will be copied
     *
     * @param $newGalleryId
     * @param $cids
     *
     * @return int[] $copiedCount, $errorCount
     *
     * @throws \Exception
     * @since  5.1.0
     */
    public function copyImagesToGallery($newGalleryId, $cids): array
    {
        $copiedCount = 0;
        $errorCount  = 0;

        try {
            // Destination gallery selected ?
            if ($newGalleryId > 0) {
                // Source images selected ?
                if (count($cids) > 0) {
                    //----------------------------------------------------
                    // Prepare
                    //----------------------------------------------------
                    $rsgConfig        = ComponentHelper::getParams('com_rsgallery2');
                    $use_j3x_location = $rsgConfig->get('useJ3xOldPaths');

                    /** @var ImageFileModel $imgFileModel */
                    $imgFileModel = Factory::getApplication()->bootComponent('com_rsgallery2')->getMVCFactory()
                        ->createModel('ImageFile', 'Administrator', ['ignore_request' => true]);

                    $item = $this->getTable();

                    //$imgFileModel = $this->getModel('imageFile');

                    //----------------------------------------------------
                    // All selected images
                    //----------------------------------------------------

                    foreach ($cids as $cid) {
                        //----------------------------------------------------
                        // db: Create new entry
                        //----------------------------------------------------

                        // load source from db
                        $item->load($cid);

                        /* Item is already in this gallery: */
                        if ($item->gallery_id == $newGalleryId) {
                            Factory::getApplication()->enqueueMessage(
                                Text::_('COM_RSGALLERY2_IMAGE_ALREADY_IN_GALLERY') . $item->title,
                                'warning',
                            );

                            $errorCount++;
                            continue;
                        }

                        //--- old gallery id ---------------------------------------------

                        $oldGalleryId = $item->gallery_id;

                        //--- new gallery id ---------------------------------------------

                        $item->gallery_id = $newGalleryId;
                        $item->ordering   = $this->nextOrdering($newGalleryId);

                        //--- new id and alias ---------------------------------------------

                        $item->id = 0;

                        //// Actually keep name
                        //// Create unique image file name
                        //$oldName    = $item->name;
                        //$item->name = $this->generateNewImageName($oldName);

                        // Create unique alias and title
                        [$title, $alias] = $this->generateNewTitle('dummy', $item->alias, $item->name);
                        //$item->title = $title;
                        $item->alias = $alias;

                        //--- save to db ---------------------------------------------

                        // Check the row.
                        if (!$item->check()) {
                            $this->setError($this->item->getError());

                            $errorCount++;
                            continue;
                        }

                        if (!$item->store()) {
                            // ToDo: collect errors and display over enqueue .... with err type

                            $this->setError($this->_db->getErrorMsg());

                            $errorCount++;
                            continue;
                        }

                        //----------------------------------------------------
                        // Copy files
                        //----------------------------------------------------

                        // Create destination path if not exist

                        $isPathExisting = $imgFileModel->isPathsExisting($newGalleryId, $use_j3x_location);
                        if (empty($isPathExisting)) {
                            $imgFileModel->createAllPaths($newGalleryId, $use_j3x_location);
                        }

                        //--- original, thumbs, display (sizes) -------------------------------------

                        $srcFiles = $imgFileModel->allFilePathsOf($item->name, $oldGalleryId, $use_j3x_location);
                        $dstFiles = $imgFileModel->allFilePathsOf($item->name, $newGalleryId, $use_j3x_location);

                        $isNotCopied = false;

                        foreach ($srcFiles as $idx => $srcFile) {
                            $dstFile = $dstFiles[$idx];

                            try {
                                if (!empty($srcFile) && is_file($srcFile)) {
                                    if (!empty($dstFile) && Path::check($dstFile)) {
                                        //=== copy =======================================

                                        copy($srcFile, $dstFile);
                                    } else {
                                        $OutTxt = '';
                                        $OutTxt .= 'Error copying file: ' . '<br>';
                                        $OutTxt .= '   dst file: "' . $dstFile . '", gallery id: ' . $newGalleryId . '<br>';
                                        $OutTxt .= 'Error: source file not found' . '<br>';

                                        $app = Factory::getApplication();
                                        $app->enqueueMessage($OutTxt, 'error');

                                        $isNotCopied = true;
                                        $errorCount++;
                                    }
                                } else {
                                    $OutTxt = '';
                                    $OutTxt .= 'Error copying file: ' . '<br>';
                                    $OutTxt .= '   src file: "' . $srcFile . '", gallery id: ' . $oldGalleryId . '<br>';
                                    $OutTxt .= 'Error: source file not found' . '<br>';

                                    $app = Factory::getApplication();
                                    $app->enqueueMessage($OutTxt, 'error');

                                    $isNotCopied = true;
                                    $errorCount++;
                                }
                            } catch (\RuntimeException $e) {
                                $OutTxt = '';
                                $OutTxt .= 'Error copying file: ' . '<br>';
                                $OutTxt .= '   src file: "' . $srcFile . '", gallery id: ' . $oldGalleryId . '<br>';
                                $OutTxt .= '   dst file: "' . $dstFile . '", gallery id: ' . $newGalleryId . '<br>';
                                $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

                                $app = Factory::getApplication();
                                $app->enqueueMessage($OutTxt, 'error');

                                $errorCount++;
                                $isNotCopied = true;

                                // continue on next image

                                break;
                            }
                        }

                        if (!$isNotCopied) {
                            $copiedCount++;
                        }
                    }
                } else {
                    Factory::getApplication()->enqueueMessage(Text::_('No valid image(s) selected'), 'warning');
                }
            } else {
                Factory::getApplication()->enqueueMessage(Text::_('No valid gallery selected'), 'warning');
            }
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing copyImagesTo: "' . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return [$copiedCount, $errorCount];
    }
    /**/

    /**
     * Assign given image (by id) a gallery (by id)
     *
     * @param   int  $imageId
     * @param   int  $galleryId
     *
     * @return bool true if successful
     *
     * @throws \Exception
     * @since  5.1.0
     */
    /**
     * public function assignGalleryId($imageId, $galleryId)
     * {
     * $IsGalleryAssigned = false;
     *
     * try
     * {
     * $item = $this->getTable();
     * $item->load($imageId);
     *
     * $item->gallery_id = $galleryId;
     *
     * if ($item->store())
     * {
     * $IsGalleryAssigned = true;
     * }
     * else
     * {
     * $OutTxt = '';
     * $OutTxt .= 'Error executing assignGalleryId: "' . $imageId . '<br>';
 *
     * $app = Factory::getApplication();
     * $app->enqueueMessage($OutTxt, 'error');
     * }
     * }
     * catch (\RuntimeException $e)
     * {
     * $OutTxt = '';
     * $OutTxt .= 'Catched Error executing assignGalleryId: "' . $imageId . '<br>';
            * $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';
     *
     * $app = Factory::getApplication();
     * $app->enqueueMessage($OutTxt, 'error');
     * }
     *
     * return $IsGalleryAssigned;
     * }
     * /**/

    /**
     * Retrieve image id by image name
     *
     * @param $imageName
     *
     * @return int image id
     *
     * @throws \Exception
     * @since  5.1.0
     */
    /**
     * public function ImageIdFromName($imageName)
     * {
     * $imageId = 0;
     *
     * try
     * {
     * $db    = $this->getContainer()->get(DatabaseInterface::class);
     * $query = $db->createQuery()
     * ->select('id')
     * ->from($db->quoteName('#__rsgallery2_files'))
     * ->where($db->quoteName('name') . ' = ' . $db->quote($imageName));
     * $db->setQuery($query);
     *
     * $imageId = $db->loadResult();
     * }
     * catch (\RuntimeException $e)
     * {
     * $OutTxt = '';
     * $OutTxt .= 'Error executing ImageIdFromName for image name: "' . $imageName . '"<br>';
     * $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';
     *
     * $app = Factory::getApplication();
     * $app->enqueueMessage($OutTxt, 'error');
     * }
     *
     * return $imageId;
     * }
     * /**/

    /**
     * Delete database entry (item) for given image name
     *
     * @param $imageName
     *
     * @return bool true if successful
     *
     * @throws \Exception
     * @since  5.1.0
     */
    /**
     * public function deleteImageDbItem($imageName)
     * {
     * $IsRowDeleted = false;
     *
     * try
     * {
     * $db = $this->getDatabase();
     *
     * $query = $db->createQuery()
     * ->delete($db->quoteName('#__rsgallery2_files'))
     * ->where($db->quoteName('name') . ' = ' . $db->quote($imageName));
     *
     * $db->setQuery($query);
     * $IsRowDeleted = $db->execute();
     * }
     * catch (\RuntimeException $e)
     * {
     * $OutTxt = '';
     * $OutTxt .= 'Error executing deleteImageDbItem for image name: "' . $imageName . '"<br>';
     * $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';
     *
     * $app = Factory::getApplication();
     * $app->enqueueMessage($OutTxt, 'error');
     * }
     *
     * return $IsRowDeleted;
     * }
     * /**/


    /**
     * Save user input from image parameter annotation in database
     *
     * @param $imageProperties
     *
     * @return bool True on save ok
     *
     * @throws \Exception
     * @since  5.1.0
     */
    public function save_imageProperties($imageProperties)
    {
        $IsSaved = false;

        try {
            $id = $imageProperties->cid;
            // ToDo: On changed title change alias
            $title       = $imageProperties->title;
            $description = $imageProperties->description;

            //--- Db create image object -------------------

            if ($id > 0) {
                $item       = $this->getTable();
                $isImgFound = $item->load($id);

                // Image found
                if (!empty($isImgFound)) {
                    $item->title       = $title;
                    $item->description = $description;

                    //----------------------------------------------------
                    // save changed object
                    //----------------------------------------------------

                    // Lets store it!
                    $item->check();
                    $IsSaved = $item->store();
                    if (!$IsSaved) {
                        $OutTxt = '';
                        $OutTxt .= 'Model image: Error executing store in save_imageProperties: for image id: "' . $id . '"<br>';
                        //$OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

                        $app = Factory::getApplication();
                        $app->enqueueMessage($OutTxt, 'error');
                    }
                }
            }
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Model image: Error executing save_imageProperties: for image id: "' . $id . '"<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $IsSaved;
    }

    /**
     * Method to delete groups. -> not needed for standard delete -> calling table
     *
     * @param   array  $itemIds  An array of item ids.
     *
     * @return  boolean  Returns true on success, false on failure.
     *
     * @since   1.6
     */
    /**/
    public function delete(&$itemIds)
    {
        $imgDeletedCount = 0;

        // Sanitize the ids.
        $itemIds = ArrayHelper::toInteger((array)$itemIds);

        // Get a group row instance.
        $table = $this->getTable();

        try {
            /** @var ImageFileModel $imgFileModel */
            $imgFileModel = Factory::getApplication()->bootComponent('com_rsgallery2')->getMVCFactory()
                ->createModel('ImageFile', 'Administrator', ['ignore_request' => true]);
            //$imgFileModel = $this->getModel('imageFile');

            // Iterate the items to delete each one.
            foreach ($itemIds as $itemId) {
                if ($table->load($itemId)) {
                    // Trigger the before delete event.
                    // $result = Factory::getApplication()->triggerEvent('onRsg2BeforeDeleteImage', array($this->_context, $table));
                    $eventResults = [true]; // simulate event OK

                    $fileName         = $table->name;
                    $galleryId        = $table->gallery_id;
                    $use_j3x_location = $table->use_j3x_location;

                    // ToDo: tell if any are left and then do not delete in table
                    [$deletedCount, $failedCount] = $imgFileModel->deleteImgItemImages($fileName, $galleryId, $use_j3x_location);
                    if ($deletedCount > 0 || $failedCount > 0) {
                        //if ($failedCount == 0) {

                        // Remove from database
                        $IsDeleted       = $table->delete($itemId);
                        $imgDeletedCount += 1;
                    }

                    // Image was not existing or failed on trying
                    if ($failedCount > 0) {
                        $OutTxt = '';
                        $OutTxt .= 'ImageModel: Error could not delete all files for: ' . $fileName . '<br>';
                        $OutTxt .= 'Deleting failed for ' . $failedCount . ' probably not existing files <br>';

                        $app = Factory::getApplication();
                        $app->enqueueMessage($OutTxt, 'warning');
                    }

//                    if (in_array(false, $eventResults, true) || !$IsDeleted) {
//                        // ToDo: enqueue error
//                        $this->setError($table->getError());
//
//                        return false;
//                    }
//
//                    // Trigger the after delete event.
//                    Factory::getApplication()->triggerEvent('onRsg2AfterDeleteImage', array($this->_context, $table));
//
                }
            }

//            $app = Factory::getApplication();
//            $app->enqueueMessage(Text::plural('COM_RSGALLERY2_N_ITEMS_DELETED', $imgDeletedCount), 'notice');

            // Clean the cache
            $this->cleanCache();
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing image.table.delete: "' . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $imgDeletedCount > 0;
    }
    /**/

    /**
     * public function delete_single_in_table_copy($pk=null)
     * {
     * $IsDeleted = false;
     *
     * try
     * {
     * $imgFileModel = use Joomla\CMS\MVC\Model\BaseDatabaseModel::getInstance('imageFile', 'RSGallery2Model');
     *
     * $filename          = $this->name;
     * $IsFilesAreDeleted = $imgFileModel->deleteImgItemImages($filename);
     * if ($IsFilesAreDeleted)
     * {
     * // Remove from database
     * $IsDeleted = parent::delete($pk);
     * }
     * }
     * catch (\RuntimeException $e)
     * {
     * $OutTxt = '';
     * $OutTxt .= 'Error executing image.table.delete: "' . $pk . '<br>';
            * $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';
     *
     * $app = Factory::getApplication();
     * $app->enqueueMessage($OutTxt, 'error');
     * }
     *
     * return $IsDeleted;
     * }
     * /**/


    /**/
    public function exifDataAllOfFiles($filenames)
    {
        $exifDataOfFiles = [];

        try {
            foreach ($filenames as $filename) {
                $exifDataOfFiles [] = $this->exifDataOfFile($filename);
            }
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing exifDataAllOfFiles: "' . count($filenames) . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $exifDataOfFiles;
    }
    /**/

    /**
     * Extracts exif data from given file and returns
     * [filename => exif data array] construct
     *
     * @param $filename
     *
     * @return array
     */
    public function exifDataOfFile($filename)
    {
        $exifDataOfFile = [$filename];

        try {
            $oImageExif = new ImageExif($filename);

            $exifData = $oImageExif->readExifDataAll();

            if (!empty($exifData)) {
                $exifDataOfFile = [$filename, $exifData];
            }
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing exifDataOfFile: "' . $filename . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $exifDataOfFile;
    }
    /**/

    /**/
    /**
     *
     * @param $filenames
     *
     * @return array Return exif item list of 'translation Id' => value for each file
     *
     * @since  5.1.0
     */
    public function exifDataFilesUserSelected($filenames)
    {
        $exifDataOfFiles = [];

        try {
            $userExifTags = ImageExif::userExifTagsJ3x();

            foreach ($filenames as $filename) {
                $exifDataOfFiles [] = $this->exifDataUserSelected($filename, $userExifTags);
            }
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing exifDataFilesUserSelected: "' . count($filenames) . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $exifDataOfFiles;
    }

    /**
     * @param $filename
     * @param $userExifTags
     *
     * @return array Exif item list of 'translation Id' => value
     *
     * @since  5.1.0
     */
    public function exifDataUserSelected($filename, $userExifTags)
    {
        $exifDataOfFile = [$filename];

        try {
            //--- collect by exif names --------------------------------------

            $oImageExif = new ImageExif($filename);

            $exifItems = $oImageExif->readExifDataUserSelected($userExifTags);

            //--- translate ID for names -------------------------------------

            $exifTranslated = [];
            foreach ($exifItems as $exifTag => $value) {
                [$type, $name] = ImageExif::tag2TypeAndName($exifTag);
                $transId                  = $oImageExif::exifTranslationId($type, $name);
                $exifTranslated[$transId] = $value;
            }

            //---  -----------------------------------------------------------

            if (!empty($exifTranslated)) {
                $exifDataOfFile = [$filename, $exifTranslated];
            }
        } catch (\RuntimeException $e) {
            $OutTxt = '';
            $OutTxt .= 'Error executing exifDataUserSelected: "' . $filename . '<br>';
            $OutTxt .= 'Error: "' . $e->getMessage() . '"' . '<br>';

            $app = Factory::getApplication();
            $app->enqueueMessage($OutTxt, 'error');
        }

        return $exifDataOfFile;
    }

    /**
     * @param   int  $imgId
     *
     *
     * @since version
     */
    private function getImageNameGalleryId_byId(int $imgId)
    {
        $name  = '';
        $galId = 0;

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            $query = $db
                ->createQuery()
                ->select($db->quoteName('gallery_id'))
                ->select($db->quoteName('name'))
                ->from('#__rsg2_images')
                ->where($db->quoteName('id') . '=' . (int)$imgId);

            $db->setQuery($query);
            $imgData = $db->loadObject();

            $name  = $imgData->name;
            $galId = $imgData->gallery_id;

        } catch (\RuntimeException $e) {
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
        }

        return [$name, $galId];
    }
}

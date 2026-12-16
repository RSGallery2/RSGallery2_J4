<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Component\Rsgallery2\Administrator\Helper;

use Joomla\CMS\Association\AssociationExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Rsgallery2\Component\Rsgallery2\Site\Helper\AssociationHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Content associations' helper.
 *
     * @since      5.1.0
 */
class AssociationsHelper extends AssociationExtensionHelper
{
    /**
     * The extension name
     *
     * @var     array $extension
     *
     * @since   5.1.0     */
    protected $extension = 'com_rsgallery2';

    /**
     * Array of item types
     *
     * @var     array $itemTypes
     *
     * @since   5.1.0     */
    protected $itemTypes = ['rsgallery2', 'category'];

    /**
     * Has the extension association support
     *
     * @var     boolean $associationsSupport
     *
     * @since   5.1.0     */
    protected $associationsSupport = true;

    /**
     * Method to get the associations for a given item.
     *
     * @param   integer  $id    Id of the item
     * @param   string   $view  Name of the view
     *
     * @return  array   Array of associations for the item
     *
     * @since   5.1.0     */
    public function getAssociationsForItem($id = 0, $view = null)
    {
        return AssociationHelper::getAssociations($id, $view);
    }

    /**
     * Get the associated items for an item
     *
     * @param   string  $typeName  The item type
     * @param   int     $id        The id of item for which we need the associated items
     *
     * @return  array
     *
     * @since   5.1.0     */
    public function getAssociations($typeName, $id)
    {
        $type = $this->getType($typeName);

        $context    = $this->extension . '.item';
        $catidField = 'catid';

        if ($typeName === 'category') {
            $context    = 'com_rsgallery2.item';
            $catidField = '';
        }

        // Get the associations.
        $associations = Associations::getAssociations(
            $this->extension,
            $type['tables']['a'],
            $context,
            $id,
            'id',
            'alias',
            $catidField
        );

        return $associations;
    }

    /**
     * Get item information
     *
     * @param   string  $typeName  The item type
     * @param   int     $id        The id of item for which we need the associated items
     *
     * @return  Table|null
     *
     * @since   5.1.0     */
    public function getItem($typeName, $id)
    {
        if (empty($id)) {
            return null;
        }

        $table = null;

        switch ($typeName) {
            case 'rsgallery2':
                // ToDo: there is no Rsgallery2Table (helper not registered in services/provider.php)
                $table = Factory::getApplication()->bootComponent('com_rsgallery2')->getMVCFactory()
                    ->createTable('Rsgallery2', 'Administrator');
                break;

            case 'category':
                $db = Factory::getContainer()->get(DatabaseInterface::class);
                $table = new \Joomla\CMS\Table\Category($db);
                break;
        }

        if (empty($table)) {
            return null;
        }

        $table->load($id);

        return $table;
    }

    /**
     * Get information about the type
     *
     * @param   string  $typeName  The item type
     *
     * @return  array  Array of item types
     *
     * @since   5.1.0     */
    public function getType($typeName = '')
    {
        $fields  = $this->getFieldsTemplate();
        $tables  = [];
        $joins   = [];
        $support = $this->getSupportTemplate();
        $title   = '';

        if (in_array($typeName, $this->itemTypes)) {
            switch ($typeName) {
                case 'rsgallery2':
                    $fields['title'] = 'a.name';
                    $fields['state'] = 'a.published';

                    $support['state']     = true;
                    $support['acl']       = true;
                    $support['category']  = true;
                    $support['save2copy'] = true;

                    $tables = [
                        'a' => '#__rsgallery2_details',
                    ];

                    $title = 'rsgallery2';
                    break;

                case 'category': // ??? galleries ...
                    $fields['created_user_id'] = 'a.created_user_id';
                    $fields['ordering']        = 'a.lft';
                    $fields['level']           = 'a.level';
                    $fields['catid']           = '';
                    $fields['state']           = 'a.published';

                    $support['state']    = true;
                    $support['acl']      = true;
                    $support['checkout'] = true;
                    $support['level']    = true;

                    $tables = [
                        'a' => '#__rsg2_galleries',
                    ];

                    $title = 'category';
                    break;
            }
        }

        return [
            'fields'  => $fields,
            'support' => $support,
            'tables'  => $tables,
            'joins'   => $joins,
            'title'   => $title,
        ];
    }

    /**
     * Get default values for fields array
     *
     * @return  array
     *
     * @since   5.1.0     */
    protected function getFieldsTemplate()
    {
        return [
            'id'       => 'a.id',
            'title'    => 'a.title',
            'alias'    => 'a.alias',
            'catid'    => 'a.catid',
            'language' => 'a.language',
            'access'   => 'a.access',
            'state'    => 'a.state',
        ];
    }
}

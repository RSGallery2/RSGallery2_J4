<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Component\Rsgallery2\Administrator\Model;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Checks the nested set tree of the galleries (read only).
 * Found issues can be repaired by "Rebuild gallery order" (GalleriesModel::rebuild)
 *
 * @since      5.3.5
 */
class MaintgallerytreeModel extends BaseDatabaseModel
{
    /**
     * Runs all checks on the gallery tree
     *
     * @return  array  one entry per check: ['name' => language key, 'ids' => int[] of affected galleries]
     *                 An empty ids list means the check is passed
     *
     * @throws  \RuntimeException  on database error
     * @since   5.3.5
     */
    public function checkTree(): array
    {
        $db = $this->getDatabase();

        $checks = [];

        //--- root gallery ---------------------------------------------

        // Exactly one root: parent_id 0 and lft 0
        $query = $db->createQuery()
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__rsg2_galleries'))
            ->where($db->quoteName('parent_id') . ' = 0')
            ->where($db->quoteName('lft') . ' = 0')
            ->order($db->quoteName('id') . ' ASC');
        $rootIds = array_map('intval', $db->setQuery($query)->loadColumn());

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_ONE_ROOT',
            // no root: no ids to show, but the check failed -> marker 0
            'ids'  => count($rootIds) === 1 ? [] : (empty($rootIds) ? [0] : $rootIds),
        ];

        // Root as used by the rebuild: parent_id 0 and lowest lft
        $query = $db->createQuery()
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__rsg2_galleries'))
            ->where($db->quoteName('parent_id') . ' = 0')
            ->order($db->quoteName('lft') . ' ASC')
            ->order($db->quoteName('id') . ' ASC');
        $rootId = (int) $db->setQuery($query, 0, 1)->loadResult();

        //--- parent ---------------------------------------------------

        // Galleries outside the tree: parent_id 0, missing parent or own id as parent
        $query = $db->createQuery()
            ->select($db->quoteName('g.id'))
            ->from($db->quoteName('#__rsg2_galleries', 'g'))
            ->join(
                'LEFT',
                $db->quoteName('#__rsg2_galleries', 'p'),
                $db->quoteName('p.id') . ' = ' . $db->quoteName('g.parent_id')
            )
            ->where($db->quoteName('g.id') . ' != ' . $rootId)
            ->where(
                '(' . $db->quoteName('g.parent_id') . ' = 0'
                . ' OR ' . $db->quoteName('p.id') . ' IS NULL'
                . ' OR ' . $db->quoteName('g.parent_id') . ' = ' . $db->quoteName('g.id') . ')'
            )
            ->order($db->quoteName('g.id') . ' ASC');

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_PARENT',
            'ids'  => array_map('intval', $db->setQuery($query)->loadColumn()),
        ];

        //--- level ----------------------------------------------------

        // Level of root is 0, level of others is level of parent + 1
        $query = $db->createQuery()
            ->select($db->quoteName('g.id'))
            ->from($db->quoteName('#__rsg2_galleries', 'g'))
            ->join(
                'LEFT',
                $db->quoteName('#__rsg2_galleries', 'p'),
                $db->quoteName('p.id') . ' = ' . $db->quoteName('g.parent_id')
            )
            ->where(
                '((' . $db->quoteName('g.id') . ' = ' . $rootId
                . ' AND ' . $db->quoteName('g.level') . ' != 0)'
                . ' OR (' . $db->quoteName('g.id') . ' != ' . $rootId
                . ' AND (' . $db->quoteName('p.id') . ' IS NULL'
                . ' OR ' . $db->quoteName('g.level') . ' != ' . $db->quoteName('p.level') . ' + 1)))'
            )
            ->order($db->quoteName('g.id') . ' ASC');

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_LEVEL',
            'ids'  => array_map('intval', $db->setQuery($query)->loadColumn()),
        ];

        //--- lft / rgt ------------------------------------------------

        // lft must be lower than rgt
        $query = $db->createQuery()
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__rsg2_galleries'))
            ->where($db->quoteName('lft') . ' >= ' . $db->quoteName('rgt'))
            ->order($db->quoteName('id') . ' ASC');

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_LFT_RGT',
            'ids'  => array_map('intval', $db->setQuery($query)->loadColumn()),
        ];

        // Each lft and rgt value is used only once
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('g.id'))
            ->from($db->quoteName('#__rsg2_galleries', 'g'))
            ->join(
                'INNER',
                $db->quoteName('#__rsg2_galleries', 'o'),
                $db->quoteName('o.id') . ' != ' . $db->quoteName('g.id')
                . ' AND (' . $db->quoteName('o.lft') . ' IN (' . $db->quoteName('g.lft') . ', ' . $db->quoteName('g.rgt') . ')'
                . ' OR ' . $db->quoteName('o.rgt') . ' IN (' . $db->quoteName('g.lft') . ', ' . $db->quoteName('g.rgt') . '))'
            )
            ->order($db->quoteName('g.id') . ' ASC');

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_DUPLICATE_LFT_RGT',
            'ids'  => array_map('intval', $db->setQuery($query)->loadColumn()),
        ];

        // Child lies within lft and rgt of its parent
        $query = $db->createQuery()
            ->select($db->quoteName('g.id'))
            ->from($db->quoteName('#__rsg2_galleries', 'g'))
            ->join(
                'INNER',
                $db->quoteName('#__rsg2_galleries', 'p'),
                $db->quoteName('p.id') . ' = ' . $db->quoteName('g.parent_id')
            )
            ->where(
                '(' . $db->quoteName('g.lft') . ' <= ' . $db->quoteName('p.lft')
                . ' OR ' . $db->quoteName('g.rgt') . ' >= ' . $db->quoteName('p.rgt') . ')'
            )
            ->order($db->quoteName('g.id') . ' ASC');

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_NESTING',
            'ids'  => array_map('intval', $db->setQuery($query)->loadColumn()),
        ];

        // Root encloses all galleries: root rgt = 2 * count - 1
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__rsg2_galleries'));
        $count = (int) $db->setQuery($query)->loadResult();

        $query = $db->createQuery()
            ->select($db->quoteName('rgt'))
            ->from($db->quoteName('#__rsg2_galleries'))
            ->where($db->quoteName('id') . ' = ' . $rootId);
        $rootRgt = (int) $db->setQuery($query)->loadResult();

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_ROOT_ENCLOSES',
            'ids'  => ($rootId > 0 && $rootRgt !== 2 * $count - 1) ? [$rootId] : [],
        ];

        //--- path -----------------------------------------------------

        // Path is path of parent (alias for the root) + '/' + alias
        $parentPath = 'CASE WHEN ' . $db->quoteName('p.path') . ' = ' . $db->quote('')
            . ' THEN ' . $db->quoteName('p.alias')
            . ' ELSE ' . $db->quoteName('p.path') . ' END';

        $query = $db->createQuery();
        $query
            ->select($db->quoteName('g.id'))
            ->from($db->quoteName('#__rsg2_galleries', 'g'))
            ->join(
                'INNER',
                $db->quoteName('#__rsg2_galleries', 'p'),
                $db->quoteName('p.id') . ' = ' . $db->quoteName('g.parent_id')
            )
            ->where($db->quoteName('g.id') . ' != ' . $rootId)
            ->where(
                $db->quoteName('g.path') . ' != '
                . $query->concatenate([$parentPath, $db->quote('/'), $db->quoteName('g.alias')])
            )
            ->order($db->quoteName('g.id') . ' ASC');

        $checks[] = [
            'name' => 'COM_RSGALLERY2_GALLERY_TREE_CHECK_PATH',
            'ids'  => array_map('intval', $db->setQuery($query)->loadColumn()),
        ];

        return $checks;
    }
}

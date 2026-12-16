<?php

/**
 * @package        RSGallery2
 * @subpackage     mod_rsg2_dashboard
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2026-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

namespace Rsgallery2\Module\Rsg2_dashboard\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Rsgallery2\Component\Rsgallery2\Administrator\Model\ImagePathsModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper for mod_rsg2_dashboard
 *
 * @since  5.0.0
 */
class DashboardHelper
{
    /**
     * Counts galleries (without the root gallery) and images:
     * total, published and unpublished
     *
     * @return  array  ['galleries' => [...], 'images' => [...]], each with
     *                 keys total, published, unpublished and link
     *
     * @since   5.0.0
     */
    public function getStatistics(): array
    {
        $stats = [
            'galleries' => $this->countItems('#__rsg2_galleries', true),
            'images'    => $this->countItems('#__rsg2_images', false),
        ];

        $stats['galleries']['link'] = Route::_('index.php?option=com_rsgallery2&view=galleries');
        $stats['images']['link']    = Route::_('index.php?option=com_rsgallery2&view=images');

        return $stats;
    }

    /**
     * Counts all, published and unpublished rows of a table
     *
     * @param   string  $table        Table name like '#__rsg2_images'
     * @param   bool    $isSkipRoot   Skip the root of the nested gallery tree (level 0)
     *
     * @return  array  keys total, published, unpublished
     *
     * @since   5.0.0
     */
    private function countItems(string $table, bool $isSkipRoot): array
    {
        $counts = ['total' => 0, 'published' => 0, 'unpublished' => 0];

        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select('COUNT(*) AS ' . $db->quoteName('total'))
                ->select('SUM(CASE WHEN ' . $db->quoteName('published') . ' = 1 THEN 1 ELSE 0 END) AS ' . $db->quoteName('published'))
                ->select('SUM(CASE WHEN ' . $db->quoteName('published') . ' = 0 THEN 1 ELSE 0 END) AS ' . $db->quoteName('unpublished'))
                ->from($db->quoteName($table));

            if ($isSkipRoot) {
                $query->where($db->quoteName('level') . ' > 0');
            }

            $row = $db->setQuery($query)->loadObject();

            if ($row) {
                $counts['total']       = (int) $row->total;
                $counts['published']   = (int) $row->published;
                $counts['unpublished'] = (int) $row->unpublished;
            }
        } catch (\RuntimeException $e) {
            Log::add('mod_rsg2_dashboard: countItems ' . $table . ': ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }

        return $counts;
    }

    /**
     * Retrieves the most recently created galleries (without the root gallery)
     * with author name, image count and edit link
     *
     * @param   int  $count  Max number of galleries
     *
     * @return  object[]
     *
     * @since   5.0.0
     */
    public function getLatestGalleries(int $count): array
    {
        $list = [];

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            $imageCount = $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__rsg2_images', 'i'))
                ->where($db->quoteName('i.gallery_id') . ' = ' . $db->quoteName('g.id'));

            $query = $db->createQuery()
                ->select($db->quoteName(['g.id', 'g.name', 'g.published', 'g.created']))
                ->select($db->quoteName('u.name', 'author_name'))
                ->select('(' . $imageCount . ') AS ' . $db->quoteName('image_count'))
                ->from($db->quoteName('#__rsg2_galleries', 'g'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('g.created_by'))
                // root gallery of the nested tree has level 0
                ->where($db->quoteName('g.level') . ' > 0')
                ->order($db->quoteName('g.created') . ' DESC')
                ->order($db->quoteName('g.id') . ' DESC');

            $db->setQuery($query, 0, max(1, $count));
            $list = $db->loadObjectList();

            foreach ($list as $item) {
                $item->link = Route::_('index.php?option=com_rsgallery2&task=gallery.edit&id=' . (int) $item->id);
            }
        } catch (\RuntimeException $e) {
            Log::add('mod_rsg2_dashboard: getLatestGalleries: ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }

        return $list;
    }

    /**
     * Retrieves the most recently created images with gallery name,
     * author name, edit links and (optional) thumb URL
     *
     * @param   int   $count       Max number of images
     * @param   bool  $isAddThumb  Add the thumb URL as $item->thumb_url
     *
     * @return  object[]
     *
     * @since   5.0.0
     */
    public function getLatestImages(int $count, bool $isAddThumb = true): array
    {
        $list = [];

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            $query = $db->createQuery()
                ->select($db->quoteName(['i.id', 'i.name', 'i.title', 'i.gallery_id', 'i.published', 'i.created']))
                ->select($db->quoteName('g.name', 'gallery_name'))
                ->select($db->quoteName('u.name', 'author_name'))
                ->from($db->quoteName('#__rsg2_images', 'i'))
                ->join('LEFT', $db->quoteName('#__rsg2_galleries', 'g'), $db->quoteName('g.id') . ' = ' . $db->quoteName('i.gallery_id'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('i.created_by'))
                ->order($db->quoteName('i.created') . ' DESC')
                ->order($db->quoteName('i.id') . ' DESC');

            $db->setQuery($query, 0, max(1, $count));
            $list = $db->loadObjectList();

            // Thumb URLs need the component path model (one per gallery)
            $isAddThumb = $isAddThumb && class_exists(ImagePathsModel::class);
            $pathModels = [];

            foreach ($list as $item) {
                $item->link        = Route::_('index.php?option=com_rsgallery2&task=image.edit&id=' . (int) $item->id);
                $item->galleryLink = Route::_('index.php?option=com_rsgallery2&task=gallery.edit&id=' . (int) $item->gallery_id);
                $item->thumb_url   = '';

                if ($isAddThumb) {
                    $galleryId = (int) $item->gallery_id;

                    if (!isset($pathModels[$galleryId])) {
                        $pathModels[$galleryId] = new ImagePathsModel($galleryId);
                    }

                    $item->thumb_url = $pathModels[$galleryId]->getThumbUrl($item->name);
                }
            }
        } catch (\Exception $e) {
            Log::add('mod_rsg2_dashboard: getLatestImages: ' . $e->getMessage(), Log::WARNING, 'rsg2');
        }

        return $list;
    }
}

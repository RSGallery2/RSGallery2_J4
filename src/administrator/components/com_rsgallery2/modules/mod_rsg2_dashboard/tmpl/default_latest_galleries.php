<?php

/**
 * @package        RSGallery2
 * @subpackage     mod_rsg2_dashboard
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2026-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * @var \stdClass  $module
 * @var object[]   $list
 */

$moduleId = 'mod-rsg2-latest-galleries-' . $module->id;

?>
<table class="table" id="<?php echo $moduleId; ?>">
    <caption class="visually-hidden"><?php echo htmlspecialchars($module->title, ENT_QUOTES, 'UTF-8'); ?></caption>
    <thead>
        <tr>
            <th scope="col"><?php echo Text::_('MOD_RSG2_DASHBOARD_HEADING_GALLERY'); ?></th>
            <th scope="col" class="w-10 text-center"><?php echo Text::_('MOD_RSG2_DASHBOARD_HEADING_IMAGES'); ?></th>
            <th scope="col" class="w-20"><?php echo Text::_('JAUTHOR'); ?></th>
            <th scope="col" class="w-20"><?php echo Text::_('JDATE'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($list)) : ?>
            <?php foreach ($list as $item) : ?>
                <tr>
                    <th scope="row">
                        <a href="<?php echo $item->link; ?>">
                            <?php echo htmlspecialchars($item->name, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                        <?php if ((int) $item->published !== 1) : ?>
                            <span class="badge bg-secondary"><?php echo Text::_('JUNPUBLISHED'); ?></span>
                        <?php endif; ?>
                    </th>
                    <td class="text-center"><?php echo (int) $item->image_count; ?></td>
                    <td><?php echo htmlspecialchars((string) $item->author_name, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr>
                <td colspan="4"><?php echo Text::_('MOD_RSG2_DASHBOARD_NO_GALLERIES'); ?></td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

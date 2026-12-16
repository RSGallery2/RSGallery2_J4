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
 * @var \stdClass                  $module
 * @var \Joomla\Registry\Registry  $params
 * @var object[]                   $list
 */

$moduleId   = 'mod-rsg2-latest-images-' . $module->id;
$showThumbs = (bool) $params->get('show_thumbs', 1);
$colCount   = $showThumbs ? 5 : 4;

?>
<table class="table" id="<?php echo $moduleId; ?>">
    <caption class="visually-hidden"><?php echo htmlspecialchars($module->title, ENT_QUOTES, 'UTF-8'); ?></caption>
    <thead>
        <tr>
            <?php if ($showThumbs) : ?>
                <th scope="col" class="w-10"><span class="visually-hidden"><?php echo Text::_('MOD_RSG2_DASHBOARD_HEADING_THUMB'); ?></span></th>
            <?php endif; ?>
            <th scope="col"><?php echo Text::_('MOD_RSG2_DASHBOARD_HEADING_IMAGE'); ?></th>
            <th scope="col" class="w-20"><?php echo Text::_('MOD_RSG2_DASHBOARD_HEADING_GALLERY'); ?></th>
            <th scope="col" class="w-20"><?php echo Text::_('JAUTHOR'); ?></th>
            <th scope="col" class="w-20"><?php echo Text::_('JDATE'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($list)) : ?>
            <?php foreach ($list as $item) : ?>
                <?php $title = $item->title !== '' ? $item->title : $item->name; ?>
                <tr>
                    <?php if ($showThumbs) : ?>
                        <td>
                            <?php if ($item->thumb_url !== '') : ?>
                                <img src="<?php echo htmlspecialchars($item->thumb_url, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="" loading="lazy" style="max-width: 50px; max-height: 50px;">
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <th scope="row">
                        <a href="<?php echo $item->link; ?>">
                            <?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                        <?php if ((int) $item->published !== 1) : ?>
                            <span class="badge bg-secondary"><?php echo Text::_('JUNPUBLISHED'); ?></span>
                        <?php endif; ?>
                    </th>
                    <td>
                        <a href="<?php echo $item->galleryLink; ?>">
                            <?php echo htmlspecialchars((string) $item->gallery_name, ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars((string) $item->author_name, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr>
                <td colspan="<?php echo $colCount; ?>"><?php echo Text::_('MOD_RSG2_DASHBOARD_NO_IMAGES'); ?></td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

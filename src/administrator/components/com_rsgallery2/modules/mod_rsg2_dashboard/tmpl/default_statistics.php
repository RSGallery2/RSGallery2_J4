<?php

/**
 * @package        RSGallery2
 * @subpackage     mod_rsg2_dashboard
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2026-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var \stdClass  $module
 * @var array      $stats  ['galleries' => [...], 'images' => [...]]
 */

$rows = [
    'galleries' => 'MOD_RSG2_DASHBOARD_STATISTICS_GALLERIES',
    'images'    => 'MOD_RSG2_DASHBOARD_STATISTICS_IMAGES',
];

?>
<table class="table" id="mod-rsg2-dashboard-<?php echo (int) $module->id; ?>">
    <caption class="visually-hidden"><?php echo htmlspecialchars($module->title, ENT_QUOTES, 'UTF-8'); ?></caption>
    <thead>
        <tr>
            <th scope="col"><span class="visually-hidden"><?php echo Text::_('MOD_RSG2_DASHBOARD_STATISTICS_ITEM'); ?></span></th>
            <th scope="col" class="w-20 text-center"><?php echo Text::_('MOD_RSG2_DASHBOARD_STATISTICS_TOTAL'); ?></th>
            <th scope="col" class="w-20 text-center"><?php echo Text::_('JPUBLISHED'); ?></th>
            <th scope="col" class="w-20 text-center"><?php echo Text::_('JUNPUBLISHED'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $key => $label) : ?>
            <?php $counts = $stats[$key] ?? ['total' => 0, 'published' => 0, 'unpublished' => 0, 'link' => '']; ?>
            <tr>
                <th scope="row">
                    <?php if (!empty($counts['link'])) : ?>
                        <a href="<?php echo $counts['link']; ?>"><?php echo Text::_($label); ?></a>
                    <?php else : ?>
                        <?php echo Text::_($label); ?>
                    <?php endif; ?>
                </th>
                <td class="text-center"><strong><?php echo (int) $counts['total']; ?></strong></td>
                <td class="text-center"><?php echo (int) $counts['published']; ?></td>
                <td class="text-center"><?php echo (int) $counts['unpublished']; ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

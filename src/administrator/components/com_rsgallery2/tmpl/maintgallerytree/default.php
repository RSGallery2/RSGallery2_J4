<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

/** @var \Rsgallery2\Component\Rsgallery2\Administrator\View\MaintGalleryTree\HtmlView $this */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

// Max number of gallery ids shown per check
$maxIds = 50;

?>
<form action="<?php echo Route::_('index.php?option=com_rsgallery2&view=maintGalleryTree'); ?>"
      method="post" name="adminForm" id="adminForm">
    <div class="d-flex flex-row">
        <?php if (!empty($this->sidebar)) : ?>
            <div id="j-sidebar-container" class="">
                <?php echo $this->sidebar; ?>
            </div>
        <?php endif; ?>

        <div class="flex-fill">
            <div id="j-main-container" class="j-main-container">

                <p><?php echo Text::_('COM_RSGALLERY2_GALLERY_TREE_CHECK_TXT'); ?></p>

                <?php if ($this->hasIssues) : ?>
                    <div class="alert alert-warning">
                        <?php echo Text::_('COM_RSGALLERY2_GALLERY_TREE_ISSUES_FOUND'); ?>
                    </div>
                <?php else : ?>
                    <div class="alert alert-success">
                        <?php echo Text::_('COM_RSGALLERY2_GALLERY_TREE_NO_ISSUES'); ?>
                    </div>
                <?php endif; ?>

                <table class="table table-striped caption-top">
                    <caption class="visually-hidden"><?php echo Text::_('COM_RSGALLERY2_CHECK_GALLERY_ORDER'); ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo Text::_('COM_RSGALLERY2_GALLERY_TREE_CHECK'); ?></th>
                            <th scope="col" class="w-10"><?php echo Text::_('COM_RSGALLERY2_GALLERY_TREE_RESULT'); ?></th>
                            <th scope="col"><?php echo Text::_('COM_RSGALLERY2_GALLERY_TREE_GALLERY_IDS'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this->checks as $check) : ?>
                            <?php
                            $ids     = $check['ids'];
                            // marker 0: no root gallery found
                            $ids     = array_values(array_filter($ids));
                            $isOk    = empty($check['ids']);
                            $idsText = implode(', ', array_slice($ids, 0, $maxIds));
                            if (count($ids) > $maxIds) {
                                $idsText .= ', ... (' . count($ids) . ')';
                            }
                            ?>
                            <tr>
                                <td><?php echo Text::_($check['name']); ?></td>
                                <td>
                                    <?php if ($isOk) : ?>
                                        <span class="badge bg-success"><?php echo Text::_('JYES'); ?></span>
                                    <?php else : ?>
                                        <span class="badge bg-danger"><?php echo Text::_('JNO'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $this->escape($idsText); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="return_view" value="maintGalleryTree">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

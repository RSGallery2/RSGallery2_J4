<?php

/**
 * @package        RSGallery2
 * @subpackage     com_rsgallery2
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2005-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Layout data from the dispatcher:
 *
 * @var  \Joomla\Registry\Registry  $params       Merged component and module parameters
 * @var  string                     $msg          Message instead of the image (no gallery / no images)
 * @var  object                     $gallery      Gallery data with UrlSlideshow
 * @var  object                     $image        Shown image with UrlDisplayFile, UrlOriginalFile, UrlDownload
 * @var  int                        $imageIdx     Index of the shown image
 * @var  int                        $count        Number of images in the gallery
 * @var  string                     $urlPrevious  URL of the previous image (empty on first)
 * @var  string                     $urlNext      URL of the next image (empty on last)
 * @var  bool                       $isDebugSite
 */

if (!empty($isDebugSite)) {
    echo '<br>--------------------------- mod_rsg2_slidepage start ------------------------------<br>';
}

if (!empty($msg)) {
    echo '<div class="rsg2_x_form rsg2__slide_page">' . $msg . '</div>';

    return;
}

// Same styling as the slide page view of the component
$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_rsgallery2');
$wa->usePreset('com_rsgallery2.site.slidepageJ3x');

$isShowTitle         = (bool) $params->get('show_title', 1);
$isShowDescription   = (bool) $params->get('show_description', 0);
$isShowDownload      = (bool) $params->get('show_download', 1);
$isShowSlideshowLink = (bool) $params->get('show_slideshow_link', 1) && !empty($gallery->UrlSlideshow);
$isShowCounter       = (bool) $params->get('show_counter', 1);

$imageName  = htmlspecialchars((string) $image->name, ENT_QUOTES, 'UTF-8');
$imageTitle = htmlspecialchars((string) ($image->title ?? $image->name), ENT_QUOTES, 'UTF-8');

?>
<div class="rsg2_x_form rsg2__slide_page mod_rsg2_slidepage">

    <?php if ($isShowSlideshowLink) : ?>
        <div class="rsg2_slideshow_link">
            <a href="<?php echo $gallery->UrlSlideshow; ?>">
                <?php echo Text::_('MOD_RSG2_SLIDEPAGE_SLIDESHOW'); ?>
            </a>
        </div>
    <?php endif; ?>

    <div class="rsg_sem_inl_dispImg">

        <?php if ($isShowTitle) : ?>
            <h3 class="rsg2_display_name"><?php echo $imageName; ?></h3>
        <?php endif; ?>

        <div class="rsg_sem_inl_img_a_link">
            <a href="<?php echo $image->UrlOriginalFile; ?>" target="_blank">
                <img class="rsg2-displayImage img-fluid"
                     src="<?php echo $image->UrlDisplayFile; ?>"
                     alt="<?php echo $imageName; ?>"
                     title="<?php echo $imageTitle; ?>">
            </a>
        </div>

        <?php if ($isShowDownload && !empty($image->UrlDownload)) : ?>
            <div class="rsg2-toolbar">
                <a href="<?php echo $image->UrlDownload; ?>"
                   title="<?php echo Text::_('MOD_RSG2_SLIDEPAGE_DOWNLOAD'); ?>"
                   class="btn btn-light">
                    <span class="icon-download" aria-hidden="true"></span>
                    <span class="visually-hidden"><?php echo Text::_('MOD_RSG2_SLIDEPAGE_DOWNLOAD'); ?></span>
                </a>
            </div>
        <?php endif; ?>

        <?php if ($isShowDescription && !empty($image->description)) : ?>
            <div class="rsg2_description">
                <?php echo HTMLHelper::_('content.prepare', $image->description); ?>
            </div>
        <?php endif; ?>

        <?php if ($count > 1) : ?>
            <nav class="rsg2-j3x-pagination mod_rsg2_slidepage__navigation" aria-label="<?php echo Text::_('MOD_RSG2_SLIDEPAGE_NAVIGATION'); ?>">
                <ul class="pagination">
                    <li class="page-item<?php echo empty($urlPrevious) ? ' disabled' : ''; ?>">
                        <?php if (!empty($urlPrevious)) : ?>
                            <a class="page-link" href="<?php echo $urlPrevious; ?>" rel="nofollow">
                                <span class="icon-angle-left" aria-hidden="true"></span>
                                <?php echo Text::_('MOD_RSG2_SLIDEPAGE_PREVIOUS'); ?>
                            </a>
                        <?php else : ?>
                            <span class="page-link">
                                <span class="icon-angle-left" aria-hidden="true"></span>
                                <?php echo Text::_('MOD_RSG2_SLIDEPAGE_PREVIOUS'); ?>
                            </span>
                        <?php endif; ?>
                    </li>
                    <li class="page-item<?php echo empty($urlNext) ? ' disabled' : ''; ?>">
                        <?php if (!empty($urlNext)) : ?>
                            <a class="page-link" href="<?php echo $urlNext; ?>" rel="nofollow">
                                <?php echo Text::_('MOD_RSG2_SLIDEPAGE_NEXT'); ?>
                                <span class="icon-angle-right" aria-hidden="true"></span>
                            </a>
                        <?php else : ?>
                            <span class="page-link">
                                <?php echo Text::_('MOD_RSG2_SLIDEPAGE_NEXT'); ?>
                                <span class="icon-angle-right" aria-hidden="true"></span>
                            </span>
                        <?php endif; ?>
                    </li>
                </ul>

                <?php if ($isShowCounter) : ?>
                    <div class="rsg2-j3x-pagination--counter">
                        <?php echo Text::sprintf('MOD_RSG2_SLIDEPAGE_IMAGE_X_OF_N', $imageIdx + 1, $count); ?>
                    </div>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>

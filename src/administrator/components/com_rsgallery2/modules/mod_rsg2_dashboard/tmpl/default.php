<?php

/**
 * @package        RSGallery2
 * @subpackage     mod_rsg2_dashboard
 * @author         RSGallery2 Team <team2@rsgallery2.org>
 * @copyright  (c) 2026-2026 RSGallery2 Team
 * @license        GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ModuleHelper;

/**
 * Selects the sub layout by the module type (validated in the dispatcher):
 * default_statistics.php, default_latest_galleries.php, default_latest_images.php
 *
 * @var string  $type
 */

require ModuleHelper::getLayoutPath('mod_rsg2_dashboard', 'default_' . $type);

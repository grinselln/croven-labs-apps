<?php
/**
 * =============================================================================
 * FILE:      config/lineup/bootstrap.php          (COMPATIBILITY SHIM)
 * DEPLOYED:  /home/ngrinsell/public_html/crovenlabs.com/config/lineup/bootstrap.php
 *
 * PURPOSE:   Lets existing lineup pages that still require THIS path keep
 *            working. It only identifies the app and hands off to the shared
 *            bootstrap at config/bootstrap.php. No logic lives here.
 *
 * RETIRE:    Once every lineup page starts with
 *                define('APP_NAME', 'lineup');
 *                require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
 *            delete this file.
 * =============================================================================
 */
declare(strict_types=1);

defined('APP_NAME') || define('APP_NAME', 'lineup');
require_once dirname(__DIR__) . '/bootstrap.php';

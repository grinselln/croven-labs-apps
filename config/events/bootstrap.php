<?php
/**
 * =============================================================================
 * FILE:      config/eventsw/bootstrap.php          (COMPATIBILITY SHIM)
 * DEPLOYED:  /home/ngrinsell/public_html/crovenlabs.com/config/events/bootstrap.php
 *
 * PURPOSE:   Lets existing events pages that still require THIS path keep
 *            working. It only identifies the app and hands off to the shared
 *            bootstrap at config/bootstrap.php. No logic lives here.
 *
 * RETIRE:    Once every events page starts with
 *                define('APP_NAME', 'events');
 *                require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
 *            delete this file.
 * =============================================================================
 */
declare(strict_types=1);

defined('APP_NAME') || define('APP_NAME', 'events');
require_once dirname(__DIR__) . '/bootstrap.php';

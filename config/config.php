<?php
/**
 * Application Configuration
 *
 * BASE_URL: Set to '' when deploying to Hostinger root (e.g. yourdomain.com)
 *           Set to '/study_tool' for local XAMPP subfolder (localhost/study_tool)
 */
define('BASE_URL',  '/study_tool');
define('APP_NAME',  'StudyTool');
define('ROOT_PATH', dirname(__DIR__));

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

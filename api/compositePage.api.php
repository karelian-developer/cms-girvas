<?php

/**
 * CMS GIRVAS (https://www.cms-girvas.ru/)
 * 
 * @link        https://gitflic.ru/project/garbalo/cms-girvas Путь до репозитория системы
 * @copyright   Copyright (c) 2022 - 2025, Andrey Shestakov & Garbalo (https://www.garbalo.com/)
 * @license     https://gitflic.ru/project/garbalo/cms-girvas/LICENSE.md
 */

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

// Подключаем общий обработчик
define('API_HANDLERS_ABSOLUTE_PATH', CMS_ROOT_DIRECTORY . '/api/compositePage');

if (isset($CMSCore)) {
  $handlerPath = match ($_SERVER['REQUEST_METHOD']) {
    'GET' => API_HANDLERS_ABSOLUTE_PATH . '/get.handler.php',
    'PATCH' => API_HANDLERS_ABSOLUTE_PATH . '/patch.handler.php',
    'DELETE' => API_HANDLERS_ABSOLUTE_PATH . '/delete.handler.php',
    'PUT' => API_HANDLERS_ABSOLUTE_PATH . '/put.handler.php',
    default => null
  };

  $handlerIsExists = isset($handlerPath) && file_exists($handlerPath);

  if (!$handlerIsExists) {
    http_response_code(500);
    $handlerMessage = $handlerMessage ?? 'API ERROR: Handler not found.';
    $handlerStatusCode = $handlerStatusCode ?? 0;
  } else {
    include_once $handlerPath;
  }
}
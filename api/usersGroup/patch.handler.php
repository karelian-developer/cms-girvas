<?php

/**
 * CMS GIRVAS (https://www.cms-girvas.ru/)
 * 
 * @link        https://gitflic.ru/project/garbalo/cms-girvas Путь до репозитория системы
 * @copyright   Copyright (c) 2022 - 2024, Andrey Shestakov & Garbalo (https://www.garbalo.com/)
 * @license     https://gitflic.ru/project/garbalo/cms-girvas/LICENSE.md
 */

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

use \core\PHPLibrary\User as User;
use \core\PHPLibrary\UserGroup as UserGroup;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \core\PHPLibrary\SystemCore\Report as CMSReport;

if ($CMSCore->client->isLogged(2)) {
  $clientUser = $CMSCore->client->getUser(2);
  $clientUser->initData(['login','metadata']);
  $clientUserGroup = $clientUser->getGroup();
  $clientUserGroup->initData(['name', 'permissions']);
  
  if ($clientUserGroup->permissionCheck($clientUserGroup::PERMISSION_ADMIN_USERS_GROUPS_MANAGEMENT)) {
    if (isset($_PATCH['user_group_id'])) {
      $usersGroupID = is_numeric($_PATCH['user_group_id']) ? (int) $_PATCH['user_group_id'] : 0;
      $userGroupName = isset($_PATCH['user_group_name']) ? urlencode(htmlentities($_PATCH['user_group_name'])) : '';
      
      if (UserGroup::existsByID($CMSCore, $usersGroupID)) {
        $usersGroup = new UserGroup($CMSCore, $usersGroupID);
        $usersGroup->initData(['name', 'texts', 'permissions']);
        
        // Сохраняем старые значения для сравнения
        $oldValues = [
          'name' => $usersGroup->getName(),
          'title' => $usersGroup->getTitle($CMSCore->locale->getName()),
          'permissions' => $usersGroup->getPermissions(),
        ];
        
        $usersGroupnameCurrent = $usersGroup->getName();

        if (!UserGroup::existsByName($CMSCore, $userGroupName) || $userGroupName === $usersGroupnameCurrent) {
          $usersGroupData = [];
          $changedFields = [];

          $usersGroupPermissions = 0x0000000000000000;
          $usersGroupPermissionsArray = $_PATCH['user_group_permissions'] ?? [];
          
          if (!empty($usersGroupPermissionsArray)) {
            foreach ($usersGroupPermissionsArray as $permission) {
              $usersGroupPermissions = match ($permission) {
                'admin_panel_auth' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_PANEL_AUTH,
                'admin_users_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_USERS_MANAGEMENT,
                'admin_users_groups_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_USERS_GROUPS_MANAGEMENT,
                'admin_users_consents_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_USERS_CONSENTS_MANAGEMENT,
                'admin_users_data_export' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_USERS_DATA_EXPORT,
                'admin_modules_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_MODULES_MANAGEMENT,
                'admin_themes_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_THEMES_MANAGEMENT,
                'admin_settings_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_SETTINGS_MANAGEMENT,
                'admin_feeds_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_FEEDS_MANAGEMENT,
                'admin_forms_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_FORMS_MANAGEMENT,
                'admin_content_blocks_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_CONTENT_BLOCKS_MANAGEMENT,
                'admin_composite_pages_management' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_COMPOSITE_PAGES_MANAGEMENT,
                'admin_viewing_logs' => $usersGroupPermissions | UserGroup::PERMISSION_ADMIN_VIEWING_LOGS,
                'moder_users_ban' => $usersGroupPermissions | UserGroup::PERMISSION_MODER_USERS_BAN,
                'moder_entries_comments_management' => $usersGroupPermissions | UserGroup::PERMISSION_MODER_ENTRIES_COMMENTS_MANAGEMENT,
                'moder_users_warns' => $usersGroupPermissions | UserGroup::PERMISSION_MODER_USERS_WARNS,
                'editor_media_files_management' => $usersGroupPermissions | UserGroup::PERMISSION_EDITOR_MEDIA_FILES_MANAGEMENT,
                'editor_entries_edit' => $usersGroupPermissions | UserGroup::PERMISSION_EDITOR_ENTRIES_EDIT,
                'editor_entries_categories_edit' => $usersGroupPermissions | UserGroup::PERMISSION_EDITOR_ENTRIES_CATEGORIES_EDIT,
                'editor_pages_static_edit' => $usersGroupPermissions | UserGroup::PERMISSION_EDITOR_PAGES_STATIC_EDIT,
                'editor_content_blocks_edit' => $usersGroupPermissions | UserGroup::PERMISSION_EDITOR_CONTENT_BLOCKS_EDIT,
                'editor_composite_pages_edit' => $usersGroupPermissions | UserGroup::PERMISSION_EDITOR_COMPOSITE_PAGES_EDIT,
                'base_entry_comment_create' => $usersGroupPermissions | UserGroup::PERMISSION_BASE_ENTRY_COMMENT_CREATE,
                'base_entry_comment_change' => $usersGroupPermissions | UserGroup::PERMISSION_BASE_ENTRY_COMMENT_CHANGE,
                'base_entry_comment_rate' => $usersGroupPermissions | UserGroup::PERMISSION_BASE_ENTRY_COMMENT_RATE,
              };
            }
          }

          $usersGroupData['permissions'] = $usersGroupPermissions;
          if ($oldValues['permissions'] != $usersGroupPermissions) $changedFields[] = 'permissions';

          $CMSLocalesNames = $CMSCore->getArrayLocalesNames();
          if (count($CMSLocalesNames) > 0) {
            foreach ($CMSLocalesNames as $index => $name) {
              $CMSLocale = new CMSLocale($CMSCore, $name);
              $CMSLocale->setTypeName('handler');
              $CMSLocale->initPathes();
              
              $CMSLocaleName = $CMSLocale->getName();

              $usersGroupTitleInputName = 'user_group_title_' . $CMSLocale->getISO639(2);

              if (!array_key_exists('metadata', $usersGroupData)) $usersGroupData['metadata'] = [];

              if (array_key_exists($usersGroupTitleInputName, $_PATCH)) {
                if (!array_key_exists('texts', $usersGroupData)) $usersGroupData['texts'] = [];
                if (!array_key_exists($CMSLocaleName, $usersGroupData['texts'])) $usersGroupData['texts'][$CMSLocaleName] = [];

                if (array_key_exists($usersGroupTitleInputName, $_PATCH)) {
                  $newTitle = htmlspecialchars(str_replace('\'', '"', $_PATCH[$usersGroupTitleInputName]));
                  $usersGroupData['texts'][$CMSLocaleName]['title'] = $newTitle;
                  if ($oldValues['title'] !== $newTitle) $changedFields[] = 'title';
                }
              }
            }
          }

          if (isset($_PATCH['user_group_name'])) {
            $usersGroupData['name'] = urlencode(htmlentities($_PATCH['user_group_name']));
            if ($oldValues['name'] !== $usersGroupData['name']) $changedFields[] = 'name';
          }

          $usersGroupIsUpdated = $usersGroup->update($usersGroupData);

          if ($usersGroupIsUpdated) {
            // ============================================================
            // ЛОГИРОВАНИЕ ОБНОВЛЕНИЯ ГРУППЫ ПОЛЬЗОВАТЕЛЕЙ (152-ФЗ)
            // ============================================================
            $usersGroup->initData(['name', 'texts']);

            $groupTitles = [];
            $CMSLocalesNames = $CMSCore->getArrayLocalesNames();
            foreach ($CMSLocalesNames as $localeName) {
              $groupTitles[$localeName] = $usersGroup->getTitle($localeName);
            }

            CMSReport::create(
              $CMSCore,
              CMSReport::REPORT_TYPE_ID_AP_USERS_GROUP_EDITED,
              [
                'groupID' => $usersGroupID,
                'groupName' => $usersGroup->getName(),
                'groupTitles' => $groupTitles,
                'updatedByID' => $clientUser->getID(),
                'updatedByLogin' => $clientUser->getLogin(),
                'changedFields' => $changedFields,
                'ip' => $CMSCore->client->getIPAddress()
              ]
            );

            $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_PATCH_DATA_SUCCESS');
            $handlerStatusCode = $handlerStatusCode ?? 1;
          } else {
            $handlerMessage = $handlerMessage ?? 'API ERROR: ' . $CMSCore->locale->getSingleValueByKey('API_ERROR_UNKNOWN');
            $handlerStatusCode = $handlerStatusCode ?? 0;
          }
        } else {
          $handlerMessage = $handlerMessage ?? 'API ERROR: ' .$CMSCore->locale->getSingleValueByKey('API_USERS_GROUP_ERROR_NAME_ALREADY_EXISTS');
          $handlerStatusCode = $handlerStatusCode ?? 0;
        }
      } else {
        $handlerMessage = $handlerMessage ?? 'API ERROR: ' . $CMSCore->locale->getSingleValueByKey('API_USERS_GROUP_ERROR_NOT_FOUND');
        $handlerStatusCode = $handlerStatusCode ?? 0;
      }
    } else {
      $handlerMessage = $handlerMessage ?? 'API ERROR: ' . $CMSCore->locale->getSingleValueByKey('API_ERROR_INVALID_INPUT_DATA_SET');
      $handlerStatusCode = $handlerStatusCode ?? 0;
    }
  } else {
    $handlerMessage = $handlerMessage ?? 'API ERROR: ' . $CMSCore->locale->getSingleValueByKey('API_ERROR_DONT_HAVE_PERMISSIONS');
    $handlerStatusCode = $handlerStatusCode ?? 0;
  }
} else {
  $handlerMessage = $handlerMessage ?? 'API ERROR: ' . $CMSCore->locale->getSingleValueByKey('API_ERROR_AUTHORIZATION');
  $handlerStatusCode = $handlerStatusCode ?? 0;
}
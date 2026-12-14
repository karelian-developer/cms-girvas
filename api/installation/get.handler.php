<?php


/**
 * CMS «ГИРВАС»
 * 
 * Включена в Реестр российского программного обеспечения Минцифры РФ
 * Реестровый номер: №25012 от 27.11.2024
 * 
 * @link        https://gitflic.ru/project/garbalo/cms-girvas Репозиторий продукта
 * @link        https://cms-girvas.ru Сайт продукта
 * 
 * @copyright   Copyright (c) 2021 - 2027, ИП Шестаков А.Р., «Карельский разработчик» (https://карельский-разработчик.рф/)
 * Все права защищены.
 * 
 * @license     https://gitflic.ru/project/garbalo/cms-girvas/LICENSE.md
 * @author      Андрей Шестаков <andrey.shestakov@karelian-developer.ru>
 * 
 * @support     support@karelian-developer.ru
 */

use \core\PHPLibrary\Database\QueryBuilder as DatabaseQueryBuilder;
use \core\PHPLibrary\Database\QueryBuilder\Dialect\Factory as DialectFactory;
use \core\PHPLibrary\Database\IndexType as DatabaseIndexType;
use \core\PHPLibrary\ContentBlock as ContentBlock;
use \core\PHPLibrary\Entry as Entry;
use \core\PHPLibrary\EntryCategory as EntryCategory;
use \core\PHPLibrary\EntriesSample as EntriesSample;
use \core\PHPLibrary\PageStatic as PageStatic;
use \core\PHPLibrary\Form as Form;
use \core\PHPLibrary\SystemCore\Database\Connector as CMSDatabaseConnector;
use \core\PHPLibrary\SystemCore\Configurator as CMSConfigurator;
use \core\PHPLibrary\UserGroup as UserGroup;
use \DOMDocument as DOMDocument;
use \PDOException as PDOException;

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

if (!file_exists(CMS_ROOT_DIRECTORY . '/INSTALLED')) {
  $installationStepIndex = $CMSCore->urlp->getParam('stepIndex');
  $installationStepIndex = $installationStepIndex ?? 1;
  $installationStepIndex = is_numeric($installationStepIndex) ? (int) $installationStepIndex : 1;

  if ($installationStepIndex === 1) {
    $document = new DOMDocument();
    
    $phpExtensionsLoaded = get_loaded_extensions();
    
    $tableData = [
      [$CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_VERSION_LABEL'), '>= 8.2.6', phpversion()],
      [sprintf('%s SimpleXML', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('SimpleXML', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s PDO', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('PDO', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s openssl', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('openssl', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s curl', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('curl', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s dom', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('dom', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s mbstring', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('mbstring', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s json', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('json', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s zip', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('zip', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      [sprintf('%s intl', $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_PHP_MODULE_LABEL')), (in_array('intl', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))]
    ];

    $tableCellsFontColor = [
      '',
      (in_array('SimpleXML', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('PDO', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('openssl', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('curl', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('dom', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('mbstring', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('json', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('zip', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('intl', $phpExtensionsLoaded) ? '#209A20' : '#9A2020')
    ];

    $tableElement = $document->createElement('table');
    $tableElement->setAttribute('class', 'table');
    
    $tableRowHeaderElement = $document->createElement('tr');

    $tableCellsHeadersElements = [];
    $tableCellsHeadersElements[] = $document->createElement('th');
    $tableCellsHeadersElements[] = $document->createElement('th');
    $tableCellsHeadersElements[] = $document->createElement('th');

    foreach ($tableCellsHeadersElements as $element) {
      $element->setAttribute('class', 'table__cell table__cell_header');
      $element->setAttribute('style', 'font-weight: 700;');
    }

    $tableCellsHeadersElements[0]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_NAME_LABEL');
    $tableCellsHeadersElements[1]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_EXPECTATION_LABEL');
    $tableCellsHeadersElements[2]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_FACT_LABEL');

    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[0]);
    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[1]);
    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[2]);

    $tableElement->appendChild($tableRowHeaderElement);

    foreach ($tableData as $dataIndex => $dataArray) {
      $tableRowElement = $document->createElement('tr');

      $tableCellElements = [];
      $tableCellElements[] = $document->createElement('td');
      $tableCellElements[] = $document->createElement('td');
      $tableCellElements[] = $document->createElement('td');

      foreach ($tableCellElements as $index => $element) {
        $element->setAttribute('class', 'table__cell');

        if ($index == 0) {
          $element->setAttribute('style', 'font-weight: 700;');
        }

        if ($index == 1 && $dataIndex > 0) {
          $element->setAttribute('colspan', 2);
        }

        if ($index == 1 && !empty($tableCellsFontColor[$dataIndex])) {
          $element->setAttribute('style', sprintf('color: %s;', $tableCellsFontColor[$dataIndex]));
        }
      }

      foreach ($dataArray as $arrayValueIndex => $arrayValue) {
        $tableCellElements[$arrayValueIndex]->nodeValue = $dataArray[$arrayValueIndex];
        $tableRowElement->appendChild($tableCellElements[$arrayValueIndex]);
      }

      $tableElement->appendChild($tableRowElement);
    }
    
    $document->appendChild($tableElement);

    $handlerOutputData['html'] = $document->saveHTML();

    $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
    $handlerStatusCode = $handlerStatusCode ?? 1;
  }

  if ($installationStepIndex === 2) {
    $document = new DOMDocument();
    
    $tableData = [
      ['./backups/', (file_exists(CMS_ROOT_DIRECTORY . '/backups')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./cache/', (file_exists(CMS_ROOT_DIRECTORY . '/cache')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./locales/', (file_exists(CMS_ROOT_DIRECTORY . '/locales')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./logs/', (file_exists(CMS_ROOT_DIRECTORY . '/logs')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./modules/', (file_exists(CMS_ROOT_DIRECTORY . '/modules')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./themes/', (file_exists(CMS_ROOT_DIRECTORY . '/themes')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./uploads/', (file_exists(CMS_ROOT_DIRECTORY . '/uploads')) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_FOUND_LABEL') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
    ];

    $tableCellsFontColor = [
      (file_exists(CMS_ROOT_DIRECTORY . '/backups') ? '#209A20' : '#9A2020'),
      (file_exists(CMS_ROOT_DIRECTORY . '/cache') ? '#209A20' : '#9A2020'),
      (file_exists(CMS_ROOT_DIRECTORY . '/locales') ? '#209A20' : '#9A2020'),
      (file_exists(CMS_ROOT_DIRECTORY . '/logs') ? '#209A20' : '#9A2020'),
      (file_exists(CMS_ROOT_DIRECTORY . '/modules') ? '#209A20' : '#9A2020'),
      (file_exists(CMS_ROOT_DIRECTORY . '/themes') ? '#209A20' : '#9A2020'),
      (file_exists(CMS_ROOT_DIRECTORY . '/uploads') ? '#209A20' : '#9A2020'),
    ];

    $tableElement = $document->createElement('table');
    $tableElement->setAttribute('class', 'table');
    
    $tableRowHeaderElement = $document->createElement('tr');

    $tableCellsHeadersElements = [];
    $tableCellsHeadersElements[] = $document->createElement('th');
    $tableCellsHeadersElements[] = $document->createElement('th');

    foreach ($tableCellsHeadersElements as $tableCellElement) {
      $tableCellElement->setAttribute('class', 'table__cell table__cell_header');
    }

    $tableCellsHeadersElements[0]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_NAME_LABEL');
    $tableCellsHeadersElements[1]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_FACT_LABEL');

    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[0]);
    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[1]);

    $tableElement->appendChild($tableRowHeaderElement);

    foreach ($tableData as $dataIndex => $dataArray) {
      $tableRowElement = $document->createElement('tr');

      $tableCellElements = [];
      $tableCellElements[] = $document->createElement('td');
      $tableCellElements[] = $document->createElement('td');

      foreach ($tableCellElements as $index => $element) {
        $element->setAttribute('class', 'table__cell');

        if ($index === 1 && !empty($tableCellsFontColor[$dataIndex])) {
          $element->setAttribute('style', sprintf('color: %s;', $tableCellsFontColor[$dataIndex]));
        }
      }

      foreach ($dataArray as $arrayValueIndex => $arrayValue) {
        $tableCellElements[$arrayValueIndex]->nodeValue = $dataArray[$arrayValueIndex];
        $tableRowElement->appendChild($tableCellElements[$arrayValueIndex]);
      }

      $tableElement->appendChild($tableRowElement);
    }
    
    $document->appendChild($tableElement);

    $handlerOutputData['html'] = $document->saveHTML();

    $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
    $handlerStatusCode = $handlerStatusCode ?? 1;
  }

  if ($installationStepIndex === 3) {
    $document = new DOMDocument();

    $tableData = [
      ['./backups/', '770', file_exists(CMS_ROOT_DIRECTORY . '/backups') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/backups')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./cache/', '755', file_exists(CMS_ROOT_DIRECTORY . '/cache') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/cache')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./core/', '755', file_exists(CMS_ROOT_DIRECTORY . '/core') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/core')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./cron/', '770', file_exists(CMS_ROOT_DIRECTORY . '/cron') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/cron')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./locales/', '755', file_exists(CMS_ROOT_DIRECTORY . '/locales') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/locales')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./logs/', '750', file_exists(CMS_ROOT_DIRECTORY . '/logs') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/logs')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./modules/', '755', file_exists(CMS_ROOT_DIRECTORY . '/modules') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/modules')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./themes/', '755', file_exists(CMS_ROOT_DIRECTORY . '/themes') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/themes')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
      ['./uploads/', '755', file_exists(CMS_ROOT_DIRECTORY . '/uploads') ? substr(sprintf('%o', fileperms(CMS_ROOT_DIRECTORY . '/uploads')), -3) : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DIRECTORY_NOT_FOUND_LABEL')],
    ];

    $tableCellsFontColor = [
      !file_exists(CMS_ROOT_DIRECTORY . '/backups') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/backups') & 0777) === 0770 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/cache') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/cache') & 0777) === 0755 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/core') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/core') & 0777) === 0755 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/cron') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/cron') & 0777) === 0770 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/locales') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/locales') & 0777) === 0755 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/logs') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/logs') & 0777) === 0750 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/modules') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/modules') & 0777) === 0755 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/themes') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/themes') & 0777) === 0755 ? '#209A20' : '#9A2020'),
      !file_exists(CMS_ROOT_DIRECTORY . '/uploads') ? '#9A2020' : ((fileperms(CMS_ROOT_DIRECTORY . '/uploads') & 0777) === 0755 ? '#209A20' : '#9A2020'),
    ];

    $tableElement = $document->createElement('table');
    $tableElement->setAttribute('class', 'table');
    
    $tableRowHeaderElement = $document->createElement('tr');

    $tableCellsHeadersElements = [];
    $tableCellsHeadersElements[] = $document->createElement('th');
    $tableCellsHeadersElements[] = $document->createElement('th');
    $tableCellsHeadersElements[] = $document->createElement('th');

    foreach ($tableCellsHeadersElements as $element) {
      $element->setAttribute('class', 'table__cell table__cell_header');
    }

    $tableCellsHeadersElements[0]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_NAME_LABEL');
    $tableCellsHeadersElements[1]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_EXPECTATION_LABEL');
    $tableCellsHeadersElements[2]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_FACT_LABEL');

    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[0]);
    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[1]);
    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[2]);

    $tableElement->appendChild($tableRowHeaderElement);

    foreach ($tableData as $dataIndex => $dataArray) {
      $tableRowElement = $document->createElement('tr');

      $tableCellElements = [];
      $tableCellElements[] = $document->createElement('td');
      $tableCellElements[] = $document->createElement('td');
      $tableCellElements[] = $document->createElement('td');

      foreach ($tableCellElements as $index => $element) {
        $element->setAttribute('class', 'table__cell');

        if ($index === 2 && !empty($tableCellsFontColor[$dataIndex])) {
          $element->setAttribute('style', sprintf('color: %s;', $tableCellsFontColor[$dataIndex]));
        }
      }

      foreach ($dataArray as $arrayValueIndex => $arrayValue) {
        $tableCellElements[$arrayValueIndex]->nodeValue = $dataArray[$arrayValueIndex];
        $tableRowElement->appendChild($tableCellElements[$arrayValueIndex]);
      }

      $tableElement->appendChild($tableRowElement);
    }
    
    $document->appendChild($tableElement);

    $handlerOutputData['html'] = $document->saveHTML();

    $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
    $handlerStatusCode = $handlerStatusCode ?? 1;
  }

  if ($installationStepIndex === 4) {
    $document = new DOMDocument();
    
    $phpExtensionsLoaded = get_loaded_extensions();

    $tableData = [
      ['Cubrid', (in_array('pdo_cubrid', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['FreeTDS / Microsoft SQL Server / Sybase', (in_array('pdo_dblib', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['Firebird', (in_array('pdo_firebird', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['IBM DB2', (in_array('pdo_ibm', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['IBM Informix Dynamic Server', (in_array('pdo_informix', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['MySQL', (in_array('pdo_mysql', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['Oracle Call Interface', (in_array('pdo_ocl', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['ODBC v3 (IBM DB2, unixODBC, win32 ODBC)', (in_array('pdo_odbc', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['PostgreSQL, Postgres Pro', (in_array('pdo_pgsql', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['SQLite 3, SQLite 2', (in_array('pdo_sqlite', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))],
      ['Microsoft SQL Server / SQL Azure', (in_array('pdo_sqlsrv', $phpExtensionsLoaded) ? $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_ENABLED') : $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DISABLED'))]
    ];

    $tableCellsFontColor = [
      (in_array('pdo_cubrid', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_dblib', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_firebird', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_ibm', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_informix', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_mysql', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_ocl', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_odbc', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_pgsql', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_sqlite', $phpExtensionsLoaded) ? '#209A20' : '#9A2020'),
      (in_array('pdo_sqlsrv', $phpExtensionsLoaded) ? '#209A20' : '#9A2020')
    ];

    $tableElement = $document->createElement('table');
    $tableElement->setAttribute('class', 'table');
    
    $tableRowHeaderElement = $document->createElement('tr');

    $tableCellsHeadersElements = [];
    $tableCellsHeadersElements[] = $document->createElement('th');
    $tableCellsHeadersElements[] = $document->createElement('th');

    foreach ($tableCellsHeadersElements as $element) {
      $element->setAttribute('class', 'table__cell table__cell_header');
    }

    $tableCellsHeadersElements[0]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DRIVER_PDO_LABEL');
    $tableCellsHeadersElements[1]->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_DRIVER_PDO_STATUS_LABEL');

    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[0]);
    $tableRowHeaderElement->appendChild($tableCellsHeadersElements[1]);

    $tableElement->appendChild($tableRowHeaderElement);

    foreach ($tableData as $dataIndex => $dataArray) {
      $tableRowElement = $document->createElement('tr');

      $tableCellElements = [];
      $tableCellElements[] = $document->createElement('td');
      $tableCellElements[] = $document->createElement('td');

      foreach ($tableCellElements as $index => $element) {
        $element->setAttribute('class', 'table__cell');

        if ($index === 1 && !empty($tableCellsFontColor[$dataIndex])) {
          $element->setAttribute('style', sprintf('color: %s;', $tableCellsFontColor[$dataIndex]));
        }
      }

      foreach ($dataArray as $arrayValueIndex => $arrayValue) {
        $tableCellElements[$arrayValueIndex]->nodeValue = $dataArray[$arrayValueIndex];
        $tableRowElement->appendChild($tableCellElements[$arrayValueIndex]);
      }

      $tableElement->appendChild($tableRowElement);
    }
    
    $document->appendChild($tableElement);

    $handlerOutputData['html'] = $document->saveHTML();

    $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
    $handlerStatusCode = $handlerStatusCode ?? 1;
  }

  if ($installationStepIndex === 5) {
    $document = new DOMDocument();
    $tipBlockElement = $document->createElement('div');

    $fileCMSConfigurationPath = CMS_ROOT_DIRECTORY . '/' . CMSConfigurator::FILE_PATH;
    if (file_exists($fileCMSConfigurationPath)) {
      unlink($fileCMSConfigurationPath);
    }

    if (!file_exists($fileCMSConfigurationPath)) {
      $domain = isset($_GET['domain']) ? idn_to_ascii(trim($_GET['domain'])) : '';

      $domainAliases = $_GET['domain_aliases'] ?? '';
      $domainAliases = trim($domainAliases);

      $domainAliasesExploaded = explode(',', $domainAliases);
      
      if (count($domainAliasesExploaded) > 0) {
        foreach ($domainAliasesExploaded as $index => $domainAliase) {
          $domainAliase = idn_to_ascii(trim($domainAliase));
          $domainAliasesExploaded[$index] = '\'' . $domainAliase . '\'';
        }
      }

      $domainAliases = implode(', ', $domainAliasesExploaded);
      
      $domainEmail = idn_to_ascii($_GET['domain_email'] ?? '') ?? '';
      $domainСookies = idn_to_ascii($_GET['domain_cookies'] ?? '') ?? '';
      $domainSSLStatus = isset($_GET['domain_ssl_status']) ? 'true' : 'false';
      $databaseDMSName = (isset($_GET['database_dms'])) ? addslashes($_GET['database_dms']) : '';
      $databasePrefix = (isset($_GET['database_prefix'])) ? addslashes($_GET['database_prefix']) : '';
      $databaseScheme = (isset($_GET['database_scheme'])) ? addslashes($_GET['database_scheme']) : '';
      $databaseHost = (isset($_GET['database_host'])) ? addslashes($_GET['database_host']) : '';
      $databaseUser = (isset($_GET['database_user'])) ? addslashes($_GET['database_user']) : '';
      $databasePassword = (isset($_GET['database_pass'])) ? addslashes($_GET['database_pass']) : '';
      $databaseName = (isset($_GET['database_name'])) ? addslashes($_GET['database_name']) : '';
      $databasePort = (isset($_GET['database_port'])) ? addslashes($_GET['database_port']) : '';
      
      $CMSSalt = bin2hex(openssl_random_pseudo_bytes(10));

      $file = fopen($fileCMSConfigurationPath, 'w+');
      fwrite($file, '<?php' . PHP_EOL);
      fwrite($file, PHP_EOL);
      fwrite($file, 'use \core\PHPLibrary\Database\DatabaseManagementSystem as DMS;' . PHP_EOL);
      fwrite($file, PHP_EOL);
      fwrite($file, '$configuration = [' . PHP_EOL);
      fwrite($file, sprintf('  \'domain\' => \'%s\',', $domain) . PHP_EOL);
      fwrite($file, sprintf('  \'domainAliases\' => [%s],', $domainAliases) . PHP_EOL);
      fwrite($file, sprintf('  \'domainEmail\' => \'%s\',', $domainEmail) . PHP_EOL);
      fwrite($file, sprintf('  \'domainCookies\' => \'%s\',', $domainСookies) . PHP_EOL);
      fwrite($file, sprintf('  \'SSLIsEnabled\' => %s,', $domainSSLStatus) . PHP_EOL);
      fwrite($file, '  \'database\' => [' . PHP_EOL);
      fwrite($file, sprintf('    \'dms\' => %s,', $databaseDMSName) . PHP_EOL);
      fwrite($file, sprintf('    \'prefix\' => \'%s\',', $databasePrefix) . PHP_EOL);
      fwrite($file, sprintf('    \'scheme\' => \'%s\',', $databaseScheme) . PHP_EOL);
      fwrite($file, sprintf('    \'host\' => \'%s\',', $databaseHost) . PHP_EOL);
      fwrite($file, sprintf('    \'user\' => \'%s\',', $databaseUser) . PHP_EOL);
      fwrite($file, sprintf('    \'password\' => \'%s\',', $databasePassword) . PHP_EOL);
      fwrite($file, sprintf('    \'name\' => \'%s\',', $databaseName) . PHP_EOL);
      fwrite($file, sprintf('    \'port\' => \'%d\'', $databasePort) . PHP_EOL);
      fwrite($file, '  ],' . PHP_EOL);
      fwrite($file, sprintf('  \'salt\' => \'%s\',', $CMSSalt) . PHP_EOL);
      fwrite($file, '  \'passwordHashingAlgorithm\' => PASSWORD_ARGON2ID,' . PHP_EOL);
      fwrite($file, '  \'sessionExpires\' => 86400,' . PHP_EOL);
      fwrite($file, '  \'sessionAdminExpires\' => 86400,' . PHP_EOL);
      fwrite($file, '  \'SSLCSP\' => [' . PHP_EOL);
      fwrite($file, '    \'default-src \\\'self\\\' *.cms-girvas.ru cms-girvas.ru *.xn--80afbjh2aegfdbd2a2a2a.xn--p1ai xn--80afbjh2aegfdbd2a2a2a.xn--p1ai vk.com vk.ru rutube.ru auth.robokassa.ru mc.yandex.ru\',' . PHP_EOL);
      fwrite($file, '    \'style-src \\\'unsafe-inline\\\' {DOMAIN} {DOMAIN_ALIASES} *.cms-girvas.ru cms-girvas.ru *.xn--80afbjh2aegfdbd2a2a2a.xn--p1ai xn--80afbjh2aegfdbd2a2a2a.xn--p1ai\',' . PHP_EOL);
      fwrite($file, '    \'script-src \\\'unsafe-inline\\\' \\\'unsafe-eval\\\' {DOMAIN} {DOMAIN_ALIASES} *.cms-girvas.ru cms-girvas.ru *.xn--80afbjh2aegfdbd2a2a2a.xn--p1ai xn--80afbjh2aegfdbd2a2a2a.xn--p1ai\',' . PHP_EOL);
      fwrite($file, '    \'script-src-elem \\\'unsafe-inline\\\' \\\'unsafe-eval\\\' {DOMAIN} {DOMAIN_ALIASES} *.cms-girvas.ru cms-girvas.ru *.xn--80afbjh2aegfdbd2a2a2a.xn--p1ai xn--80afbjh2aegfdbd2a2a2a.xn--p1ai auth.robokassa.ru mc.yandex.ru yastatic.net\',' . PHP_EOL);
      fwrite($file, '    \'manifest-src \\\'self\\\' *.cms-girvas.ru cms-girvas.ru *.xn--80afbjh2aegfdbd2a2a2a.xn--p1ai xn--80afbjh2aegfdbd2a2a2a.xn--p1ai\',' . PHP_EOL);
      fwrite($file, '    \'img-src \\\'self\\\' data: *.cms-girvas.ru cms-girvas.ru *.xn--80afbjh2aegfdbd2a2a2a.xn--p1ai xn--80afbjh2aegfdbd2a2a2a.xn--p1ai vk.com vk.ru stats.vk-portal.net yastatic.net\'' . PHP_EOL);
      fwrite($file, '  ],' . PHP_EOL);
      fwrite($file, '  \'SSLPermRedirect\' => false,' . PHP_EOL);
      fwrite($file, '  \'SSLHSTSMaxAge\' => 63072000,' . PHP_EOL);
      fwrite($file, '  \'SSLHSTSIncludeSubdomains\' => false,' . PHP_EOL);
      fwrite($file, '  \'SSLHSTSPreload\' => false,' . PHP_EOL);
      fwrite($file, '  \'notifierKeys\' => [' . PHP_EOL);
      fwrite($file, '    \'telegram\' => \'\',' . PHP_EOL);
      fwrite($file, '    \'max\' => \'\',' . PHP_EOL);
      fwrite($file, '    \'vk\' => \'\',' . PHP_EOL);
      fwrite($file, '    \'ok\' => \'\'' . PHP_EOL);
      fwrite($file, '  ],' . PHP_EOL);
      fwrite($file, '  \'APISecret\' => \'' . md5($domain . $CMSSalt) . '\',' . PHP_EOL);
      fwrite($file, '  \'productKey\' => \'\'' . PHP_EOL);
      fwrite($file, '];' . PHP_EOL);
      fwrite($file, PHP_EOL);
      fclose($file);
      chmod($fileCMSConfigurationPath, 0664);
    }

    if (file_exists($fileCMSConfigurationPath)) {
      $tipBlockElement->setAttribute('class', 'tip tip_green');
      $tipBlockElement->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_CONFIGURATION_FILE_CREATED');
    } else {
      $tipBlockElement->setAttribute('class', 'tip tip_red');
      $tipBlockElement->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_CONFIGURATION_FILE_NOT_CREATED');
    }

    $document->appendChild($tipBlockElement);

    $handlerOutputData['html'] = $document->saveHTML();
    $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
    $handlerStatusCode = $handlerStatusCode ?? 1;
  }

  if ($installationStepIndex === 6) {
    $CMSDatabaseConnector = new CMSDatabaseConnector($CMSCore, $CMSCore->configurator);
    $CMSConfigDatabase = $CMSCore->configurator->get('database');

    $document = new DOMDocument();
    $tipBlockElement = $document->createElement('div');

    $databasePrefix = $CMSConfigDatabase['prefix'];
    $databaseScheme = $CMSConfigDatabase['scheme'];
    $databasePrefix = ($databasePrefix !== '') ? $databasePrefix . '_' : '';
    $databaseScheme = ($databaseScheme !== '') ? $databaseScheme . '.' : '';
    
    try {
      // =======================
      // ТАБЛИЦА КОНФИГУРАЦИЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('configurations');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('value', 'text');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА КОНТЕНТ-БЛОКОВ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('content_blocks');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ЗАПИСЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('entries');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('categoryID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('authorID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА КАТЕГОРИЙ ЗАПИСЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('entries_categories');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('parentID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА КОММЕНТАРИЕВ ЗАПИСЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('entries_comments');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('entryID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('authorID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('content', 'text');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ВЫБОРОК ЗАПИСЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('entries_samples');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ФОРМ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('forms');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('elements', 'json');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ДЛЯ ДАННЫХ С ФОРМ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('forms_data');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('formID', 'integer', 'NOT NULL');
      $queryBuilder->statement->addColumn('data', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА СТАТИЧЕСКИХ СТРАНИЦ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('pages_static');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('authorID', 'bigint');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ВЕРСИЙ СТАТИЧЕСКИХ СТРАНИЦ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('pages_static_versions');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('pageStaticID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('version', 'string:64', 'NOT NULL');
      $queryBuilder->statement->addColumn('locale', 'string:16', 'NOT NULL');
      $queryBuilder->statement->addColumn('texts', 'json', 'NOT NULL');
      $queryBuilder->statement->addColumn('effectiveFrom', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('createdByID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('isCurrent', 'boolean', 'NOT NULL DEFAULT false');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ОТЧЕТОВ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('reports');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('variables', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА АРХИВА ОТЧЕТОВ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('reports_archive');
      $queryBuilder->statement->addColumn('id', 'bigint', 'NOT NULL PRIMARY KEY');
      $queryBuilder->statement->addColumn('variables', 'json');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('archivedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА СОГЛАСИЙ ПОЛЬЗОВАТЕЛЕЙ (152-ФЗ)
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('userID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('formID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('formReportID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('pageStaticID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('documentVersion', 'string:64', 'NOT NULL');
      $queryBuilder->statement->addColumn('locale', 'string:16', 'NOT NULL');
      $queryBuilder->statement->addColumn('ip', 'string:64', 'NOT NULL');
      $queryBuilder->statement->addColumn('userAgent', 'string:512');
      $queryBuilder->statement->addColumn('source', 'string:64', 'NOT NULL DEFAULT \'form\'');
      $queryBuilder->statement->addColumn('consentedAt', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('revokedAt', 'bigint');
      $queryBuilder->statement->addColumn('revokeReason', 'text');
      $queryBuilder->statement->addColumn('revokedByID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ПОЛЬЗОВАТЕЛЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('users');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('login', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('email', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('passwordHash', 'text', 'NOT NULL');
      $queryBuilder->statement->addColumn('securityHash', 'text', 'NOT NULL');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('emailIsSubmitted', 'boolean', 'NOT NULL DEFAULT false');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ГРУПП ПОЛЬЗОВАТЕЛЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('users_groups');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('permissions', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('metadata', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ЗАЯВОК НА ПОДТВЕРЖДЕНИЕ РЕГИСТРАЦИИ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('users_registration_submits');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('userID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('submitToken', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('refusalToken', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА СЕССИЙ ПОЛЬЗОВАТЕЛЕЙ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('users_sessions');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('userID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('token', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('userIP', 'string:64', 'NOT NULL');
      $queryBuilder->statement->addColumn('typeID', 'integer', 'NOT NULL DEFAULT 1');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА ВЕБ-КАНАЛОВ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('web_channels');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('entriesCategoryID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('typeID', 'integer', 'NOT NULL DEFAULT 1');
      $queryBuilder->statement->addColumn('texts', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА МЕТРИКИ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('metrics');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('date', 'integer', 'NOT NULL');
      $queryBuilder->statement->addColumn('data', 'json');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА OAUTH-КЛИЕНТОВ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('oauth_clients');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('clientID', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('clientSecret', 'text', 'NOT NULL');
      $queryBuilder->statement->addColumn('name', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('description', 'text');
      $queryBuilder->statement->addColumn('redirectURI', 'text', 'NOT NULL');
      $queryBuilder->statement->addColumn('grantTypes', 'string:255', 'NOT NULL DEFAULT \'authorization_code refresh_token\'');
      $queryBuilder->statement->addColumn('scopes', 'string:255', 'NOT NULL DEFAULT \'profile email read\'');
      $queryBuilder->statement->addColumn('userID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('isActive', 'boolean', 'NOT NULL DEFAULT true');
      $queryBuilder->statement->addColumn('isVerified', 'boolean', 'NOT NULL DEFAULT false');
      $queryBuilder->statement->addColumn('verifiedAt', 'bigint');
      $queryBuilder->statement->addColumn('verifiedBy', 'bigint');
      $queryBuilder->statement->addColumn('ownerEmail', 'string:255', 'NOT NULL DEFAULT \'\'');
      $queryBuilder->statement->addColumn('maxTokens', 'integer', 'NOT NULL DEFAULT 100');
      $queryBuilder->statement->addColumn('tokenTTL', 'integer', 'NOT NULL DEFAULT 3600');
      $queryBuilder->statement->addColumn('allowedIPs', 'text');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА OAUTH-КОДОВ АВТОРИЗАЦИИ
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('oauth_auth_codes');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('code', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('clientID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('userID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('scopes', 'string:255', 'NOT NULL DEFAULT \'\'');
      $queryBuilder->statement->addColumn('redirectURI', 'text', 'NOT NULL');
      $queryBuilder->statement->addColumn('codeChallenge', 'text');
      $queryBuilder->statement->addColumn('codeChallengeMethod', 'string:16', 'NOT NULL DEFAULT \'S256\'');
      $queryBuilder->statement->addColumn('expiresAt', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('isRevoked', 'boolean', 'NOT NULL DEFAULT false');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();

      // =======================
      // ТАБЛИЦА OAUTH-ТОКЕНОВ ДОСТУПА
      // =======================

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateTable();
      $queryBuilder->statement->setCheckExists(true);
      $queryBuilder->statement->setTableName('oauth_access_tokens');
      $queryBuilder->statement->addColumn('id', 'id', 'PRIMARY KEY');
      $queryBuilder->statement->addColumn('accessToken', 'string:255', 'NOT NULL');
      $queryBuilder->statement->addColumn('refreshToken', 'string:255');
      $queryBuilder->statement->addColumn('clientID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('userID', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('scopes', 'string:255', 'NOT NULL DEFAULT \'\'');
      $queryBuilder->statement->addColumn('expiresAt', 'bigint', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->addColumn('isRevoked', 'boolean', 'NOT NULL DEFAULT false');
      $queryBuilder->statement->addColumn('revokedAt', 'bigint');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'integer', 'NOT NULL DEFAULT 0');
      $queryBuilder->statement->assembly();

      $databaseConnection = $CMSDatabaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      $tipBlockElement->setAttribute('class', 'tip tip_red');
      $tipBlockElement->nodeValue = $exception->getMessage();

      $document->appendChild($tipBlockElement);

      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => [
          'html' => $document->saveHTML()
        ]
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    // =======================
    // СОЗДАНИЕ ИНДЕКСОВ ДЛЯ ОПТИМИЗАЦИИ ПРОИЗВОДИТЕЛЬНОСТИ
    // =======================

    /**
     * Безопасное создание индекса.
     *
     * Логирует ошибку, но не прерывает установку остальных индексов.
     *
     * @param  DatabaseQueryBuilder  $queryBuilder
     * @param  PDO                   $databaseConnection
     * @return bool
     */
    function createIndexSafe(DatabaseQueryBuilder $queryBuilder, \PDO $databaseConnection): bool
    {
      try {
        $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
        return $databaseQuery->execute();
      } catch (PDOException $exception) {
        error_log('Index creation warning: ' . $exception->getMessage());
        error_log('Failed SQL: ' . $queryBuilder->statement->assembled);
        return false;
      }
    }

    try {
      // Индексы для таблицы entries
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_category');
      $queryBuilder->statement->setTableName('entries');
      $queryBuilder->statement->addColumn('categoryID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      $databaseConnection = $CMSDatabaseConnector->database->connection;
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_author');
      $queryBuilder->statement->setTableName('entries');
      $queryBuilder->statement->addColumn('authorID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_created');
      $queryBuilder->statement->setTableName('entries');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'DESC');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_updated');
      $queryBuilder->statement->setTableName('entries');
      $queryBuilder->statement->addColumn('updatedUnixTimestamp');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Уникальный индекс на name записи
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_name_unique');
      $queryBuilder->statement->setTableName('entries');
      $queryBuilder->statement->addColumn('name');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);

      $dialect = DialectFactory::create($CMSConfigDatabase['dms']);
      
      // GIN индекс для JSONB поля texts (только PostgreSQL)
      if ($dialect->supportsIndexType(DatabaseIndexType::GIN)) {
        $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
        $queryBuilder->setStatementCreateIndex();
        $queryBuilder->statement->setIndexName('idx_entries_texts_gin');
        $queryBuilder->statement->setTableName('entries');
        $queryBuilder->statement->setExpression('texts');
        $queryBuilder->statement->setIndexType(DatabaseIndexType::GIN);
        $queryBuilder->statement->setIfNotExists(true);
        $queryBuilder->statement->assembly();
        
        createIndexSafe($queryBuilder, $databaseConnection);
        
        // GIN индекс для JSONB поля metadata
        $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
        $queryBuilder->setStatementCreateIndex();
        $queryBuilder->statement->setIndexName('idx_entries_metadata_gin');
        $queryBuilder->statement->setTableName('entries');
        $queryBuilder->statement->setExpression('metadata');
        $queryBuilder->statement->setIndexType(DatabaseIndexType::GIN);
        $queryBuilder->statement->setIfNotExists(true);
        $queryBuilder->statement->assembly();
        
        createIndexSafe($queryBuilder, $databaseConnection);
        
        // Частичный индекс для опубликованных записей
        $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
        $queryBuilder->setStatementCreateIndex();
        $queryBuilder->statement->setIndexName('idx_entries_published');
        $queryBuilder->statement->setTableName('entries');
        $queryBuilder->statement->addColumn('createdUnixTimestamp', 'DESC');
        $queryBuilder->statement->setWhereCondition("(metadata::jsonb->>'isPublished')::boolean = true");
        $queryBuilder->statement->setIfNotExists(true);
        $queryBuilder->statement->assembly();
        
        createIndexSafe($queryBuilder, $databaseConnection);
      }
      
      // Индексы для таблицы entries_categories
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_categories_parent');
      $queryBuilder->statement->setTableName('entries_categories');
      $queryBuilder->statement->addColumn('parentID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_categories_name_unique');
      $queryBuilder->statement->setTableName('entries_categories');
      $queryBuilder->statement->addColumn('name');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы entries_comments
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_comments_entry');
      $queryBuilder->statement->setTableName('entries_comments');
      $queryBuilder->statement->addColumn('entryID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_comments_author');
      $queryBuilder->statement->setTableName('entries_comments');
      $queryBuilder->statement->addColumn('authorID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_entries_comments_created');
      $queryBuilder->statement->setTableName('entries_comments');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'DESC');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);

      // Индексы для таблицы pages_static
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_pages_static_name_unique');
      $queryBuilder->statement->setTableName('pages_static');
      $queryBuilder->statement->addColumn('name');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_pages_static_author');
      $queryBuilder->statement->setTableName('pages_static');
      $queryBuilder->statement->addColumn('authorID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_pages_static_created');
      $queryBuilder->statement->setTableName('pages_static');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'DESC');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $dialect = DialectFactory::create($CMSConfigDatabase['dms']);
      
      // GIN индекс для JSONB (только PostgreSQL)
      if ($dialect->supportsIndexType(DatabaseIndexType::GIN)) {
        $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
        $queryBuilder->setStatementCreateIndex();
        $queryBuilder->statement->setIndexName('idx_pages_static_texts_gin');
        $queryBuilder->statement->setTableName('pages_static');
        $queryBuilder->statement->setExpression('texts');
        $queryBuilder->statement->setIndexType(DatabaseIndexType::GIN);
        $queryBuilder->statement->setIfNotExists(true);
        $queryBuilder->statement->assembly();
        
        createIndexSafe($queryBuilder, $databaseConnection);
      }

      // Индексы для таблицы pages_static_versions
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_pages_static_versions_unique');
      $queryBuilder->statement->setTableName('pages_static_versions');
      $queryBuilder->statement->addColumn('pageStaticID');
      $queryBuilder->statement->addColumn('version');
      $queryBuilder->statement->addColumn('locale');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_pages_static_versions_current');
      $queryBuilder->statement->setTableName('pages_static_versions');
      $queryBuilder->statement->addColumn('pageStaticID');
      $queryBuilder->statement->addColumn('locale');
      $queryBuilder->statement->addColumn('isCurrent');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $dialect = DialectFactory::create($CMSConfigDatabase['dms']);

      if ($dialect->supportsIndexType(DatabaseIndexType::GIN)) {
        $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
        $queryBuilder->setStatementCreateIndex();
        $queryBuilder->statement->setIndexName('idx_pages_static_versions_texts_gin');
        $queryBuilder->statement->setTableName('pages_static_versions');
        $queryBuilder->statement->setExpression('texts');
        $queryBuilder->statement->setIndexType(DatabaseIndexType::GIN);
        $queryBuilder->statement->setIfNotExists(true);
        $queryBuilder->statement->assembly();

        createIndexSafe($queryBuilder, $databaseConnection);
      }
      
      // Индексы для таблицы users
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_login_unique');
      $queryBuilder->statement->setTableName('users');
      $queryBuilder->statement->addColumn('login');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_email_unique');
      $queryBuilder->statement->setTableName('users');
      $queryBuilder->statement->addColumn('email');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы users_sessions
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_sessions_user');
      $queryBuilder->statement->setTableName('users_sessions');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_sessions_token');
      $queryBuilder->statement->setTableName('users_sessions');
      $queryBuilder->statement->addColumn('token');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы forms_data
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_forms_data_form');
      $queryBuilder->statement->setTableName('forms_data');
      $queryBuilder->statement->addColumn('formID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_forms_data_created');
      $queryBuilder->statement->setTableName('forms_data');
      $queryBuilder->statement->addColumn('createdUnixTimestamp', 'DESC');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы web_channels
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_web_channels_name_unique');
      $queryBuilder->statement->setTableName('web_channels');
      $queryBuilder->statement->addColumn('name');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы metrics
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_metrics_date');
      $queryBuilder->statement->setTableName('metrics');
      $queryBuilder->statement->addColumn('date');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);

      // Индексы для таблицы oauth_clients
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_clients_client_id');
      $queryBuilder->statement->setTableName('oauth_clients');
      $queryBuilder->statement->addColumn('clientID');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_clients_user_id');
      $queryBuilder->statement->setTableName('oauth_clients');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы oauth_auth_codes
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_auth_codes_code');
      $queryBuilder->statement->setTableName('oauth_auth_codes');
      $queryBuilder->statement->addColumn('code');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_auth_codes_client_id');
      $queryBuilder->statement->setTableName('oauth_auth_codes');
      $queryBuilder->statement->addColumn('clientID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_auth_codes_expires_at');
      $queryBuilder->statement->setTableName('oauth_auth_codes');
      $queryBuilder->statement->addColumn('expiresAt');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      // Индексы для таблицы oauth_access_tokens
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_access_tokens_access_token');
      $queryBuilder->statement->setTableName('oauth_access_tokens');
      $queryBuilder->statement->addColumn('accessToken');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_access_tokens_refresh_token');
      $queryBuilder->statement->setTableName('oauth_access_tokens');
      $queryBuilder->statement->addColumn('refreshToken');
      $queryBuilder->statement->setUnique(true);
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_access_tokens_user_id');
      $queryBuilder->statement->setTableName('oauth_access_tokens');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);
      
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_oauth_access_tokens_client_id');
      $queryBuilder->statement->setTableName('oauth_access_tokens');
      $queryBuilder->statement->addColumn('clientID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);

      // Индекс для ротации отчётов
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_reports_created');
      $queryBuilder->statement->setTableName('reports');
      $queryBuilder->statement->addColumn('createdUnixTimestamp');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      // Индексы для users_consents
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_consents_user');
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->addColumn('pageStaticID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_consents_recent');
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->addColumn('pageStaticID');
      $queryBuilder->statement->addColumn('consentedAt');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_consents_active');
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->setWhereCondition('"revokedAt" IS NULL');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();
      
      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_consents_document');
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('pageStaticID');
      $queryBuilder->statement->addColumn('documentVersion');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_consents_form');
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('formID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_consents_revoked_by');
      $queryBuilder->statement->setTableName('users_consents');
      $queryBuilder->statement->addColumn('revokedByID');
      $queryBuilder->statement->setWhereCondition('"revokedByID" > 0');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      // Индексы для users_registration_submits
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_registration_submits_user');
      $queryBuilder->statement->setTableName('users_registration_submits');
      $queryBuilder->statement->addColumn('userID');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_registration_submits_submit_token');
      $queryBuilder->statement->setTableName('users_registration_submits');
      $queryBuilder->statement->addColumn('submitToken');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);

      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementCreateIndex();
      $queryBuilder->statement->setIndexName('idx_users_registration_submits_refusal_token');
      $queryBuilder->statement->setTableName('users_registration_submits');
      $queryBuilder->statement->addColumn('refusalToken');
      $queryBuilder->statement->setIfNotExists(true);
      $queryBuilder->statement->assembly();

      createIndexSafe($queryBuilder, $databaseConnection);
      
    } catch (PDOException $exception) {
      error_log('Index creation warning: ' . $exception->getMessage());
    }

    // =======================
    // ПЕРВИЧНОЕ НАПОЛНЕНИЕ БАЗЫ ДАННЫХ
    // =======================

    $CMSCore->databaseConnector = new CMSDatabaseConnector($CMSCore, $CMSCore->configurator);

    $firstEntriesCategoryTexts = [
      'en_US' => [
        'title' => 'News',
        'description' => 'All news'
      ],
      'ru_RU' => [
        'title' => 'Новости',
        'description' => 'Все новости'
      ]
    ];

    $secondEntriesCategoryTexts = [
      'en_US' => [
        'title' => 'Articles',
        'description' => 'All articles'
      ],
      'ru_RU' => [
        'title' => 'Статьи',
        'description' => 'Все статьи'
      ]
    ];

    $firstEntriesCategory = EntryCategory::create($CMSCore, 'news', 0, $firstEntriesCategoryTexts);
    $secondEntriesCategory = EntryCategory::create($CMSCore, 'articles', 0, $secondEntriesCategoryTexts);

    $firstEntriesCategory->update(['metadata' => ['isShowedOnIndexPage' => true]]);
    $secondEntriesCategory->update(['metadata' => ['isShowedOnIndexPage' => true]]);

    $firstEntryTexts = [
      'en_US' => [
        'title' => 'Hello, World!',
        'description' => 'Welcome to the GIRVAS Content Management System!',
        'content' => "Welcome to the GIRVAS Content Management System! This is a simple example of an entry on your website that does not contain anything important, but we would like to tell you a little about the system and the developer company. In the future, you can delete or change this entry, or just keep it as a keepsake!\r\n\r\n## Briefly about the system\r\nContent management system \"GIRVAS\" is a technically complex software, but easy to use, through which you can manage content on a website, as well as change its appearance using templates or expand functionality using a modular system. On our YouTube channel we have collected several examples demonstrating the functionality of the CMS \"GIRVAS\".\r\n\r\n## First release of the system\r\nThe control system is currently undergoing the first stage of its post-release review, so we need to collect feedback on its performance. If something does not work or does not work as it should, then feel free to report it via one of the contacts: https://карельский-разработчик.рф/page/contacts.",
        'keywords' => ['cms girvas', 'Content Management System GIRVAS']
      ],
      'ru_RU' => [
        'title' => 'Привет, Мир!',
        'description' => 'Добро пожаловать в Систему управления содержимым «ГИРВАС»!',
        'content' => "Добро пожаловать в Систему управления содержимым «ГИРВАС»! Это простой пример записи на Вашем сайте, которая не несет в себе ничего важного, однако хотели бы немного рассказать о системе и компании-разработчике. В дальнейшем Вы сможете удалить или изменить эту запись, или же просто оставить себе на память!\r\n\r\n## Кратко о системе\r\nСистема управления содержимым «ГИРВАС» представляет собой сложное в техническом плане программное обеспечение, но легкое в плане использования, через которое Вы можете управлять содержимым на веб-сайте, а также изменять его внешний вид при помощи шаблонов или расширять функционал при помощи модульной системы. На нашем YouTube-канале мы собрали несколько примеров с демонстрацией функционала СУС «ГИРВАС»\r\n\r\n## Первый выпуск системы\r\nСейчас система управления проходит первый этап своей проверки после выпуска, поэтому нам необходимо собирать обратную связь по ее работе. Если что-то будет не работать или работать не так как надо, то смело сообщайте по одному из контактов: https://карельский-разработчик.рф/page/contacts.",
        'keywords' => ['CMS «ГИРВАС»', 'Система управления содержимым «ГИРВАС»']
      ]
    ];

    $firstEntry = Entry::create($CMSCore, 'hello-world', 1, 1, $firstEntryTexts);
    $firstEntry->update(['metadata' => ['isPublished' => true]]);
    $firstEntry->update(['metadata' => ['previewURL' => '/uploads/media/example.webp']]);
    
    $pageFeedbackTexts = [
      'en_US' => [
        'title' => 'Feedback',
        'SEOTitle' => 'Feedback Form',
        'description' => 'This form is intended for sending official inquiries',
        'SEODescription' => 'This form is intended for sending official inquiries, requests, and suggestions through the website',
        'content' => "This form is intended for sending official inquiries, requests, and suggestions. Completing all fields marked with an \"*\" is mandatory. The information provided is used exclusively for responding to the request and is not shared with third parties. The response will be sent to the specified email address within the timeframe established by the organization's internal regulations.\r\n\r\n{FORM_FEEDBACK}",
        'keywords' => ['feedback', 'feedback form']
      ],
      'ru_RU' => [
        'title' => 'Обратная связь',
        'SEOTitle' => 'Форма обратной связи',
        'description' => 'Форма предназначена для направления официальных обращений',
        'SEODescription' => 'Форма предназначена для направления официальных обращений через сайт',
        'content' => "Настоящая форма предназначена для направления официальных обращений, запросов и предложений. Заполнение всех полей, отмеченных знаком «*», является обязательным. Указанные данные используются исключительно для ответа по существу обращения и не передаются третьим лицам. Ответ направляется на указанный электронный адрес в срок, установленный внутренними регламентами организации.\r\n\r\n{FORM_FEEDBACK}",
        'keywords' => ['обратная связь', 'форма обратной связи']
      ]
    ];

    $pageFeedback = PageStatic::create($CMSCore, 'feedback', 1, $pageFeedbackTexts);
    $pageFeedback->update(['metadata' => ['isPublished' => true]]);
    $pageFeedback->update(['metadata' => ['previewURL' => '/uploads/media/example.webp']]);
    
    $pageDocumentPrivacyPolicyTexts = [
      'en_US' => [
        'title' => 'Privacy Policy',
        'SEOTitle' => 'Website Privacy Policy',
        'description' => 'Privacy Policy Document',
        'SEODescription' => 'Website Privacy Policy Document',
        'content' => 'Place your privacy policy text here.',
        'keywords' => ['privacy policy', 'personal data processing', '152-FZ', 'personal data protection']
      ],
      'ru_RU' => [
        'title' => 'Политика конфиденциальности',
        'SEOTitle' => 'Политика конфиденциальности сайта',
        'description' => 'Документ политики конфиденциальности',
        'SEODescription' => 'Документ политики конфиденциальности сайта',
        'content' => 'Разместите здесь текст политики конфиденциальности.',
        'keywords' => ['политика конфиденциальности', 'обработка персональных данных', '152-ФЗ', 'защита персональных данных']
      ]
    ];

    $pageDocumentPrivacyPolicy = PageStatic::create($CMSCore, 'document--privacy-policy', 1, $pageDocumentPrivacyPolicyTexts);
    $pageDocumentPrivacyPolicy->update(['metadata' => ['isPublished' => true]]);
    $pageDocumentPrivacyPolicy->update(['metadata' => ['previewURL' => '/uploads/media/example.webp']]);
    
    $pageDocumentTermsOfUseTexts = [
      'en_US' => [
        'title' => 'User Agreement',
        'SEOTitle' => 'Website User Agreement',
        'description' => 'User Agreement Document',
        'SEODescription' => 'Website User Agreement Document',
        'content' => 'Place the text of the user agreement here.',
        'keywords' => ['user agreement', 'terms of use', 'website rules', 'license agreement']
      ],
      'ru_RU' => [
        'title' => 'Пользовательское соглашение',
        'SEOTitle' => 'Пользовательское соглашение сайта',
        'description' => 'Документ пользовательского соглашения',
        'SEODescription' => 'Документ пользовательского соглашения сайта',
        'content' => 'Разместите здесь текст пользовательского соглашения.',
        'keywords' => ['пользовательское соглашение', 'условия использования сайта', 'правила сайта', 'лицензионное соглашение']
      ]
    ];

    $pageDocumentTermsOfUse = PageStatic::create($CMSCore, 'document--terms-of-use', 1, $pageDocumentTermsOfUseTexts);
    $pageDocumentTermsOfUse->update(['metadata' => ['isPublished' => true]]);
    $pageDocumentTermsOfUse->update(['metadata' => ['previewURL' => '/uploads/media/example.webp']]);
    
    $pageDocumentUsingCookiesFilesTexts = [
      'en_US' => [
        'title' => 'Cookie Notice',
        'SEOTitle' => 'Cookie Usage on the Website',
        'description' => 'Cookie Policy on the Website',
        'SEODescription' => 'Cookie Policy Document on the Website',
        'content' => 'Place your cookie policy here.',
        'keywords' => ['cookies', 'cookie usage', 'cookie management', 'cookie policy', 'personal data']
      ],
      'ru_RU' => [
        'title' => 'Уведомление об использовании файлов куки (cookie)',
        'SEOTitle' => 'Использование файлов cookie на сайте',
        'description' => 'Политика использования файлов cookie на сайте',
        'SEODescription' => 'Документ политики использования файлов cookie на сайте',
        'content' => 'Разместите здесь текст своей политики использования файлов cookie на сайте.',
        'keywords' => ['файлы cookie', 'использование куки', 'управление cookie', 'политика cookie', 'персональные данные']
      ]
    ];

    $pageDocumentUsingCookiesFiles = PageStatic::create($CMSCore, 'document--using-cookies-files', 1, $pageDocumentUsingCookiesFilesTexts);
    $pageDocumentUsingCookiesFiles->update(['metadata' => ['isPublished' => true]]);
    $pageDocumentUsingCookiesFiles->update(['metadata' => ['previewURL' => '/uploads/media/example.webp']]);
    
    $pageAboutTexts = [
      'en_US' => [
        'title' => 'About us',
        'SEOTitle' => 'About the project',
        'description' => 'Description of the project and its team.',
        'SEODescription' => 'Full description of the project and its team.',
        'content' => 'Tell us about your website, project, yourself, or your company here.',
        'keywords' => ['about us']
      ],
      'ru_RU' => [
        'title' => 'О нас',
        'SEOTitle' => 'О проекте',
        'description' => 'Описание проекта и его команды.',
        'SEODescription' => 'Полное описание проекта и его команды.',
        'content' => 'Расскажите здесь о своем сайте, проекте, о себе или своей компании.',
        'keywords' => ['о нас']
      ]
    ];

    $pageAbout = PageStatic::create($CMSCore, 'about', 1, $pageAboutTexts);
    $pageAbout->update(['metadata' => ['isPublished' => true]]);
    $pageAbout->update(['metadata' => ['previewURL' => '/uploads/media/example.webp']]);

    $sampleLastNewsTexts = [
      'en_US' => [
        'title' => 'Last news',
        'description' => 'Last news on site'
      ],
      'ru_RU' => [
        'title' => 'Последние новости',
        'description' => 'Последние новости на сайте'
      ]
    ];

    $sampleIndexEntriesTexts = [
      'en_US' => [
        'title' => 'Index entries',
        'description' => 'Last entries for index page'
      ],
      'ru_RU' => [
        'title' => 'Записи стартовой страницы',
        'description' => 'Последние записи для стартовой страницы'
      ]
    ];

    $sampleLastNews = EntriesSample::create($CMSCore, 'last-news', $sampleLastNewsTexts, [
      'limitCount' => 6,
      'sortTypeID' => 2,
      'categoriesIDs' => [1]
    ]);

    $sampleIndexEntries = EntriesSample::create($CMSCore, 'index-entries', $sampleIndexEntriesTexts, [
      'limitCount' => 8,
      'sortTypeID' => 2,
      'categoriesIDs' => [1, 2]
    ]);

    $usersGroupAdministratorTexts = [
      'en_US' => ['title' => 'Administrator'],
      'ru_RU' => ['title' => 'Администратор']
    ];

    $usersGroupModeratorTexts = [
      'en_US' => ['title' => 'Moderator'],
      'ru_RU' => ['title' => 'Модератор']
    ];

    $usersGroupEditorTexts = [
      'en_US' => ['title' => 'Editor'],
      'ru_RU' => ['title' => 'Редактор']
    ];

    $usersGroupUserTexts = [
      'en_US' => ['title' => 'User'],
      'ru_RU' => ['title' => 'Пользователь']
    ];

    $usersGroupAdministrator = UserGroup::create($CMSCore, 'admin', $usersGroupAdministratorTexts, 16515071);
    $usersGroupModerator = UserGroup::create($CMSCore, 'moder', $usersGroupModeratorTexts, 115587);
    $usersGroupEditor = UserGroup::create($CMSCore, 'editor', $usersGroupEditorTexts, 3406849);
    $usersGroupUser = UserGroup::create($CMSCore, 'user', $usersGroupUserTexts, 114688);
    
    $formFeedbackTexts = [
      'en_US' => [
        'title' => 'Feedback',
        'description' => 'Feedback Form',
      ],
      'ru_RU' => [
        'title' => 'Обратная связь',
        'description' => 'Форма обратной связи',
      ]
    ];

    $formFeedbackElements = [
      0 => [
        'name' => 'message_theme',
        'type' => 'text',
        'texts' => [
          'en_US' => [
            'title' => 'Subject of your message',
            'description' => 'Enter the title of your message',
            'placeholder' => 'Subject of your message'
          ],
          'ru_RU' => [
            'title' => 'Тема обращения',
            'description' => 'Укажите заголовок Вашего письма',
            'placeholder' => 'Тема Вашего обращения'
          ]
        ],
        'number' => 1,
        'required' => true,
        'sequenceNumber' => '3'
      ],
      1 => [
        'name' => 'message_content',
        'type' => 'textarea',
        'texts' => [
          'en_US' => [
            'title' => 'Contents of your request',
            'description' => 'Describe in detail the essence of your request',
            'placeholder' => 'The essence of your request'
          ],
          'ru_RU' => [
            'title' => 'Содержимое обращения',
            'description' => 'Опишите подробно суть Вашего обращения',
            'placeholder' => 'Суть Вашего обращения'
          ]
        ],
        'number' => 2,
        'required' => true,
        'sequenceNumber' => '4'
      ],
      2 => [
        'name' => 'message_author_name',
        'type' => 'text',
        'texts' => [
          'en_US' => [
            'title' => 'Your name',
            'description' => 'Please provide your full last name, first name, and patronymic (if applicable).',
            'placeholder' => 'Ivanov Ivan Ivanovich'
          ],
          'ru_RU' => [
            'title' => 'Ваше имя',
            'description' => 'Укажите полностью свою фамилию, имя и отчество (при наличии).',
            'placeholder' => 'Иванов Иван Иванович'
          ]
        ],
        'number' => 3,
        'required' => true,
        'sequenceNumber' => '1'
      ],
      3 => [
        'name' => 'message_author_email',
        'type' => 'email',
        'texts' => [
          'en_US' => [
            'title' => 'Your Email',
            'description' => 'Please provide your current email address so we can contact you.',
            'placeholder' => 'example@mail.ru'
          ],
          'ru_RU' => [
            'title' => 'Ваш E-Mail',
            'description' => 'Укажите Ваш настоящий адрес электронной почты (E-Mail), чтобы с Вами могли связаться.',
            'placeholder' => 'example@mail.ru'
          ]
        ],
        'number' => 4,
        'required' => true,
        'sequenceNumber' => '2'
      ],
      4 => [
        'name' => 'client_personal_data',
        'type' => 'checkbox',
        'texts' => [
          'en_US' => [
            'title' => 'Consent to Processing',
            'description' => "I consent to the processing of my personal data in accordance with the <a href=\"/page/document--privacy-policy\" target=\"_blank\">Privacy Policy</a> and accept the <a href=\"/page/document--terms-of-use\" target=\"_blank\">User Agreement</a>.",
            'placeholder' => ''
          ],
          'ru_RU' => [
            'title' => 'Согласие на обработку',
            'description' => "Я даю свое согласие на обработку моих персональных данных в соответствии с <a href=\"/page/document--privacy-policy\" target=\"_blank\">Политикой конфиденциальности</a> и принимаю <a href=\"/page/document--terms-of-use\" target=\"_blank\">Пользовательское соглашение</a>.",
            'placeholder' => ''
          ]
        ],
        'number' => 5,
        'required' => true,
        'sequenceNumber' => '5'
      ],
      5 => [
        'name' => 'submit',
        'type' => 'submit',
        'texts' => [
          'en_US' => [
            'title' => 'Submit',
            'description' => '',
            'placeholder' => ''
          ],
          'ru_RU' => [
            'title' => 'Отправить',
            'description' => '',
            'placeholder' => ''
          ]
        ],
        'number' => 6,
        'required' => true,
        'sequenceNumber' => '6'
      ]
    ];

    $formFeedbackMetadata = [
      'action' => '/handler/form/feedback',
      'methodID' => '2'
    ];

    $formFeedback = Form::create($CMSCore, 'feedback', $formFeedbackTexts, $formFeedbackElements, $formFeedbackMetadata);

    $demoBlockTexts = [
      'en_US' => [
        'title' => 'Demo Block',
        'description' => 'About CMS GIRVAS',
        'content' => "CMS **GIRVAS** is a free, open-source content management system developed in the Republic of Karelia, Russia. It is listed in the Russian Software Registry (No. 25012, November 27, 2024).\r\n\r\nBuilt on **PHP 8.2+** with support for **PostgreSQL** and **MySQL**, GIRVAS offers:\r\n\r\n- Multilingual content support\r\n- Markdown parsing (NadvoParse)\r\n- Modular architecture\r\n- Built-in analytics\r\n\r\n> This block can be edited in the admin panel: **Content > Content Blocks**."
      ],
      'ru_RU' => [
        'title' => 'Демонстрационный блок',
        'description' => 'О системе CMS «ГИРВАС»',
        'content' => "**CMS «ГИРВАС»** — это бесплатная система управления содержимым с открытым исходным кодом, разработанная в Республике Карелия. Внесена в Реестр российского ПО (запись №25012 от 27.11.2024).\r\n\r\nРаботает на **PHP 8.2+** с поддержкой **PostgreSQL** и **MySQL**. Основные возможности:\r\n\r\n- Мультиязычный контент\r\n- Поддержка разметки Markdown (NadvoParse)\r\n- Модульная архитектура\r\n- Встроенная аналитика\r\n\r\n> Этот блок можно отредактировать в административной панели: **Контент > Контент-блоки**."
      ]
    ];

    $demoBlockMetadata = [
      'typeID' => 4,
      'sectionIntegrationName' => 'rightSidebar'
    ];

    $demoBlock = ContentBlock::create($CMSCore, 'demo', $demoBlockTexts, $demoBlockMetadata);

    $lastNewsBlockTexts = [
      'en_US' => [
        'title' => 'Latest News',
        'description' => 'Latest news from the site',
        'content' => "{ENTRIES_SAMPLE_LAST_NEWS}"
      ],
      'ru_RU' => [
        'title' => 'Последние новости',
        'description' => 'Последние новости на сайте',
        'content' => "{ENTRIES_SAMPLE_LAST_NEWS}"
      ]
    ];

    $lastNewsBlockMetadata = [
      'typeID' => 1,
      'sectionIntegrationName' => 'rightSidebar',
      'URLRule' => '#^/$#u'
    ];

    $lastNewsBlock = ContentBlock::create($CMSCore, 'lastNews', $lastNewsBlockTexts, $lastNewsBlockMetadata);
    
    $CMSCore->configurator->insertDatabaseEntryValue('base_template', 'default');
    $CMSCore->configurator->insertDatabaseEntryValue('base_site_title', 'CMS «ГИРВАС»');
    $CMSCore->configurator->insertDatabaseEntryValue('base_engineering_works_status', 'off');
    $CMSCore->configurator->insertDatabaseEntryValue('base_engineering_works_text', '');
    $CMSCore->configurator->insertDatabaseEntryValue('seo_site_description', 'CMS GIRVAS - a multidisciplinary free contents control system from the Karelian Developer company.');
    $CMSCore->configurator->insertDatabaseEntryValue('seo_site_keywords', '["CMS GIRVAS","Free Content Management System","Free CMS","Karelian Developer"]');
    $CMSCore->configurator->insertDatabaseEntryValue('base_site_title', 'CMS GIRVAS');
    
    // ============================================================
    // Предустановка smtp_email_texts (ru_RU / en_US)
    // Ключи локалей — как есть; ключи внутри локали — camelCase.
    // ============================================================
    $defaultSmtpEmailTexts = [
      'ru_RU' => [
        'registrationTitle'     => 'Подтверждение регистрации',
        'registrationContent'   => "Здравствуйте, {LOGIN}!\n\nДля подтверждения регистрации на сайте {SITE_TITLE} перейдите по ссылке:\n\n{SUBMIT_URL}\n\nЕсли вы не регистрировались — проигнорируйте это письмо или откажитесь от регистрации:\n\n{REFUSAL_URL}",
        'registrationCopyright' => '© {YEAR} {SITE_TITLE}',

        'passwordResetTitle'     => 'Сброс пароля',
        'passwordResetContent'   => "Здравствуйте, {LOGIN}!\n\nДля сброса пароля перейдите по ссылке:\n\n{RESET_URL}\n\nЕсли вы не запрашивали сброс — проигнорируйте это письмо.",
        'passwordResetCopyright' => '© {YEAR} {SITE_TITLE}',
        
        'passwordResetedTitle'     => 'Новый пароль на сайте {SITE_TITLE}',
        'passwordResetedContent'   => "Здравствуйте, {LOGIN}!\n\nВаш пароль на сайте [{SITE_TITLE}]({SITE_URL}) был сброшен.\n\nНовый пароль: **{NEW_PASSWORD}**\n\nРекомендуем сразу сменить его в личном кабинете на более надёжный.\n\nЕсли вы не запрашивали сброс пароля, свяжитесь с администрацией сайта.\n\nС уважением,\nкоманда {SITE_TITLE}",
        'passwordResetedCopyright' => '© {YEAR} {SITE_TITLE}. Все права защищены.',

        'testTitle'     => 'Тестовое письмо',
        'testContent'   => "Это тестовое письмо, отправленное с сайта {SITE_URL}.\n\nЕсли вы его получили — настройки SMTP работают корректно.",
        'testCopyright' => '© {YEAR} {SITE_TITLE}',
      ],
      'en_US' => [
        'registrationTitle'     => 'Registration confirmation',
        'registrationContent'   => "Hello, {LOGIN}!\n\nTo confirm your registration on {SITE_TITLE}, follow the link:\n\n{SUBMIT_URL}\n\nIf you didn't register — ignore this email or refuse registration:\n\n{REFUSAL_URL}",
        'registrationCopyright' => '© {YEAR} {SITE_TITLE}',

        'passwordResetTitle'     => 'Password reset',
        'passwordResetContent'   => "Hello, {LOGIN}!\n\nTo reset your password, follow the link:\n\n{RESET_URL}\n\nIf you didn't request a reset — ignore this email.",
        'passwordResetCopyright' => '© {YEAR} {SITE_TITLE}',

        'passwordResetedTitle'     => 'New password on {SITE_TITLE}',
        'passwordResetedContent'   => "Hello, {LOGIN}!\n\nYour password on [{SITE_TITLE}]({SITE_URL}) has been reset.\n\nNew password: **{NEW_PASSWORD}**\n\nWe recommend changing it in your profile to a more secure one.\n\nIf you did not request a password reset, please contact the site administration.\n\nBest regards,\nthe {SITE_TITLE} team",
        'passwordResetedCopyright' => '© {YEAR} {SITE_TITLE}. All rights reserved.',

        'testTitle'     => 'Test email',
        'testContent'   => "This is a test email sent from {SITE_URL}.\n\nIf you received it — SMTP settings work correctly.",
        'testCopyright' => '© {YEAR} {SITE_TITLE}',
      ],
    ];

    if (!$CMSCore->configurator->existsDatabaseEntryValue('smtp_email_texts')) {
      $CMSCore->configurator->insertDatabaseEntryValue(
        'smtp_email_texts',
        json_encode($defaultSmtpEmailTexts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
      );
    }
    
    $tipBlockElement->setAttribute('class', 'tip tip_green');
    $tipBlockElement->nodeValue = $CMSCore->locale->getSingleValueByKey('API_INSTALLATION_TABLES_GENERATED');

    $document->appendChild($tipBlockElement);

    $handlerOutputData['html'] = $document->saveHTML();
    $handlerMessage = $handlerMessage ?? $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
    $handlerStatusCode = $handlerStatusCode ?? 1;
  }
}
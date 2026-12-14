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

namespace core\PHPLibrary;

use \core\PHPLibrary\Database\DatabaseManagementSystem as EnumDatabaseManagementSystem;
use \core\PHPLibrary\Database\QueryBuilder as DatabaseQueryBuilder;
use \PDO as PDO;
use \PDOException as PDOException;
use \InvalidArgumentException as InvalidArgumentException;

/**
 * База данных
 */
final class Database
{
  public const SQL_LIBRARY_PATH = 'core/SQLLibrary';

  private string $name;
  private string $user;
  private string $password;
  private string $host;
  private int $port;
  private EnumDatabaseManagementSystem $managementSystem;
  private DatabaseQueryBuilder $queryBuilder;
  public ?PDO $connection = null;


  /**
   * __construct
   *
   * @return void
   */
  public function __construct(EnumDatabaseManagementSystem $managementSystem)
  {
    $this->setDatabaseManagementSystem($managementSystem);
  }
  
  /**
   * Назначение наименования расширения SQL для работы с базой данных
   *
   * @param  mixed $system
   * @return void
   */
  private function setDatabaseManagementSystem(EnumDatabaseManagementSystem $system)
  {
    $this->managementSystem = $system;
  }
  
  /**
   * Получение наименования расширения SQL для работы с базой данных
   *
   * @return EnumDatabaseManagementSystem
   */
  private function getDatabaseManagementSystem() : EnumDatabaseManagementSystem
  {
    return $this->managementSystem;
  }
  
  /**
   * Назначить имя базы данных
   *
   * @param  mixed $value
   * @return void
   */
  public function setDatabaseName(string $value) : void
  {
    $this->name = $value;
  }
  
  /**
   * Назначить имя пользователя базы данных
   *
   * @param  mixed $value
   * @return void
   */
  public function setDatabaseUser(string $value) : void
  {
    $this->user = $value;
  }
  
  /**
   * Назначить пароль доступа к базе данных
   *
   * @param  mixed $value
   * @return void
   */
  public function setDatabasePassword(string $value) : void
  {
    $this->password = $value;
  }
  
  /**
   * Назначить хост базы данных
   *
   * @param  mixed $value
   * @return void
   */
  public function setDatabaseHost(string $value) : void
  {
    $this->host = $value;
  }
  
  /**
   * Назначить порт базы данных
   *
   * @param  int $value
   * @return void
   */
  public function setDatabasePort(int $value) : void
  {
    $this->port = $value;
  }
  
  /**
   * Получить имя базы данных
   *
   * @return string
   */
  private function getDatabaseName() : string
  {
    return $this->name;
  }
  
  /**
   * Получить имя пользователя базы данных
   *
   * @return string
   */
  private function getDatabaseUser() : string
  {
    return $this->user;
  }
  
  /**
   * Получить пароль базы данных
   *
   * @return string
   */
  private function getDatabasePassword() : string
  {
    return $this->password;
  }
  
  /**
   * Получить хост базы данных
   *
   * @return string
   */
  private function getDatabaseHost() : string
  {
    return $this->host;
  }
  
  /**
   * Получить порт базы данных
   *
   * @return string
   */
  private function getDatabasePort() : int
  {
    return $this->port;
  }

  /**
   * Подключиться к базе данных
   * 
   * @param bool $errorIsJSON
   * 
   * @return void
   */
  public function connect(bool $errorIsJSON = false) : void
  {
    $name = $this->getDatabaseName();
    $user = $this->getDatabaseUser();
    $password = $this->getDatabasePassword();
    $host = $this->getDatabaseHost();
    $port = $this->getDatabasePort();
    
    $managementSystem = $this->getDatabaseManagementSystem();
    
    switch ($managementSystem->value) {
      case 'mysql': 
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4"; 
        break;
      case 'pgsql': 
        $dsn = "pgsql:host={$host};port={$port};dbname={$name}"; 
        break;
      default: 
        throw new InvalidArgumentException("Неподдерживаемая СУБД: {$managementSystem->value}");
    }

    try {
      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // Использование нативных подготовленных запросов для безопасности
      ];
      
      $this->connection = new PDO($dsn, $user, $password, $options);
      
    } catch (PDOException $exception) {
      // Логирование реальной ошибки для администратора системы
      error_log("GIRVAS DB Error: " . $exception->getMessage());

      if (!$errorIsJSON) {
        // Безопасное сообщение для конечного пользователя
        die("Ошибка подключения к базе данных. Пожалуйста, обратитесь к администратору сайта.");
      } else {
        // Безопасный JSON ответ для API
        die(json_encode([
          'message' => 'Ошибка подключения к БД',
          'statusCode' => 500,
          'outputData' => [
            'html' => 'Service Unavailable'
          ]
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
      }
    }
  }

  /**
   * Подключиться к базе данных в тестовом режиме
   * 
   * @return bool
   */
  public function connectTest() : bool
  {
    $name = $this->getDatabaseName();
    $user = $this->getDatabaseUser();
    $password = $this->getDatabasePassword();
    $host = $this->getDatabaseHost();
    $port = $this->getDatabasePort();

    $managementSystem = $this->getDatabaseManagementSystem();
    
    switch ($managementSystem->value) {
      case 'mysql': 
        $dsn = "mysql:host={$host};port={$port};dbname={$name}"; 
        break;
      case 'pgsql': 
        $dsn = "pgsql:host={$host};port={$port};dbname={$name}"; 
        break;
      default: 
        return false;
    }

    try {
      $this->connection = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING]);
      return true;
    } catch (PDOException $exception) {
      return false;
    }
  }

  /**
   * Получить содержимое файла формата SQL
   * 
   * @param string $filePath
   * 
   * @return string
   */
  public function getFileSQL(string $filePath) : string
  {
    $filePathFull = CMS_ROOT_DIRECTORY . '/' . self::SQL_LIBRARY_PATH . '/' . $filePath;
    return file_exists($filePathFull) ? file_get_contents($filePathFull) : '';
  }
}
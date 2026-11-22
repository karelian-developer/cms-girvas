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

use \core\PHPLibrary\Database\QueryBuilder as DatabaseQueryBuilder;
use \core\PHPLibrary\Entities\Types\Content as EntityTypeContent;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \PDOException as PDOException;

#[\AllowDynamicProperties]
class EntriesSample implements EntityTypeContent
{
  private bool $isDataFullyInitialized = false;
  private array $initializedColumns = [];

  /**
   * __construct
   *
   * @param CoreInterface $CMSCore
   * @param int $id
   * 
   * @return void
   */
  public function __construct(
    private CoreInterface $CMSCore,
    private int $id
  ) {}
  
  /**
   * Инициализация данных из БД
   *
   * @param  mixed $columns
   * @return void
   */
  public function initData(array $columns = ['*']) : void
  {
    if ($this->isDataFullyInitialized) {
      return;
    }
    
    if ($columns !== ['*'] && empty(array_diff($columns, $this->initializedColumns))) {
      return;
    }
    
    $columnsToLoad = $this->isDataFullyInitialized 
      ? array_diff($columns, $this->initializedColumns) 
      : $columns;
    
    $columnsData = $this->getDatabaseColumnsData($columnsToLoad);
    
    if ($columnsData !== null) {
      foreach ($columnsData as $name => $data) {
        $this->{$name} = $data;
      }
      
      if ($columns === ['*']) {
        $this->isDataFullyInitialized = true;
      } else {
        $this->initializedColumns = array_merge($this->initializedColumns, $columns);
      }
    }
  }
  
  /**
   * Получить идентификатор записи
   *
   * @param  mixed $value
   * @return int
   */
  public function getID() : int
  {
    return $this->id;
  }
  
  /**
   * Получить дату создания (в UNIX-формате)
   *
   * @return int
   */
  public function getCreatedUnixTimestamp() : int
  {
    return $this->createdUnixTimestamp ?? 0;
  }
  
  /**
   * Получить дату последнего обновления (в UNIX-формате)
   *
   * @return int
   */
  public function getUpdatedUnixTimestamp() : int
  {
    return $this->updatedUnixTimestamp ?? 0;
  }
  
  /**
   * Получить заголовок выборки
   *
   * @param  string $localeName Наименование локализации
   * 
   * @return string
   */
  public function getTitle(string $localeName = 'en_US') : string
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);
      if (isset($texts[$localeName]['title'])) {
        return $texts[$localeName]['title'];
      }
    }

    return '';
  }

  /**
   * Получить описание выборки
   *
   * @param  string $localeName Наименование локализации
   * 
   * @return string
   */
  public function getDescription(string $localeName = 'en_US') : string
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);
      if (isset($texts[$localeName]['description'])) {
        return $texts[$localeName]['description'];
      }
    }

    return '';
  }
  
  /**
   * Получить имя
   *
   * @return string
   */
  public function getName() : string
  {
    return $this->name ?? '';
  }
  
  /**
   * Получить шаблонную переменную выборки
   *
   * @return string
   */
  public function getTemplateVar() : string
  {
    return '{ENTRIES_SAMPLE:' . strtoupper($this->getName()) . '}';
  }

  /**
   * Получить лимит на записи для выборки
   * 
   * @return int
   */
  public function getLimitCount() : int
  {
    if (property_exists($this, 'metadata')) {
      $array = json_decode($this->metadata, true);

      if (isset($array['limitCount'])) {
        return is_int($array['limitCount']) ? $array['limitCount'] : 0;
      }
    }

    return 0;
  }

  /**
   * Получить ID сортировки выборки
   * 
   * @return int
   */
  public function getSortTypeID() : int
  {
    if (property_exists($this, 'metadata')) {
      $array = json_decode($this->metadata, true);

      if (isset($array['sortTypeID'])) {
        return is_int($array['sortTypeID']) ? $array['sortTypeID'] : 1;
      }
    }

    return 1;
  }

  /**
   * Получить массив ID категорий для выборки
   * 
   * @return array
   */
  public function getCategoriesIDs() : array
  {
    if (property_exists($this, 'metadata')) {
      $array = json_decode($this->metadata, true);

      if (isset($array['categoriesIDs'])) {
        return $array['categoriesIDs'];
      }
    }

    return [];
  }

  /**
   * Получить массив объектов категорий для выборки
   * 
   * @return array
   */
  public function getCategories() : array
  {
    $IDsArray = $this->getCategoriesIDs();
    $categories = [];

    foreach ($IDsArray as $id) {
      if (EntryCategory::existsByID($this->CMSCore, $id)) {
        $category = new EntryCategory($this->CMSCore, $id);
        $categories[] = $category;
      }
    }

    return $categories;
  }

  /**
   * Получить тексты
   * 
   * @return array
   */
  public function getTexts() : array
  {
    if (property_exists($this, 'texts')) {
      return json_decode($this->texts, true);
    }

    return [];
  }

  /**
   * Получить заполненные тексты
   * 
   * @return array
   */
  public function getCompletedTexts() : array
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      return array_filter($texts, function ($locale) {
        if (!is_array($locale) || empty($locale)) {
          return false;
        };

        foreach ($locale as $key => $value) {
          if (empty($value) && in_array($key, ['title', 'description'])) {
            return false;
          }
        }

        return true;
      });
    }

    return [];
  }

  /**
   * Получить данные по заполненным локализациям
   * 
   * @param CoreInterface $CMSCore
   * 
   * @return array
   */
  public function getCompletedLocalesData(CoreInterface $CMSCore) : array
  {
    if (property_exists($this, 'texts')) {
      $texts = $this->getCompletedTexts();
      $locales = [];

      foreach ($texts as $localeName => $data) {
        $CMSLocale = new CMSLocale($CMSCore, $localeName);
        $CMSLocale->initPathes();
        $locales[$localeName] = [
          'title' => $CMSLocale->getTitle(),
          'iconURL' => $CMSLocale->getIconURL()
        ];
      }

      return $locales;
    }

    return [];
  }

  /**
   * Проверить, есть ли у выборки перевод для указанной локали.
   *
   * @param  string $localeName
   * @return bool
   */
  public function hasTranslation(string $localeName = 'en_US') : bool
  {
    if (!property_exists($this, 'texts')) {
      return false;
    }

    $texts = json_decode($this->texts, true);

    if (!isset($texts[$localeName]) || !is_array($texts[$localeName])) {
      return false;
    }

    return !empty($texts[$localeName]['title']);
  }

  /**
   * Получить массив объектов записей для выборки
   * 
   * @param  array  $params
   * @param  bool   $isPublished
   * @param  string $localeName
   * @param  bool   $onlyTranslated
   * 
   * @return array
   */
  public function getEntries(
    array $params = [],
    $isPublished = false,
    string $localeName = 'en_US',
    bool $onlyTranslated = true
  ) : array
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return [];
    }

    $categories = $this->getCategories();

    if (count($categories) > 0) {
      $entries = [];

      foreach ($categories as $category) {
        // Прокидываем локаль и флаг в категорию, чтобы фильтр работал и на уровне SQL
        $categoryArray = $category->getEntries($params, $isPublished, $localeName, $onlyTranslated);

        if (count($categoryArray) > 0) {
          $limit = $this->getLimitCount();

          $addedCount = 0;
          foreach ($categoryArray as $entry) {
            if ($addedCount >= $limit) {
              break;
            }

            $entry->initData(['metadata', 'texts']);

            if ($onlyTranslated && !$entry->hasTranslation($localeName)) {
              continue;
            }

            if ($isPublished && $entry->getPublishedUnixTimestamp() > time()) {
              continue;
            }

            $entries[] = $entry;
            $addedCount++;
          }
        }
      }

      return $entries;
    }

    return [];
  }

  /**
   * Получить количество объектов записей для выборки
   * 
   * @param  string $localeName
   * @param  bool   $onlyTranslated
   * 
   * @return int
   */
  public function getEntriesCount(string $localeName = 'en_US', bool $onlyTranslated = true) : int
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return 0;
    }

    $entries = $this->getEntries([], false, $localeName, $onlyTranslated);
    return count($entries);
  }
  
  /**
   * Получить данные колонок в базе данных
   *
   * @param  array $columns
   * 
   * @return void
   */
  private function getDatabaseColumnsData(array $columns = ['*']) : array|null
  {
    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');
    
    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections($columns);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries_samples');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();
    
    /** @var int $id Идентификационный номер */
    $id = $this->getID();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':id', $id, \PDO::PARAM_INT);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return ($result) ? $result : null;
  }

  /**
   * Проверка наличия выборки по идентификационному номеру
   *
   * @param  SystemCore $CMSCore
   * @param  int $id
   * 
   * @return bool
   */
  public static function existsByID(SystemCore $CMSCore, int $id) : bool
  {
    if (!$CMSCore->isComponentEnabled('entries')) {
      return false;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['1']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries_samples');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseLimit(1);
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':id', $id, \PDO::PARAM_INT);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
    
    return ($databaseQuery->fetchColumn()) ? true : false;
  }

  /**
   * Проверка наличия выборки по имени
   *
   * @param  SystemCore $CMSCore
   * @param  string $name
   * 
   * @return bool
   */
  public static function existsByName(SystemCore $CMSCore, string $name) : bool
  {
    if (!$CMSCore->isComponentEnabled('entries')) {
      return false;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['1']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries_samples');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :name', $queryBuilder->dialect->quoteIdentifier('name'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseLimit(1);
    $queryBuilder->statement->assembly();
    
    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':name', $name, \PDO::PARAM_STR);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return ($databaseQuery->fetchColumn()) ? true : false;
  }
  
  /**
   * Получить объект выборки по имени
   *
   * @param  SystemCore $CMSCore
   * @param  string $name
   * 
   * @return EntriesSample|null
   */
  public static function getByName(SystemCore $CMSCore, string $name) : EntriesSample|null
  {
    if (!$CMSCore->isComponentEnabled('entries')) {
      return null;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['id']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries_samples');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :name', $queryBuilder->dialect->quoteIdentifier('name'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->setClauseLimit(1);
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':name', $name, \PDO::PARAM_STR);
      $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return ($result) ? new EntriesSample($CMSCore, (int)$result['id']) : null;
  }

  /**
   * Создание новой выборки
   *
   * @param  SystemCore $CMSCore
   * @param  string $name
   * @param  array $texts
   * @param  array $metadata
   * 
   * @return EntriesSample|null
   */
  public static function create(SystemCore $CMSCore, string $name, array $texts, array $metadata = []) : EntriesSample|null
  {
    if (!$CMSCore->isComponentEnabled('entries')) {
      return null;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');
    
    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementInsert();
    $queryBuilder->statement->setTable('entries_samples');
    $queryBuilder->statement->addColumn('name');
    $queryBuilder->statement->addColumn('texts');
    $queryBuilder->statement->addColumn('metadata');
    $queryBuilder->statement->addColumn('createdUnixTimestamp');
    $queryBuilder->statement->addColumn('updatedUnixTimestamp');
    $queryBuilder->statement->setClauseReturning();
    $queryBuilder->statement->clauseReturning->addColumn('id');
    $queryBuilder->statement->assembly();

    $createdUnixTimestamp = time();
    $updatedUnixTimestamp = $createdUnixTimestamp;

    $texts = !empty($texts) ? json_encode($texts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '{}';
    $metadata = !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '{}';

    try {
      $databaseConnection = $CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':name', $name, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':texts', $texts, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':metadata', $metadata, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':createdUnixTimestamp', $createdUnixTimestamp, \PDO::PARAM_INT);
      $databaseQuery->bindParam(':updatedUnixTimestamp', $updatedUnixTimestamp, \PDO::PARAM_INT);
      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $dialect = $queryBuilder->dialect;

    if (!$dialect->supportsInsertReturning()) {
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementSelect();
      $queryBuilder->statement->addSelections(['id']);
      $queryBuilder->statement->setClauseFrom();
      $queryBuilder->statement->clauseFrom->addTable('entries_samples');
      $queryBuilder->statement->clauseFrom->assembly();
      $queryBuilder->statement->setClauseWhere();
      $queryBuilder->statement->clauseWhere->addCondition(
        $dialect->getLastInsertedIDCondition('id')
      );
      $queryBuilder->statement->clauseWhere->assembly();
      $queryBuilder->statement->assembly();

      try {
        $databaseConnection = $CMSCore->databaseConnector->database->connection;
        $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
        $databaseQuery->execute();
      } catch (PDOException $exception) {
        die(json_encode([
          'message' => $exception->getMessage(),
          'statusCode' => 0,
          'outputData' => []
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
      }
    }

    if ($execute) {
      $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
      return $result ? new EntriesSample($CMSCore, $result['id']) : null;
    }

    return null;
  }

  /**
   * Обновление существующей выборки
   *
   * @param  array $data Массив данных
   * 
   * @return bool
   */
  public function update(array $data) : bool
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return null;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementUpdate();
    $queryBuilder->statement->setTable('entries_samples');
    $queryBuilder->statement->setClauseSet();

    foreach ($data as $name => $value) {
      if (!in_array($name, ['id', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'texts', 'metadata'])) {
        $queryBuilder->statement->clauseSet->addColumn($name);
      }
    }

    $dialect = $queryBuilder->dialect;

    foreach (['texts', 'metadata'] as $columnName) {
      if (empty($data[$columnName])) {
        continue;
      }

      $jsonObject = json_encode($data[$columnName], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      
      $queryBuilder->statement->clauseSet->addColumn(
        $columnName,
        $dialect->jsonMergePatch($columnName, $dialect->quoteLiteral($jsonObject))
      );
    }

    $queryBuilder->statement->clauseSet->addColumn('updatedUnixTimestamp');
    $queryBuilder->statement->clauseSet->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    /** @var int $updatedUnixTimestamp Текущее время в UNIX-формате */
    $updatedUnixTimestamp = time();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      
      foreach ($data as $name => $value) {
        if (!in_array($name, ['id', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'texts', 'metadata'])) {
          $valueTypeName = gettype($value);
          $valueType = match ($valueTypeName) {
            'boolean' => \PDO::PARAM_BOOL,
            'integer' => \PDO::PARAM_INT,
            'string' => \PDO::PARAM_STR,
            'null' => \PDO::PARAM_NULL,
          };

          $databaseQuery->bindParam(':' . $name, $data[$name], $valueType);
        }
      }

      $databaseQuery->bindParam(':id', $this->id, \PDO::PARAM_INT);
      $databaseQuery->bindParam(':updatedUnixTimestamp', $updatedUnixTimestamp, \PDO::PARAM_INT);
      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $execute ? true : false;
  }
  
  /**
   * Удаление существующей выборки
   *
   * @return bool
   */
  public function delete() : bool
  {
    if (!$this->CMSCore->isComponentEnabled('entries')) {
      return null;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementDelete();
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('entries_samples');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
      $databaseQuery->bindParam(':id', $this->id, \PDO::PARAM_INT);
      $execute = $databaseQuery->execute();
    } catch (PDOException $exception) {
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      // Убираем экранирующие слеши из ответа, а также преобразовываем UNICODE в текст
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $execute ? true : false;
  }
}
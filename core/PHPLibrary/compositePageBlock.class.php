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
use \core\PHPLibrary\SystemCore as CMSCore;
use \PDOException as PDOException;

#[\AllowDynamicProperties]
class CompositePageBlock
{
  private int $pageID;
  private string $type;
  private ?string $tpl = null;
  private int $sortOrder = 0;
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
   * @param array $columns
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
   * Получить идентификатор блока
   *
   * @return int
   */
  public function getID() : int
  {
    return $this->id;
  }

  /**
   * Получить ID родительской страницы
   *
   * @return int
   */
  public function getPageID() : int
  {
    return $this->pageID ?? 0;
  }

  /**
   * Получить тип блока
   *
   * @return string
   */
  public function getType() : string
  {
    return $this->type ?? '';
  }

  /**
   * Получить порядок сортировки
   *
   * @return int
   */
  public function getSortOrder() : int
  {
    return $this->sortOrder ?? 0;
  }

  /**
   * Получить имя TPL-шаблона блока.
   * Если пользовательский TPL не задан — вернуть дефолтный по типу блока.
   *
   * @return string
   */
  public function getTPL() : string
  {
    if (!empty($this->tpl)) {
      return $this->tpl;
    }

    $typeCamelCase = ucfirst(strtolower($this->getType()));
    
    return sprintf('block%sDefault.tpl', $typeCamelCase);
  }

  /**
   * Проверить, задан ли пользовательский TPL
   *
   * @return bool
   */
  public function hasCustomTPL() : bool
  {
    return !empty($this->tpl);
  }

  /**
   * Получить значение мультиязычного поля блока
   *
   * @param string $fieldName
   * @param string $localeName
   * @return string
   */
  public function getTextField(string $fieldName, string $localeName = 'en_US') : string
  {
    if (property_exists($this, 'texts')) {
      $texts = json_decode($this->texts, true);

      if (isset($texts[$localeName][$fieldName])) {
        return (string) $texts[$localeName][$fieldName];
      }
    }

    return '';
  }

  /**
   * Получить заголовок блока
   *
   * @param string $localeName
   * @return string
   */
  public function getTitle(string $localeName = 'en_US') : string
  {
    return $this->getTextField('title', $localeName);
  }

  /**
   * Получить содержимое блока
   *
   * @param string $localeName
   * @return string
   */
  public function getContent(string $localeName = 'en_US') : string
  {
    return $this->getTextField('content', $localeName);
  }

  /**
   * Получить тексты блока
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
   * Получить метаданные блока
   *
   * @return array
   */
  public function getMetadata() : array
  {
    if (property_exists($this, 'metadata')) {
      return json_decode($this->metadata, true);
    }

    return [];
  }

  /**
   * Получить значение из метаданных по ключу
   *
   * @param string $key
   * @return mixed
   */
  public function getMetadataValue(string $key) : mixed
  {
    $metadata = $this->getMetadata();

    return $metadata[$key] ?? null;
  }

  /**
   * Получить статус публикации блока
   *
   * @return bool
   */
  public function isPublished() : bool
  {
    if (property_exists($this, 'metadata')) {
      $metadata = json_decode($this->metadata, true);

      return (bool) ($metadata['isPublished'] ?? true);
    }

    return true;
  }

  /**
   * Получить временную отметку создания в UNIX-формате
   *
   * @return int
   */
  public function getCreatedUnixTimestamp() : int
  {
    return $this->createdUnixTimestamp ?? 0;
  }

  /**
   * Получить временную отметку обновления в UNIX-формате
   *
   * @return int
   */
  public function getUpdatedUnixTimestamp() : int
  {
    return $this->updatedUnixTimestamp ?? 0;
  }

  /**
   * Проверить, есть ли перевод для указанной локали
   *
   * @param string $localeName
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

    return !empty($texts[$localeName]['title']) || !empty($texts[$localeName]['content']);
  }

  /**
   * Получить данные колонок в БД
   *
   * @param array $columns
   * @return ?array
   */
  private function getDatabaseColumnsData(array $columns = ['*']) : ?array
  {
    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections($columns);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_page_blocks');
    $queryBuilder->statement->clauseFrom->assembly();
    $queryBuilder->statement->setClauseWhere();
    $queryBuilder->statement->clauseWhere->addCondition(
      sprintf('%s = :id', $queryBuilder->dialect->quoteIdentifier('id'))
    );
    $queryBuilder->statement->clauseWhere->assembly();
    $queryBuilder->statement->assembly();

    $blockID = $this->getID();

    $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
    $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
    $databaseQuery->bindParam(':id', $blockID, \PDO::PARAM_INT);
    $databaseQuery->execute();

    $result = $databaseQuery->fetch(\PDO::FETCH_ASSOC);
    return $result ? $result : null;
  }

  /**
   * Проверка наличия блока по идентификационному номеру
   *
   * @param CMSCore $CMSCore
   * @param int $id
   * @return bool
   */
  public static function existsByID(CMSCore $CMSCore, int $id) : bool
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementSelect();
    $queryBuilder->statement->addSelections(['1']);
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_page_blocks');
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
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $databaseQuery->fetchColumn() ? true : false;
  }

  /**
   * Удаление блока
   *
   * @return bool
   */
  public function delete() : bool
  {
    if (!$this->CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementDelete();
    $queryBuilder->statement->setClauseFrom();
    $queryBuilder->statement->clauseFrom->addTable('composite_page_blocks');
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
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $execute ? true : false;
  }

  /**
   * Создание нового блока
   *
   * @param CMSCore $CMSCore
   * @param int $pageID
   * @param string $type
   * @param ?string $tpl
   * @param int $sortOrder
   * @param array $texts
   * @param array $metadata
   * @return ?CompositePageBlock
   */
  public static function create(
    CMSCore $CMSCore,
    int $pageID,
    string $type,
    ?string $tpl,
    int $sortOrder,
    array $texts,
    array $metadata = []
  ) : ?CompositePageBlock
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return null;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
    $queryBuilder->setStatementInsert();
    $queryBuilder->statement->setTable('composite_page_blocks');
    $queryBuilder->statement->addColumn('pageID');
    $queryBuilder->statement->addColumn('type');
    $queryBuilder->statement->addColumn('tpl');
    $queryBuilder->statement->addColumn('sortOrder');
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
      $databaseQuery->bindParam(':pageID', $pageID, \PDO::PARAM_INT);
      $databaseQuery->bindParam(':type', $type, \PDO::PARAM_STR);
      $databaseQuery->bindParam(':tpl', $tpl, $tpl === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
      $databaseQuery->bindParam(':sortOrder', $sortOrder, \PDO::PARAM_INT);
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
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $dialect = $queryBuilder->dialect;

    if (!$dialect->supportsInsertReturning()) {
      $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
      $queryBuilder->setStatementSelect();
      $queryBuilder->statement->addSelections(['id']);
      $queryBuilder->statement->setClauseFrom();
      $queryBuilder->statement->clauseFrom->addTable('composite_page_blocks');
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

      return $result ? new CompositePageBlock($CMSCore, (int) $result['id']) : null;
    }

    return null;
  }

  /**
   * Обновление существующего блока
   *
   * @param array $data
   * @return bool
   */
  public function update(array $data) : bool
  {
    if (!$this->CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    $CMSConfigurator = $this->CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $queryBuilder = new DatabaseQueryBuilder($this->CMSCore, $CMSConfigDatabase['dms']);
    $dialect = $queryBuilder->dialect;

    $queryBuilder->setStatementUpdate();
    $queryBuilder->statement->setTable('composite_page_blocks');
    $queryBuilder->statement->setClauseSet();

    foreach ($data as $name => $value) {
      if (!in_array($name, ['id', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'texts', 'metadata'])) {
        $queryBuilder->statement->clauseSet->addColumn($name);
      }
    }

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

    $updatedUnixTimestamp = time();

    try {
      $databaseConnection = $this->CMSCore->databaseConnector->database->connection;
      $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);

      foreach ($data as $name => $value) {
        if (!in_array($name, ['id', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'texts', 'metadata'])) {
          $value = $data[$name];

          // Если прилетел массив — сериализуем в JSON-строку
          if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
          }

                    error_log('update field "' . $name . '" type: ' . gettype($value) . ' value: ' . (is_scalar($value) ? $value : json_encode($value)));

          $valueType = match (gettype($value)) {
            'boolean' => \PDO::PARAM_BOOL,
            'integer' => \PDO::PARAM_INT,
            'double'  => \PDO::PARAM_STR,
            'string'  => \PDO::PARAM_STR,
            'null'    => \PDO::PARAM_NULL,
            default   => \PDO::PARAM_STR,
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
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return $execute ? true : false;
  }

  /**
   * Массовое обновление порядка сортировки
   *
   * @param CMSCore $CMSCore
   * @param int $pageID
   * @param int[] $orderedBlockIDs
   * @return bool
   */
  public static function reorder(CMSCore $CMSCore, int $pageID, array $orderedBlockIDs) : bool
  {
    if (!$CMSCore->isComponentEnabled('compositePages')) {
      return false;
    }

    if (empty($orderedBlockIDs)) {
      return true;
    }

    $CMSConfigurator = $CMSCore->configurator;
    $CMSConfigDatabase = $CMSConfigurator->get('database');

    $databaseConnection = $CMSCore->databaseConnector->database->connection;

    try {
      $databaseConnection->beginTransaction();

      foreach ($orderedBlockIDs as $sortOrder => $blockID) {
        $queryBuilder = new DatabaseQueryBuilder($CMSCore, $CMSConfigDatabase['dms']);
        $queryBuilder->setStatementUpdate();
        $queryBuilder->statement->setTable('composite_page_blocks');
        $queryBuilder->statement->setClauseSet();
        $queryBuilder->statement->clauseSet->addColumn('sortOrder');
        $queryBuilder->statement->clauseSet->addColumn('updatedUnixTimestamp');
        $queryBuilder->statement->clauseSet->assembly();
        $queryBuilder->statement->setClauseWhere();
        $queryBuilder->statement->clauseWhere->addCondition(
          sprintf(
            '%s = :id AND %s = :pageID',
            $queryBuilder->dialect->quoteIdentifier('id'),
            $queryBuilder->dialect->quoteIdentifier('pageID')
          )
        );
        $queryBuilder->statement->clauseWhere->assembly();
        $queryBuilder->statement->assembly();

        $updatedUnixTimestamp = time();

        $databaseQuery = $databaseConnection->prepare($queryBuilder->statement->assembled);
        $databaseQuery->bindParam(':sortOrder', $sortOrder, \PDO::PARAM_INT);
        $databaseQuery->bindParam(':updatedUnixTimestamp', $updatedUnixTimestamp, \PDO::PARAM_INT);
        $databaseQuery->bindParam(':id', $blockID, \PDO::PARAM_INT);
        $databaseQuery->bindParam(':pageID', $pageID, \PDO::PARAM_INT);
        $databaseQuery->execute();
      }

      $databaseConnection->commit();
    } catch (PDOException $exception) {
      $databaseConnection->rollBack();
      die(json_encode([
        'message' => $exception->getMessage(),
        'statusCode' => 0,
        'outputData' => []
      ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    return true;
  }
}
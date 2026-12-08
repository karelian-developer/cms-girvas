<div class="grid-table__item grid-table__item_compositePage" data-element="composite-page" data-is-published="{COMPOSITE_PAGE_PUBLISHED_STATUS}" data-id="{COMPOSITE_PAGE_ID}">
  <div class="grid-table__cell grid-table__cell_title">
    <a class="grid-table__link" href="/admin/composite-page/{COMPOSITE_PAGE_ID}">{COMPOSITE_PAGE_TITLE}</a>
    <span class="grid-table__draft">черновик</span>
    <span class="grid-table__id">ID: {COMPOSITE_PAGE_ID}</span>
  </div>
  <div class="grid-table__cell grid-table__cell_description">
    {COMPOSITE_PAGE_DESCRIPTION}
  </div>
  <div class="grid-table__cell grid-table__cell_locales">
    <span class="grid-table__locales-title">Локализации</span>
    <ul class="grid-table__locales">
      {COMPOSITE_PAGE_LOCALES_LIST}
    </ul>
  </div>
  <div class="grid-table__cell grid-table__cell_metadata">
    <ul class="grid-table__metadata-list">
      <li class="grid-table__metadata grid-table__metadata_blocks">
        <span class="grid-table__metadata-label">Блоков</span>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_BLOCKS_COUNT}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_author">
        <span class="grid-table__metadata-label">Автор</span>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_AUTHOR_LOGIN}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_seo">
        <span class="grid-table__metadata-label">SEO</span>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_SEO_STATUS}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_date-created">
        <span class="grid-table__metadata-label">Дата создания</span><br>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_CREATED_DATE_TIMESTAMP}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_date-published">
        <span class="grid-table__metadata-label">Дата публикации</span><br>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_PUBLISHED_DATE_TIMESTAMP}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_date-updated">
        <span class="grid-table__metadata-label">Дата обновления</span><br>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_UPDATED_DATE_TIMESTAMP}</span>
      </li>
    </ul>
  </div>
  <div class="grid-table__cell grid-table__cell_panel" data-element="panel">
    <ul class="grid-table__panel-list">
      <li class="grid-table__panel-item grid-table__panel-item_edit">
        <a href="/admin/composite-page/{COMPOSITE_PAGE_ID}" class="grid-table__panel-link">Редактировать</a>
      </li>
      <li class="grid-table__panel-item grid-table__panel-item_remove" data-event="remove">
        <a href="#" class="grid-table__panel-link grid-table__panel-link_red">Удалить</a>
      </li>
      <li class="grid-table__panel-item grid-table__panel-item_view">
        <a href="{COMPOSITE_PAGE_URL}" class="grid-table__panel-link">Посмотреть на сайте</a>
      </li>
    </ul>
  </div>
</div>
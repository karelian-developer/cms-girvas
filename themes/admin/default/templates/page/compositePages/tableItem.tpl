<div class="grid-table__item grid-table__item_compositePage" data-element="composite-page" data-is-published="{COMPOSITE_PAGE_PUBLISHED_STATUS}" data-id="{COMPOSITE_PAGE_ID}">
  <div class="grid-table__cell grid-table__cell_title">
    <a class="grid-table__link" href="/admin/compositePage/{COMPOSITE_PAGE_ID}">{COMPOSITE_PAGE_TITLE}</a>
    <span class="grid-table__draft">{LANG:PAGE_COMPOSITE_PAGES_DRAFT_LABEL}</span>
    <span class="grid-table__id">ID: {COMPOSITE_PAGE_ID}</span>
  </div>
  <div class="grid-table__cell grid-table__cell_description">
    {COMPOSITE_PAGE_DESCRIPTION}
  </div>
  <div class="grid-table__cell grid-table__cell_locales">
    <span class="grid-table__locales-title">{LANG:PAGE_COMPOSITE_PAGES_LOCALES_TITLE}</span>
    <ul class="grid-table__locales">
      {COMPOSITE_PAGE_LOCALES_LIST}
    </ul>
  </div>
  <div class="grid-table__cell grid-table__cell_metadata">
    <ul class="grid-table__metadata-list">
      <li class="grid-table__metadata grid-table__metadata_blocks">
        <span class="grid-table__metadata-label">{LANG:PAGE_COMPOSITE_PAGES_METADATA_BLOCKS_LABEL}</span>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_BLOCKS_COUNT}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_author">
        <span class="grid-table__metadata-label">{LANG:PAGE_COMPOSITE_PAGES_METADATA_AUTHOR_LABEL}</span>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_AUTHOR_LOGIN}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_seo">
        <span class="grid-table__metadata-label">{LANG:PAGE_COMPOSITE_PAGES_METADATA_SEO_LABEL}</span>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_SEO_STATUS}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_date-created">
        <span class="grid-table__metadata-label">{LANG:PAGE_COMPOSITE_PAGES_METADATA_DATE_CREATED_LABEL}</span><br>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_CREATED_DATE_TIMESTAMP}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_date-published">
        <span class="grid-table__metadata-label">{LANG:PAGE_COMPOSITE_PAGES_METADATA_DATE_PUBLISHED_LABEL}</span><br>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_PUBLISHED_DATE_TIMESTAMP}</span>
      </li>
      <li class="grid-table__metadata grid-table__metadata_date-updated">
        <span class="grid-table__metadata-label">{LANG:PAGE_COMPOSITE_PAGES_METADATA_DATE_UPDATED_LABEL}</span><br>
        <span class="grid-table__metadata-value">{COMPOSITE_PAGE_UPDATED_DATE_TIMESTAMP}</span>
      </li>
    </ul>
  </div>
  <div class="grid-table__cell grid-table__cell_panel" data-element="panel">
    <ul class="grid-table__panel-list">
      <li class="grid-table__panel-item grid-table__panel-item_edit">
        <a href="/admin/compositePage/{COMPOSITE_PAGE_ID}" class="grid-table__panel-link">{LANG:PAGE_COMPOSITE_PAGES_PANEL_EDIT_LABEL}</a>
      </li>
      <li class="grid-table__panel-item grid-table__panel-item_remove" data-event="remove">
        <a href="#" class="grid-table__panel-link grid-table__panel-link_red">{LANG:PAGE_COMPOSITE_PAGES_PANEL_REMOVE_LABEL}</a>
      </li>
      <li class="grid-table__panel-item grid-table__panel-item_view">
        <a href="{COMPOSITE_PAGE_URL}" class="grid-table__panel-link">{LANG:PAGE_COMPOSITE_PAGES_PANEL_VIEW_LABEL}</a>
      </li>
    </ul>
  </div>
</div>
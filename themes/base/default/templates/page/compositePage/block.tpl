<div class="composite-page__block" data-block-id="{BLOCK_ID}" data-block-type="{BLOCK_TYPE}">
  <div class="composite-page__block-header">
    <span class="composite-page__block-drag-handle" title="Перетащите, чтобы изменить порядок" draggable="true">≡</span>
    <span class="composite-page__block-type">{BLOCK_TYPE}</span>
    <span class="composite-page__block-id">#{BLOCK_ID}</span>
  </div>
  <div class="composite-page__block-body">
    <label class="composite-page__block-field">
      <span class="composite-page__block-label">
        {LANG:PAGE_COMPOSITE_PAGE_BLOCK_INPUT_TITLE_LABEL}
      </span>
      <input type="text" class="input form__input" data-element="block-input-title" value="{BLOCK_TITLE}">
    </label>
    <label class="composite-page__block-field">
      <span class="composite-page__block-label">
        {LANG:PAGE_COMPOSITE_PAGE_BLOCK_INPUT_CONTENT_LABEL}
      </span>
      <textarea class="textarea form__textarea" data-element="block-input-content">{BLOCK_CONTENT}</textarea>
    </label>
    <label class="composite-page__block-field">
      <span class="composite-page__block-label">
        {LANG:PAGE_COMPOSITE_PAGE_BLOCK_INPUT_TPL_LABEL}
      </span>
      <div data-element="block-input-tpl-container"></div>
    </label>
  </div>
  <div class="composite-page__block-panel" data-element="block-panel"></div>
</div>
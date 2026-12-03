<template>
  <div>
    <section v-for="(group, groupKey) in groups" :key="groupKey" v-show="isElementVisible(groupKey) && !isChildElement(groupKey)" class="pw-element-section">
      <div class="pw-element-list">
          <!-- Preview -->
          <pw-portal v-if="previewText(groupKey) && !isChildElement(groupKey)" to=".pw-wizard .pw-preview-column">
          <div v-show="previewActive && isElementVisible(groupKey)" class="pw-element-preview-side">
          <!-- toolbar: the theme (the device follows the switch in the rows) -->
          <div class="pw-preview-switches">
          <!-- theme shown in the preview (shared with the colour switch) -->
          <pw-theme-select v-model="colorTheme" :themes="themes" :colors="Object.fromEntries(themes.map(t => [t, blockBackground(t)]))" class="pw-preview-theme" />
          <!-- guides on/off (shared by all previews) -->
          <div class="pw-pill pw-guides-switch" role="group">
            <button
              type="button"
              class="pw-tool"
              :title="$t('prw.preview.guides')"
              :aria-label="$t('prw.preview.guides')"
              :aria-pressed="guides ? 'true' : 'false'"
              :data-theme="guides ? 'pink' : null"
              @click="$emit('update:guides', !guides)"
            >
              <k-icon type="prw-guides" />
            </button>
          </div>
          <pw-device-select v-model="previewBp" />
          </div>
          <div class="pw-element-preview" :class="{ 'pw-element-preview-themed': previewThemed(groupKey), 'has-guides': guides, 'has-focus': guides && !!hoveredArea, 'is-marked': groupKey === 'heading' && previewMarked }">
            <template v-for="theme in [colorTheme]">
              <div v-for="bp in [previewBp]" :key="theme + '-' + bp" class="pw-element-preview-col" :style="{ backgroundColor: blockBackground(theme) }">
                <template v-if="groupKey === 'media'">
                  <!-- the media twice: its background with a placeholder (no image
                       yet), then a drawn sample image with the zoom button -->
                  <div class="pw-media-preview-img pw-media-preview-empty" :style="mediaPreviewStyle(theme)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" opacity="0.3"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                  </div>
                  <!-- (the magnifier on hover: large in the middle, the picture
                       dimmed if set – shown so here; hidden: none) -->
                  <div class="pw-media-preview-img pw-media-preview-photo" :class="{ 'is-zoom-hover': zoomValue('image-zoom-display', 'corner') === 'hover', 'is-zoom-dim': zoomValue('image-zoom-display', 'corner') === 'hover' && zoomValue('image-zoom-dim', 'on') === 'on' }" :style="mediaPreviewStyle(theme)">
                    <span v-if="zoomValue('image-zoom-display', 'corner') !== 'hidden'" class="pw-media-preview-zoom" :style="{ color: mediaColor(theme, 'element-image-zoom'), backgroundColor: mediaColor(theme, 'element-image-zoom-background') }">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                  </div>
                  <div class="pw-media-preview-bullets">
                    <span :style="{ backgroundColor: mediaColor(theme, 'element-slideshow-bullet') }"></span>
                    <span :style="{ backgroundColor: mediaColor(theme, 'element-slideshow-bullet-active') }"></span>
                    <span :style="{ backgroundColor: mediaColor(theme, 'element-slideshow-bullet') }"></span>
                  </div>
                  <template v-if="previewChildText(groupKey)">
                    <!-- the caption's gap to the media (guides: a band between two lines) -->
                    <span v-if="guides" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === 'caption-spacing' }" :style="{ height: captionGap() }"></span>
                    <span class="pw-element-preview-text" :style="captionStyle(bp, theme)">{{ previewChildText(groupKey) }}</span>
                  </template>
                </template>
                <template v-else-if="previewThemed(groupKey)">
                  <!-- two buttons, so the gap between them shows -->
                  <!-- guides: the buttons' own space above (where something comes before them) -->
                  <span v-if="groupKey === 'button' && guides && buttonSpaceAbove()" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === 'button-spacing-top' }" :style="{ height: buttonSpaceAbove() }"></span>
                  <span class="pw-element-preview-buttons" :class="[buttonHotClass(), { 'is-wrapped': buttonsWrapped }]" :style="{ columnGap: buttonGap(), rowGap: buttonGap('button-row-gap'), '--pw-button-gap': buttonGap(), '--pw-button-row-gap': buttonGap('button-row-gap') }">
                    <span class="pw-element-preview-button" :data-glow="groupKey === 'button' && previewGlow(theme) ? previewGlow(theme).mode : null" :style="previewButtonStyle(groupKey, theme, bp)"><span class="pw-button-content"><span v-if="groupKey === 'button'" class="pw-preview-link-icon" :style="previewButtonIconStyle(theme, bp)"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></span><span class="pw-button-text">{{ previewText(groupKey) }}</span></span></span>
                    <span class="pw-element-preview-button pw-element-preview-button-second" :data-glow="groupKey === 'button' && previewGlow(theme) ? previewGlow(theme).mode : null" :style="previewButtonStyle(groupKey, theme, bp)"><span class="pw-button-content"><span v-if="groupKey === 'button'" class="pw-preview-link-icon" :style="previewButtonIconStyle(theme, bp)"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></span><span class="pw-button-text">{{ $t('prw.sample.button.2') }}</span></span></span>
                    <!-- a third button in a row of its own, so the gap between rows shows -->
                    <span class="pw-element-preview-buttons-row" :style="{ '--pw-button-row-gap': buttonGap('button-row-gap') }">
                      <span class="pw-element-preview-button" :data-glow="groupKey === 'button' && previewGlow(theme) ? previewGlow(theme).mode : null" :style="previewButtonStyle(groupKey, theme, bp)"><span class="pw-button-content"><span v-if="groupKey === 'button'" class="pw-preview-link-icon" :style="previewButtonIconStyle(theme, bp)"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></span><span class="pw-button-text">{{ $t('prw.sample.button.3') }}</span></span></span>
                    </span>
                  </span>
                </template>
                <!-- item: a sample entry, its title and description with the gap
                     between them (guides: a band between two lines) -->
                <!-- lists: a bullet list and a numbered one (the type of the
                     text; guides: the indent magenta or green, the gaps between
                     the points orange, the space below cyan) -->
                <template v-else-if="groupKey === 'list'">
                  <div class="pw-element-preview-text pw-element-preview-lists" :style="previewStyle('editor', bp, theme)">
                    <ul class="pw-element-preview-list" :class="{ 'is-hot-indent': hoveredArea === 'list-indent', 'is-hot-gap': hoveredArea === 'list-item-spacing' }" :style="previewListStyle(theme, false)">
                      <li v-for="n in 3" :key="'li-' + n">{{ $t('prw.sample.list.' + n) }}</li>
                    </ul>
                    <span v-if="guides" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === 'list-spacing' }" :style="{ height: spaceBelow('list') }"></span>
                    <ol class="pw-element-preview-list is-numbered" :class="{ 'is-hot-indent': hoveredArea === 'list-number-indent', 'is-hot-gap': hoveredArea === 'list-item-spacing' }" :style="previewListStyle(theme, true)">
                      <li v-for="n in 3" :key="'ol-' + n">{{ $t('prw.sample.list.' + n) }}</li>
                    </ol>
                    <!-- (and below the last list: the space applies after every list) -->
                    <span v-if="guides" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === 'list-spacing' }" :style="{ height: spaceBelow('list') }"></span>
                  </div>
                </template>
                <template v-else-if="groupKey === 'item'">
                  <span class="pw-element-preview-text" :style="previewStyle('item-title', bp, theme)">{{ $t('prw.sample.item.title') }}</span>
                  <span v-if="guides" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === 'item-title-spacing' }" :style="{ height: itemTitleGap() }"></span>
                  <!-- two paragraphs: the paragraph spacing between them -->
                  <div class="pw-element-preview-text pw-element-preview-paragraphs" :class="{ 'is-hot': hoveredArea === 'item-text-paragraph-spacing' }" :style="itemTextStyle(bp, theme)">
                    <p>{{ $t('prw.sample.item.text') }}</p>
                    <!-- with a link: colour and underline of the block links -->
                    <p :style="{ marginTop: itemParagraphGap() }">{{ $t('prw.sample.item.text2') }} <a class="pw-item-preview-link" :data-decoration="linkDecoration()" :style="linkStyle(theme)">{{ $t('prw.sample.item.link') }}</a> {{ $t('prw.sample.item.text2after') }}</p>
                  </div>
                </template>
                <template v-else-if="previewParagraphs(groupKey)">
                  <div class="pw-element-preview-text pw-element-preview-paragraphs" :class="{ 'is-hot': hoveredArea === groupKey + '-paragraph-spacing' }" :style="{ ...previewStyle(groupKey, bp, theme), '--pw-paragraph-gap': previewParagraphGap(groupKey) }">
                    <p v-for="(para, pIdx) in previewParagraphs(groupKey)" :key="pIdx" :style="pIdx > 0 ? { marginTop: previewParagraphGap(groupKey) } : {}">{{ para }}</p>
                  </div>
                </template>
                <template v-else>
                  <!-- Heading: plain, or marked (switch in the toolbar) with the marked line height -->
                  <span v-if="groupKey === 'heading' && previewMarked" class="pw-element-preview-text pw-element-preview-marked" :style="previewStyle(groupKey, bp, theme, true)" v-html="previewHtml(groupKey, theme)"></span>
                  <span v-else-if="groupKey === 'tagline' && previewLeadline(theme)" :key="previewLeadline(theme).key" class="pw-leadline" v-bind="previewLeadline(theme).attrs" :style="previewLeadline(theme).style"><span class="pw-element-preview-text" :style="previewStyle(groupKey, bp, theme)" v-html="previewHtml(groupKey, theme, false)"></span></span>
                  <span v-else class="pw-element-preview-text" :style="previewStyle(groupKey, bp, theme)" v-html="previewHtml(groupKey, theme, groupKey === 'heading')"></span>
                  <!-- flourish below the heading (switch in its card) -->
                  <span v-if="groupKey === 'heading' && previewFlourish" class="pw-element-preview-flourish-box" :class="{ 'is-hot-top': hoveredArea === 'heading-flourish-margin-top', 'is-hot-bottom': hoveredArea === 'heading-flourish-margin-bottom' }" :style="flourishBoxStyle(bp, theme)">
                    <span class="pw-element-preview-flourish" :style="flourishStyle(bp, theme)"></span>
                  </span>
                </template>
                <!-- guides: the space below the element (tagline, heading, text) as
                     a band of its height between two cyan lines -->
                <!-- (lists: inside their preview, in the text's size) -->
                <span v-if="guides && spaceBelow(groupKey) && groupKey !== 'list' && groupKey !== 'quote'" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === groupKey + '-spacing' }" :style="{ height: spaceBelow(groupKey) }"></span>
                <template v-if="previewChildText(groupKey) && groupKey !== 'media'">
                  <!-- the source keeps its gap to the quote (cite-spacing) -->
                  <span
                    class="pw-element-preview-text"
                    :class="{ 'pw-element-preview-cite': previewChildKey(groupKey) === 'cite', 'is-hot': previewChildKey(groupKey) === 'cite' && hoveredArea === 'cite-spacing' }"
                    :style="{ ...previewStyle(previewChildKey(groupKey), bp, theme), ...citeGapStyle(previewChildKey(groupKey)) }"
                  >{{ previewChildText(groupKey) }}</span>
                </template>
                <!-- (the quote: below its source, the space follows the whole quote) -->
                <span v-if="guides && groupKey === 'quote' && spaceBelow('quote')" class="pw-element-space-below" :class="{ 'is-hot': hoveredArea === 'quote-spacing' }" :style="{ height: spaceBelow('quote') }"></span>
              </div>
            </template>
          </div>
          </div>
          </pw-portal>
          <!-- One section per former subtab (Text, Sizes, Flourish, Colors): heading above a card with the rows in the table look -->
          <template v-for="st in combinedSubtabs(groupKey)">
          <section :key="'card-' + st.key" class="pw-card-section">
            <div class="pw-card-heading-row">
              <h3 class="pw-card-heading">{{ st.label }}</h3>
              <!-- flourish: show it in the preview (just the eye icon) -->
              <button
                v-if="st.category === 'flourish'"
                type="button"
                class="pw-marked-switch"
                :title="$t('prw.label.showInPreview')"
                :aria-label="$t('prw.label.showInPreview')"
                :aria-pressed="previewFlourish ? 'true' : 'false'"
                @click="previewFlourish = !previewFlourish"
              >
                <k-icon :type="previewFlourish ? 'preview' : 'hidden'" />
              </button>
              <!-- text marking: show it in the preview (just the eye icon) -->
              <button
                v-else-if="st.category === 'marked'"
                type="button"
                class="pw-marked-switch"
                :title="$t('prw.label.showInPreview')"
                :aria-label="$t('prw.label.showInPreview')"
                :aria-pressed="previewMarked ? 'true' : 'false'"
                @click="previewMarked = !previewMarked"
              >
                <k-icon :type="previewMarked ? 'preview' : 'hidden'" />
              </button>
              <!-- colours: choose the theme, the rows show only its value -->
              <span v-if="hasColorRows(st.category) && (['glow', 'leadline'].includes(st.category) || groupedColorFields(stInfo(st).group, st.category).length)" class="pw-pill pw-theme-switch" role="group">
                <button
                  v-for="theme in themes"
                  :key="'th-' + theme"
                  type="button"
                  class="pw-tool"
                  :aria-pressed="colorTheme === theme ? 'true' : 'false'"
                  @click="colorTheme = theme"
                >
<span class="pw-variant-dot is-small" :style="{ backgroundColor: blockBackground(theme) }"></span>{{ $t('pw.option.' + theme) }}</button>
              </span>
              <!-- size steps: the step edited in the font size row and shown in
                   the preview ("normal" = the base size, if the element has one) -->
              <span
                v-else-if="st.category === 'sizes' && fontSizesForGroup(stInfo(st).elementKey)"
                class="pw-pill pw-theme-switch"
                role="group"
              >
                <button
                  v-for="step in sizeStepOptions(stInfo(st).elementKey)"
                  :key="'fs-' + step"
                  type="button"
                  class="pw-tool"
                  :aria-pressed="stepOf(stInfo(st).elementKey) === step ? 'true' : 'false'"
                  @click="$set(previewSteps, stInfo(st).elementKey, step)"
                >{{ stepLabel(stInfo(st).elementKey, step) }}</button>
              </span>
            </div>
            <div class="pw-card pw-field-table">
          <!-- Text / Sizes fields -->
          <template v-if="stInfo(st).category !== 'colors'">
          <!-- the size step chosen in the card heading as a row of its own
               (headings have no base size; without a step "lg" applies) -->
          <template v-if="stInfo(st).category === 'sizes' && fontSizesForGroup(stInfo(st).elementKey) && stepOf(stInfo(st).elementKey) !== 'normal'">
              <div
                v-for="(sizeEntry, sizeName) in chosenStep(stInfo(st).elementKey)"
                :key="'sz-' + sizeName"
                class="pw-field-row"
              >
                <div class="k-input" data-type="text">
                  <span class="k-input-element pw-field-row-inner">
                    <div class="pw-field-row-label-col">
                      <label class="pw-field-row-label">{{ $t('prw.prop.font-size') }}</label>
                    </div>
                    <div class="pw-field-row-options">
                      <span v-for="bp in [previewBp]" :key="bp" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="sizeEntry.step || 0.1"
                            :min="sizeEntry.min"
                            :max="sizeEntry.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :value="stripUnit(getFontSizeOverride(bp, sizeName) || sizeEntry[bp])"
                            @change="setFontSizeValue(bp, sizeName, $event.target.value, sizeEntry[bp], sizeEntry.unit)"
                          />
                          <span class="pw-element-unit">{{ sizeEntry.unit || 'rem' }}</span>
                        </span>
                        <span class="pw-px-calculator">{{ toPx(getFontSizeOverride(bp, sizeName) || sizeEntry[bp], sizeEntry.unit || 'rem') }}</span>
                      </span>
                      <!-- switch the breakpoint (shared with the preview) -->
                      <span class="pw-pill pw-bp-switch" role="group">
                        <button
                          v-for="b in ['default', 'lg', 'xl']"
                          :key="'sw-' + b"
                          type="button"
                          class="pw-tool"
                          :title="bpLabel(b)"
                          :aria-label="bpLabel(b)"
                          :aria-pressed="previewBp === b ? 'true' : 'false'"
                          @click="previewBp = b"
                        ><k-icon :type="bpIcon(b)" /></button>
                      </span>
                    </div>
                  </span>
                </div>
              </div>
          </template>
          <!-- media corners: square (all radii 0) or custom (the four radii), as for the blocks -->
          <div v-if="st.elementKey === 'media' && st.category === 'shape'" :key="'media-shape-' + st.key" class="pw-field-row">
            <div class="k-input" data-type="text">
              <span class="k-input-element pw-field-row-inner">
                <div class="pw-field-row-label-col">
                  <label class="pw-field-row-label">{{ $t('prw.element.button-shape') }}</label>
                </div>
                <div class="pw-field-row-options">
                  <k-toggles-input
                    :value="mediaShape()"
                    :options="[{ value: 'square', text: $t('pw.option.square') }, { value: 'custom', text: $t('pw.option.round') }]"
                    :grow="false"
                    :required="true"
                    @input="setMediaShape"
                  />
                </div>
              </span>
            </div>
          </div>
          <template v-for="(fieldGroup, gIdx) in groupedVarFields(stInfo(st).group, stInfo(st).category)">
            <!-- Group header row -->
            <div v-if="fieldGroup.header && !isCornerGroup(fieldGroup)" :key="'vgh-' + gIdx" class="pw-group-header">
              <div class="pw-field-row-label-col"></div>
              <div class="pw-group-header-labels" :class="'pw-group-type-' + fieldGroup.fieldType">
                <span v-for="label in fieldGroup.header" :key="label" class="pw-group-column-cell"><span class="pw-group-column-label">{{ translateLabel(label) }}</span></span>
              </div>
            </div>
            <!-- Field rows in group -->
            <template v-for="(field, fIdx) in fieldGroup.fields">
            <!-- four values by side (paddings): a row per axis, horizontal
                 (left, right) and vertical (top, bottom), with the side icons -->
            <template v-if="isSides(field.def)">
              <div
                v-for="axis in [{ key: 'h', label: 'prw.label.leftRight', idx: [3, 1] }, { key: 'v', label: 'prw.label.topBottom', idx: [0, 2] }]"
                :key="'ax-' + gIdx + '-' + fIdx + '-' + axis.key"
                class="pw-field-row"
                :data-guide="guides ? (axis.key === 'v' ? 'padding-y' : 'padding') : null"
                @focusin="guides && (hoveredArea = field.varName + '-' + axis.key)"
                @focusout="hoveredArea = null"
              >
                <div class="k-input" data-type="text">
                  <span class="k-input-element pw-field-row-inner">
                    <div class="pw-field-row-label-col">
                      <label class="pw-field-row-label">{{ $t(axis.label) }}</label>
                    </div>
                    <div class="pw-field-row-options pw-corner-grid pw-side-grid pw-axis-grid">
                      <span v-for="idx in axis.idx" :key="idx" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="field.def.max"
                            class="pw-element-input pw-element-input-number"
                            :value="stripUnit(getQuadValue(field.varName, idx) || field.def.value[idx])"
                            @change="setQuadValue(field.varName, idx, $event.target.value, field.def)"
                          />
                          <span class="pw-element-unit">{{ field.def.unit }}</span>
                        </span>
                        <span v-if="field.def.unit !== 'px'" class="pw-px-calculator">{{ toPx(getQuadValue(field.varName, idx) || field.def.value[idx], field.def.unit, field.varName) }}</span>
                        <k-icon :type="['grid-top', 'grid-right', 'grid-bottom', 'grid-left'][idx]" class="pw-side-icon" />
                      </span>
                    </div>
                  </span>
                </div>
              </div>
            </template>
            <!-- the base font size only while the step "normal" is chosen; the
                 button's and media's corner radii only for custom corners -->
            <div
              v-else-if="!(field.varName.endsWith('-font-size') && fontSizesForGroup(stInfo(st).elementKey) && stepOf(stInfo(st).elementKey) !== 'normal') && !(field.varName === 'button-border-radius' && buttonShape() !== 'custom') && !(field.varName === 'media-radius' && mediaShape() !== 'custom') && !(['button-width', 'button-content-align'].includes(field.varName) && buttonWidthMode() !== 'manual') && !hiddenGlowVar(field.varName) && !hiddenBreadcrumbVar(field.varName) && !hiddenZoomVar(field.varName)"
              :key="'vf-' + gIdx + '-' + fIdx"
              class="pw-field-row"
              :data-guide="guideType(field.varName)"
              :class="{
                'pw-dual-first': field.isFollowedByState,
                'pw-dual-next': field.isState,
              }"
              @focusin="guides && hasArea(field.varName) && (hoveredArea = field.varName)"
              @focusout="hoveredArea = null"
            >
              <div class="k-input" data-type="text">
                <span class="k-input-element pw-field-row-inner">
                  <div class="pw-field-row-label-col">
                    <label class="pw-field-row-label" v-html="field.label"></label>
                  </div>
                  <div class="pw-field-row-options" :class="[fieldGroup.header ? 'pw-group-type-' + fieldGroup.fieldType : '', { 'pw-corner-grid': isCorners(field.def) || isSides(field.def), 'pw-side-grid': isSides(field.def) }]">
                    <!-- Font family selector -->
                    <select
                      v-if="field.def.type === 'font-family'"
                      class="pw-element-input pw-font-select"
                      :value="fontSelectValue(field.varName, field.def.value)"
                      @change="setValue(field.varName, $event.target.value, field.def.value)"
                    >
                      <option v-for="opt in fontFamilyOptions" :key="opt.value" :value="opt.value">{{ opt.text }}</option>
                    </select>
                    <!-- Toggles for options -->
                    <k-toggles-input
                      v-else-if="field.def.options"
                      :value="getOverrideValue(field.varName) || field.def.value"
                      :options="filteredOptions(field.varName, field.def.options)"
                      :grow="false"
                      :required="true"
                      @input="setValue(field.varName, $event, field.def.value)"
                    />
                    <!-- Multi-value -->
                    <template v-else-if="field.type === 'multi-value'">
                      <span v-for="(val, idx) in field.def.value" :key="idx" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="field.def.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :value="stripUnit(getQuadValue(field.varName, idx) || val)"
                            @change="setQuadValue(field.varName, idx, $event.target.value, field.def)"
                          />
                          <span class="pw-element-unit">{{ field.def.unit }}</span>
                        </span>
                        <span v-if="field.def.unit !== 'px'" class="pw-px-calculator">{{ toPx(getQuadValue(field.varName, idx) || val, field.def.unit, field.varName) }}</span>
                        <!-- paddings: the side as Kirby's grid icon -->
                        <k-icon v-if="isSides(field.def)" :type="['grid-top', 'grid-right', 'grid-bottom', 'grid-left'][idx]" class="pw-side-icon" />
                      </span>
                    </template>
                    <!-- Responsive -->
                    <template v-else-if="field.type === 'responsive'">
                      <span v-for="bp in [previewBp]" :key="bp" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="responsiveUnit(field, bp) === '%' ? 100 : field.def.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :value="stripUnit(getResponsiveOverride(field.varName, bp) || field.def[bp])"
                            @change="setResponsiveValue(field.varName, bp, $event.target.value, field.def[bp], responsiveUnit(field, bp))"
                          />
                          <!-- values with a choice of unit (e.g. the button width: rem or %):
                               the unit as a select in place of its label -->
                          <span v-if="field.def.units" class="pw-element-unit pw-element-unit-choice">
                            <button
                              type="button"
                              class="pw-unit-button"
                              aria-haspopup="menu"
                              :aria-label="$t('prw.label.unit')"
                              @click="unitMenu(field.varName).toggle()"
                            >{{ responsiveUnit(field, bp) }}<k-icon type="angle-down" /></button>
                            <k-dropdown-content :ref="'unit-' + field.varName" align-x="start" class="pw-unit-menu">
                              <nav class="k-navigate">
                                <button
                                  v-for="u in field.def.units"
                                  :key="'u-' + u"
                                  type="button"
                                  class="k-dropdown-item k-button pw-menu-item"
                                  data-has-text="true"
                                  :aria-current="responsiveUnit(field, bp) === u ? 'true' : undefined"
                                  @click="unitMenu(field.varName).close(); setResponsiveUnit(field, bp, u)"
                                >
                                  <span class="k-button-text">{{ u }}</span>
                                </button>
                              </nav>
                            </k-dropdown-content>
                          </span>
                          <span v-else class="pw-element-unit">{{ responsiveUnit(field, bp) }}</span>
                        </span>
                        <span v-if="!['px', '%'].includes(responsiveUnit(field, bp))" class="pw-px-calculator">{{ toPx(getResponsiveOverride(field.varName, bp) || field.def[bp], field.def.unit, field.varName) }}</span>
                      </span>
                      <!-- switch the breakpoint (shared with the preview) -->
                      <span class="pw-pill pw-bp-switch" role="group">
                        <button
                          v-for="b in ['default', 'lg', 'xl']"
                          :key="'sw-' + b"
                          type="button"
                          class="pw-tool"
                          :title="bpLabel(b)"
                          :aria-label="bpLabel(b)"
                          :aria-pressed="previewBp === b ? 'true' : 'false'"
                          @click="previewBp = b"
                        ><k-icon :type="bpIcon(b)" /></button>
                      </span>
                    </template>
                    <!-- Single value with unit -->
                    <template v-else-if="field.def.unit !== undefined">
                      <span class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="field.def.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :value="stripUnit(getOverrideValue(field.varName) || field.def.value)"
                            @change="setUnitValue(field.varName, $event.target.value, field.def.value, field.def.unit)"
                          />
                          <span class="pw-element-unit">{{ field.def.unit }}</span>
                        </span>
                        <span v-if="!['px', '%'].includes(field.def.unit)" class="pw-px-calculator">{{ toPx(getOverrideValue(field.varName) || field.def.value, field.def.unit, field.varName) }}</span>
                      </span>
                    </template>
                  </div>
                </span>
              </div>
              <k-button v-if="hasFieldOverride(field)" class="pw-field-reset" :text="$t('prw.label.reset')" :title="$t('prw.label.reset')" icon="undo" size="xs" variant="filled" @click="resetField(field)" />
            </div>
            <!-- style card: the colours (border, background) right after the
                 border width, before the shadow -->
            <template v-if="stInfo(st).category === 'style' && field.varName === 'button-border-width'">
              <div
                v-for="colorField in (groupedColorFields(stInfo(st).group, 'style')[0] || {}).fields || []"
                :key="'sc-' + colorField.varName"
                class="pw-field-row"
              >
                <div class="k-input" data-type="text">
                  <span class="k-input-element pw-field-row-inner">
                    <div class="pw-field-row-label-col">
                      <label class="pw-field-row-label" v-html="colorField.label"></label>
                    </div>
                    <div class="pw-field-row-options">
                      <span class="pw-state-grid">
                        <span v-for="stateField in colorField.states" :key="stateField.varName" class="pw-state-cell">
                          <span v-if="stateField.state !== 'normal'" class="pw-state-pill" :class="'pw-state-' + stateField.state">:{{ $t('prw.state.' + stateField.state) }}</span>
                          <pw-color-field-row
                            :group="colorTheme"
                            :var-name="stateField.varName"
                            :default-value="stateField.colorVal[colorTheme] || ''"
                            :override-value="getColorOverrideValue(colorTheme, stateField.varName)"
                            @update:value="setColorValue(colorTheme, stateField.varName, $event, stateField.colorVal[colorTheme] || '')"
                          />
                        </span>
                      </span>
                    </div>
                  </span>
                </div>
              </div>
            </template>
            </template>
            <!-- Group end spacing -->
            <div v-if="fieldGroup.header" :key="'vge-' + gIdx" class="pw-group-end"></div>
          </template>

          </template>

          <!-- Colors -->
          <template v-if="hasColorRows(stInfo(st).category) && (stInfo(st).category !== 'style' || st.elementKey !== 'button')">
          <template v-for="(fieldGroup, gIdx) in groupedColorFields(stInfo(st).group, stInfo(st).category)">
            <!-- Group header row -->
            <div v-if="fieldGroup.header && !isCornerGroup(fieldGroup)" :key="'gh-' + gIdx" class="pw-group-header">
              <div class="pw-field-row-label-col"></div>
              <div class="pw-group-header-labels" :class="'pw-group-type-' + fieldGroup.fieldType">
                <span v-for="label in fieldGroup.header" :key="label" class="pw-group-column-cell"><span class="pw-group-column-label">{{ translateLabel(label) }}</span></span>
              </div>
            </div>
            <!-- Field rows in group -->
            <template v-for="(field, fIdx) in fieldGroup.fields">
            <div
              :key="'gf-' + gIdx + '-' + fIdx"
              class="pw-field-row"
              :class="{
                'pw-dual-first': field.isFollowedByState || (field.varName.endsWith('-font-size') && fontSizesForGroup(stInfo(st).elementKey) && openSections[st.key + '-sizes']),
                'pw-dual-next': field.isState,
              }"
            >
              <div class="k-input" data-type="text">
                <span class="k-input-element pw-field-row-inner">
                  <div class="pw-field-row-label-col">
                    <template v-if="field.varName.endsWith('-font-size') && fontSizesForGroup(stInfo(st).elementKey)">
                      <button
                        type="button"
                        class="pw-sizes-toggle"
                        @click.prevent="$set(openSections, st.key + '-sizes', !openSections[st.key + '-sizes'])"
                      >
                        <k-icon class="pw-sizes-chevron" :type="openSections[st.key + '-sizes'] ? 'angle-down' : 'angle-right'" />
                        <span>{{ field.label }}</span>
                      </button>
                    </template>
                    <label v-else class="pw-field-row-label" v-html="field.label"></label>
                  </div>
                  <div class="pw-field-row-options" :class="[fieldGroup.header ? 'pw-group-type-' + fieldGroup.fieldType : '', { 'pw-corner-grid': isCorners(field.def) || isSides(field.def), 'pw-side-grid': isSides(field.def) }]">
                    <!-- Font family selector -->
                    <select
                      v-if="field.def.type === 'font-family'"
                      class="pw-element-input pw-font-select"
                      :value="fontSelectValue(field.varName, field.def.value)"
                      @change="setValue(field.varName, $event.target.value, field.def.value)"
                    >
                      <option v-for="opt in fontFamilyOptions" :key="opt.value" :value="opt.value">{{ opt.text }}</option>
                    </select>
                    <!-- Toggles for options -->
                    <k-toggles-input
                      v-else-if="field.def.options"
                      :value="getOverrideValue(field.varName) || field.def.value"
                      :options="filteredOptions(field.varName, field.def.options)"
                      :grow="false"
                      :required="true"
                      @input="setValue(field.varName, $event, field.def.value)"
                    />
                    <!-- Multi-value (padding, border-radius: 1 row, N inputs) -->
                    <template v-else-if="field.type === 'multi-value'">
                      <span v-for="(val, idx) in field.def.value" :key="idx" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="field.def.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :class="{ 'is-default': !getQuadValue(field.varName, idx) }"
                            :value="stripUnit(getQuadValue(field.varName, idx) || val)"
                            @change="setQuadValue(field.varName, idx, $event.target.value, field.def)"
                          />
                          <span v-if="field.def.unit" class="pw-element-unit">{{ field.def.unit }}</span>
                        </span>
                        <span v-if="field.def.unit !== 'px'" class="pw-px-calculator">{{ toPx(getQuadValue(field.varName, idx) || val, field.def.unit, field.varName) }}</span>
                      </span>
                    </template>
                    <!-- Responsive (default/lg/xl) -->
                    <template v-else-if="field.type === 'responsive'">
                      <span v-for="bp in [previewBp]" :key="bp" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="field.def.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :class="{ 'is-default': !getResponsiveOverride(field.varName, bp) }"
                            :value="stripUnit(getResponsiveOverride(field.varName, bp) || field.def[bp])"
                            @change="setResponsiveValue(field.varName, bp, $event.target.value, field.def[bp], field.def.unit)"
                          />
                          <span v-if="field.def.unit" class="pw-element-unit">{{ field.def.unit }}</span>
                        </span>
                        <span v-if="field.def.unit !== 'px'" class="pw-px-calculator">{{ toPx(getResponsiveOverride(field.varName, bp) || field.def[bp], field.def.unit, field.varName) }}</span>
                      </span>
                      <!-- switch the breakpoint (shared with the preview) -->
                      <span class="pw-pill pw-bp-switch" role="group">
                        <button
                          v-for="b in ['default', 'lg', 'xl']"
                          :key="'sw-' + b"
                          type="button"
                          class="pw-tool"
                          :title="bpLabel(b)"
                          :aria-label="bpLabel(b)"
                          :aria-pressed="previewBp === b ? 'true' : 'false'"
                          @click="previewBp = b"
                        ><k-icon :type="bpIcon(b)" /></button>
                      </span>
                    </template>
                    <!-- Theme colors (default/variant/variant2) -->
                    <!-- colour with hover/active: the three states side by side -->
                    <template v-else-if="field.type === 'state-colors'">
                      <span class="pw-state-grid">
                        <span v-for="stateField in field.states" :key="stateField.varName" class="pw-state-cell">
                          <!-- hover/active: the purple state pill (as before in the labels) -->
                          <span v-if="stateField.state !== 'normal'" class="pw-state-pill" :class="'pw-state-' + stateField.state">:{{ $t('prw.state.' + stateField.state) }}</span>
                          <pw-color-field-row
                            :group="colorTheme"
                            :var-name="stateField.varName"
                            :default-value="stateField.colorVal[colorTheme] || ''"
                            :override-value="getColorOverrideValue(colorTheme, stateField.varName)"
                            @update:value="setColorValue(colorTheme, stateField.varName, $event, stateField.colorVal[colorTheme] || '')"
                          />
                        </span>
                      </span>
                    </template>
                    <template v-else-if="field.type === 'theme-color'">
                      <pw-color-field-row
                        v-for="theme in [colorTheme]"
                        :key="theme"
                        :group="theme"
                        :var-name="field.varName"
                        :default-value="field.colorVal[theme] || ''"
                        :override-value="getColorOverrideValue(theme, field.varName)"
                        @update:value="setColorValue(theme, field.varName, $event, field.colorVal[theme] || '')"
                      />
                    </template>
                    <!-- Number input with unit -->
                    <template v-else-if="field.def.unit !== undefined">
                      <span class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="field.def.step || 0.1"
                            :min="field.def.min"
                            :max="field.def.max"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :class="{ 'is-default': !getOverrideValue(field.varName) }"
                            :value="stripUnit(getOverrideValue(field.varName) || field.def.value)"
                            @change="setUnitValue(field.varName, $event.target.value, field.def.value, field.def.unit)"
                          />
                          <span v-if="field.def.unit" class="pw-element-unit">{{ field.def.unit }}</span>
                        </span>
                        <span v-if="!['px', '%'].includes(field.def.unit)" class="pw-px-calculator">{{ toPx(getOverrideValue(field.varName) || field.def.value, field.def.unit, field.varName) }}</span>
                      </span>
                      <span v-if="field.def.help" class="pw-element-help">{{ helpText(field.def.help) }}</span>
                    </template>
                    <!-- Text input -->
                    <template v-else>
                      <input
                        type="text"
                        class="pw-element-input"
                        :placeholder="field.def.value"
                        :value="getOverrideValue(field.varName)"
                        @input="setValue(field.varName, $event.target.value, field.def.value)"
                      />
                      <span v-if="field.def.help" class="pw-element-help">{{ helpText(field.def.help) }}</span>
                    </template>
                  </div>
                </span>
              </div>
              <k-button v-if="hasFieldOverride(field)" class="pw-field-reset" :text="$t('prw.label.reset')" :title="$t('prw.label.reset')" icon="undo" size="xs" variant="filled" @click="resetField(field)" />
            </div>
            <!-- Sizes rows (appear after font-size row when toggled) -->
            <template v-if="field.varName.endsWith('-font-size') && fontSizesForGroup(stInfo(st).elementKey) && openSections[st.key + '-sizes']">
              <div
                v-for="(sizeVal, sizeName) in fontSizesForGroup(stInfo(st).elementKey).vars"
                :key="'size-' + sizeName"
                class="pw-field-row pw-dual-first pw-dual-next"
              >
                <div class="k-input" data-type="text">
                  <span class="k-input-element pw-field-row-inner">
                    <div class="pw-field-row-label-col">
                      <label class="pw-field-row-label pw-sizes-label">{{ stepLabel(stInfo(st).elementKey, sizeName.split('-').pop()) }}</label>
                    </div>
                    <div class="pw-field-row-options pw-group-type-responsive">
                      <span v-for="bp in [previewBp]" :key="bp" class="pw-element-field">
                        <span class="pw-element-input-wrap">
                          <input
                            v-pw-autosize
                            type="text"
                            inputmode="decimal"
                            :step="fontSizesForGroup(stInfo(st).elementKey).step || 0.1"
                            min="0.1"
                            max="20"
                            class="pw-element-input pw-element-input-number pw-px-calculator-input"
                            :class="{ 'is-default': !getFontSizeOverride(bp, sizeName) }"
                            :value="stripUnit(getFontSizeOverride(bp, sizeName) || sizeVal[bp])"
                            @change="setFontSizeValue(bp, sizeName, $event.target.value, sizeVal[bp], 'rem')"
                          />
                          <span class="pw-element-unit">rem</span>
                        </span>
                        <span class="pw-px-calculator">{{ toPx(getFontSizeOverride(bp, sizeName) || sizeVal[bp], 'rem') }}</span>
                      </span>
                      <!-- switch the breakpoint (shared with the preview) -->
                      <span class="pw-pill pw-bp-switch" role="group">
                        <button
                          v-for="b in ['default', 'lg', 'xl']"
                          :key="'sw-' + b"
                          type="button"
                          class="pw-tool"
                          :title="bpLabel(b)"
                          :aria-label="bpLabel(b)"
                          :aria-pressed="previewBp === b ? 'true' : 'false'"
                          @click="previewBp = b"
                        ><k-icon :type="bpIcon(b)" /></button>
                      </span>
                    </div>
                  </span>
                </div>
              </div>
            </template>
            </template>
            <!-- Group end spacing -->
            <div v-if="fieldGroup.header" :key="'ge-' + gIdx" class="pw-group-end"></div>
          </template>
          </template>
            </div>
            <!-- a help text below the card where there is something not seen here -->
            <k-text v-if="cardHelp(st)" size="tiny" class="k-help pw-card-help" :html="cardHelp(st)" />
          </section>
          </template>
        </div>
    </section>
  </div>
</template>

<script>
import autosize from '../../directives/autosize.js';
import { readPreviewBp, savePreviewBp } from '../../helpers/preview-bp.js';
import { glowShadows, GLOW_COLORS } from '../../helpers/glow.js';
import { leadlineState, leadlineBinding, leadlineTop } from '../../helpers/leadline.js';

export default {
  directives: { 'pw-autosize': autosize },
  props: {
    // preview guides on/off (shared, .sync)
    guides: { type: Boolean, default: false },
    // themes to offer: default + the variants switched on in the settings
    themes: { type: Array, default: () => ['default', 'variant', 'variant2', 'variant3'] },
    // element chosen in the header's select (Overview)
    selectedElement: { type: String, default: null },
    // the elements tab is showing: its previews appear in the sidebar
    previewActive: { type: Boolean, default: false },
    elementDefaults: {
      type: Object,
      default: () => ({}),
    },
    elementOverrides: {
      type: Object,
      default: () => ({}),
    },
    globalDefaults: {
      type: Object,
      default: () => ({}),
    },
    globalOverrides: {
      type: Object,
      default: () => ({}),
    },
    fonts: {
      type: Object,
      default: () => ({}),
    },
    fontDefaults: {
      type: Object,
      default: () => ({}),
    },
    fontOverrides: {
      type: Object,
      default: () => ({}),
    },
    bodyDefaultFont: {
      type: String,
      default: 'Inter',
    },
    savedOverrides: {
      type: Object,
      default: () => ({}),
    },
    discardKey: {
      type: Number,
      default: 0,
    },
  },
  data() {
    return {
      activeElement: null,
      // breakpoint shown in the preview sidebar
      previewBp: readPreviewBp(),
      // theme whose colours the colour rows show
      colorTheme: 'default',
      // size step shown in the preview (headings without a base size)
      // size step per element (edited and previewed): heading → "lg",
      // elements with a base size → "normal"
      previewSteps: {},
      // heading preview with the text marking / the flourish
      previewMarked: false,
      // the value whose question mark is hovered: its area tinted
      hoveredArea: null,
      // the buttons preview: the second button below the first (then the gap
      // between them is a row gap)
      buttonsWrapped: false,
      previewFlourish: false,
      // media preview with a sample image
      // media radii kept while the corners are square
      mediaCustomRadius: null,
      openSections: {},
      resetFields: new Set(),
    };
  },
  watch: {
    // remembered for the next visit
    previewBp(bp) {
      savePreviewBp(bp);
    },
    savedOverrides: {
      handler() { this.resetFields = new Set(); },
    },
    discardKey() { this.resetFields = new Set(); },
    pillGroups: {
      immediate: true,
      handler(g) {
        if (!this.activeElement && g) {
          const keys = Object.keys(g);
          if (keys.length) this.activeElement = keys[0];
        }
      },
    },
    themes(list) {
      if (!list.includes(this.colorTheme)) this.colorTheme = 'default';
    },
    selectedElement: {
      immediate: true,
      handler(key) {
        if (key && key !== this.activeElement) this.activeElement = key;
      },
    },
    activeElement: {
      immediate: true,
      handler(key) { this.$emit('update:selectedElement', key); },
    },
  },
  mounted() {
    this.onResize = () => this.measureButtons();
    window.addEventListener('resize', this.onResize);
    this.measureButtons();
  },
  updated() {
    this.measureButtons();
  },
  beforeDestroy() {
    window.removeEventListener('resize', this.onResize);
  },
  computed: {
    groups() {
      const result = {};
      for (const [key, val] of Object.entries(this.elementDefaults)) {
        if (val && typeof val === 'object' && (val.vars || val.colors)) {
          result[key] = val;
        }
      }
      return result;
    },
    elementGrouping() {
      return { cite: 'quote', caption: 'media' };
    },
    pillGroups() {
      const result = {};
      for (const [key, val] of Object.entries(this.groups)) {
        if (!this.elementGrouping[key]) {
          result[key] = val;
        }
      }
      return result;
    },
    fontFamilyOptions() {
      const allFonts = { ...(this.fonts.builtin || {}), ...(this.fonts.project || {}) };
      const seen = new Set();
      const options = [{ value: 'default', text: this.$t('prw.label.defaultFont', { font: this.bodyDefaultFont }) }];
      for (const font of Object.values(allFonts)) {
        if (!seen.has(font.family) && font.family !== this.bodyDefaultFont) {
          seen.add(font.family);
          options.push({ value: font.family, text: font.family });
        }
      }
      return options;
    },
  },
  methods: {
    // four corner values (top-left, top-right, bottom-left, bottom-right):
    // shown as a 2×2 grid in the cell, like the corners themselves
    // corner values in the 2×2 grid carry their own glyphs: no column labels
    // element with a base font size (e.g. editor); headings have steps only
    hasBaseFontSize(elementKey) {
      return !!this.elementDefaults[elementKey]?.vars?.[elementKey + '-font-size'];
    },
    // step of an element: chosen, else "normal" (base size) or "lg"
    stepOf(elementKey) {
      return this.previewSteps[elementKey] || (this.hasBaseFontSize(elementKey) ? 'normal' : 'lg');
    },
    // pills of the size card: "normal" first when the element has a base size
    sizeStepOptions(elementKey) {
      const steps = this.fontSteps(elementKey);
      return this.hasBaseFontSize(elementKey) ? ['normal', ...steps] : steps;
    },
    // the size steps of an element (xs, sm … 3xl)
    fontSteps(elementKey) {
      const vars = this.fontSizesForGroup(elementKey)?.vars || {};
      return Object.keys(vars).map(name => name.replace(elementKey + '-size-', ''));
    },
    // guide colour of a row while the preview guides are on (a stripe at the
    // label, as in the block defaults): the paragraph spacing, and the
    // flourish's outer spacing when the flourish is shown (cyan lines)
    guideType(varName) {
      if (!this.guides) return null;
      // the paragraph spacing violet (inside the element), apart from the
      // cyan space below it
      if (varName.endsWith('-paragraph-spacing')) return 'row';
      // buttons: the gap between rows is the second gap (violet)
      if (varName === 'button-row-gap') return 'row';
      if (varName === 'item-title-spacing') return 'margin';
      if (varName.endsWith('cite-spacing') || varName === 'caption-spacing' || varName === 'button-gap') return 'margin';
      // the space after an element (tagline, heading, text)
      if (/^(tagline|heading|editor|list|quote|media)-spacing$/.test(varName)) return 'margin';
      // buttons: the space below and above, the third gap with theirs (orange)
      if (varName === 'button-spacing' || varName === 'button-spacing-top') return 'text';
      // buttons: the gap between icon and text, the third gap (orange)
      if (varName === 'button-icon-gap') return 'text';
      // lists: the indent as a padding (magenta), the gap between the points
      // the third gap (orange)
      // (the numbers' indent the second padding: green)
      if (varName === 'list-indent') return 'padding';
      if (varName === 'list-number-indent') return 'padding-y';
      if (varName === 'list-item-spacing') return 'text';
      if (!this.previewFlourish) return null;
      // the heading's gaps: space below cyan, flourish above violet, below orange
      if (varName.endsWith('-flourish-margin-top')) return 'row';
      if (varName.endsWith('-flourish-margin-bottom')) return 'text';
      return null;
    },
    // button corners: square, round or custom (then the radii apply)
    // media corners: square when all four radii are 0
    mediaShape() {
      const def = this.elementDefaults.media?.vars?.['media-radius']?.value || [];
      const ov = (this.elementOverrides.global || {})['media-radius'];
      const radii = Array.isArray(ov) ? ov : def;
      return radii.length && radii.every(r => parseFloat(r) === 0) ? 'square' : 'custom';
    },
    // square sets the radii to 0 (keeping the custom ones to switch back)
    setMediaShape(shape) {
      const overrides = JSON.parse(JSON.stringify(this.elementOverrides));
      if (!overrides.global) overrides.global = {};
      if (shape === 'square') {
        if (this.mediaShape() === 'custom') this.mediaCustomRadius = overrides.global['media-radius'] || null;
        overrides.global['media-radius'] = ['0rem', '0rem', '0rem', '0rem'];
      } else if (this.mediaCustomRadius) {
        overrides.global['media-radius'] = [...this.mediaCustomRadius];
      } else {
        delete overrides.global['media-radius'];
      }
      if (Object.keys(overrides.global).length === 0) delete overrides.global;
      this.$emit('update:overrides', overrides);
    },
    buttonShape() {
      return this.getOverrideValue('button-shape') || this.elementDefaults.button?.vars?.['button-shape']?.value || 'custom';
    },
    // button width: automatic or the same manual width for all buttons
    buttonWidthMode() {
      return this.getOverrideValue('button-width-mode') || this.elementDefaults.button?.vars?.['button-width-mode']?.value || 'auto';
    },
    // button shadow: the chosen step's CSS (generates in elements.json)
    // the tagline's line: a choice or measure (override, else default)
    leadlineValue(name, start) {
      return this.getOverrideValue(name) || this.elementDefaults.tagline?.vars?.[name]?.value || start;
    },
    // the preview: the line's look – a straight solid one (form and style are
    // chosen per tagline in the blocks) – its attributes and variables (the
    // preview column's edge as the screen's; the grid's edge: a gutter), the space above for it
    previewLeadline(theme) {
      const state = leadlineState((name) => this.leadlineValue(name, ''), 'straight', 'left', 'solid');
      if (!state) return null;
      const color = this.getColorOverrideValue(theme, 'element-tagline-leadline')
        || this.getColorOverrideValue(theme, 'element-tagline-text')
        || this.elementDefaults.tagline?.colors?.['element-tagline-text']?.[theme] || '#000';
      const get = (name) => this.leadlineValue(name, '');
      const binding = leadlineBinding(state, get, color, state.reach === 'grid' ? '24px' : '2000px');
      binding.style.display = 'block';
      binding.style.marginTop = 'calc(' + leadlineTop(state, get) + ')';
      // (a new element for each change: running in plays again)
      binding.key = JSON.stringify([state, color, binding.style['--pw-ll-offset'], binding.style['--pw-ll-bend'], binding.style['--pw-ll-x']]);
      return binding;
    },
    // the glow's choices of the button style chosen in the card (its heading)
    glowSuffix() {
      return ['variant', 'variant2', 'variant3'].includes(this.colorTheme) ? '-' + this.colorTheme : '';
    },
    glowValue(name, start, sfx = this.glowSuffix()) {
      return this.getOverrideValue(name + sfx) || this.elementDefaults.button?.vars?.[name + sfx]?.value || start;
    },
    // a glow row of another button style, or colour and strength without a glow
    hiddenGlowVar(varName) {
      if (!varName.startsWith('button-glow')) return false;
      const base = varName.replace(/-variant\d?$/, '');
      if (varName !== base + this.glowSuffix()) return true;
      return base !== 'button-glow' && this.glowValue('button-glow', 'off') === 'off';
    },
    // the preview's glow of a button style (null when off)
    previewGlow(theme) {
      const sfx = ['variant', 'variant2', 'variant3'].includes(theme) ? '-' + theme : '';
      const mode = this.glowValue('button-glow', 'off', sfx);
      if (!['always', 'hover'].includes(mode)) return null;
      const color = GLOW_COLORS[this.glowValue('button-glow-color', 'cyan', sfx)]
        || this.getColorOverrideValue(theme, 'element-button-glow') || this.elementDefaults.button?.colors?.['element-button-glow']?.[theme] || '#22d3ee';
      const k = this.glowValue('button-glow-strength', 'subtle', sfx) === 'strong' ? 1.6 : 1;
      return { mode, ...glowShadows(mode, color, k, 0, 0.5) };
    },
    buttonShadow() {
      const def = this.elementDefaults.button?.vars?.['button-shadow'];
      if (!def) return 'none';
      const step = this.getOverrideValue('button-shadow') || def.value;
      return def.generates?.['button-shadow']?.[step] || 'none';
    },
    // buttons preview: is the second button in a row of its own? (the
    // preview sits in the sidebar, moved there by the portal)
    measureButtons() {
      this.$nextTick(() => {
        const box = document.querySelector('.pw-preview-column .pw-element-preview-buttons');
        const first = box && box.querySelector('.pw-element-preview-button');
        const second = box && box.querySelector('.pw-element-preview-button-second');
        const wrapped = !!(first && second && second.offsetTop > first.offsetTop + 1);
        if (wrapped !== this.buttonsWrapped) this.buttonsWrapped = wrapped;
      });
    },
    // the help text below a card (sizes, marking, flourish, colours, zoom)
    cardHelp(st) {
      // (the buttons: form, gaps and icon of their own)
      const own = { 'list:marker': 'prw.hint.listMarker', 'list:number': 'prw.hint.listNumber', 'list:spacing': 'prw.hint.listSpacing', 'button:shape': 'prw.hint.buttonShape', 'button:margin': 'prw.hint.buttonMargin', 'button:icon': 'prw.hint.buttonIcon', 'button:glow': 'prw.hint.buttonGlow', 'tagline:leadline': 'prw.hint.taglineLeadline', 'breadcrumb:display': 'prw.hint.breadcrumbDisplay' };
      if (own[st.elementKey + ':' + st.category]) return this.$t(own[st.elementKey + ':' + st.category]);
      const keys = { sizes: 'prw.hint.cardSizes', marked: 'prw.hint.cardMarked', flourish: 'prw.hint.cardFlourish', colors: 'prw.hint.cardColors', zoom: 'prw.hint.cardZoom' };
      return keys[st.category] ? this.$t(keys[st.category]) : '';
    },
    // media: the caption's gap to the image or video
    captionGap() {
      return this.getOverrideValue('caption-spacing') || this.elementDefaults.caption?.vars?.['caption-spacing']?.value || '';
    },
    captionStyle(bp, theme) {
      return { ...this.previewStyle('caption', bp, theme), marginTop: this.guides ? 0 : this.captionGap() };
    },
    // item: the gap between title and description
    itemTitleGap() {
      return this.getOverrideValue('item-title-spacing') || this.elementDefaults.item?.vars?.['item-title-spacing']?.value || '';
    },
    // item: its description, below the title (with guides: the band between)
    itemTextStyle(bp, theme) {
      return { ...this.previewStyle('item-text', bp, theme), marginTop: this.guides ? 0 : this.itemTitleGap(), '--pw-paragraph-gap': this.itemParagraphGap() };
    },
    // block links (Global › Blocks): underline none, always or on hover
    linkDecoration() {
      return (this.globalOverrides.global || {})['block-link-decoration'] || this.globalDefaults.links?.vars?.['block-link-decoration']?.value || 'none';
    },
    // their colour (per variant, with hover) and underline
    linkStyle(theme) {
      const color = (name) => ((this.globalOverrides.global || {})[theme] || {})[name] || this.globalDefaults.colors?.colors?.[name]?.[theme] || '';
      const v = (name) => (this.globalOverrides.global || {})[name] || this.globalDefaults.links?.vars?.[name]?.value || '';
      return {
        '--pw-link': color('block-link'),
        '--pw-link-hover': color('block-link-hover'),
        fontWeight: v('block-link-weight') === 'bold' ? 700 : null,
        textDecorationThickness: v('block-link-thickness'),
        textUnderlineOffset: v('block-link-offset'),
      };
    },
    // item: the space between the description's paragraphs
    itemParagraphGap() {
      return this.getOverrideValue('item-text-paragraph-spacing') || this.elementDefaults.item?.vars?.['item-text-paragraph-spacing']?.value || '';
    },
    // buttons preview: the area of the hovered question mark
    buttonHotClass() {
      return {
        'button-gap': 'is-hot-gap',
        'button-row-gap': 'is-hot-row',
        'button-padding-h': 'is-hot-padding-h',
        'button-padding-v': 'is-hot-padding-v',
        'button-icon-gap': 'is-hot-icon',
      }[this.hoveredArea] || null;
    },
    // gap between buttons (button-gap), as in the frontend
    buttonGap(name = 'button-gap') {
      return this.getOverrideValue(name) || this.elementDefaults.button?.vars?.[name]?.value || '';
    },
    // gap between quote and source, as in the frontend
    // a value with an area in the preview (tinted while the cursor is in its field)
    hasArea(varName) {
      return /^(tagline|heading|editor|list|quote|media|button)-spacing$/.test(varName) || ['editor-paragraph-spacing', 'cite-spacing', 'button-gap', 'button-row-gap', 'button-icon-gap', 'item-title-spacing', 'item-text-paragraph-spacing', 'caption-spacing', 'list-indent', 'list-number-indent', 'list-item-spacing'].includes(varName)
        // the flourish's gaps while the flourish is shown
        || (this.previewFlourish && /-flourish-margin-(top|bottom)$/.test(varName));
    },
    // the space below an element (tagline, heading, text): override, else the plugin's
    buttonSpaceAbove() {
      const value = this.getOverrideValue('button-spacing-top') || this.elementDefaults.button?.vars?.['button-spacing-top']?.value || '';
      return parseFloat(value) ? value : '';
    },
    spaceBelow(groupKey) {
      if (!['tagline', 'heading', 'editor', 'list', 'quote', 'media', 'button'].includes(groupKey)) return '';
      const name = groupKey + '-spacing';
      return this.getOverrideValue(name) || this.elementDefaults[groupKey]?.vars?.[name]?.value || '';
    },
    citeGapStyle(childKey) {
      if (childKey !== 'cite') return {};
      const gap = this.getOverrideValue('cite-spacing') || this.elementDefaults.cite?.vars?.['cite-spacing']?.value || '';
      return { marginTop: gap, '--pw-cite-gap': gap };
    },
    // flourish below the heading, as in the frontend ([data-flourish]): its
    // em values relate to the heading's font size
    flourishStyle(bp, theme) {
      const vars = this.elementDefaults.heading?.vars || {};
      const ov = this.elementOverrides.global || {};
      // responsive values: the override at the device, else its default
      const val = (name, fallback) => {
        const def = vars[name] || {};
        return (ov[bp] || {})[name] || ov[name] || def[bp] || def.default || def.value || fallback;
      };
      const color = ((ov[theme] || {})['element-heading-flourish-color'])
        || this.elementDefaults.heading?.colors?.['element-heading-flourish-color']?.[theme]
        || 'currentColor';
      return {
        display: 'block',
        width: val('heading-flourish-width', '4em'),
        height: val('heading-flourish-height', '0.15em'),
        backgroundColor: color,
      };
    },
    // the flourish's outer spacing as padding of a box around it, so the
    // guides can mark where that spacing ends
    flourishBoxStyle(bp, theme) {
      const vars = this.elementDefaults.heading?.vars || {};
      const ov = this.elementOverrides.global || {};
      // responsive values: the override at the device, else its default
      const val = (name, fallback) => {
        const def = vars[name] || {};
        return (ov[bp] || {})[name] || ov[name] || def[bp] || def.default || def.value || fallback;
      };
      return {
        display: 'block',
        position: 'relative',
        fontSize: this.previewStyle('heading', bp, theme).fontSize,
        paddingTop: val('heading-flourish-margin-top', '0.5em'),
        paddingBottom: val('heading-flourish-margin-bottom', '0'),
        // the same for the tinted areas (guides)
        '--pw-flourish-pt': val('heading-flourish-margin-top', '0.5em'),
        '--pw-flourish-pb': val('heading-flourish-margin-bottom', '0'),
      };
    },
    // only the size step chosen in the card heading: { name: entry }
    chosenStep(elementKey) {
      const name = elementKey + '-size-' + this.stepOf(elementKey);
      const entry = this.fontSizesForGroup(elementKey)?.vars?.[name];
      return entry ? { [name]: entry } : {};
    },
    // a size step's value at a breakpoint (override, else default)
    fontStepValue(elementKey, step, bp) {
      const name = elementKey + '-size-' + step;
      const entry = this.fontSizesForGroup(elementKey)?.vars?.[name];
      if (!entry) return '';
      return this.getFontSizeOverride(bp, name) || entry[bp] || entry.default || '';
    },
    isCornerGroup(fieldGroup) {
      return (fieldGroup.fields || []).some(field => this.isCorners(field.def) || this.isSides(field.def));
    },
    // four values by side (top, right, bottom, left): a 2×2 grid with the
    // side icons
    isSides(def) {
      const names = (def && (def.suffixes || def.labels)) || [];
      return Array.isArray(names) && names.length === 4 && names.some(n => /(^|[.-])top$/.test(String(n)));
    },
    isCorners(def) {
      // four values named by corner, either as CSS suffixes or as labels
      const names = (def && (def.suffixes || def.labels)) || [];
      return Array.isArray(names) && names.length === 4 && names.some(n => String(n).includes('top-left'));
    },
    isElementVisible(groupKey) {
      if (this.activeElement === groupKey) return true;
      const parent = this.elementGrouping[groupKey];
      return parent && this.activeElement === parent;
    },
    isChildElement(groupKey) {
      return !!this.elementGrouping[groupKey];
    },
    toggle(key) {
      this.$set(this.openSections, key, !this.isOpen(key));
    },
    isOpen(key) {
      return this.openSections[key] !== false;
    },
    groupLabel(key) {
      const tKey = 'prw.elementgroup.' + key;
      const t = this.$t(tKey);
      return (t && t !== tKey) ? t : key;
    },
    propLabel(varName) {
      // (the glow per button style: one label for all of them)
      varName = varName.replace(/^(button-glow(?:-color|-strength)?)-variant\d?$/, '$1');
      const tKey = 'prw.element.' + varName;
      const t = this.$t(tKey);
      if (t && t !== tKey) return t;
      // a part of the item (item-title-font-size → font size)
      const part = varName.match(/^item-(?:title|text)-(.+)$/);
      if (part) {
        const pT = this.$t('prw.prop.' + part[1]);
        if (pT && pT !== 'prw.prop.' + part[1]) return pT;
      }
      const firstDash = varName.indexOf('-');
      if (firstDash > 0) {
        const propKey = 'prw.prop.' + varName.substring(firstDash + 1);
        const propT = this.$t(propKey);
        if (propT && propT !== propKey) return propT;
      }
      return varName;
    },
    // --- Field signature + grouping ---
    fieldSignature(varName, def, isColor) {
      if (isColor) {
        return { type: 'theme-color', labels: ['Default', 'Variant', 'Variant2', 'Variant3'] };
      }
      if (Array.isArray(def.value) && def.labels) {
        return { type: 'multi-value', labels: def.labels };
      }
      if (def.default !== undefined && def.lg !== undefined && def.variant === undefined) {
        return { type: 'responsive', labels: ['Mobile', 'Tablet', 'Desktop'] };
      }
      return { type: 'single', labels: null };
    },
    groupedVarFields(group, category) {
      return this.groupedFields(group, 'vars', category);
    },
    // colour rows of a card: the marking colours (text/background of the
    // marked heading) sit in the "text marking" card, the flourish colour in
    // the flourish card, the rest under colours
    groupedColorFields(group, section = 'colors') {
      const names = Object.keys(group.colors || {});
      // the element's text colour goes to its text card unless the element
      // has hover/active colours (buttons, breadcrumbs keep them together)
      const hasStates = names.some(n => n.endsWith('-hover') || n.endsWith('-active'));
      const sectionOf = (name) => {
        if (name === 'element-button-glow') return 'glow';
        if (name === 'element-tagline-leadline') return 'leadline';
        if (name.startsWith('element-button-icon')) return 'icon';
        // buttons: background and border colour with the style, the text
        // colour in the text card (all states)
        if (name.startsWith('element-button-border') || name.startsWith('element-button-background')) return 'style';
        if (name.startsWith('element-button-text')) return 'text';
        // media: background with the style, the slideshow dots and the zoom
        // button in cards of their own
        if (name === 'element-media-background') return 'style';
        // item: each part's colour in its card
        if (name === 'element-item-title-text') return 'title';
        if (name === 'element-item-text-text') return 'description';
        // lists: the markers' colour with the bullets, the numbers' with the
        // numbering
        if (name === 'element-list-marker') return 'marker';
        if (name === 'element-list-number') return 'number';
        if (name.startsWith('element-slideshow-')) return 'slideshow';
        if (name.startsWith('element-image-zoom')) return 'zoom';
        if (name.includes('-marked-')) return 'marked';
        if (name.includes('-flourish-')) return 'flourish';
        if (!hasStates && /^element-[a-z]+-text$/.test(name)) return 'text';
        return 'colors';
      };
      const colors = {};
      // border before background (style card: border width, border, background)
      const entries = Object.entries(group.colors || {})
        .sort(([a], [b]) => Number(b.includes('-border')) - Number(a.includes('-border')));
      for (const [name, value] of entries) {
        if (sectionOf(name) === section) colors[name] = value;
      }
      // the buttons' glow: its own colour only with the choice "custom"
      // (its start value: the tagline's colour as it is now – unset, the line follows it)
      if (section === 'leadline' && colors['element-tagline-leadline']) {
        const text = group.colors['element-tagline-text'] || {};
        colors['element-tagline-leadline'] = Object.fromEntries(Object.keys(text).map(t => [t, this.getColorOverrideValue(t, 'element-tagline-text') || text[t]]));
      }
      if (section === 'glow') return this.glowValue('button-glow', 'off') !== 'off' && this.glowValue('button-glow-color', 'cyan') === 'custom' ? this.groupedFields({ ...group, colors }, 'colors') : [];
      // the magnifier's colours: not when it is hidden
      if (section === 'zoom' && this.zoomValue('image-zoom-display', 'corner') === 'hidden') return [];
      if (!hasStates) return this.groupedFields({ ...group, colors }, 'colors');
      // hover/active colours: one row per colour with the three states as a
      // 3×1 grid (Normal | Hover | Active)
      const fields = Object.keys(colors)
        .filter(name => !name.endsWith('-hover') && !name.endsWith('-active'))
        .map(name => ({
          varName: name,
          def: {},
          label: this.colorLabel(name),
          type: 'state-colors',
          states: ['', '-hover', '-active']
            .filter(suffix => colors[name + suffix])
            .map(suffix => ({ varName: name + suffix, colorVal: colors[name + suffix], state: suffix ? suffix.slice(1) : 'normal' })),
        }));
      if (!fields.length) return [];
      return [{ fields }];
    },
    // element with hover/active colours (buttons, breadcrumbs)
    hasColorStates(elementKey) {
      return Object.keys(this.elementDefaults[elementKey]?.colors || {}).some(n => n.endsWith('-hover') || n.endsWith('-active'));
    },

    // cards that hold colour rows (with the variant switch in their heading)
    hasColorRows(category) {
      return ['colors', 'marked', 'flourish', 'text', 'marker', 'number', 'icon', 'shape', 'style', 'slideshow', 'zoom', 'title', 'description', 'glow', 'leadline'].includes(category);
    },
    groupedFields(group, only, category) {
      const allFields = [];

      // Build color fields
      const colorFields = [];
      if (group.colors && only !== 'vars') {
        const colorKeys = Object.keys(group.colors);
        for (let i = 0; i < colorKeys.length; i++) {
          const varName = colorKeys[i];
          const colorVal = group.colors[varName];
          const sig = this.fieldSignature(varName, {}, true);
          const nextKey = colorKeys[i + 1] || '';
          const isState = varName.endsWith('-hover') || varName.endsWith('-active');
          const isFollowedByState = nextKey.endsWith('-hover') || nextKey.endsWith('-active');
          colorFields.push({
            varName,
            def: {},
            colorVal,
            label: this.colorLabel(varName),
            isState,
            isFollowedByState,
            type: 'theme-color',
            sigLabels: sig.labels,
            sigKey: sig.type + ':' + sig.labels.join(','),
          });
        }
      }

      // Collect vars
      if (group.vars && only !== 'colors') {
        // the font size first in a size card (as the size row of headings);
        // in the text card the type values first, then font size, line
        // height and letter spacing
        // one order everywhere: size, line height, letter spacing, paragraph
        // spacing, other gaps
        const textRank = (name) => (name.endsWith('-font-size') ? 1 : name.endsWith('-line-height') ? 2 : name.endsWith('-letter-spacing') ? 3
          : name.endsWith('-paragraph-spacing') ? 4 : name.endsWith('-spacing') ? 5 : 0);
        const entries = Object.entries(group.vars)
          .sort(([a], [b]) => (['text', 'sizes', 'title', 'description'].includes(category)
            ? textRank(a) - textRank(b)
            : Number(b.endsWith('-font-size')) - Number(a.endsWith('-font-size'))));
        for (const [varName, def] of entries) {
          if (category && this.varCategory(varName) !== category) continue;
          const sig = this.fieldSignature(varName, def, false);
          allFields.push({
            varName,
            def,
            label: this.propLabel(varName),
            type: sig.type,
            sigLabels: sig.labels,
            sigKey: sig.type === 'single' ? 'single-' + varName : sig.type + ':' + (sig.labels || []).join(','),
          });
        }
      }
      if (colorFields.length > 0) {
        allFields.push(...colorFields);
      }

      // Group consecutive fields with same signature
      const groups = [];
      let currentGroup = null;

      for (const field of allFields) {
        if (field.type === 'single') {
          // Singles don't group
          if (currentGroup) {
            groups.push(currentGroup);
            currentGroup = null;
          }
          groups.push({ header: null, fields: [field] });
        } else if (currentGroup && currentGroup.sigKey === field.sigKey) {
          currentGroup.fields.push(field);
        } else {
          if (currentGroup) groups.push(currentGroup);
          currentGroup = {
            sigKey: field.sigKey,
            header: field.sigLabels,
            fieldType: field.type,
            fields: [field],
          };
        }
      }
      if (currentGroup) groups.push(currentGroup);

      return groups;
    },

    // a size step's name: the steps of a scale starting at the base size
    // (the texts') named apart from the headings' (the same step is smaller)
    stepLabel(elementKey, step) {
      return this.$t((this.hasBaseFontSize(elementKey) ? 'pw.option.text-' : 'pw.option.') + step);
    },
    // option label from pagewizard's pw.option.* (e.g. uppercase → "Uppercase"), else the value
    optionText(value) {
      const key = 'pw.option.' + value;
      const t = this.$t(key);
      return t && t !== key ? t : value;
    },
    filteredOptions(varName, options) {
      // the glow: the cards' wording (Beim Überfahren, Dezent …)
      if (varName.startsWith('button-glow')) {
        return options.map(o => ({ value: o, text: this.$t('prw.glow.' + o) }));
      }
      // the magnifier: its own words (in the corner / on hover, on / off)
      if (varName.startsWith('image-zoom-')) {
        return options.map(o => ({ value: o, text: this.$t('prw.zoom.' + o) }));
      }
      // the tagline's line: its own words (flowing: only a straight patterned line moves)
      if (varName.startsWith('tagline-leadline')) {
        return options.map(o => ({ value: o, text: this.$t('prw.leadline.' + o) }));
      }
      // the breadcrumb: its own words, the separators as the sign itself
      if (varName.startsWith('breadcrumb-') && !varName.endsWith('-font-weight')) {
        const signs = { slash: '/', chevron: '›', arrow: '→' };
        if (varName === 'breadcrumb-separator') return options.map(o => ({ value: o, text: signs[o] || o }));
        const words = ['breadcrumb-show', 'breadcrumb-position', 'breadcrumb-home', 'breadcrumb-current'];
        if (words.includes(varName)) return options.map(o => ({ value: o, text: this.$t('prw.breadcrumb.' + varName.slice(11) + '.' + o) }));
      }
      if (!varName.endsWith('-font-weight')) {
        // alignment: Kirby's text-left/-center/-right icons, the name as tooltip
        if (varName.endsWith('-content-align')) {
          return options.map(o => ({ value: o, icon: 'text-' + o, text: this.optionText(o) }));
        }
        // the lists' marker: the sign itself, the name as tooltip
        if (varName === 'list-marker') {
          return options.map(o => ({ value: o, icon: 'prw-marker-' + o, text: this.optionText(o) }));
        }
        // text transform: glyph icons, the name as tooltip ("none": as typed)
        if (varName.endsWith('text-transform')) {
          const icons = { none: 'prw-case-none', uppercase: 'prw-case-upper', lowercase: 'prw-case-lower', capitalize: 'prw-case-capitalize' };
          return options.map(o => ({ value: o, icon: icons[o], text: o === 'none' ? this.$t('prw.option.asTyped') : this.optionText(o) }));
        }
        return options.map(o => ({ value: o, text: this.optionText(o) }));
      }
      const prefix = varName.replace('-font-weight', '');
      const fontFamilyVar = prefix + '-font-family';
      let selectedFamily = this.getOverrideValue(fontFamilyVar);
      if (!selectedFamily) {
        // Read default from element config
        for (const group of Object.values(this.elementDefaults)) {
          if (group && group.vars && group.vars[fontFamilyVar]) {
            selectedFamily = group.vars[fontFamilyVar].value;
            break;
          }
        }
      }
      if (!selectedFamily || selectedFamily === 'default') selectedFamily = this.bodyDefaultFont;
      const font = this.getFontByFamily(selectedFamily);
      if (!font || !font.files || !font.files.length) {
        return options.map(o => ({ value: o, text: o }));
      }
      const weights = new Set();
      for (const file of font.files) {
        const parts = (file.weight || '400').split(' ');
        if (parts.length === 2) {
          const min = parseInt(parts[0]);
          const max = parseInt(parts[1]);
          return options.filter(o => {
            const n = parseInt(o);
            return n >= min && n <= max;
          }).map(o => ({ value: o, text: o }));
        }
        weights.add(parts[0]);
      }
      return options.filter(o => weights.has(o)).map(o => ({ value: o, text: o }));
    },
    getFontByFamily(family) {
      const allFonts = { ...(this.fonts.builtin || {}), ...(this.fonts.project || {}) };
      return Object.values(allFonts).find(f => f.family === family) || null;
    },

    translateLabel(label) {
      // If label is already an i18n key, try direct lookup first
      const direct = this.$t(label);
      if (direct && direct !== label) return direct;
      const slug = label.toLowerCase().replace(/\s+/g, '-');
      const pwKey = 'pw.option.' + slug;
      const pwT = this.$t(pwKey);
      if (pwT && pwT !== pwKey) return pwT;
      const prwKey = 'prw.label.' + slug;
      const prwT = this.$t(prwKey);
      return (prwT && prwT !== prwKey) ? prwT : label;
    },

    // --- Color methods ---
    colorLabel(varName) {
      const tKey = 'prw.color.' + varName;
      const t = this.$t(tKey);
      if (t && t !== tKey) return t;
      return varName;
    },
    getColorOverrideValue(theme, varName) {
      return ((this.elementOverrides.global || {})[theme] || {})[varName] || '';
    },
    setColorValue(theme, varName, value, defaultVal) {
      const overrides = JSON.parse(JSON.stringify(this.elementOverrides));

      if (value === '' || value === defaultVal) {
        if (overrides.global && overrides.global[theme]) {
          delete overrides.global[theme][varName];
          if (Object.keys(overrides.global[theme]).length === 0) {
            delete overrides.global[theme];
          }
          if (overrides.global && Object.keys(overrides.global).length === 0) {
            delete overrides.global;
          }
        }
      } else {
        if (!overrides.global) overrides.global = {};
        if (!overrides.global[theme]) overrides.global[theme] = {};
        overrides.global[theme][varName] = value;
      }

      this.$emit('update:overrides', overrides);
    },

    // --- Quad methods ---
    getQuadValue(varName, index) {
      const override = (this.elementOverrides.global || {})[varName];
      if (Array.isArray(override)) return override[index] || '';
      return '';
    },
    setQuadValue(varName, index, value, def) {
      const overrides = JSON.parse(JSON.stringify(this.elementOverrides));
      if (!overrides.global) overrides.global = {};

      const current = Array.isArray(overrides.global[varName])
        ? [...overrides.global[varName]]
        : [...def.value];

      const quadNum = parseFloat(String(value).replace(',', '.'));
      current[index] = (value === '' || isNaN(quadNum)) ? def.value[index] : quadNum + (def.unit || '');

      const allDefault = current.every((v, i) => v === def.value[i]);
      if (allDefault) {
        delete overrides.global[varName];
        if (Object.keys(overrides.global).length === 0) {
          delete overrides.global;
        }
      } else {
        overrides.global[varName] = current;
      }

      this.$emit('update:overrides', overrides);
    },

    // --- Style methods ---
    stripUnit(val) {
      if (!val) return '';
      return val.replace(/(rem|em|px|%)$/, '');
    },
    // unit of a responsive value at a device: % when set so, else the field's
    responsiveUnit(field, bp) {
      const val = this.getResponsiveOverride(field.varName, bp) || field.def[bp] || '';
      return String(val).endsWith('%') ? '%' : field.def.unit;
    },
    // the unit dropdown of a field (refs inside v-for come as arrays)
    unitMenu(varName) {
      const ref = this.$refs['unit-' + varName];
      return Array.isArray(ref) ? ref[0] : ref;
    },
    // switching the unit: % starts at 100, the field's unit at its default
    setResponsiveUnit(field, bp, unit) {
      if (unit === this.responsiveUnit(field, bp)) return;
      const value = unit === '%' ? '100' : this.stripUnit(field.def[bp]);
      this.setResponsiveValue(field.varName, bp, value, field.def[bp], unit);
    },
    setUnitValue(varName, value, defaultVal, unit) {
      const num = parseFloat(String(value).replace(',', '.'));
      const withUnit = (value === '' || isNaN(num)) ? '' : num + (unit || '');
      this.setValue(varName, withUnit, defaultVal);
    },
    // em values relate to their element's font size (step and device shown)
    toPx(val, unit, varName) {
      if (!val) return '';
      const num = parseFloat(val);
      if (isNaN(num)) return '';
      if (unit === 'rem' || val.endsWith('rem')) return Math.round(num * 16) + 'px';
      if (unit === 'em' || val.endsWith('em')) return Math.round(num * this.emBasePx(varName)) + 'px';
      if (unit === '' && num > 0) return Math.round(num * 16) + 'px'; // unitless line-height
      return '';
    },
    // font size in px an em value of this variable relates to: its
    // element's size at the chosen step and device, else 16px
    emBasePx(varName) {
      const elementKey = (varName || '').split('-')[0];
      if (!this.elementDefaults[elementKey]) return 16;
      const size = String(this.previewStyle(elementKey, this.previewBp, this.colorTheme).fontSize || '');
      const num = parseFloat(size);
      if (isNaN(num)) return 16;
      if (size.endsWith('px')) return num;
      return num * 16;
    },
    helpText(key) {
      const tKey = 'prw.help.' + key;
      const t = this.$t(tKey);
      return (t && t !== tKey) ? t : key;
    },
    hasFieldOverride(field) {
      const varName = field.varName;
      if (this.resetFields.has(varName)) return false;
      const saved = this.savedOverrides.global || {};
      if (field.type === 'theme-color') {
        for (const theme of ['default', 'variant', 'variant2', 'variant3']) {
          if ((saved[theme] || {})[varName]) return true;
        }
        return false;
      }
      if (field.type === 'responsive') {
        for (const bp of ['default', 'lg', 'xl']) {
          if ((saved[bp] || {})[varName]) return true;
        }
        return false;
      }
      if (field.type === 'multi-value') {
        return Array.isArray(saved[varName]);
      }
      return !!saved[varName];
    },
    async resetField(field) {
      const label = field.label.replace(/<[^>]*>/g, '');
      try {
        await new Promise((resolve, reject) => {
          this.$panel.dialog.open({
            component: 'k-text-dialog',
            props: {
              text: (this.$t('prw.label.reset-confirm') || 'Reset "{field}" to default?').replace('{field}', label),
              submitBtn: {
                text: this.$t('prw.label.reset'),
                icon: 'undo',
                theme: 'negative',
              },
            },
            on: {
              submit: () => { this.$panel.dialog.close(); resolve(); },
              cancel: () => reject(),
            },
          });
        });
      } catch (e) { return; }
      this.resetFields.add(field.varName);
      const varName = field.varName;
      const overrides = JSON.parse(JSON.stringify(this.elementOverrides));
      if (!overrides.global) return;

      if (field.type === 'theme-color') {
        for (const theme of ['default', 'variant', 'variant2', 'variant3']) {
          if (overrides.global[theme]) {
            delete overrides.global[theme][varName];
            if (Object.keys(overrides.global[theme]).length === 0) delete overrides.global[theme];
          }
        }
      } else if (field.type === 'responsive') {
        for (const bp of ['default', 'lg', 'xl']) {
          if (overrides.global[bp]) {
            delete overrides.global[bp][varName];
            if (Object.keys(overrides.global[bp]).length === 0) delete overrides.global[bp];
          }
        }
      } else {
        delete overrides.global[varName];
      }

      if (overrides.global && Object.keys(overrides.global).length === 0) delete overrides.global;
      this.$emit('update:overrides', overrides);
    },
    fontSizesForGroup(groupKey) {
      return this.fontDefaults[groupKey] || null;
    },
    getFontSizeOverride(bp, varName) {
      return ((this.fontOverrides.global || {})[bp] || {})[varName] || '';
    },
    setFontSizeValue(bp, varName, value, defaultVal, unit) {
      const num = parseFloat(String(value).replace(',', '.'));
      const effectiveUnit = unit || 'rem';
      const withUnit = (value === '' || isNaN(num)) ? '' : num + effectiveUnit;
      const overrides = JSON.parse(JSON.stringify(this.fontOverrides));

      if (withUnit === '' || withUnit === defaultVal) {
        if (overrides.global && overrides.global[bp]) {
          delete overrides.global[bp][varName];
          if (Object.keys(overrides.global[bp]).length === 0) delete overrides.global[bp];
          if (overrides.global && Object.keys(overrides.global).length === 0) delete overrides.global;
        }
      } else {
        if (!overrides.global) overrides.global = {};
        if (!overrides.global[bp]) overrides.global[bp] = {};
        overrides.global[bp][varName] = withUnit;
      }

      this.$emit('update:font-overrides', overrides);
    },
    getResponsiveOverride(varName, bp) {
      return ((this.elementOverrides.global || {})[bp] || {})[varName] || '';
    },
    setResponsiveValue(varName, bp, value, defaultVal, unit) {
      const num = parseFloat(String(value).replace(',', '.'));
      const withUnit = (value === '' || isNaN(num)) ? '' : num + (unit || '');
      const overrides = JSON.parse(JSON.stringify(this.elementOverrides));

      if (withUnit === '' || withUnit === defaultVal) {
        if (overrides.global && overrides.global[bp]) {
          delete overrides.global[bp][varName];
          if (Object.keys(overrides.global[bp]).length === 0) {
            delete overrides.global[bp];
          }
          if (overrides.global && Object.keys(overrides.global).length === 0) {
            delete overrides.global;
          }
        }
      } else {
        if (!overrides.global) overrides.global = {};
        if (!overrides.global[bp]) overrides.global[bp] = {};
        overrides.global[bp][varName] = withUnit;
      }

      this.$emit('update:overrides', overrides);
    },
    getOverrideValue(varName) {
      return (this.elementOverrides.global || {})[varName] || '';
    },
    fontSelectValue(varName, defValue) {
      const ov = this.getOverrideValue(varName);
      if (ov && ov === this.bodyDefaultFont) return 'default';
      return ov || defValue;
    },
    setValue(varName, value, defaultVal) {
      const overrides = JSON.parse(JSON.stringify(this.elementOverrides));

      if (value === '' || value === defaultVal) {
        if (overrides.global) {
          delete overrides.global[varName];
          if (Object.keys(overrides.global).length === 0) {
            delete overrides.global;
          }
        }
      } else {
        if (!overrides.global) overrides.global = {};
        overrides.global[varName] = value;
      }

      this.$emit('update:overrides', overrides);
    },

    // --- Preview ---
    // sample texts of the previews, in the panel language (heading: the
    // __marked__ part is the text marking)
    previewText(groupKey) {
      if (groupKey === 'media') return '__media__';
      if (groupKey === 'item') return '__item__';
      if (groupKey === 'list') return '__list__';
      // the breadcrumb as chosen: separator, home page as text or icon, the
      // current page or not
      if (groupKey === 'breadcrumb') {
        const sep = { slash: '/', chevron: '›', arrow: '→' }[this.breadcrumbValue('breadcrumb-separator', 'slash')] || '/';
        const parts = this.$t('prw.sample.breadcrumb').split(' / ');
        if (this.breadcrumbValue('breadcrumb-home', 'text') === 'icon') parts[0] = '⌂';
        if (this.breadcrumbValue('breadcrumb-current', 'on') === 'off') parts.pop();
        return parts.join(' ' + sep + ' ');
      }
      const key = 'prw.sample.' + groupKey;
      const text = this.$t(key);
      return text && text !== key ? text : null;
    },
    // a breadcrumb setting (the project's value over the default)
    // the magnifier's display and dimming (Elements › Media › Zoom icon)
    zoomValue(name, start) {
      return this.getOverrideValue(name) || this.elementDefaults.media?.vars?.[name]?.value || start;
    },
    // dimming: only for the magnifier on hover
    hiddenZoomVar(varName) {
      return varName === 'image-zoom-dim' && this.zoomValue('image-zoom-display', 'corner') !== 'hover';
    },
    breadcrumbValue(name, start) {
      return this.getOverrideValue(name) || this.elementDefaults.breadcrumb?.vars?.[name]?.value || start;
    },
    // the breadcrumb's other settings only while it is switched on
    hiddenBreadcrumbVar(varName) {
      return varName.startsWith('breadcrumb-') && varName !== 'breadcrumb-show' && this.varCategory(varName) === 'display'
        && this.breadcrumbValue('breadcrumb-show', 'off') !== 'on';
    },
    previewParagraphs(groupKey) {
      if (groupKey !== 'editor') return null;
      return [this.$t('prw.sample.editor.1'), this.$t('prw.sample.editor.2')];
    },
    elementSubtabs(groupKey) {
      const tabs = {
        heading:    ['text', 'sizes', 'marked', 'flourish', 'colors'],
        // (the line above it in a card of its own)
        tagline:    ['text', 'leadline', 'colors'],
        editor:     ['text', 'sizes', 'colors'],
        // lists: their marker, indent and gap (the type of the text)
        // (the markers' colour with the bullets)
        list:       ['marker', 'number', 'spacing'],
        quote:      ['text', 'sizes', 'colors'],
        button:     ['text', 'padding', 'margin', 'shape', 'style', 'glow', 'icon', 'colors'],
        caption:    ['text', 'colors'],
        // (its display first: on/off, place, separator, home page, current page, space)
        breadcrumb: ['display', 'text', 'colors'],
        media:      ['shape', 'style', 'slideshow', 'zoom', 'spacing'],
        cite:       ['text', 'colors'],
        // entries of a list: their title and description, each with its colour
        item:       ['title', 'description'],
      };
      return tabs[groupKey] || ['text', 'sizes', 'colors'];
    },
    varCategory(varName) {
      // the breadcrumb: whether and how it is shown
      if (['breadcrumb-show', 'breadcrumb-position', 'breadcrumb-separator', 'breadcrumb-home', 'breadcrumb-current', 'breadcrumb-spacing'].includes(varName)) return 'display';
      // media: the magnifier's display and dimming with its colours
      if (varName.startsWith('image-zoom-')) return 'zoom';
      // buttons: the glow (per button style) in a card of its own
      if (varName.startsWith('button-glow')) return 'glow';
      // the tagline's line: its card
      if (varName.startsWith('tagline-leadline')) return 'leadline';
      // lists: bullets (marker, indent), numbers (format, indent), the gap
      // between the points
      if (varName === 'list-marker' || varName === 'list-marker-size' || varName === 'list-indent') return 'marker';
      if (varName.startsWith('list-number-')) return 'number';
      if (varName === 'list-item-spacing' || varName === 'list-spacing') return 'spacing';
      // item: its title (with the gap below it) and its description
      if (varName.startsWith('item-title-')) return 'title';
      if (varName.startsWith('item-text-')) return 'description';
      // source: its gap to the quote sits in the source card
      if (varName === 'cite-spacing' || varName === 'caption-spacing') return 'text';
      // the space below an element: with its text settings (buttons: with
      // their gaps, media: a card of its own)
      if (varName === 'button-spacing' || varName === 'button-spacing-top') return 'margin';
      if (varName === 'media-spacing') return 'spacing';
      if (/^(tagline|heading|editor|quote)-spacing$/.test(varName)) return 'text';
      // buttons: paddings, outer spacing (gap between buttons), form and icon
      if (varName === 'button-padding') return 'padding';
      if (varName === 'button-gap' || varName === 'button-row-gap') return 'margin';
      if (varName === 'button-shape' || varName === 'button-border-radius') return 'shape';
      // buttons: the width (auto or manual) with the form
      if (varName === 'button-width-mode' || varName === 'button-width' || varName === 'button-content-align' || varName === 'button-mobile-width') return 'shape';
      // media: the corner radii
      if (varName === 'media-radius') return 'shape';
      if (varName === 'button-border-width' || varName === 'button-shadow') return 'style';
      if (varName === 'button-icon-size' || varName === 'button-icon-gap') return 'icon';
      // text marking (heading): its line height and corner radius
      if (varName.endsWith('-marked-line-height') || varName.endsWith('-marked-radius')) return 'marked';
      if (varName.endsWith('-flourish-width') || varName.endsWith('-flourish-height') ||
          varName.endsWith('-flourish-margin-top') || varName.endsWith('-flourish-margin-bottom')) return 'flourish';
      if (varName.endsWith('-font-family') || varName.endsWith('-font-weight') ||
          varName.endsWith('-text-transform') || varName.endsWith('-font-style') ||
          varName.endsWith('-marks') ||
          (varName.endsWith('-gap') && !varName.endsWith('-icon-gap'))) return 'text';
      if (varName.endsWith('-font-size') || varName.endsWith('-line-height') ||
          varName.endsWith('-paragraph-spacing') ||
          varName.endsWith('-letter-spacing') || varName.endsWith('-padding') ||
          varName.endsWith('-border-radius') || varName.endsWith('-radius') ||
          varName.endsWith('-icon-size') || varName.endsWith('-icon-gap')) {
        // a size card only for elements with size steps (heading, text,
        // quote); for the others font size, line height and letter spacing
        // belong to the text
        const elementKey = varName.split('-')[0];
        return this.fontSizesForGroup(elementKey) ? 'sizes' : 'text';
      }
      return 'text';
    },
    combinedSubtabs(groupKey) {
      const tabLabels = { text: this.$t('prw.subtab.text'), sizes: this.$t('prw.subtab.sizes'), padding: this.$t('prw.headline.paddings'), margin: this.$t('prw.headline.margins'), shape: this.$t('prw.subtab.shape'), style: this.$t('pw.headline.style'), icon: this.$t('prw.subtab.icon'), slideshow: this.$t('prw.subtab.slideshow'), zoom: this.$t('prw.subtab.zoom'), marker: this.$t('prw.subtab.marker'), number: this.$t('prw.subtab.number'), spacing: this.$t('prw.headline.spacing'), title: this.$t('prw.subtab.title'), description: this.$t('prw.subtab.description'), marked: this.$t('prw.subtab.marked'), flourish: this.$t('prw.subtab.flourish'), colors: this.$t('prw.subtab.colors'), display: this.$t('prw.subtab.display'), glow: this.$t('prw.headline.glow'), leadline: this.$t('prw.subtab.leadline') };
      const result = [];
      const childKey = this.previewChildKey(groupKey);
      const hasChild = childKey && this.groups[childKey];
      // With a child element (quote + cite, media + caption) the cards of
      // both parts follow each other; the child's text card is named after it
      const parts = hasChild ? [groupKey, childKey] : [groupKey];
      for (const elementKey of parts) {
        // no colours card when all colours sit in other cards
        const subtabs = this.elementSubtabs(elementKey).filter(st =>
          st !== 'colors' || !this.groups[elementKey] || this.groupedColorFields(this.groups[elementKey], 'colors').length > 0);
        subtabs.forEach(st => {
          result.push({
            key: elementKey + ':' + st,
            label: elementKey === childKey && st === 'text' ? this.partLabel(elementKey) : tabLabels[st],
            elementKey,
            category: st,
          });
        });
      }
      return result;
    },
    partLabel(key) {
      const tKey = 'prw.elementpart.' + key;
      const t = this.$t(tKey);
      return (t && t !== tKey) ? t : this.groupLabel(key);
    },
    bpIcon(bp) {
      return { default: 'mobile', lg: 'tablet', xl: 'display' }[bp];
    },
    bpLabel(bp) {
      return { default: this.$t('prw.label.mobile'), lg: this.$t('prw.label.tablet'), xl: this.$t('prw.label.desktop') }[bp];
    },
    // field group, category and element of one card (former subtab)
    stInfo(st) {
      return { group: this.groups[st.elementKey], category: st.category, elementKey: st.elementKey };
    },
    activeSubtabInfo(groupKey) {
      const tabs = this.combinedSubtabs(groupKey);
      const activeKey = this.openSections[groupKey + '-subtab'] || tabs[0].key;
      const tab = tabs.find(t => t.key === activeKey) || tabs[0];
      return { group: this.groups[tab.elementKey], category: tab.category, elementKey: tab.elementKey };
    },
    previewChildKey(groupKey) {
      const children = {};
      for (const [child, parent] of Object.entries(this.elementGrouping)) {
        children[parent] = child;
      }
      return children[groupKey] || null;
    },
    previewChildText(groupKey) {
      const childKey = this.previewChildKey(groupKey);
      return childKey ? this.previewText(childKey) : null;
    },
    previewHtml(groupKey, theme, plain = false) {
      let text = this.previewText(groupKey);
      if (!text) return '';
      if (plain) return text.replace(/__\/?marked__/g, '');
      const elDef = this.elementDefaults[groupKey] || {};
      const elOv = this.elementOverrides.global || {};
      // Replace __marked__...__/marked__ with styled span
      text = text.replace(/__marked__(.+?)__\/marked__/g, (match, content) => {
        const markedTextColor = ((elOv)[theme] || {})['element-' + groupKey + '-marked-text'] || elDef.colors?.['element-' + groupKey + '-marked-text']?.[theme] || '';
        const markedBgColor = ((elOv)[theme] || {})['element-' + groupKey + '-marked-background'] || elDef.colors?.['element-' + groupKey + '-marked-background']?.[theme] || '';
        let style = '';
        if (markedTextColor) style += 'color:' + markedTextColor + ';';
        if (markedBgColor) style += 'background:' + markedBgColor + ';';
        const markedRadius = elOv[groupKey + '-marked-radius'] || elDef.vars?.[groupKey + '-marked-radius']?.value;
        if (markedRadius) style += 'border-radius:' + markedRadius + ';';
        // Same box as the frontend ([data-textbackground]): each line keeps its corners
        style += 'padding:0.05em 0.3em;box-decoration-break:clone;-webkit-box-decoration-break:clone;';
        return style ? '<mark style="' + style + '">' + content + '</mark>' : content;
      });
      return text;
    },
    previewThemed(groupKey) {
      return groupKey === 'button';
    },
    blockBackground(theme) {
      const override = ((this.globalOverrides.global || {})[theme] || {})['block-background'];
      if (override) return override;
      const blocks = this.globalDefaults.colors || this.globalDefaults.layout || this.globalDefaults.blocks || {};
      return blocks.colors?.['block-background']?.[theme] || '#ffffff';
    },
    previewButtonStyle(groupKey, theme, bp) {
      const prefix = groupKey;
      const get = (prop) => this.getOverrideValue(prefix + '-' + prop);
      const defVal = (prop, breakpoint) => {
        const group = this.elementDefaults[groupKey];
        if (!group || !group.vars) return '';
        const d = group.vars[prefix + '-' + prop];
        if (!d) return '';
        if (breakpoint && d[breakpoint] !== undefined) return d[breakpoint];
        if (d.default !== undefined) return d.default;
        return d.value || '';
      };
      const responsiveVal = (prop) => {
        const override = this.getResponsiveOverride(prefix + '-' + prop, bp);
        if (override) return override;
        return defVal(prop, bp);
      };

      // Font properties
      let fontFamily = get('font-family') || defVal('font-family');
      if (!fontFamily || fontFamily === 'default') fontFamily = this.bodyDefaultFont;
      const allFonts = { ...(this.fonts.builtin || {}), ...(this.fonts.project || {}) };
      let fontCategory = 'sans-serif';
      for (const f of Object.values(allFonts)) {
        if (f.family === fontFamily) { fontCategory = f.category || 'sans-serif'; break; }
      }

      // Colors from theme
      const colorVal = (colorName) => {
        const override = ((this.elementOverrides.global || {})[theme] || {})[colorName];
        if (override) return override;
        return this.elementDefaults[groupKey]?.colors?.[colorName]?.[theme] || '';
      };

      // Padding
      const paddingDef = this.elementDefaults[groupKey]?.vars?.[prefix + '-padding'];
      const paddingOverride = (this.elementOverrides.global || {})[prefix + '-padding'];
      const padding = Array.isArray(paddingOverride) ? paddingOverride : (paddingDef?.value || []);

      // Border radius
      const radiusDef = this.elementDefaults[groupKey]?.vars?.[prefix + '-border-radius'];
      const radiusOverride = (this.elementOverrides.global || {})[prefix + '-border-radius'];
      const radius = Array.isArray(radiusOverride) ? radiusOverride : (radiusDef?.value || []);

      return {
        fontFamily: "'" + fontFamily + "', " + fontCategory,
        fontWeight: get('font-weight') || defVal('font-weight', 'value'),
        fontStyle: get('font-style') || defVal('font-style', 'value'),
        fontSize: responsiveVal('font-size'),
        lineHeight: responsiveVal('line-height'),
        letterSpacing: responsiveVal('letter-spacing'),
        textTransform: get('text-transform') || defVal('text-transform', 'value'),
        // colours per state as variables: CSS switches them on hover/active
        '--pw-btn-text': colorVal('element-button-text'),
        '--pw-btn-text-hover': colorVal('element-button-text-hover'),
        '--pw-btn-text-active': colorVal('element-button-text-active'),
        '--pw-btn-bg': colorVal('element-button-background'),
        '--pw-btn-bg-hover': colorVal('element-button-background-hover'),
        '--pw-btn-bg-active': colorVal('element-button-background-active'),
        '--pw-btn-border': colorVal('element-button-border'),
        '--pw-btn-border-hover': colorVal('element-button-border-hover'),
        '--pw-btn-border-active': colorVal('element-button-border-active'),
        '--pw-btn-icon': colorVal('element-button-icon') || 'currentColor',
        '--pw-btn-icon-hover': colorVal('element-button-icon-hover') || 'currentColor',
        '--pw-btn-icon-active': colorVal('element-button-icon-active') || 'currentColor',
        borderWidth: this.getOverrideValue('button-border-width') || this.elementDefaults.button?.vars?.['button-border-width']?.value || '1px',
        boxShadow: this.buttonShadow(),
        // the glow of this button style: the shadow from the variables (styles below)
        ...(this.previewGlow(theme) ? { boxShadow: undefined, '--pw-glow-rest': this.previewGlow(theme).rest, '--pw-glow-on': this.previewGlow(theme).on, '--pw-glow-base': this.buttonShadow() === 'none' ? '0 0 #0000' : this.buttonShadow() } : {}),
        borderStyle: 'solid',
        padding: Array.isArray(padding) ? padding.join(' ') : padding,
        // manual width: all buttons equally wide, the text cut off with "…"
        ...(this.buttonWidthMode() === 'manual' ? { width: responsiveVal('width'), justifyContent: { left: 'flex-start', right: 'flex-end' }[get('content-align') || defVal('content-align')] || 'center', '--pw-btn-white-space': 'nowrap' } : {}),
        // mobile at full width (Mobile: full width): over the whole width
        ...(bp === 'default' && (get('mobile-width') || defVal('mobile-width', 'value')) === 'full-width' ? { width: '100%', display: 'inline-flex', justifyContent: 'center' } : {}),
        // the sides for the tinted paddings (guides)
        '--pw-btn-pt': padding[0],
        '--pw-btn-pr': padding[1],
        '--pw-btn-pb': padding[2],
        '--pw-btn-pl': padding[3],
        borderRadius: { square: '0', round: '999px' }[this.buttonShape()] || (Array.isArray(radius) ? radius.join(' ') : radius),
      };
    },
    previewButtonIconStyle(theme, bp) {
      const groupKey = 'button';
      const iconSizeOv = this.getResponsiveOverride('button-icon-size', bp);
      const iconGapOv  = this.getResponsiveOverride('button-icon-gap',  bp);
      const iconSizeDef = this.elementDefaults[groupKey]?.vars?.['button-icon-size']?.[bp]
        ?? this.elementDefaults[groupKey]?.vars?.['button-icon-size']?.default
        ?? this.elementDefaults[groupKey]?.vars?.['button-icon-size']?.value
        ?? '1em';
      const iconGapDef = this.elementDefaults[groupKey]?.vars?.['button-icon-gap']?.[bp]
        ?? this.elementDefaults[groupKey]?.vars?.['button-icon-gap']?.default
        ?? this.elementDefaults[groupKey]?.vars?.['button-icon-gap']?.value
        ?? '0.4em';
      // the colour comes from the button (per state, see previewButtonStyle)
      return {
        fontSize: iconSizeOv || iconSizeDef,
        marginRight: iconGapOv || iconGapDef,
        // the gap for its guide (resolved in the icon's font size, as the margin)
        '--pw-icon-gap': iconGapOv || iconGapDef,
      };
    },
    mediaPreviewStyle(theme) {
      const elDef = this.elementDefaults.media || {};
      const elOv = this.elementOverrides.global || {};
      const bg = ((elOv)[theme] || {})['element-media-background'] || elDef.colors?.['element-media-background']?.[theme] || '#262626';
      const radiusOv = elOv['media-radius'];
      const radiusDef = elDef.vars?.['media-radius']?.value || [];
      const r = Array.isArray(radiusOv) ? radiusOv : radiusDef;
      return {
        backgroundColor: bg,
        borderRadius: r.length === 4 ? r[0] + ' ' + r[1] + ' ' + r[3] + ' ' + r[2] : '0',
      };
    },
    mediaColor(theme, colorName) {
      const elDef = this.elementDefaults.media || {};
      const elOv = this.elementOverrides.global || {};
      return ((elOv)[theme] || {})[colorName] || elDef.colors?.[colorName]?.[theme] || '#262626';
    },
    isLightColor(hex) {
      if (!hex || hex.length < 7) return true;
      const r = parseInt(hex.slice(1, 3), 16);
      const g = parseInt(hex.slice(3, 5), 16);
      const b = parseInt(hex.slice(5, 7), 16);
      return (r * 299 + g * 587 + b * 114) / 1000 > 160;
    },
    // a list: its values (override, else the element's), the marker's or
    // numbers' colour of the variant shown
    previewListStyle(theme, numbered) {
      const v = (name) => this.getOverrideValue(name) || this.elementDefaults.list?.vars?.[name]?.value || '';
      const marker = numbered
        ? ({ decimal: 'decimal', 'decimal-paren': 'pw-decimal-paren', 'lower-alpha': 'lower-alpha', 'lower-roman': 'lower-roman' }[v('list-number-format')] || 'decimal')
        : ({ disc: 'disc', circle: 'circle', box: 'square', dash: '"–  "', arrow: '"→  "', chevron: '"›  "', check: '"✓  "', star: '"★  "' }[v('list-marker')] || 'disc');
      const indent = v(numbered ? 'list-number-indent' : 'list-indent');
      const colorName = numbered ? 'element-list-number' : 'element-list-marker';
      const color = this.getColorOverrideValue(theme, colorName) || this.elementDefaults.list?.colors?.[colorName]?.[theme] || '';
      // (the numbered one below the bullet list: the lists' space below; with
      // guides a band of its own)
      const marginTop = numbered && !this.guides ? this.spaceBelow('list') : 0;
      return { marginTop, paddingLeft: indent, listStyleType: marker, '--pw-list-marker-size': numbered ? '100%' : (v('list-marker-size') || '100%'), '--pw-list-indent': indent, '--pw-list-gap': v('list-item-spacing'), '--pw-list-marker': color };
    },
    previewParagraphGap(groupKey) {
      const override = this.getOverrideValue(groupKey + '-paragraph-spacing');
      if (override) return override;
      const group = this.elementDefaults[groupKey];
      if (group && group.vars && group.vars[groupKey + '-paragraph-spacing']) {
        return group.vars[groupKey + '-paragraph-spacing'].value || '';
      }
      return '';
    },
    previewStyle(groupKey, bp, theme, marked = false) {
      const prefix = groupKey;
      // a part of an element (item-title, item-text): the element's values
      const elKey = this.elementDefaults[groupKey] ? groupKey : groupKey.split('-')[0];
      const get = (prop) => {
        return this.getOverrideValue(prefix + '-' + prop);
      };
      const defVal = (prop, breakpoint) => {
        const group = this.elementDefaults[elKey];
        if (!group || !group.vars) return '';
        const d = group.vars[prefix + '-' + prop];
        if (!d) return '';
        if (d[breakpoint] !== undefined) return d[breakpoint];
        if (d.default !== undefined) return d.default;
        return d.value || '';
      };
      const responsiveVal = (prop) => {
        const override = this.getResponsiveOverride(prefix + '-' + prop, bp);
        if (override) return override;
        return defVal(prop, bp);
      };

      // Font family (not responsive)
      let fontFamily = get('font-family') || defVal('font-family', 'value');
      if (!fontFamily || fontFamily === 'default') fontFamily = this.bodyDefaultFont;
      const allFonts = { ...(this.fonts.builtin || {}), ...(this.fonts.project || {}) };
      let fontCategory = 'sans-serif';
      for (const f of Object.values(allFonts)) {
        if (f.family === fontFamily) { fontCategory = f.category || 'sans-serif'; break; }
      }

      // Color from theme
      const t = theme || 'default';
      const colorVar = 'element-' + prefix + '-text';
      const colorOverride = ((this.elementOverrides.global || {})[t] || {})[colorVar];
      const colorDefault = this.elementDefaults[elKey]?.colors?.[colorVar]?.[t] || '';

      return {
        fontFamily: "'" + fontFamily + "', " + fontCategory,
        fontWeight: get('font-weight') || defVal('font-weight', 'value'),
        fontStyle: get('font-style') || defVal('font-style', 'value'),
        // headings have no base size: the "lg" step, as in the frontend
        fontSize: (this.fontSizesForGroup(groupKey) && this.stepOf(groupKey) !== 'normal')
          ? this.fontStepValue(groupKey, this.stepOf(groupKey), bp)
          : (responsiveVal('font-size') || this.fontStepValue(groupKey, 'lg', bp)),
        lineHeight: (marked && responsiveVal('marked-line-height')) || responsiveVal('line-height'),
        // as in the frontend: the marked heading keeps the place of its first
        // line (half the extra line height up, the whole of it back below)
        ...(marked && responsiveVal('marked-line-height') ? (() => {
          const extra = (parseFloat(responsiveVal('marked-line-height')) - parseFloat(responsiveVal('line-height'))) || 0;
          return { position: 'relative', top: (-extra / 2) + 'em', marginBottom: (-extra) + 'em' };
        })() : {}),
        letterSpacing: responsiveVal('letter-spacing'),
        textTransform: get('text-transform') || defVal('text-transform', 'value'),
        color: colorOverride || colorDefault,
      };
    },
  },
};
</script>

<style>
/* the buttons' glow (Elements › Buttons, per button style) */
.pw-element-preview-button[data-glow] {
  --pw-glow: var(--pw-glow-rest);
  box-shadow: var(--pw-glow), var(--pw-glow-base, 0 0 #0000);
  transition: box-shadow 0.35s ease;
}
.pw-element-preview-button[data-glow]:hover {
  --pw-glow: var(--pw-glow-on);
}
/* media preview: the empty media above the one with an image */
.pw-media-preview-empty {
  margin-bottom: var(--spacing-4);
}
/* media preview with an image: a drawn landscape with the zoom button */
.pw-media-preview-photo {
  position: relative;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 160 90' preserveAspectRatio='xMidYMid slice'%3E%3Cdefs%3E%3ClinearGradient id='s' x1='0' y1='0' x2='0' y2='1'%3E%3Cstop offset='0' stop-color='%2387b7e0'/%3E%3Cstop offset='1' stop-color='%23f3d9b1'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='160' height='90' fill='url(%23s)'/%3E%3Ccircle cx='118' cy='30' r='11' fill='%23fff3c4'/%3E%3Cpath d='M0 70 L38 38 L64 58 L92 30 L130 64 L160 48 L160 90 L0 90Z' fill='%235f7f6b'/%3E%3Cpath d='M0 78 L30 62 L62 76 L100 58 L140 78 L160 70 L160 90 L0 90Z' fill='%23405c4c'/%3E%3C/svg%3E");
  background-size: cover;
  background-position: center;
  overflow: hidden;
}
/* as in the frontend (media-image.css): square, bottom right, 0.5rem padding */
.pw-media-preview-zoom {
  position: absolute;
  right: 0;
  bottom: 0;
  padding: 0.5rem;
  line-height: 0;
}
.pw-media-preview-zoom svg {
  width: 16px;
  height: 16px;
}
/* the magnifier on hover (media-image.css): large in the middle, round,
   the picture dimmed if set – shown as it looks then */
.pw-media-preview-photo.is-zoom-hover .pw-media-preview-zoom {
  right: auto;
  bottom: auto;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  padding: 0.9rem;
  border-radius: 50%;
  z-index: 1;
}
.pw-media-preview-photo.is-zoom-hover .pw-media-preview-zoom svg {
  width: 24px;
  height: 24px;
}
.pw-media-preview-photo.is-zoom-dim::after {
  content: "";
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.28);
}
/* preview buttons: colours per state from variables (hover/active as in
   the frontend) */
.pw-element-preview-button {
  color: var(--pw-btn-text);
  background-color: var(--pw-btn-bg);
  border-color: var(--pw-btn-border);
  transition: color 0.15s, background-color 0.15s, border-color 0.15s;
}
.pw-element-preview-button:hover {
  color: var(--pw-btn-text-hover);
  background-color: var(--pw-btn-bg-hover);
  border-color: var(--pw-btn-border-hover);
}
.pw-element-preview-button:active {
  color: var(--pw-btn-text-active);
  background-color: var(--pw-btn-bg-active);
  border-color: var(--pw-btn-border-active);
}
.pw-element-preview-button .pw-preview-link-icon {
  color: var(--pw-btn-icon);
}
.pw-element-preview-button:hover .pw-preview-link-icon {
  color: var(--pw-btn-icon-hover);
}
.pw-element-preview-button:active .pw-preview-link-icon {
  color: var(--pw-btn-icon-active);
}
/* the third preview button: a row of its own below the first two */
.pw-element-preview-buttons-row {
  position: relative;
  flex: 0 0 100%;
  display: flex;
  justify-content: flex-start;
}
/* guides: violet lines where the first row ends and the second begins */
.pw-element-preview.has-guides .pw-element-preview-buttons-row::before,
.pw-element-preview.has-guides .pw-element-preview-buttons-row::after {
  content: "";
  position: absolute;
  left: calc(-1 * var(--spacing-6));
  right: calc(-1 * var(--spacing-6));
  border-top: 1px solid rgba(130, 80, 255, 0.9);
  pointer-events: none;
}
.pw-element-preview.has-guides .pw-element-preview-buttons-row::before {
  top: 0;
}
.pw-element-preview.has-guides .pw-element-preview-buttons-row::after {
  top: calc(-1 * var(--pw-button-row-gap, 0px));
}
/* manual width: the buttons never wider than the preview, the text on one
   line and cut off with "…" (as in the frontend) */
.pw-element-preview-button {
  max-width: 100%;
  min-width: 0;
}
.pw-element-preview-button .pw-button-content {
  min-width: 0;
  max-width: 100%;
}
.pw-button-text {
  min-width: 0;
  overflow: hidden;
  white-space: var(--pw-btn-white-space);
  text-overflow: ellipsis;
}
/* the button's content (icon and text); guides: its edge where the
   paddings end, left/right magenta, top/bottom green */
.pw-button-content {
  position: relative;
  display: inline-flex;
  align-items: center;
}
.pw-element-preview.has-guides .pw-button-content::before,
.pw-element-preview.has-guides .pw-button-content::after {
  content: "";
  position: absolute;
  pointer-events: none;
}
/* through the whole button (cut off at its edges, see the content's
   clip-path): left/right from top to bottom, top/bottom from side to side */
.pw-element-preview.has-guides .pw-button-content::before {
  inset: -100vh 0;
  border-inline: 1px solid rgba(255, 0, 170, 0.6);
}
.pw-element-preview.has-guides .pw-button-content::after {
  inset: 0 -100vw;
  border-block: 1px solid rgba(0, 180, 90, 0.9);
}
/* guides: the gap between icon and text, orange lines at both its edges */
.pw-element-preview.has-guides .pw-element-preview-button .pw-preview-link-icon {
  position: relative;
}
/* (through the whole button: far up and down, cut off at the button's
   edges – the content clipped to its box including the paddings) */
.pw-element-preview.has-guides .pw-element-preview-button .pw-button-content {
  clip-path: inset(calc(-1 * var(--pw-btn-pt)) calc(-1 * var(--pw-btn-pr)) calc(-1 * var(--pw-btn-pb)) calc(-1 * var(--pw-btn-pl)));
}
.pw-element-preview.has-guides .pw-element-preview-button .pw-preview-link-icon::after {
  content: "";
  position: absolute;
  top: -100vh;
  bottom: -100vh;
  left: 100%;
  box-sizing: border-box;
  width: var(--pw-icon-gap);
  border-inline: 1px solid rgba(255, 140, 0, 0.9);
  pointer-events: none;
}
.pw-element-preview.has-guides.has-focus .pw-element-preview-button .pw-preview-link-icon::after {
  border-color: transparent;
}
.pw-element-preview.has-guides.has-focus .is-hot-icon .pw-element-preview-button .pw-preview-link-icon::after {
  border-color: rgba(255, 140, 0, 0.9);
  background: rgba(255, 140, 0, 0.3);
}
/* a value's field with the cursor: the other guide lines hidden */
.pw-element-preview.has-guides.has-focus .pw-element-preview-buttons-row::before,
.pw-element-preview.has-guides.has-focus .pw-element-preview-buttons-row::after,
.pw-element-preview.has-guides.has-focus .pw-element-preview-button-second::before,
.pw-element-preview.has-guides.has-focus .pw-element-preview-button-second::after,
.pw-element-preview.has-guides.has-focus .pw-button-content::before,
.pw-element-preview.has-guides.has-focus .pw-button-content::after {
  border-color: transparent;
}
/* ... and its area tinted: the gap between buttons (cyan), between rows
   (violet), the paddings left/right (magenta) or top/bottom (green) */
.pw-element-preview.has-guides.has-focus .is-hot-gap .pw-element-preview-button-second::after {
  width: var(--pw-button-gap);
  border-color: rgba(0, 170, 255, 0.8);
  background: rgba(0, 170, 255, 0.15);
}
.pw-element-preview.has-guides.has-focus .is-hot-gap .pw-element-preview-button-second::before {
  border-color: rgba(0, 170, 255, 0.8);
}
.pw-element-preview.has-guides.has-focus .is-hot-row .pw-element-preview-buttons-row::after {
  height: var(--pw-button-row-gap);
  border-color: rgba(130, 80, 255, 0.9);
  background: rgba(130, 80, 255, 0.15);
}
.pw-element-preview.has-guides.has-focus .is-hot-row .pw-element-preview-buttons-row::before {
  border-color: rgba(130, 80, 255, 0.9);
}
/* the paddings: tinted, with the edges where they end (lines through the
   whole button: left/right magenta, top/bottom green) */
.pw-element-preview.has-guides.has-focus .is-hot-padding-h .pw-button-content::before {
  border-color: rgba(255, 0, 170, 0.6);
}
.pw-element-preview.has-guides.has-focus .is-hot-padding-v .pw-button-content::after {
  border-color: rgba(0, 180, 90, 0.9);
}
.pw-element-preview.has-focus .is-hot-padding-h .pw-element-preview-button {
  background-image: linear-gradient(to right,
    rgba(255, 0, 170, 0.3) var(--pw-btn-pl), transparent var(--pw-btn-pl),
    transparent calc(100% - var(--pw-btn-pr)), rgba(255, 0, 170, 0.3) calc(100% - var(--pw-btn-pr)));
}
.pw-element-preview.has-focus .is-hot-padding-v .pw-element-preview-button {
  background-image: linear-gradient(to bottom,
    rgba(0, 180, 90, 0.3) var(--pw-btn-pt), transparent var(--pw-btn-pt),
    transparent calc(100% - var(--pw-btn-pb)), rgba(0, 180, 90, 0.3) calc(100% - var(--pw-btn-pb)));
}
/* side grid (paddings): the side icon instead of the corner glyph */
.pw-field-table .pw-side-grid > *::after {
  display: none;
}
.pw-side-icon {
  --icon-size: 18px;
  flex-shrink: 0;
  margin-inline-start: auto;
  color: var(--color-text-dimmed);
}
/* the preview buttons, left-aligned and wrapping like the frontend */
.pw-element-preview-buttons {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-start;
  width: 100%;
}
/* guides: cyan lines where the first button ends and the second begins */
.pw-element-preview.has-guides .pw-element-preview-button-second {
  position: relative;
}
.pw-element-preview.has-guides .pw-element-preview-button-second::before,
.pw-element-preview.has-guides .pw-element-preview-button-second::after {
  content: "";
  position: absolute;
  top: calc(-1 * var(--spacing-4));
  bottom: calc(-1 * var(--spacing-4));
  border-left: 1px solid rgba(0, 170, 255, 0.8);
  pointer-events: none;
}
.pw-element-preview.has-guides .pw-element-preview-button-second::before {
  left: -1px;
}
.pw-element-preview.has-guides .pw-element-preview-button-second::after {
  left: calc(-1px - var(--pw-button-gap, 0px));
}
/* the second button below the first: no gap side by side, the gap above
   it is a row gap – violet lines across the preview as at the third row */
.pw-element-preview.has-guides .is-wrapped .pw-element-preview-button-second::before,
.pw-element-preview.has-guides .is-wrapped .pw-element-preview-button-second::after {
  top: 0;
  bottom: auto;
  left: calc(-1 * var(--spacing-6));
  width: 200vw;
  border-left: 0;
  border-top: 1px solid rgba(130, 80, 255, 0.9);
}
.pw-element-preview.has-guides .is-wrapped .pw-element-preview-button-second::after {
  top: calc(-1 * var(--pw-button-row-gap, 0px));
}
/* another value's field with the cursor: these lines hidden as well */
.pw-element-preview.has-guides.has-focus .is-wrapped .pw-element-preview-button-second::before,
.pw-element-preview.has-guides.has-focus .is-wrapped .pw-element-preview-button-second::after {
  border-color: transparent;
}
/* its field with the cursor: the gap side by side is not there; the row
   gap tints above the second button as well (with its lines) */
.pw-element-preview.has-guides.has-focus .is-wrapped.is-hot-gap .pw-element-preview-button-second::after {
  width: 200vw;
  background: transparent;
}
.pw-element-preview.has-guides.has-focus .is-wrapped.is-hot-row .pw-element-preview-button-second::after {
  height: var(--pw-button-row-gap);
  border-color: rgba(130, 80, 255, 0.9);
  background: rgba(130, 80, 255, 0.15);
}
.pw-element-preview.has-guides.has-focus .is-wrapped.is-hot-row .pw-element-preview-button-second::before {
  border-color: rgba(130, 80, 255, 0.9);
}
/* colours with hover/active: the three states next to each other (as wide
   as their content), hover and active marked by their purple pill */
.pw-state-grid {
  flex: 1;
  align-self: stretch;
  display: flex;
}
.pw-state-cell {
  display: flex;
  align-items: center;
  gap: var(--spacing-2);
  min-width: 0;
  padding-block: var(--spacing-1);
}
/* hairlines between the three states, over the full row height */
.pw-state-cell + .pw-state-cell {
  padding-inline-start: var(--table-cell-padding, var(--spacing-3));
  border-inline-start: 1px solid var(--pw-table-border, var(--color-border));
}
.pw-state-cell:not(:last-child) {
  padding-inline-end: var(--table-cell-padding, var(--spacing-3));
}
.pw-field-table .pw-field-row-options:has(> .pw-state-grid) {
  padding-block: 0;
}
.pw-state-cell .pw-state-pill {
  flex-shrink: 0;
}
/* each state only as wide as its content (pill, colour, value) */
.pw-state-cell .pw-color-field {
  flex: none;
  width: auto;
}
.pw-state-cell .pw-color-field .pw-color-value {
  flex: none;
  width: 9ch;
}
/* guides at the source: cyan lines where the quote ends and the source
   begins (the gap between) */
.pw-element-preview.has-guides .pw-element-preview-cite {
  position: relative;
  overflow: visible;
}
.pw-element-preview.has-guides .pw-element-preview-cite::before,
.pw-element-preview.has-guides .pw-element-preview-cite::after {
  content: "";
  position: absolute;
  left: calc(-1 * var(--spacing-6));
  right: calc(-1 * var(--spacing-6));
  border-top: 1px solid rgba(0, 170, 255, 0.8);
  pointer-events: none;
}
.pw-element-preview.has-guides .pw-element-preview-cite::before {
  top: 0;
}
.pw-element-preview.has-guides .pw-element-preview-cite::after {
  top: calc(-1 * var(--pw-cite-gap, 0px));
}
/* guides only where they show a value that can be set: at paragraphs violet
   lines where a paragraph ends and the next begins (the paragraph spacing) */
.pw-element-preview-list {
  position: relative;
  margin: 0;
}
.pw-element-preview-list > li + li {
  margin-top: var(--pw-list-gap);
}
.pw-element-preview-list > li::marker {
  color: var(--pw-list-marker);
  font-size: var(--pw-list-marker-size);
}
/* guides: the indent's edge (where the text starts) as a line – bullets
   magenta, numbers green (the second padding); the gaps between the points
   as orange bands across the preview. Hovered, only the value's area
   tinted, all other lines hidden */
.pw-element-preview.has-guides .pw-element-preview-list {
  --pw-indent-line: rgba(255, 0, 170, 0.6);
  background:
    linear-gradient(var(--pw-indent-line), var(--pw-indent-line)) no-repeat 0 0 / 1px 100%,
    linear-gradient(var(--pw-indent-line), var(--pw-indent-line)) no-repeat var(--pw-list-indent, 0px) 0 / 1px 100%;
}
.pw-element-preview.has-guides .pw-element-preview-list.is-numbered {
  --pw-indent-line: rgba(0, 180, 90, 0.9);
}
/* another value hovered: no lines */
.pw-element-preview.has-focus .pw-element-preview-list:not(.is-hot-indent) {
  background: none;
}
.pw-element-preview.has-guides .pw-element-preview-list.is-hot-indent {
  --pw-indent-tint: rgba(255, 0, 170, 0.18);
  background:
    linear-gradient(var(--pw-indent-line), var(--pw-indent-line)) no-repeat 0 0 / 1px 100%,
    linear-gradient(var(--pw-indent-line), var(--pw-indent-line)) no-repeat var(--pw-list-indent, 0px) 0 / 1px 100%,
    linear-gradient(var(--pw-indent-tint), var(--pw-indent-tint)) no-repeat 0 0 / var(--pw-list-indent, 0px) 100%;
}
.pw-element-preview.has-guides .pw-element-preview-list.is-numbered.is-hot-indent {
  --pw-indent-tint: rgba(0, 180, 90, 0.18);
}
.pw-element-preview.has-guides .pw-element-preview-list > li {
  position: relative;
}
.pw-element-preview.has-guides .pw-element-preview-list > li + li::before {
  content: "";
  position: absolute;
  /* across the whole preview (past the indent), like the paragraph lines */
  left: calc(-1 * (var(--pw-list-indent, 0px) + var(--spacing-6)));
  right: calc(-1 * var(--spacing-6));
  top: calc(-1 * var(--pw-list-gap));
  height: var(--pw-list-gap);
  box-sizing: border-box;
  border-block: 1px solid rgba(255, 140, 0, 0.9);
  pointer-events: none;
}
.pw-element-preview.has-focus .pw-element-preview-list:not(.is-hot-gap) > li + li::before {
  border-color: transparent;
}
.pw-element-preview-list.is-hot-gap > li + li::before {
  background: rgba(255, 140, 0, 0.15);
}
/* "1)" as in the frontend (elements.css) */
@counter-style pw-decimal-paren {
  system: extends decimal;
  suffix: ") ";
}
.pw-element-preview.has-guides .pw-element-preview-paragraphs p {
  position: relative;
}
.pw-element-preview.has-guides .pw-element-preview-paragraphs p + p::before,
.pw-element-preview.has-guides .pw-element-preview-paragraphs p:not(:last-child)::after {
  content: "";
  position: absolute;
  left: calc(-1 * var(--spacing-6));
  right: calc(-1 * var(--spacing-6));
  border-top: 1px solid rgba(130, 80, 255, 0.9);
  pointer-events: none;
}
.pw-element-preview.has-guides .pw-element-preview-paragraphs p + p::before {
  top: 0;
}
.pw-element-preview.has-guides .pw-element-preview-paragraphs p:not(:last-child)::after {
  bottom: 0;
}
/* guides at the flourish: the edges of its outer spacing as lines across
   the preview, above violet, below orange (the flourish itself the other edge) */
.pw-element-preview.has-guides .pw-element-preview-flourish-box::before,
.pw-element-preview.has-guides .pw-element-preview-flourish-box::after {
  content: "";
  position: absolute;
  left: calc(-1 * var(--spacing-6));
  right: calc(-1 * var(--spacing-6));
  border-top: 1px solid rgba(130, 80, 255, 0.9);
  pointer-events: none;
}
.pw-element-preview.has-guides .pw-element-preview-flourish-box::before {
  top: 0;
}
.pw-element-preview.has-guides .pw-element-preview-flourish-box::after {
  bottom: 0;
  border-top-color: rgba(255, 140, 0, 0.9);
}
/* its field with the cursor: the spacing above or below tinted, with its
   lines */
.pw-element-preview.has-focus .pw-element-preview-flourish-box.is-hot-top::before {
  height: var(--pw-flourish-pt);
  box-sizing: border-box;
  border-block: 1px solid rgba(130, 80, 255, 0.9);
  background: rgba(130, 80, 255, 0.15);
}
.pw-element-preview.has-focus .pw-element-preview-flourish-box.is-hot-bottom::after {
  height: var(--pw-flourish-pb);
  box-sizing: border-box;
  border-top: 0;
  border-block: 1px solid rgba(255, 140, 0, 0.9);
  background: rgba(255, 140, 0, 0.15);
}
/* marked heading in the preview: no padding above it */
.pw-element-preview.is-marked .pw-element-preview-col {
  padding-top: 0;
}
/* the eye (show flourish / marking in the preview) right behind the card
   heading; whatever follows (variant pills) stays on the right */
.pw-card-heading-row .pw-marked-switch {
  display: inline-flex;
  margin-inline: calc(-1 * var(--spacing-2)) auto;
  padding: var(--spacing-1);
  background: transparent;
  color: var(--color-text);
  cursor: pointer;
}
.pw-card-heading-row .pw-marked-switch .k-icon {
  --icon-size: 16px;
}
/* off: dimmed like the question marks behind the labels */
.pw-card-heading-row .pw-marked-switch {
  opacity: 0.5;
}
/* switched on (shown in the preview) or hovered: full opacity */
.pw-card-heading-row .pw-marked-switch[aria-pressed="true"],
.pw-card-heading-row .pw-marked-switch:hover {
  opacity: 1;
}
.pw-element-pills {
  display: flex;
  gap: var(--spacing-1);
  flex-wrap: wrap;
  margin-bottom: var(--spacing-10);
}

.pw-element-pill {
  padding: var(--spacing-2) var(--spacing-3);
  font-size: var(--text-xs);
  border: 1px solid var(--color-border);
  border-radius: var(--rounded);
  background: light-dark(var(--color-white), var(--color-gray-850));
  cursor: pointer;
  color: var(--color-text-dimmed);
}

.pw-element-pill:hover {
  border-color: var(--color-gray-400);
}

.pw-element-pill.is-active {
  background: var(--color-black);
  color: var(--color-white);
  border-color: var(--color-black);
}

.pw-element-subtabs {
  display: flex;
  gap: 0;
  margin-bottom: var(--spacing-4);
}

.pw-element-subtab {
  padding: var(--spacing-2) var(--spacing-4);
  font-size: var(--text-xs);
  font-weight: 500;
  border: none;
  background: none;
  cursor: pointer;
  color: var(--color-text-dimmed);
  position: relative;
}

.pw-element-subtab:hover {
  color: var(--color-text);
}

.pw-element-subtab.is-active {
  color: var(--color-text);
  font-weight: 600;
}

.pw-element-subtab.is-active::after {
  content: '';
  position: absolute;
  bottom: -1px;
  left: 0;
  right: 0;
  height: 2px;
  background: var(--color-black);
}

.pw-field-row {
  position: relative;
}

.pw-field-reset {
  position: absolute;
  right: var(--spacing-2);
  top: 50%;
  transform: translateY(-50%);
  z-index: 1;
  opacity: 0.6;
}

.pw-field-reset:hover {
  opacity: 1;
}

.pw-element-section {
  margin-bottom: 0;
}

.pw-element-list {
  display: flex;
  flex-direction: column;
  margin-bottom: var(--spacing-10);
}

.pw-element-preview-header {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  margin-bottom: var(--spacing-2);
}

.pw-element-preview-header-label {
  font-size: 0.6rem;
  font-family: var(--font-mono);
  color: var(--color-text-dimmed);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: var(--spacing-1) var(--spacing-4);
}

.pw-element-preview {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  margin-bottom: var(--spacing-6);
}

/* In the preview sidebar: one breakpoint at a time, the themes below each other */
/* theme pill in the preview a little smaller (more specific than .pw-pill) */
.pw-pill.pw-preview-theme {
  --tool-size: 24px;
}
.pw-preview-theme .pw-tool {
  font-size: var(--text-xs);
  padding-inline: var(--spacing-2);
}
/* devices on the right of the theme switch */
.pw-element-preview-side .pw-preview-switches .pw-bp-switch {
  order: 1;
}
.pw-element-preview-side .pw-preview-switches {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: var(--spacing-2);
  margin-bottom: var(--spacing-4);
}
.pw-element-preview-side .pw-element-preview {
  grid-template-columns: 1fr;
  margin-bottom: 0;
}
/* button samples centred in their theme field */
.pw-element-preview-side .pw-element-preview-themed .pw-element-preview-col {
  align-items: center;
}

.pw-element-preview-col {
  display: flex;
  flex-direction: column;
  background: #fff;
  padding: var(--spacing-4) var(--spacing-4);
  overflow: hidden;
}
/* in the sidebar: no tile like a block – the whole preview area in the
   variant's background (so the element's colours show as they are), the
   element simply on it */
@media (min-width: 75rem) {
  /* edge to edge below the toolbar (its bottom margin and the column's
     padding taken back), down to the bottom of the sidebar */
  .pw-preview-column .pw-element-preview-side .pw-element-preview-col {
    margin: calc(-1 * var(--spacing-6));
    padding: var(--spacing-6);
    min-height: calc(100dvh - 2 * var(--menu-padding) - 25px);
  }
}


/* a link in the item preview: as the block links */
.pw-item-preview-link {
  color: var(--pw-link);
  text-decoration-line: none;
  cursor: pointer;
}
.pw-item-preview-link:hover {
  color: var(--pw-link-hover);
}
.pw-item-preview-link[data-decoration="always"],
.pw-item-preview-link[data-decoration="hover"]:hover {
  text-decoration-line: underline;
}

/* guides: the space below an element, between two cyan lines */
.pw-element-space-below {
  display: block;
  box-sizing: border-box;
  /* across the whole preview, like the paragraph lines */
  align-self: stretch;
  margin-inline: calc(-1 * var(--spacing-6));
  border-block: 1px solid rgba(0, 170, 255, 0.8);
}
/* a value's field with the cursor: its area tinted with its lines, all
   other guide lines hidden */
.pw-element-preview.has-focus .pw-element-space-below:not(.is-hot),
.pw-element-preview.has-guides.has-focus .pw-element-preview-paragraphs:not(.is-hot) p + p::before,
.pw-element-preview.has-guides.has-focus .pw-element-preview-paragraphs:not(.is-hot) p:not(:last-child)::after,
.pw-element-preview.has-focus .pw-element-preview-cite:not(.is-hot)::before,
.pw-element-preview.has-focus .pw-element-preview-cite:not(.is-hot)::after,
.pw-element-preview.has-focus .pw-element-preview-flourish-box::before,
.pw-element-preview.has-focus .pw-element-preview-flourish-box::after {
  border-color: transparent;
}
/* the gap between quote and source, cyan */
.pw-element-preview.has-focus .pw-element-preview-cite.is-hot::after {
  height: var(--pw-cite-gap);
  background: rgba(0, 170, 255, 0.15);
}
/* the paragraph spacing: the gap above each following paragraph, violet */
.pw-element-preview.has-focus .pw-element-preview-paragraphs.is-hot p + p::before {
  top: calc(-1 * var(--pw-paragraph-gap));
  height: var(--pw-paragraph-gap);
  box-sizing: border-box;
  border-block: 1px solid rgba(130, 80, 255, 0.9);
  background: rgba(130, 80, 255, 0.15);
}
/* (the band's top edge replaces the line at the end of the paragraph above) */
.pw-element-preview.has-focus .pw-element-preview-paragraphs.is-hot p:not(:last-child)::after {
  border-color: transparent;
}
.pw-element-space-below.is-hot {
  background: rgba(0, 170, 255, 0.15);
}
.pw-element-preview-text {
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
/* text with paragraphs, the lists: all of it (no clamp), so the paragraph
   spacing and every list point show */
.pw-element-preview-text.pw-element-preview-paragraphs,
.pw-element-preview-text.pw-element-preview-lists {
  display: block;
  -webkit-line-clamp: none;
  overflow: visible;
}

/* The marked background reaches above the first line box; without this room
   overflow:hidden (line clamp) cuts off its top corners. The configured line
   height stays untouched. */
.pw-element-preview-text:has(mark) {
  padding-top: 0.25em;
}

.pw-element-preview-marked {
  margin-top: 0.75em;
}

.pw-media-preview-img {
  width: 100%;
  aspect-ratio: 16/9;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}

.pw-media-preview-img svg {
  width: 32px;
  height: 32px;
}

.pw-media-preview-bullets {
  display: flex;
  gap: 6px;
  justify-content: center;
  padding: var(--spacing-2) 0;
}

.pw-media-preview-bullets span {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.pw-element-preview-button {
  display: inline-flex;
  align-items: center;
  width: fit-content;
  cursor: pointer;
}

.pw-preview-link-icon {
  display: inline-flex;
  align-items: center;
  flex-shrink: 0;
}
.pw-preview-link-icon svg {
  width: 1em;
  height: 1em;
  fill: currentColor;
}



.pw-group-header {
  display: flex;
  gap: 0;
  padding: var(--spacing-1) var(--spacing-3) var(--spacing-1);
  margin-top: var(--spacing-4);
}

.pw-group-end + .pw-group-header {
  margin-top: 0;
}

.pw-group-header .pw-field-row-label-col {
  width: 200px;
  flex-shrink: 0;
}

.pw-group-header-labels {
  display: flex;
  gap: var(--spacing-6);
}

.pw-group-column-label {
  font-size: 0.6rem;
  font-family: var(--font-mono);
  color: var(--color-text-dimmed);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  background: none;
  border: none;
  padding: 0;
  white-space: nowrap;
  width: fit-content;
}

.pw-group-end {
  margin-bottom: var(--spacing-4);
}

/* Column cell — fixed width wrapper, pill centered inside */
.pw-group-column-cell {
  display: flex;
}

.pw-group-type-multi-value,
.pw-group-type-responsive {
  gap: var(--spacing-4);
}

.pw-group-type-multi-value .pw-group-column-cell,
.pw-group-type-responsive .pw-group-column-cell {
  width: 145px; /* 100px input + 45px px-calculator */
}

.pw-group-type-theme-color {
  gap: var(--spacing-4);
}

.pw-group-type-theme-color .pw-group-column-cell {
  width: 160px; /* color picker width */
}

.pw-element-input {
  width: 100px;
  font-size: var(--text-sm);
  font-family: var(--font-mono);
  padding: var(--spacing-1) var(--spacing-2);
  border: 1px solid var(--color-border);
  border-radius: var(--rounded);
  background: light-dark(#f9f9f9, #1a1a1a);
}

.pw-element-input:focus {
  outline: none;
  border-color: var(--color-focus);
}

.pw-element-input-number {
  padding-right: 2.5rem;
  -moz-appearance: textfield;
}

.pw-element-input-number::-webkit-inner-spin-button,
.pw-element-input-number::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.pw-element-input::placeholder {
  color: var(--color-text-dimmed);
}

.pw-element-input.is-default {
  color: var(--color-text-dimmed);
}

.pw-element-field {
  display: flex;
  align-items: center;
  gap: 0;
}

.pw-element-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.pw-element-unit {
  position: absolute;
  right: var(--spacing-2);
  font-size: var(--text-xs);
  color: var(--color-text-dimmed);
  pointer-events: none;
}

/* the unit as a choice (rem / %): the unit with Kirby's arrow right
   behind it, opening Kirby's dropdown */
.pw-element-unit.pw-element-unit-choice {
  pointer-events: auto;
}
.pw-unit-button {
  display: inline-flex;
  align-items: center;
  padding: 0;
  color: inherit;
  font: inherit;
  background: transparent;
  cursor: pointer;
}
.pw-unit-button .k-icon {
  --icon-size: 14px;
  margin-inline-start: 1px;
}
/* the menu sits inside the unit label: Kirby's own type again, not the
   label's small mono font */
.pw-unit-menu {
  font-family: var(--font-sans);
  font-size: var(--text-sm);
}
/* as the other menus: Kirby's padding so the focus outline is not clipped,
   the focused item above its neighbour (whose hover would paint over it) */
.pw-unit-menu.k-dropdown-content {
  padding: var(--dropdown-padding, var(--spacing-2));
  overflow: visible;
}
.pw-unit-menu .k-dropdown-item:focus,
.pw-unit-menu .k-dropdown-item:focus-visible {
  position: relative;
  z-index: 1;
}
/* only as wide as the units */
.pw-unit-menu .pw-menu-item .k-button-text {
  min-width: 0;
  gap: 0;
}
.pw-font-select {
  width: 200px;
  cursor: pointer;
  padding-right: var(--spacing-8);
  appearance: auto;
  font-family: var(--font-family);
}

.pw-sizes-toggle {
  display: flex;
  align-items: center;
  gap: var(--spacing-1);
  background: none;
  border: none;
  cursor: pointer;
  font-size: var(--text-sm);
  font-weight: 400;
  color: var(--color-text);
  padding: 0;
}

.pw-sizes-chevron {
  color: var(--color-text-dimmed);
  width: 18px;
  height: 18px;
}

.pw-sizes-chevron svg {
  width: 18px;
  height: 18px;
}

.pw-sizes-label {
  font-size: var(--text-xs);
  color: var(--color-text-dimmed);
}

.pw-element-help {
  font-size: var(--text-xs);
  color: var(--color-text-dimmed);
  white-space: nowrap;
  align-self: center;
}
</style>

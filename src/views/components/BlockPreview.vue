<template>
  <!-- Live preview of a block in the sidebar: rebuilt from the wizard's
       current (also unsaved) values the way the frontend CSS uses them –
       the block frame (background, paddings, corners, grid width) and its
       fields in the element typography with the block's presets. -->
  <!-- a value's label hovered (guides on): no lines, only its tinted area -->
  <div
    class="pw-element-preview-side pw-block-live-preview"
    :class="{ 'has-focus': guides && highlightsArea }"
    :data-focus="guides && highlightsArea ? highlight : null"
    :style="guideVars"
  >
    <div class="pw-preview-switches">
      <!-- guides on/off: the padding line, as in Photoshop -->
      <div class="pw-pill pw-guides-switch" role="group">
        <button
          type="button"
          class="pw-tool"
          :title="$t('prw.preview.guides')"
          :aria-label="$t('prw.preview.guides')"
          :aria-pressed="guides ? 'true' : 'false'"
          :data-theme="guides ? 'pink' : null"
          @click="toggleGuides"
        >
          <k-icon type="prw-guides" />
        </button>
      </div>
      <pw-device-select :value="bp" @input="$emit('update:bp', $event)" />
      <pw-theme-select :value="currentTheme" :themes="themes" :colors="themeColors" class="pw-preview-theme" @input="$emit('update:variant', $event)" />
      <!-- the views of the block to switch between (design and elements tab:
           the featurelist's layout, the steplist's style …), after the
           variant; a view, not saved, at first the start value -->
      <pw-theme-select
        v-for="sw in viewSwitches || []"
        :key="'vs-' + sw.key"
        class="pw-preview-layout"
        :value="sw.value"
        :themes="sw.options"
        :prefix="sw.prefix"
        @input="$emit('view-switch', { key: sw.key, value: $event })"
      />
    </div>

    <div class="pw-block-live-body" :style="{ backgroundColor: bodyBackground }">
      <!-- outer spacing as padding of a wrapper: the guides mark its edge
           (towards the neighbouring blocks) across the whole width -->
      <div
        class="pw-block-live-block"
        :class="{ 'has-guide-top': blockGuides && setting('settings', 'margin-top') === true, 'has-guide-bottom': blockGuides && setting('settings', 'margin-bottom') === true, 'is-fullscreen': setting('settings', 'block-size') === 'fullscreen' }"
        :style="blockStyle"
      >
      <section class="pw-block-live-section" :class="{ 'has-guides': blockGuides, 'is-hero': isHero, 'pw-media-preview-photo': heroImage }" :style="sectionStyle">
        <!-- hero, design tab: the overlay in the variant's colour -->
        <span v-if="isHero && designView" class="pw-hero-overlay" :style="heroOverlayStyle" aria-hidden="true"></span>
        <!-- hero with a video background: the sample image and a play mark -->
        <span v-if="isHero && heroBackground === 'video'" class="pw-hero-video-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z" /></svg>
        </span>
        <!-- like the frontend: grid (12 columns from tablet on) > item with
             the paddings -->
        <div class="pw-block-live-grid" :style="gridStyle">
          <div class="pw-block-live-item" :style="itemStyle">
          <!-- hero guides: the edge of the paddings (the content inside is
               smaller and placed by its position, so its own frame would not
               show where the paddings end) -->
          <span v-if="isHero && blockGuides" class="pw-hero-pad" :style="heroPadStyle"></span>
          <div class="pw-block-live-content" :class="{ 'is-split': featureSplit && hasGrid }" :style="contentStyle">
          <!-- tagline, heading, text; in the featurelist's split layout a
               column of their own next to the items -->
          <div class="pw-block-live-intro">
          <p v-if="hasField('tagline')" class="pw-leadline" v-bind="sampleLeadline().attrs" :style="[fieldStyle('tagline'), sampleLeadline().style]">{{ $t('prw.preview.tagline') }}</p>
          <div v-if="hasField('heading') && spaceBand('heading')" class="pw-space-band" :class="['is-' + spaceBand('heading').prev, { 'is-hot': highlight === spaceBand('heading').prev + '-spacing' }]" :style="{ height: spaceBand('heading').height }"></div>
          <div v-if="hasField('heading')" :style="fieldStyle('heading')">{{ $t('prw.preview.heading') }}</div>
          <div v-if="hasField('editor') && spaceBand('editor')" class="pw-space-band" :class="['is-' + spaceBand('editor').prev, { 'is-hot': highlight === spaceBand('editor').prev + '-spacing' }]" :style="{ height: spaceBand('editor').height }"></div>
          <p v-if="hasField('editor')" class="pw-block-live-text" :style="fieldStyle('editor')">{{ $t('prw.preview.text.before') }} <a class="pw-block-live-link" :data-decoration="linkValue('block-link-decoration') || 'none'" :style="linkStyle">{{ $t('prw.preview.text.link') }}</a>{{ $t('prw.preview.text.after') }}</p>
          <!-- elements tab: a sample list after the text (Elements › Lists) -->
          <div v-if="fields.includes('list') && spaceBand('list')" class="pw-space-band" :class="['is-' + spaceBand('list').prev, { 'is-hot': highlight === spaceBand('list').prev + '-spacing' }]" :style="{ height: spaceBand('list').height }"></div>
          <ul v-if="fields.includes('list')" class="pw-mc-list" :style="introListStyle">
            <li v-for="n in 2" :key="'il-' + n">{{ $t('prw.preview.list.' + n) }}</li>
          </ul>
          </div>
          <!-- guides: the offset (split layout) as a track of its own, a line on
               either side -->
          <span v-if="featureSplit && hasGrid && guides" class="pw-featurelist-offset-gap" :class="{ 'is-hot': highlight === 'item-offset-gap' }"></span>
          <!-- quote: the quote (element typography, its size step and marks)
               and its source below -->
          <!-- (with an image: the image and the quote in a box over its edge –
               in the design view with a sample image) -->
          <div v-if="isQuote && quoteMediaShown" class="pw-quote-media" :style="quoteMediaStyle">
            <img v-if="quoteImageUrl" :src="quoteImageUrl" alt="" class="pw-quote-media-image" :style="quoteImageStyle" />
            <div v-else class="pw-media-preview-photo pw-quote-media-image" :style="quoteImageStyle"></div>
            <div class="pw-quote-media-box" :style="quoteBoxStyle">
              <figure class="pw-quote-preview">
                <blockquote :style="quoteStyle">{{ quoteText }}</blockquote>
                <figcaption v-if="hasField('author')"><cite :style="citeStyle">{{ $t('prw.sample.cite') }}</cite></figcaption>
              </figure>
            </div>
          </div>
<!-- stats: the figures in the view chosen (numbers, bars, rings,
               columns or a pie) as the website shows them, at their end -->
          <div v-if="isStats && statsItems.length" class="pw-stats-items" :style="statsItemsStyle">
            <template v-if="statsShownView === 'pie'">
              <div class="pw-stats-pie" :style="statsPieStyle"></div>
              <div :style="statsLegendStyle">
                <div v-for="(item, i) in statsItems" :key="'st-' + i" class="pw-stats-item" :style="statsLegendItemStyle">
                  <span :style="statsSwatchStyle(i)"></span>
                  <p class="pw-stats-number" :style="statsNumberStyle(0.5, '4.5ch')">{{ item.number }}<span v-if="item.maxText" :style="statsMaxStyle">/ {{ item.maxText }}<template v-if="item.unit"> {{ item.unit }}</template></span><span v-else-if="item.unit" :style="statsUnitStyle">{{ item.unit }}</span></p>
                  <p v-if="item.label" :style="statsLabelStyle(true)">{{ item.label }}</p>
                </div>
              </div>
            </template>
            <template v-else>
              <div v-for="(item, i) in statsItems" :key="'st-' + i" class="pw-stats-item" :data-glow="glow ? glow.mode : null" :style="statsItemStyle(i)">
                <template v-if="statsShownView === 'bars'">
                  <div :style="statsBarHeadStyle">
                    <p :style="statsLabelStyle(true)">{{ item.label }}</p>
                    <p class="pw-stats-number" :style="statsNumberStyle(0.5)">{{ item.number }}<span v-if="item.maxText" :style="statsMaxStyle">/ {{ item.maxText }}<template v-if="item.unit"> {{ item.unit }}</template></span><span v-else-if="item.unit" :style="statsUnitStyle">{{ item.unit }}</span></p>
                  </div>
                  <div :style="statsTrackStyle"><div :style="statsFillStyle(i)"></div></div>
                </template>
                <template v-else-if="statsShownView === 'rings'">
                  <div :style="statsRingBoxStyle">
                    <div :style="statsRingStyle(i)"></div>
                    <p class="pw-stats-number" :style="statsNumberStyle(0.65)">{{ item.number }}<span v-if="item.maxText" :style="statsMaxStyle">/ {{ item.maxText }}<template v-if="item.unit"> {{ item.unit }}</template></span><span v-else-if="item.unit" :style="statsUnitStyle">{{ item.unit }}</span></p>
                  </div>
                  <p v-if="item.label" class="pw-stats-label" :style="statsLabelStyle(false)">{{ item.label }}</p>
                </template>
                <template v-else-if="statsShownView === 'columns'">
                  <div :style="statsColumnAreaStyle">
                    <p class="pw-stats-number" :style="statsNumberStyle(0.5)">{{ item.number }}<span v-if="item.maxText" :style="statsMaxStyle">/ {{ item.maxText }}<template v-if="item.unit"> {{ item.unit }}</template></span><span v-else-if="item.unit" :style="statsUnitStyle">{{ item.unit }}</span></p>
                    <div :style="statsColumnStyle(i)"></div>
                  </div>
                  <p v-if="item.label" class="pw-stats-label" :style="statsLabelStyle(false)">{{ item.label }}</p>
                </template>
                <template v-else>
                  <span v-if="item.icon" class="pw-stats-icon" :style="statsIconStyle" v-html="item.icon"></span>
                  <p class="pw-stats-number" :style="statsNumberStyle(1)">{{ item.number }}<span v-if="item.maxText" :style="statsMaxStyle">/ {{ item.maxText }}<template v-if="item.unit"> {{ item.unit }}</template></span><span v-else-if="item.unit" :style="statsUnitStyle">{{ item.unit }}</span></p>
                  <p v-if="item.label" class="pw-stats-label" :style="statsLabelStyle(false)">{{ item.label }}</p>
                </template>
              </div>
            </template>
          </div>
          <figure v-else-if="isQuote && !quoteMediaShown" class="pw-quote-preview">
            <blockquote :style="quoteStyle">{{ quoteText }}</blockquote>
            <figcaption v-if="hasField('author')"><cite :style="citeStyle">{{ $t('prw.sample.cite') }}</cite></figcaption>
          </figure>
          <!-- media: a sample image (as in the element's preview) with the
               element's corner radii -->
          <!-- guides: the gap to the intro (as the cardlets') -->
          <!-- guides: the gap to the intro – the intro's last element's space
               below (in its colour), then the block's enlargement (orange) -->
          <template v-if="isMedia && hasField('media') && guides && mediaTextGap">
            <div v-if="introGapParts('media').space" class="pw-space-band" :class="['is-' + introGapParts('media').prev, { 'is-hot': highlight === introGapParts('media').prev + '-spacing' }]" :style="{ height: introGapParts('media').space }"></div>
            <div v-if="introGapParts('media').more" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'item-text-gap' }" :style="{ height: introGapParts('media').more }"></div>
          </template>
          <div v-if="isMedia && hasField('media') && !isGallery" class="pw-media-preview-img pw-media-preview-photo" :style="mediaStyle"></div>
          <!-- media as a gallery: sample photos in the display chosen, the
               images per row of the device, the gap, the media's corners;
               below "Show all" (its gap and colour); guides: the gaps
               tinted across the whole gallery -->
          <template v-if="isGallery">
            <div class="pw-gallery-preview" :class="{ 'has-guides': guides, 'is-hot': highlight === 'gallery-gap' }" :data-display="galleryShown.display" :style="galleryStyle">
              <div v-for="n in galleryCount" :key="'gal-' + n" class="pw-gallery-item" :style="galleryCellStyle(n)"><div class="pw-media-preview-photo pw-gallery-photo" :style="galleryPhotoStyle(n)"></div></div>
            </div>
            <div v-if="guides" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'gallery-more-gap' }" :style="{ height: itemValue('gallery-more-gap') || '1.5rem' }"></div>
            <p class="pw-gallery-more" :style="galleryMoreStyle"><span>{{ $t('kirbyblock-media.more', { count: 12 }) }}</span></p>
          </template>
          <!-- logocloud: four sample logos, two by two (so the gap shows
               between the columns and between the rows), shrinking in a
               narrow preview -->
          <!-- guides: the gap to the text as an element of its own, a cyan line
               above (end of the text) and below (start of the logos) -->
          <!-- guides: the gap to the intro – the intro's last element's space
               below (in its colour), then the block's enlargement (orange) -->
          <template v-if="isLogocloud && guides && logosTextGap">
            <div v-if="introGapParts('logos').space" class="pw-space-band" :class="['is-' + introGapParts('logos').prev, { 'is-hot': highlight === introGapParts('logos').prev + '-spacing' }]" :style="{ height: introGapParts('logos').space }"></div>
            <div v-if="introGapParts('logos').more" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'item-text-gap' }" :style="{ height: introGapParts('logos').more }"></div>
          </template>
          <!-- the Form Wizard's form: its fields (their order and widths,
               else a sample), the consent and the send button -->
          <div v-if="isFormBlock" class="pw-cf-preview" :class="{ 'is-narrow': ['default', 'sm'].includes(bp), 'is-wide': ['lg', 'xl'].includes(bp) }" :style="[cfFormStyle, { color: itemColor('field-label') || null }]">
            <template v-for="(field, i) in cfFields">
              <div v-if="field.type === 'fwinfo'" :key="'cf-' + i" class="pw-cf-heading" :style="cfInfoStyle"><div :style="cfInfoHeadingStyle">{{ field.label }}</div><div v-if="field.text" class="pw-cf-info-text" :class="{ 'is-own': !!(itemColor('info-text') || itemColor('field-help')) }" :style="{ color: itemColor('info-text') || itemColor('field-help') || null }">{{ field.text }}</div></div>
              <div v-else-if="field.type === 'fwconsent'" :key="'cf-' + i" class="pw-cf-consent" :style="cfConsentStyle">
                <span class="pw-cf-check" :style="{ borderColor: cfColor('field-border') }"></span>
                <span>{{ field.text || field.label }}<span v-if="field.required" :style="cfStarStyle">&nbsp;*</span></span>
              </div>
              <div v-else :key="'cf-' + i" class="pw-cf-field" :data-width="field.width" :class="{ 'is-when': field.when }">
                <span class="pw-cf-label" :style="cfLabelStyle">{{ field.label }}<span v-if="field.required" :style="cfStarStyle">&nbsp;*</span></span>
                <span v-if="field.options && field.options.length" class="pw-cf-options" :style="cfOptionsStyle">
                  <span v-for="(option, j) in field.options" :key="j"><span class="pw-cf-check" :class="{ 'is-round': field.type === 'fwradio' }" :style="{ borderColor: cfColor('field-border') }"></span>{{ option }}</span>
                </span>
                <span v-else class="pw-cf-input" :class="{ 'is-text': field.multiline }" :style="cfInputStyle"><span v-if="field.placeholder" class="pw-cf-placeholder" :style="{ color: cfColor('field-text') }">{{ field.placeholder }}</span></span>
                <span v-if="field.limits" class="pw-cf-help" :class="{ 'is-own': !!itemColor('field-help') }" :style="{ color: itemColor('field-help') || null }">{{ field.limits }}</span>
                <span v-if="field.help" class="pw-cf-help" :class="{ 'is-own': !!itemColor('field-help') }" :style="{ color: itemColor('field-help') || null }">{{ field.help }}</span>
              </div>
            </template>
            <div class="pw-cf-submit" :style="cfSubmitStyle"><span class="pw-glow-button" :data-glow="buttonGlow ? buttonGlow.mode : null" :style="[buttonStyle, cfButtonWide ? { display: 'block', textAlign: 'center' } : null, buttonGlowStyle]">{{ cfButton }}</span></div>
          </div>
          <!-- logocloud as a marquee: the sample logos twice in one running
               row, its edges soft as set (held while the mouse is on it) -->
          <div v-if="logosMarquee" key="logos-marquee" class="pw-logocloud-marquee" :class="{ 'is-soft': marqueeSoft }" :style="[marqueeEdgeStyle, { marginTop: logosMarginTop }]">
            <div class="pw-logocloud-marquee-track" :style="{ animationDuration: marqueeDuration }">
              <div
                v-for="(logo, index) in dummyLogos.concat(dummyLogos, dummyLogos, dummyLogos)"
                :key="'mlogo-' + index"
                class="pw-logocloud-item"
                :style="marqueeTileStyle"
              >
                <svg :viewBox="'0 0 ' + logo[0] + ' ' + logo[1]" :style="{ aspectRatio: logo[0] + ' / ' + logo[1] }" aria-hidden="true" v-html="logo[2]"></svg>
              </div>
            </div>
          </div>
          <div v-else-if="isLogocloud" key="logos-grid" class="pw-logocloud-preview" :class="{ 'has-guides': guides, 'is-flexible': logosFlexible, 'is-hot-gap': highlight === 'item-gap', 'is-hot-row-gap': highlight === 'item-row-gap' }" :style="logosStyle">
            <div
              v-for="(logo, index) in dummyLogos"
              :key="'logo-' + index"
              class="pw-logocloud-item"
              :style="logoTileStyle(index)"
            >
              <svg :viewBox="'0 0 ' + logo[0] + ' ' + logo[1]" :style="{ aspectRatio: logo[0] + ' / ' + logo[1] }" aria-hidden="true" v-html="logo[2]"></svg>
              <!-- guides: the edge of the padding (inset by exactly its values,
                   so the lines match the tinted bands) -->
              <span v-if="guides" class="pw-logocloud-pad" :style="{ inset: logoPadding }"></span>
              <!-- guides: the tile's box (a rectangle, also around a round
                   tile) – a padding hovered is tinted in it, square as its lines -->
              <span v-if="guides" class="pw-logocloud-box" :style="logoBoxStyle"></span>
            </div>
            <!-- guides: the gap as elements of their own, two cyan lines each
                 (between the columns, between the rows) -->
            <template v-if="guides && !logosFlexible">
              <!-- each gap through the whole grid (they cross in the middle) -->
              <span class="pw-logocloud-gap is-column" :class="{ 'is-hot': highlight === 'item-gap' }" style="grid-area: 1 / 2 / 4 / 3"></span>
              <span class="pw-logocloud-gap is-row" :class="{ 'is-hot': highlight === 'item-row-gap' }" style="grid-area: 2 / 1 / 3 / 4"></span>
            </template>
          </div>
          <div v-if="hasField('buttons') && spaceBand('buttons')" class="pw-space-band" :class="['is-' + spaceBand('buttons').prev, { 'is-hot': highlight === spaceBand('buttons').prev + '-spacing' }]" :style="{ height: spaceBand('buttons').height }"></div>
          <div v-if="hasField('buttons')" :style="buttonsStyle">
            <span class="pw-glow-button" :data-glow="buttonGlow ? buttonGlow.mode : null" :style="[buttonStyle, buttonGlowStyle]">{{ $t('prw.preview.button') }}</span>
          </div>
          <!-- cardlets: two cards (image, tagline, heading, text, link) as in its snippet -->
          <!-- guides: the gap to the intro, between the cards (as the featurelist's) -->
          <!-- guides: the gap to the intro – the intro's last element's space
               below (in its colour), then the block's enlargement (orange) -->
          <template v-if="isCardlets && guides && cardTextGap">
            <div v-if="introGapParts('items').space" class="pw-space-band" :class="['is-' + introGapParts('items').prev, { 'is-hot': highlight === introGapParts('items').prev + '-spacing' }]" :style="{ height: introGapParts('items').space }"></div>
            <div v-if="introGapParts('items').more" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'item-text-gap' }" :style="{ height: introGapParts('items').more }"></div>
          </template>
          <div v-if="isCardlets" class="pw-cardlets-items pw-featurelist-items" :class="{ 'is-row': cardColumns > 1 }" :style="cardItemsStyle">
            <template v-for="n in 2">
            <span v-if="guides && n > 1" :key="'card-gap-' + n" class="pw-featurelist-gap" :class="{ 'is-hot': highlight === 'item-gap' }" :style="cardColumns > 1 ? { width: itemValueAt('item-gap') } : { height: itemValueAt('item-gap') }"></span>
            <div :key="'card-' + n" class="pw-cardlets-item" :data-glow="glow ? glow.mode : null" :data-glow-pieces="glow && cardOverhang ? '' : null" :style="cardStyle">
              <!-- the image; standing out: the card's upper piece behind it
                   from the overhang down (guides: the overhang as a band) -->
              <div class="pw-cardlets-image-wrap" :class="{ 'is-overhang': cardOverhang }">
                <span v-if="cardOverhang" class="pw-cardlets-overhang" :style="cardOverhangStyle"></span>
                <span v-if="cardOverhang && guides" class="pw-card-overhang" :class="{ 'is-hot': highlight === 'item-overhang' }" :style="{ height: itemValueAt('item-overhang') }"></span>
                <div class="pw-media-preview-photo pw-cardlets-image" :class="{ 'is-overlay': cardOverlay, 'is-cutout': cardOverhang }" :style="cardImageStyle"></div>
              </div>
              <!-- on the image: the overlay fades in from the texts' side -->
              <div v-if="cardOverlay" class="pw-cardlets-overlay" :style="cardOverlayStyle"></div>
              <div class="pw-cardlets-content" :class="{ 'has-pad-guides': guides, 'is-hot-x': highlight === 'item-padding-x', 'is-hot-y': highlight === 'item-padding-y' }" :style="cardContentStyle">
                <!-- tagline, heading, text; the gap below each (guides: a band) -->
                <template v-for="el in cardFields">
                  <div :key="'cf-' + el" :style="cardFieldStyle(el)">{{ cardFieldText(el, n) }}</div>
                  <span v-if="guides && cardGapAfter(el)" :key="'cg-' + el" class="pw-card-gap" :class="['is-' + cardGapKind(el), { 'is-hot': highlight === cardGapVar(el) }]" :style="{ height: cardGapAfter(el) }"></span>
                </template>
                <!-- the link at the card's bottom: text (with icon) or button -->
                <span class="pw-cardlets-cta" :style="cardCtaStyle">{{ $t('prw.preview.card.cta') }}<svg v-if="cardCtaIcon" viewBox="0 0 24 24" aria-hidden="true" v-html="cardCtaIcon"></svg></span>
              </div>
            </div>
            </template>
          </div>
          <!-- multicolumn: two columns as its distribution at the device
               shown (stacked on mobile), its elements in the order of the
               design card – left tagline, heading, text, list; right quote,
               image, button. Guides: the gaps between the columns (cyan, below
               each other violet) and each element's space below as a band in
               its colour (the design card's) -->
          <div v-if="isMulticolumn" class="pw-mc-preview" :style="mcStyle">
            <div class="pw-mc-column" :style="mcColumnStyle('left')">
              <div :style="mcTextStyle('tagline', 'tagline')">{{ $t('prw.preview.tagline') }}</div>
              <span v-if="guides" class="pw-mc-band is-tagline" :class="{ 'is-hot': highlight === 'tagline-spacing' }" :style="{ height: spaceAfter('tagline') }"></span>
              <div :style="mcTextStyle('heading', 'heading')">{{ $t('prw.preview.heading') }}</div>
              <span v-if="guides" class="pw-mc-band is-heading" :class="{ 'is-hot': highlight === 'heading-spacing' }" :style="{ height: spaceAfter('heading') }"></span>
              <!-- (a longer text: the left column clearly higher, so the right
                   one's position – top, middle, bottom – shows) -->
              <p :style="mcTextStyle('editor', 'editor')">{{ $t('prw.preview.card.textLong') }}</p>
              <span v-if="guides" class="pw-mc-band is-editor" :class="{ 'is-hot': highlight === 'editor-spacing' }" :style="{ height: spaceAfter('editor') }"></span>
              <!-- a list (Elements › Lists) with its space below -->
              <ul class="pw-mc-list" :style="mcListStyle">
                <li v-for="n in 2" :key="'mcl-' + n">{{ $t('prw.preview.list.' + n) }}</li>
              </ul>
              <span v-if="guides" class="pw-mc-band is-list" :class="{ 'is-hot': highlight === 'list-spacing' }" :style="{ height: mcListSpacing, fontSize: mcListStyle.fontSize }"></span>
              <!-- (a text last, so every element above has its space below) -->
              <p :style="mcTextStyle('editor', null)">{{ $t('prw.preview.mc.text') }}</p>
            </div>
            <span v-if="guides" class="pw-mc-gap" :class="{ 'is-row': !mcSide, 'is-hot': highlight === (mcSide ? 'column-gap' : 'row-gap') }" :style="mcSide ? null : { height: itemValueAt('row-gap') }"></span>
            <div class="pw-mc-column" :style="mcColumnStyle('right')">
              <blockquote class="pw-mc-quote" :style="mcQuoteStyle">{{ $t('prw.preview.quote') }}</blockquote>
              <span v-if="guides" class="pw-mc-band is-quote" :class="{ 'is-hot': highlight === 'quote-spacing' }" :style="{ height: spaceAfter('quote') }"></span>
              <div class="pw-media-preview-photo pw-mc-image" :style="{ marginBottom: guides ? 0 : spaceAfter('media') }"></div>
              <span v-if="guides" class="pw-mc-band is-media" :class="{ 'is-hot': highlight === 'media-spacing' }" :style="{ height: spaceAfter('media') }"></span>
              <div :style="{ marginBottom: guides ? 0 : spaceAfter('button'), textAlign: preset('button', 'align') || 'left' }"><span class="pw-glow-button" :data-glow="buttonGlow ? buttonGlow.mode : null" :style="[buttonStyle, buttonGlowStyle]">{{ $t('prw.preview.button') }}</span></div>
              <span v-if="guides" class="pw-mc-band is-button" :class="{ 'is-hot': highlight === 'button-spacing' }" :style="{ height: spaceAfter('button') }"></span>
              <p :style="mcTextStyle('editor', null)">{{ $t('prw.preview.mc.text') }}</p>
            </div>
          </div>
          <!-- featurelist: two features (icon, title, text) as in its snippet -->
          <!-- guides: the gaps as elements of their own with a line on either
               side – between the features cyan, icon and text violet, title
               and text gold; the tile's padding magenta -->
          <!-- guides: the gap to the text as an element of its own -->
          <!-- guides: the gap to the intro – the intro's last element's space
               below (in its colour), then the block's enlargement (orange) -->
          <template v-if="isFeaturelist && guides && featureTextGap">
            <div v-if="introGapParts('items').space" class="pw-space-band" :class="['is-' + introGapParts('items').prev, { 'is-hot': highlight === introGapParts('items').prev + '-spacing' }]" :style="{ height: introGapParts('items').space }"></div>
            <div v-if="introGapParts('items').more" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'item-text-gap' }" :style="{ height: introGapParts('items').more }"></div>
          </template>
          <div v-if="isFeaturelist" class="pw-featurelist-items" :class="{ 'has-guides': guides, 'is-row': featureColumns > 1 }" :style="featureItemsStyle">
            <template v-for="n in 2">
            <span v-if="guides && n > 1" :key="'feature-gap-' + n" class="pw-featurelist-gap" :class="{ 'is-hot': highlight === 'item-gap' }" :style="featureGapStyle"></span>
            <div :key="'feature-' + n" class="pw-featurelist-item" :class="{ 'is-top': featureIconTop }" :style="featureItemStyle">
              <div v-if="!featureNoIcon" class="pw-featurelist-icon" :style="featureIconStyle">
                <svg viewBox="0 0 24 24" :style="featureSvgStyle" aria-hidden="true"><path :d="featureIcons[n - 1]" /></svg>
                <span v-if="guides && featureTile" class="pw-featurelist-pad" :style="{ inset: itemValue('item-icon-tile-padding') }"></span>
              </div>
              <span v-if="guides && !featureNoIcon" class="pw-featurelist-icon-gap" :class="{ 'is-hot': highlight === 'item-icon-gap' }" :style="featureIconGapStyle"></span>
              <div class="pw-featurelist-content" :style="featureContentStyle">
                <!-- title as run-in at the start of the text, or above it -->
                <div v-if="featureTitleInline" :style="featureTextStyle"><strong :style="featureTitleInlineStyle">{{ $t('prw.preview.feature.title') }} {{ n }}.</strong> {{ $t('prw.preview.feature.text') }}</div>
                <template v-else>
                  <div :style="featureTitleStyle">{{ $t('prw.preview.feature.title') }} {{ n }}</div>
                  <span v-if="guides" class="pw-featurelist-title-gap" :class="{ 'is-hot': highlight === 'item-title-spacing' }" :style="{ height: entryValue('item-title-spacing') }"></span>
                  <div :style="featureTextBelowStyle">{{ $t('prw.preview.feature.text') }}</div>
                </template>
              </div>
            </div>
            </template>
          </div>
          <!-- faq: three sample questions, the first open (always open: all),
               in the style shown (lines or cards) -->
          <!-- guides: the gap to the intro as an element of its own -->
          <!-- guides: the gap to the intro – the intro's last element's space
               below (in its colour), then the block's enlargement (orange) -->
          <template v-if="isFaq && guides && faqTextGap">
            <div v-if="introGapParts('items').space" class="pw-space-band" :class="['is-' + introGapParts('items').prev, { 'is-hot': highlight === introGapParts('items').prev + '-spacing' }]" :style="{ height: introGapParts('items').space }"></div>
            <div v-if="introGapParts('items').more" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'item-text-gap' }" :style="{ height: introGapParts('items').more }"></div>
          </template>
          <div v-if="isFaq" class="pw-faq-preview" :style="faqListStyle">
            <div v-for="n in 3" :key="'faq-' + n" class="pw-faq-item" :style="faqItemStyle(n)">
              <!-- guides (cards): the padding left and right -->
              <span v-if="guides && currentFaqStyle === 'cards'" class="pw-faq-pad-x" :class="{ 'is-hot': highlight === 'item-padding-x' }" :style="{ inset: '0 ' + itemValueAt('item-padding-x') }"></span>
              <!-- guides: the entry's padding above and below (the question,
                   with its answer when open) -->
              <span v-if="guides" class="pw-faq-pad-y" :class="{ 'is-hot': highlight === 'item-padding-y' }" :style="{ inset: itemValueAt('item-padding-y') + ' 0' }"></span>
              <div class="pw-faq-summary" :style="faqSummaryStyle">
                <div :style="faqQuestionStyle">{{ faqSampleQuestion(n) }}</div>
                <span v-if="faqIconSvg && !faqAlwaysOpen" class="pw-faq-icon" :class="{ 'is-open': faqOpen(n) }" :data-kind="faqIconKind" :style="faqIconStyle(faqOpen(n))" v-html="faqIconSvg"></span>
              </div>
              <div v-if="faqOpen(n)" :style="{ ...faqAnswerStyle, position: 'relative' }">
                <!-- guides: the gap between question and answer (gold, as the
                     entries' title gap) -->
                <span v-if="guides" class="pw-faq-answer-gap" :class="{ 'is-hot': highlight === 'item-answer-gap' }" :style="{ top: 'calc(-1 * ' + (itemValue('item-answer-gap') || '0rem') + ')', height: itemValue('item-answer-gap') || '0rem' }"></span>
                {{ $t('prw.preview.faq.answer') }}
              </div>
            </div>
          </div>
          <!-- steplist: two steps (number, title, text) as in its snippet -->
          <!-- guides: the gaps as elements of their own with a line on either
               side – between the steps cyan, between number and text violet -->
          <!-- guides: the gap to the intro (as the cardlets') -->
          <!-- guides: the gap to the intro – the intro's last element's space
               below (in its colour), then the block's enlargement (orange) -->
          <template v-if="isSteplist && guides && stepTextGap">
            <div v-if="introGapParts('items').space" class="pw-space-band" :class="['is-' + introGapParts('items').prev, { 'is-hot': highlight === introGapParts('items').prev + '-spacing' }]" :style="{ height: introGapParts('items').space }"></div>
            <div v-if="introGapParts('items').more" class="pw-logocloud-text-gap" :class="{ 'is-hot': highlight === 'item-text-gap' }" :style="{ height: introGapParts('items').more }"></div>
          </template>
          <div v-if="isSteplist" class="pw-steplist-items" :class="{ 'has-guides': guides, 'is-row': stepColumns > 1 }" :style="stepItemsStyle">
            <template v-for="n in stepCount">
            <span v-if="guides && n > 1" :key="'step-gap-' + n" class="pw-steplist-step-gap" :class="{ 'is-hot': highlight === 'item-gap' }" :style="stepStepGapStyle"></span>
            <div
              :key="'step-' + n"
              class="pw-steplist-item"
              :class="{ 'is-connected': currentStepStyle === 'connected', 'is-centered': currentStepStyle === 'centered' }"
              :style="stepItemStyle"
            >
              <span v-if="currentStepStyle === 'connected'" class="pw-steplist-connector" :style="stepConnectorStyle(n)"></span>
              <div class="pw-steplist-number" :style="stepNumberStyle">{{ n }}</div>
              <!-- guides: the gap between number and text as its own element,
                   a violet line on either side -->
              <span v-if="guides" class="pw-steplist-gap" :class="{ 'is-hot': highlight && highlight.startsWith('item-content-gap') }" :style="stepGapStyle"></span>
              <div class="pw-steplist-content">
                <div :style="stepHeadingStyle">{{ $t('prw.preview.step.title') }} {{ n }}</div>
                <!-- guides: the gap between title and text (gold), as the featurelist's -->
                <span v-if="guides" class="pw-featurelist-title-gap" :class="{ 'is-hot': highlight === 'item-title-spacing' }" :style="{ height: entryValue('item-title-spacing') }"></span>
                <div :style="stepTextStyle">{{ $t('prw.preview.step.text') }}</div>
              </div>
            </div>
            </template>
          </div>
          </div>
          </div>
        </div>
      </section>
      </div>
    </div>
  </div>
</template>

<script>
// the screen height of the shown device (px): the preview is as wide as the
// sidebar, the hero as high as on that device (its heights are vh)
import { SCREEN_HEIGHTS } from '../../helpers/preview-bp.js';
import { validStart } from '../../helpers/valid-start.js';
import { glowShadows, GLOW_COLORS } from '../../helpers/glow.js';
import { leadlineState, leadlineBinding, leadlineTop } from '../../helpers/leadline.js';

// fixed gaps between the fields, from the blocks' own CSS (kirbyblock-text,
// kirbyblock-steplist: tagline / heading / text before the items)
const GAPS = {
  // (also kirbyblock-featurelist: before the items)
  'tagline>items': '1rem',
  'heading>items': '1.2rem',
  'editor>items': '2rem',
  // (between tagline, heading, text and buttons: only the elements' space
  // below – the blocks' fixed pair gaps are gone)
  // (kirbyblock-logocloud: before the logos)
  'tagline>logos': '1rem',
  'heading>logos': '2rem',
  'editor>logos': '2rem',
  // (kirbyblock-media: before the image, slideshow or video)
  'tagline>media': '0.8rem',
  'heading>media': '1.2rem',
  'editor>media': '1.2rem',
};
// made-up sample logos for the logo cloud, in different formats (wide,
// medium, a square mark, very wide): [width, height, svg]
const DUMMY_LOGOS = [
  [120, 60, '<circle cx="30" cy="30" r="13" fill="#4b5563"/><circle cx="30" cy="30" r="6" fill="#fff"/><text x="50" y="36" font-family="Helvetica, Arial, sans-serif" font-size="17" font-weight="700" fill="#4b5563">Lumo</text>'],
  [90, 60, '<path d="M14 42 L26 18 L38 42 Z" fill="#6b7280"/><text x="44" y="36" font-family="Georgia, serif" font-size="17" font-style="italic" fill="#6b7280">Nova</text>'],
  [60, 60, '<rect x="14" y="14" width="32" height="32" rx="7" fill="#374151"/><rect x="23" y="23" width="14" height="14" rx="3" fill="#fff"/>'],
  [180, 60, '<path d="M14 36 Q22 22 30 36 T46 36" fill="none" stroke="#6b7280" stroke-width="4" stroke-linecap="round"/><text x="54" y="37" font-family="Helvetica, Arial, sans-serif" font-size="18" font-weight="300" letter-spacing="3" fill="#6b7280">velamaris</text>'],
];

// sample icons of the featurelist (24×24): a check mark, a star
const FEATURE_ICONS = [
  'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z',
  'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z',
];


// device → grid breakpoint (below 640px there is no grid: full width)
// (sm and md: the panel's previews by the window only)
const GRID_BP = { default: null, sm: 'sm', md: 'md', lg: 'lg', xl: 'xl' };
// column gap of the frontend grid (gap-12 at lg, gap-16 at xl) as a share
// of the device width, so the grid fits the narrow preview
const GRID_GAP = { sm: 16 / 640 * 100 + '%', md: 32 / 768 * 100 + '%', lg: 48 / 1024 * 100 + '%', xl: 64 / 1280 * 100 + '%' };

export default {
  props: {
    // the block (pwtext, pwsteplist …): decides the parts after the fields
    blockType: { type: String, default: '' },
    config: { type: Object, default: () => ({}) },
    overrides: { type: Object, default: () => ({}) },
    elementDefaults: { type: Object, default: () => ({}) },
    elementOverrides: { type: Object, default: () => ({}) },
    globalDefaults: { type: Object, default: () => ({}) },
    globalOverrides: { type: Object, default: () => ({}) },
    fontDefaults: { type: Object, default: () => ({}) },
    fontOverrides: { type: Object, default: () => ({}) },
    fonts: { type: Object, default: () => ({}) },
    bodyDefaultFont: { type: String, default: 'Inter' },
    bodyBackground: { type: String, default: '' },
    themes: { type: Array, default: () => ['default'] },
    // device shown: the one chosen in the rows (default / lg / xl)
    bp: { type: String, default: 'default' },
    // guides on/off (shared with the settings rows, .sync)
    guides: { type: Boolean, default: false },
    // the block's own values (items: sizes, gaps, colours) and their overrides
    valueDefaults: { type: Object, default: () => ({}) },
    valueOverrides: { type: Object, default: () => ({}) },
    // the block's own guides (paddings, outer spacing): not in the design
    // tab, which sets the items' values only
    withBlockGuides: { type: Boolean, default: true },
    // steplist: the item style to show (chosen in the design tab)
    stepStyle: { type: String, default: '' },
    // the views to switch between in the toolbar ({ key, value, options,
    // prefix } each)
    viewSwitches: { type: Array, default: null },
    // featurelist: the layout to show (stacked / split, chosen in the gaps card)
    featureLayout: { type: String, default: '' },
    // faq: the style to show (lines / cards, chosen in the design tab)
    faqStyle: { type: String, default: '' },
    // hero: the height to show (chosen in the design tab's height card)
    heroHeight: { type: String, default: '' },
    // cardlets: the display chosen in the design tab (else the start value)
    cardDisplay: { type: String, default: '' },
    // logocloud: grid or marquee (the preview's switch, else the start value)
    logoDisplay: { type: String, default: '' },
    // stats: the view chosen above the preview (numbers, bars …)
    statsView: { type: String, default: '' },
    // media: an image or a gallery (the switch above the preview), the
    // gallery's display
    mediaView: { type: String, default: '' },
    galleryDisplay: { type: String, default: '' },
    // the design tab (the hero: on the sample image with its overlay, to
    // check the overlay colour with the text)
    designView: { type: Boolean, default: false },
    // the elements tab (the intro with a sample list, for its space below)
    elementsView: { type: Boolean, default: false },
    // the variants' block background (variant → colour), for their dots
    themeColors: { type: Object, default: null },
    // the value whose row the pointer is over (guides on: its area tinted)
    highlight: { type: String, default: null },
    // the guides' colours of the open tab (value → "r, g, b"); a value
    // without one: its guide stays clear
    guideColors: { type: Object, default: null },
    // variant shown, shared with the colour cards (.sync); empty: the block's preset
    variant: { type: String, default: '' },
  },
  computed: {
    // the value whose field has the cursor, if it has an area to tint (the
    // gaps, the paddings): its lines stay, the other guides give way
    highlightsArea() {
      const h = this.highlight || '';
      return ['item-gap', 'item-row-gap', 'item-text-gap', 'item-padding', 'item-padding-y',
        'item-icon-gap', 'item-title-spacing', 'item-icon-tile-padding', 'item-offset-gap', 'item-answer-gap',
        'tagline-spacing', 'heading-spacing', 'editor-spacing',
        'item-tagline-spacing', 'item-heading-spacing', 'item-cta-gap',
        'item-padding-x', 'item-overhang', 'column-gap', 'row-gap', 'list-spacing', 'quote-spacing', 'media-spacing', 'button-spacing',
        'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'margin-top', 'margin-bottom'].includes(h)
        || h.startsWith('item-content-gap');
    },
    dummyLogos() {
      return DUMMY_LOGOS;
    },
    blockGuides() {
      return this.guides && this.withBlockGuides;
    },
    // the guides' colours as variables: a line and a tinted area per value
    guideVars() {
      const vars = {};
      Object.entries(this.guideColors || {}).forEach(([name, rgb]) => {
        if (!rgb) return;
        vars['--pwg-' + name] = 'rgba(' + rgb + ', 0.9)';
        vars['--pwgf-' + name] = 'rgba(' + rgb + ', 0.16)';
      });
      return vars;
    },
    // the chosen variant (here or in the colour cards), else the block's preset
    currentTheme() {
      const chosen = this.variant || this.setting('style', 'theme') || 'default';
      return this.themes.includes(chosen) ? chosen : 'default';
    },
    // fields shown in the order of the snippet (steplist: its items last)
    fields() {
      const fields = ['tagline', 'heading', 'editor', 'buttons'].filter(f => this.hasField(f));
      // elements tab: a sample list after the text (its space below has a
      // value of the block there)
      if (this.elementsView && fields.includes('editor') && this.hasSpacingValue('list')) {
        fields.splice(fields.indexOf('editor') + 1, 0, 'list');
      }
      if (this.isSteplist) return [...fields, 'items'];
      if (this.isMedia && this.hasField('media')) return [...fields, 'media'];
      if (this.isLogocloud) return [...fields, 'logos'];
      if (this.isFormBlock) return [...fields, 'items'];
      if (this.isFeaturelist) return [...fields, 'items'];
      if (this.isFaq) return [...fields, 'items'];
      if (this.isCardlets) return [...fields, 'items'];
      return fields;
    },
    isMedia() {
      return this.blockType === 'pwmedia';
    },
    // the media as a new block starts: its size (max width as in the
    // frontend) and alignment, its corners – none, round (all four) or
    // custom (the chosen ones) with the element's radii (Elements › Media)
    mediaStyle() {
      const def = this.elementDefaults.media?.vars?.['media-radius']?.value || [];
      const ov = (this.elementOverrides.global || {})['media-radius'];
      const r = Array.isArray(ov) ? ov : def;
      const style = this.preset('media', 'radius') || 'none';
      const corner = (key, idx) => {
        if (style === 'round') return r[idx] || 0;
        if (style === 'custom' && this.preset('media', 'radius-' + key) === true) return r[idx] || 0;
        return 0;
      };
      const widths = { xsmall: '25%', small: '33%', medium: '50%', large: '75%', fullscreen: '100%' };
      const align = this.preset('media', 'align') || 'left';
      return {
        // (with a band of its own above: none)
        marginTop: this.guides ? 0 : this.mediaTextGap,
        maxWidth: widths[this.preset('media', 'size')] || '33%',
        marginLeft: align === 'left' ? 0 : 'auto',
        marginRight: align === 'right' ? 0 : 'auto',
        borderRadius: r.length === 4
          ? [corner('top-left', 0), corner('top-right', 1), corner('bottom-right', 3), corner('bottom-left', 2)].join(' ')
          : 0,
      };
    },
    // media as a gallery: the block's (in the panel), the switch above the
    // preview, else the start values; per row on the device shown
    isGallery() {
      if (!this.isMedia || !this.hasField('media')) return false;
      const type = (this.content && this.content.mediatype) || this.mediaView || this.preset('media', 'type');
      return type === 'gallery';
    },
    galleryShown() {
      const own = this.content || {};
      const bp = { md: 'md', lg: 'lg', xl: 'xl' }[this.bp] || 'sm';
      const display = own.gallerydisplay || this.galleryDisplay || this.preset('gallery', 'display') || 'grid';
      const round = this.preset('media', 'radius') === 'round';
      return {
        display,
        ratio: round ? '1/1' : (own.galleryratio || this.preset('gallery', 'ratio') || '3/2'),
        perRow: Math.max(1, Number(own['columns' + bp] || this.preset('gallery', 'perrow-' + bp)) || 3),
        gap: this.itemValueAt('gallery-gap') || '0.5rem',
        radius: round ? '9999px' : this.mediaStyle.borderRadius,
        // (the first ones only: "limit")
        visible: own.gallerylimit === 'limit' ? Number(own.galleryvisible) || 0 : 0,
        // (the large one from the tablet on)
        large: display === 'featured' && !['default', 'sm'].includes(this.bp),
      };
    },
    galleryCount() {
      return this.galleryShown.display === 'featured' ? 9 : this.galleryShown.perRow * 2;
    },
    galleryStyle() {
      const g = this.galleryShown;
      const base = { marginTop: this.guides ? 0 : this.introGap('media'), '--gap': g.gap };
      if (g.display === 'masonry') return { ...base, columns: g.perRow, columnGap: g.gap };
      return { ...base, display: 'grid', gridTemplateColumns: 'repeat(' + g.perRow + ', minmax(0, 1fr))', gridAutoFlow: 'dense', gap: g.gap };
    },
    galleryMoreStyle() {
      return {
        marginTop: this.guides ? 0 : this.itemValue('gallery-more-gap') || '1.5rem',
        color: this.itemColor('gallery-button') || null,
      };
    },
    // media: the gap to the intro above (when there is one)
    mediaTextGap() {
      return this.introGap('media');
    },
    isLogocloud() {
      return this.blockType === 'pwlogocloud';
    },
    // the logos: two columns and two rows with the gap between them,
    // aligned as set
    logosStyle() {
      const size = this.itemValueAt('item-size');
      const align = this.preset('logos', 'align') || 'center';
      const justify = { left: 'start', right: 'end' }[align] || 'center';
      // between the logos of a row / between the rows (older: one gap)
      const gap = this.itemValue('item-gap');
      const rowGap = this.itemValue('item-row-gap') || gap;
      // flexible: one height, each tile as wide as its logo, wrapping
      if (this.logosFlexible) {
        // guides: the gap between the rows – all tiles have one height, so
        // the rows repeat every height + gap: a line at the end of a row and
        // at the start of the next across the whole width, the band between
        // them tinted while its label is hovered
        const size = this.itemValueAt('item-size');
        // (hovered: the band only, without its lines)
        const line = this.highlight === 'item-row-gap' ? 'transparent' : this.guideLine('item-row-gap');
        const fill = this.highlight === 'item-row-gap' ? this.guideFill('item-row-gap') : 'transparent';
        const hidden = this.highlight && this.highlight !== 'item-row-gap';
        const end = 'calc(' + size + ' + ' + rowGap + ')';
        const bands = this.guides && !hidden
          ? 'repeating-linear-gradient(to bottom, transparent 0, transparent ' + size
            + ', ' + line + ' ' + size + ', ' + line + ' calc(' + size + ' + 1px)'
            + ', ' + fill + ' calc(' + size + ' + 1px), ' + fill + ' calc(' + end + ' - 1px)'
            + ', ' + line + ' calc(' + end + ' - 1px), ' + line + ' ' + end + ')'
          : null;
        return {
          backgroundImage: bands,
          display: 'flex',
          flexWrap: 'wrap',
          justifyContent: { left: 'flex-start', right: 'flex-end' }[align] || 'center',
          columnGap: gap,
          rowGap,
          marginTop: this.logosMarginTop,
        };
      }
      // guides: the gaps are tracks of their own (for their lines)
      if (this.guides) {
        return {
          display: 'grid',
          gridTemplateColumns: 'minmax(0, ' + size + ') ' + gap + ' minmax(0, ' + size + ')',
          gridTemplateRows: 'auto ' + rowGap + ' auto',
          justifyContent: justify,
          marginTop: this.logosMarginTop,
        };
      }
      return {
        display: 'grid',
        gridTemplateColumns: 'repeat(2, minmax(0, ' + size + '))',
        justifyContent: justify,
        columnGap: gap,
        rowGap,
        marginTop: this.logosMarginTop,
      };
    },
    // the tile's padding: vertical, horizontal (older: one value)
    logoPadding() {
      const x = this.itemValue('item-padding');
      return (this.itemValue('item-padding-y') || x) + ' ' + x;
    },
    // the gap between the text above and the logos (none without text)
    logosTextGap() {
      return this.introGap('logos');
    },
    // the logos' own top margin (with guides the gap is an element above)
    logosMarginTop() {
      return this.guides ? 0 : this.logosTextGap;
    },
    // the tile's box: a padding hovered tinted in it (square bands)
    logoBoxStyle() {
      if (this.highlight !== 'item-padding' && this.highlight !== 'item-padding-y') return {};
      const x = this.itemValue('item-padding');
      const y = this.itemValue('item-padding-y') || x;
      return {
        // (with the outer edges as lines, the inner ones are the guides')
        boxShadow: this.highlight === 'item-padding'
          ? this.padTint('x', x, 'item-padding')
          : this.padTint('y', y, 'item-padding-y'),
      };
    },
    // the Form Wizard's block: its form's fields (in the panel, from the block), else a sample
    isForm() {
      return this.blockType === 'pwform';
    },
    isFormBlock() {
      return this.isForm;
    },
    cfButton() {
      return (this.content && this.content._fwbutton) || this.$t('formwizard.button.default');
    },
    // the Form Wizard's send button: the whole width (as set, on phones
    // always), else aligned as set
    cfButtonLayout() {
      const layout = this.isForm && this.content && this.content._fwbuttonlayout;
      return Array.isArray(layout) ? layout : ['auto', 'left'];
    },
    cfButtonWide() {
      return this.isForm && (['default', 'sm'].includes(this.bp) || this.cfButtonLayout[0] === 'full');
    },
    cfSubmitStyle() {
      return this.cfButtonWide ? null : { textAlign: this.cfButtonLayout[1] || 'left' };
    },
    // the fields shown: the block's (in the panel) in its order, else the start ones
    cfFields() {
      const own = this.content && Array.isArray(this.content._fwfields) ? this.content._fwfields : null;
      const sample = [
        { type: 'fwtext', label: this.$t('formwizard.sample.name'), required: true, width: 'half' },
        { type: 'fwemail', label: this.$t('formwizard.sample.email'), required: true, width: 'half' },
        { type: 'fwtextarea', label: this.$t('formwizard.sample.message'), required: true, width: 'full' },
        { type: 'fwconsent', label: this.$t('formwizard.consent.default'), required: true, width: 'full' },
      ];
      return (own || sample).map((f) => ({ ...f, multiline: f.type === 'fwtextarea', key: f.label }));
    },
    // the labels' size (the Form Wizard's form)
    cfLabelStyle() {
      return { fontSize: this.itemValueAt('field-label-size') || '0.875em' };
    },
    // the asterisk: in the labels' colour
    cfStarStyle() {
      return null;
    },
    // the Form Wizard's preview: fields to click (active, boxes ticked)
    cfInteractive() {
      return this.isForm && !!(this.content && this.content._interactive);
    },
    cfActiveStyle() {
      const c = this.cfColor('field-focus');
      return { borderColor: c, boxShadow: '0 0 0 3px color-mix(in srgb, ' + c + ' 25%, transparent)' };
    },
    // errors shown (the switch above the Form Wizard's preview)
    cfErrors() {
      return this.isForm && !!(this.content && this.content._errors);
    },
    cfErrorBoxStyle() {
      const c = this.cfColor('field-error');
      return {
        color: c,
        background: 'color-mix(in srgb, ' + c + ' 8%, transparent)',
        border: '1px solid color-mix(in srgb, ' + c + ' 30%, transparent)',
        borderRadius: this.itemValue('field-radius') || '0.375rem',
      };
    },
    // a subheading of the Form Wizard's form (as on the website: the
    // headings' font, the values of Form › Design)
    cfInfoStyle() {
      return { paddingTop: this.itemValue('info-spacing-top') || '0.5rem', display: 'flex', flexDirection: 'column', gap: this.itemValue('info-text-gap') || '0.375rem' };
    },
    cfInfoHeadingStyle() {
      return {
        fontFamily: this.typography('heading').fontFamily || null,
        fontSize: this.itemValueAt('info-font-size') || '1.125rem',
        fontWeight: this.itemValue('info-font-weight') || 400,
        lineHeight: 1.5,
        color: this.itemColor('info-heading') || this.itemColor('field-label') || null,
      };
    },
    // the options: the inputs' size, at least an input's height (centred)
    cfOptionsStyle() {
      const s = this.cfInputStyle;
      return { fontSize: s.fontSize, '--pw-cf-pad': s['--pw-cf-pad'], '--pw-cf-border': s['--pw-cf-border'] };
    },
    // a consent: as on the website, a little smaller than the inputs
    cfConsentStyle() {
      return this.isForm ? { fontSize: 'calc(' + this.cfInputStyle.fontSize + ' * 0.875)' } : null;
    },
    cfFormStyle() {
      const gap = this.itemValue('field-gap') || '1rem';
      // (the Form Wizard's columns a value of their own, else half again the rows')
      return { rowGap: gap, columnGap: this.itemValue('field-column-gap') || 'calc(' + gap + ' * 1.5)', marginTop: this.introGap('items') || 0 };
    },
    cfInputStyle() {
      return {
        backgroundColor: this.cfColor('field-background'),
        border: (this.itemValue('field-border-width') || '1px') + ' solid ' + this.cfColor('field-border'),
        borderRadius: this.itemValue('field-radius') || '0.375rem',
        padding: this.itemValue('field-padding') || '0.75rem',
        // (the device's size; phones at least 16 px, as on the website)
        fontSize: ['default', 'sm'].includes(this.bp) ? 'max(16px, ' + (this.itemValueAt('field-font-size') || '1rem') + ')' : (this.itemValueAt('field-font-size') || '1rem'),
        // (its height: a line of text and the padding, as the input on the website)
        '--pw-cf-pad': this.itemValue('field-padding') || '0.75rem',
        '--pw-cf-border': this.itemValue('field-border-width') || '1px',
      };
    },
    // logocloud shown as a marquee: one running row
    logosMarquee() {
      return this.isLogocloud && this.logoDisplay === 'marquee';
    },
    // the marquee as on the website: over the block's side paddings to its
    // edges, its soft edges as wide as set
    marqueeEdgeStyle() {
      const edge = { '--pw-lc-edge': this.itemValueAt('marquee-edge-width') || '5rem' };
      // ("Marquee to the edge" off: in the content, as the logos as a grid)
      if (this.setting('layout', 'item-marquee-bleed') === 'content') return edge;
      const s = this.itemStyle;
      const neg = (v) => (v && v !== 0 && v !== '0' ? 'calc(-1 * ' + v + ')' : 0);
      return { ...edge, marginLeft: neg(s.paddingLeft), marginRight: neg(s.paddingRight) };
    },
    marqueeSoft() {
      return (this.setting('layout', 'item-marquee-edges') || 'soft') !== 'hard';
    },
    // the time per logo × the logos of one half (the sample logos twice):
    // as fast as on the website
    marqueeDuration() {
      const s = parseFloat(this.itemValue('marquee-duration'));
      return (isNaN(s) ? 3 : s) * this.dummyLogos.length * 2 + 's';
    },
    // a tile in the running row: as in the grid, at its size, the gap after it
    marqueeTileStyle() {
      const size = this.itemValueAt('item-size');
      return {
        ...this.logoStyle,
        flex: '0 0 auto',
        width: this.logosFlexible ? 'auto' : size,
        height: size,
        marginRight: this.itemValue('item-gap'),
      };
    },
    // logocloud format: square tiles or one height ("flexible")
    logosFlexible() {
      return this.setting('layout', 'item-format') === 'flexible';
    },
    // a logo's tile: size, padding, shape and background as in the frontend
    logoStyle() {
      const shape = this.setting('layout', 'item-shape') || 'round';
      if (this.logosFlexible) {
        const r = this.itemValue('item-radius') || [];
        const custom = Array.isArray(r) && r.length === 4 ? [r[0], r[1], r[3], r[2]].join(' ') : 0;
        return {
          height: this.itemValueAt('item-size'),
          maxWidth: '100%',
          padding: this.logoPadding,
          backgroundColor: this.itemColor('item-background'),
          borderRadius: { square: 0, round: '999px' }[shape] ?? custom,
        };
      }
      const r = this.itemValue('item-radius') || [];
      const custom = Array.isArray(r) && r.length === 4 ? [r[0], r[1], r[3], r[2]].join(' ') : 0;
      // (square by its width: not stretched to the row; the logo lies in the
      // padding – see .pw-logocloud-item svg – so it never adds height)
      return {
        minWidth: 0,
        aspectRatio: '1',
        height: 'auto',
        alignSelf: 'start',
        padding: this.logoPadding,
        '--pw-logo-pad-x': this.itemValue('item-padding'),
        '--pw-logo-pad-y': this.itemValue('item-padding-y') || this.itemValue('item-padding'),
        backgroundColor: this.itemColor('item-background'),
        borderRadius: { square: 0, round: '50%' }[shape] ?? custom,
      };
    },
    // stats: the block's figures (in the panel; empty ones left out), else
    // samples fitting the view
    isStats() {
      return this.blockType === 'pwstats';
    },
    // the view: the block's (in the panel), the one chosen above the
    // preview, else the start value
    statsShownView() {
      const views = ['numbers', 'bars', 'rings', 'columns', 'pie'];
      const own = this.content && this.content.statsview;
      const view = own || this.statsView || this.setting('layout', 'stats-view');
      return views.includes(view) ? view : 'numbers';
    },
    statsItems() {
      const list = this.content && Array.isArray(this.content.blocks) ? this.content.blocks : null;
      if (list) {
        return list.filter((b) => b && !b.isHidden).map((b) => {
          const c = b.content || {};
          const max = parseFloat(String(c.max || '').replace(',', '.')) || 0;
          const number = String(c.number || '').trim();
          return { number, unit: c.unit || '', label: String(c.label || '').trim(), icon: c.icon || '', max: max || 100, maxText: max ? this.statsMaxText(max, number) : '' };
        }).filter((item) => item.number !== '' || item.label !== '');
      }
      const label = this.$t('kirbyblock-stats.item');
      const samples = {
        numbers: [['+43', '%'], ['98', '%'], ['12', ''], ['140', '+']],
        bars: [['95', '%'], ['80', '%'], ['65', '%']],
        rings: [['98', '%'], ['87', '%'], ['72', '%'], ['64', '%']],
        columns: [['48', ''], ['71', ''], ['96', ''], ['140', '']],
        pie: [['45', '%'], ['30', '%'], ['15', '%'], ['10', '%']],
      }[this.statsShownView];
      return samples.map(([number, unit], i) => ({ number, unit, label: label + ' ' + (i + 1), icon: '', max: 100, maxText: '' }));
    },
    // the share of each: of its maximum (bars, rings), of the largest
    // (columns), of all together (pie) – as the website's
    statsShares() {
      const value = (n) => {
        const m = String(n).trim().match(/^([+\-−–]?)\s*(\d{1,3}(?:[.,\s]\d{3})+|\d+)(?:([.,])(\d+))?$/);
        if (!m) return 0;
        let plain = m[2].replace(/[.,\s]/g, '');
        let frac = m[4] || '';
        if (m[3] && !/[.,\s]/.test(m[2]) && frac.length === 3) { plain += frac; frac = ''; }
        const v = parseFloat(plain + (frac ? '.' + frac : ''));
        return m[1] && m[1] !== '+' ? 0 : v;
      };
      const values = this.statsItems.map((item) => value(item.number));
      const largest = Math.max(...values, 0) || 1;
      const sum = values.reduce((a, b) => a + b, 0) || 1;
      return values.map((v, i) => {
        const share = this.statsShownView === 'columns' ? v / largest * 100
          : this.statsShownView === 'pie' ? v / sum * 100
          : v / this.statsItems[i].max * 100;
        return Math.min(100, Math.max(0, share));
      });
    },
    // the glow of the variant shown (Project Wizard › Blocks): null when off; else its
    // mode and the shadows at rest and on hover (as the block's styles.css)
    glow() {
      const sfx = ['variant', 'variant2', 'variant3'].includes(this.currentTheme) ? '-' + this.currentTheme : '';
      const get = (key, start) => this.setting('layout', key + sfx) || this.setting('layout', key) || start;
      const mode = get('item-glow', 'off');
      if (!['always', 'hover'].includes(mode)) return null;
      const color = GLOW_COLORS[get('item-glow-color', 'cyan')] || this.itemColor('item-glow') || '#22d3ee';
      const down = get('item-glow-direction', 'around') === 'down' ? 1 : 0;
      const k = get('item-glow-strength', 'subtle') === 'strong' ? 1.6 : 1;
      return { mode, ...glowShadows(mode, color, k, down) };
    },
    // the buttons' glow (Project Wizard › Elements › Buttons) of the button style
    // shown – null when off; never on the cards' links (cardCtaStyle)
    buttonGlow() {
      const theme = this.buttonTheme();
      const sfx = theme === 'default' ? '' : '-' + theme;
      const vars = this.elementDefaults.button?.vars || {};
      const ov = this.elementOverrides.global || {};
      const get = (name, start) => ov[name + sfx] || vars[name + sfx]?.value || start;
      const mode = get('button-glow', 'off');
      if (!['always', 'hover'].includes(mode)) return null;
      const color = GLOW_COLORS[get('button-glow-color', 'cyan')]
        || (ov[theme] || {})['element-button-glow'] || this.elementDefaults.button?.colors?.['element-button-glow']?.[theme] || '#22d3ee';
      const k = get('button-glow-strength', 'subtle') === 'strong' ? 1.6 : 1;
      return { mode, ...glowShadows(mode, color, k, 0, 0.5) };
    },
    buttonGlowStyle() {
      const g = this.buttonGlow;
      if (!g) return {};
      // (the shadow from the variables, see the styles below; the chosen shadow behind it)
      return { boxShadow: null, '--pw-glow-rest': g.rest, '--pw-glow-on': g.on, '--pw-glow-base': this.buttonStyle.boxShadow && this.buttonStyle.boxShadow !== 'none' ? this.buttonStyle.boxShadow : '0 0 #0000' };
    },
    // its variables on a card or tile (the shadow step kept behind it)
    glowVars() {
      const g = this.glow;
      return (base) => (g ? { '--pw-glow-rest': g.rest, '--pw-glow-on': g.on, '--pw-glow-base': base || '0 0 #0000' } : {});
    },
    // the variant's own switches (surface, border, dividers)
    statsSwitch() {
      const sfx = ['variant', 'variant2', 'variant3'].includes(this.currentTheme) ? '-' + this.currentTheme : '';
      return (key, start) => (this.setting('layout', key + sfx) || this.setting('layout', key) || start) !== 'off';
    },
    statsColumns() {
      const bp = { default: 'sm', sm: 'sm', md: 'md', lg: 'lg', xl: 'xl' }[this.bp] || 'sm';
      const own = this.content && this.content['columns' + bp];
      return Math.max(1, parseInt(own || this.setting('layout', 'columns-' + bp) || 2, 10));
    },
    statsGap() {
      return this.itemValueAt('item-gap') || '0.75rem';
    },
    statsItemsStyle() {
      // (below the intro: its last element's space and the gap to the intro)
      const intro = this.fields.filter((f) => ['tagline', 'heading', 'editor'].includes(f));
      const after = intro.length ? this.spaceAfter(intro[intro.length - 1]) : '';
      const more = intro.length ? this.itemValue('item-text-gap') : '';
      const marginTop = after && more && parseFloat(more) !== 0 ? 'calc(' + after + ' + ' + more + ')' : (after || more || 0);
      const base = { marginTop };
      const gap = this.statsGap;
      switch (this.statsShownView) {
        case 'bars': return { ...base, display: 'grid', rowGap: 'calc(' + gap + ' * 1.5)' };
        case 'columns': return { ...base, display: 'grid', gridTemplateColumns: 'repeat(' + this.statsItems.length + ', minmax(0, 1fr))', columnGap: gap };
        case 'pie': return { ...base, display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 'calc(' + gap + ' * 3)' };
        default: return { ...base, display: 'grid', gridTemplateColumns: 'repeat(' + this.statsColumns + ', minmax(0, 1fr))', gap };
      }
    },
    statsItemStyle() {
      const view = this.statsShownView;
      if (view === 'bars') return () => ({ minWidth: 0 });
      if (view === 'columns') return () => ({ display: 'flex', flexDirection: 'column', alignItems: 'center', minWidth: 0, textAlign: 'center' });
      // numbers and rings: tiles
      const surface = this.statsSwitch('item-surface', 'on');
      const border = this.statsSwitch('item-border', 'off');
      const dividers = view === 'numbers' && this.statsSwitch('item-dividers', 'off');
      const line = (this.itemValue('item-border-width') || '1px') + ' solid ' + this.itemColor('item-border-color');
      const shadow = { sm: '0 1px 2px rgba(0, 0, 0, 0.12)', md: '0 4px 10px rgba(0, 0, 0, 0.15)', lg: '0 10px 24px rgba(0, 0, 0, 0.18)' }[this.setting('layout', 'item-shadow')] || 'none';
      const center = view === 'rings' || this.setting('layout', 'item-align') === 'center';
      return (i) => ({
        display: 'flex',
        flexDirection: 'column',
        alignItems: center ? 'center' : 'flex-start',
        textAlign: center ? 'center' : null,
        minWidth: 0,
        padding: this.itemValueAt('item-padding') || '1.25rem',
        borderRadius: this.itemValue('item-radius') || 0,
        backgroundColor: surface ? this.itemColor('item-background') : null,
        border: border ? line : null,
        borderLeft: border ? line : (dividers && i % this.statsColumns !== 0 ? line : null),
        // (a glow: the shadow from the variables, see the styles below)
        boxShadow: this.glow ? null : shadow,
        ...this.glowVars(shadow === 'none' ? null : shadow),
      });
    },
    statsNumberStyle() {
      const size = this.itemValueAt('item-number-size') || '2.75rem';
      return (scale, minWidth) => ({
        margin: 0,
        position: 'relative',
        minWidth: minWidth || null,
        // (in the ring: centred, its maximum below the number)
        textAlign: scale === 0.65 ? 'center' : null,
        whiteSpace: 'nowrap',
        fontFamily: this.typography('heading').fontFamily || null,
        fontSize: scale === 1 ? size : 'calc(' + size + ' * ' + scale + ')',
        fontWeight: this.itemValue('item-number-weight') || 600,
        lineHeight: 1.05,
        color: this.itemColor('item-number') || null,
      });
    },
    // the maximum as shown (bars, rings): "24 / 60 cm" – with the number's
    // decimal separator, else the language's
    statsMaxText() {
      return (max, number) => {
        if (!['bars', 'rings'].includes(this.statsShownView)) return '';
        const comma = /,\d+$/.test(number) && !/^[+\-−–]?\d{1,3}(,\d{3})+$/.test(number) || /^[+\-−–]?\d{1,3}(\.\d{3})+$/.test(number) || (!/[.,]/.test(number) && String(this.$panel?.translation?.code || '').startsWith('de'));
        const text = String(max);
        return comma ? text.replace('.', ',') : text;
      };
    },
    statsMaxStyle() {
      const rings = this.statsShownView === 'rings';
      return { display: rings ? 'block' : null, margin: rings ? '0.15em 0 0' : '0 0 0 0.25em', fontSize: rings ? '0.4em' : (this.itemValue('item-unit-size') || '60%'), color: this.itemColor('item-label') || null };
    },
    statsUnitStyle() {
      return { fontSize: this.itemValue('item-unit-size') || '60%', marginLeft: '0.08em' };
    },
    statsLabelStyle() {
      return (flat) => ({ margin: flat ? 0 : (this.itemValue('item-label-gap') || '0.5rem') + ' 0 0', fontSize: this.itemValueAt('item-label-size') || '1rem', color: this.itemColor('item-label') || null });
    },
    statsIconStyle() {
      const size = this.itemValue('item-icon-size') || '2rem';
      return { display: 'flex', width: size, height: size, marginBottom: this.itemValue('item-icon-gap') || '0.75rem', fill: this.itemColor('item-icon') || 'currentColor' };
    },
    // bars
    statsBarHeadStyle() {
      return { display: 'flex', justifyContent: 'space-between', alignItems: 'baseline', gap: '1rem', marginBottom: this.itemValue('item-label-gap') || '0.5rem' };
    },
    statsTrackStyle() {
      const height = this.itemValue('item-bar-height') || '0.75rem';
      const round = this.setting('layout', 'item-bar-corners') !== 'square';
      return { height, borderRadius: round ? 'calc(' + height + ' / 2)' : 0, backgroundColor: this.itemColor('item-track') || null, overflow: 'hidden' };
    },
    statsFillStyle() {
      return (i) => ({ height: '100%', width: this.statsShares[i] + '%', borderRadius: 'inherit', backgroundColor: this.itemColor('item-bar') || null });
    },
    // rings
    statsRingBoxStyle() {
      return { position: 'relative', display: 'flex', alignItems: 'center', justifyContent: 'center', width: this.itemValue('item-ring-size') || '8.25rem', maxWidth: '100%', aspectRatio: '1' };
    },
    statsRingStyle() {
      const width = this.itemValue('item-ring-width') || '0.625rem';
      const mask = 'radial-gradient(farthest-side, transparent calc(100% - ' + width + '), #000 calc(100% - ' + width + ' + 0.5px))';
      return (i) => ({
        position: 'absolute', inset: 0, borderRadius: '50%',
        background: 'conic-gradient(' + (this.itemColor('item-bar') || '#000') + ' ' + this.statsShares[i] + '%, ' + (this.itemColor('item-track') || 'transparent') + ' 0)',
        WebkitMask: mask, mask,
      });
    },
    // columns
    statsColumnAreaStyle() {
      return {
        display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'flex-end', gap: '0.375rem', width: '100%',
        height: this.itemValueAt('item-column-height') || '14rem',
        borderBottom: (this.itemValue('item-border-width') || '1px') + ' solid ' + (this.itemColor('item-border-color') || 'currentColor'),
      };
    },
    statsColumnStyle() {
      const round = this.setting('layout', 'item-bar-corners') !== 'square';
      return (i) => ({ width: '100%', maxWidth: '5rem', height: (this.statsShares[i] * 0.8) + '%', borderRadius: round ? '0.375rem 0.375rem 0 0' : 0, backgroundColor: this.itemColor('item-bar') || null });
    },
    // pie
    statsChartColor() {
      return (i) => this.itemColor('item-chart-' + (i % 6 + 1)) || '#888';
    },
    statsPieStyle() {
      let from = 0;
      const stops = this.statsShares.map((share, i) => {
        const to = i === this.statsShares.length - 1 ? 100 : from + share;
        const stop = this.statsChartColor(i) + ' ' + from + '% ' + to + '%';
        from = to;
        return stop;
      });
      const style = { flex: '0 0 auto', width: 'calc(' + (this.itemValue('item-ring-size') || '8.25rem') + ' * 1.5)', aspectRatio: '1', borderRadius: '50%', background: 'conic-gradient(' + stops.join(', ') + ')' };
      if (this.setting('layout', 'item-pie') !== 'full') {
        const hole = 'radial-gradient(farthest-side, transparent 56%, #000 calc(56% + 0.5px))';
        style.WebkitMask = hole;
        style.mask = hole;
      }
      return style;
    },
    statsLegendStyle() {
      return { display: 'grid', gap: 'calc(' + this.statsGap + ' * 0.75)', minWidth: 0 };
    },
    statsLegendItemStyle() {
      return { display: 'flex', alignItems: 'baseline', gap: '0.75rem' };
    },
    statsSwatchStyle() {
      return (i) => ({ flex: '0 0 auto', alignSelf: 'center', width: '0.875rem', height: '0.875rem', borderRadius: '0.1875rem', backgroundColor: this.statsChartColor(i) });
    },
    isQuote() {
      return this.blockType === 'pwquote';
    },
    // the link in the sample text: as the block links (Global › Blocks)
    linkStyle() {
      return {
        '--pw-link': this.globalColor('block-link'),
        '--pw-link-hover': this.globalColor('block-link-hover'),
        fontWeight: this.linkValue('block-link-weight') === 'bold' ? 700 : null,
        textDecorationThickness: this.linkValue('block-link-thickness'),
        textUnderlineOffset: this.linkValue('block-link-offset'),
      };
    },
    isHero() {
      return this.blockType === 'pwhero';
    },
    // the block's own space below its tagline, heading and text (hero)
    ownSpacing() {
      return this.setting('layout', 'item-spacing') === 'own';
    },
    // the block brings values for its own space below (then its design tab
    // shows the space, own or global, with guides)
    hasOwnSpacingValues() {
      return Object.values(this.valueDefaults || {}).some(g => g && g.vars
        && ['tagline-spacing', 'heading-spacing', 'editor-spacing'].some(name => g.vars[name]));
    },
    // the background: the start value (design tab: the sample image, for the
    // overlay colour)
    heroBackground() {
      if (this.designView) return 'image';
      return this.setting('style', 'background-type') || 'color';
    },
    // design tab: a solid overlay at 50 % (the start strength) in the
    // variant's overlay colour
    heroOverlayStyle() {
      const color = this.itemColor('overlay') || '#000000';
      return { background: 'color-mix(in srgb, ' + color + ' 50%, transparent)' };
    },
    // image or video: the drawn sample image (as in the media preview)
    heroImage() {
      return this.isHero && ['image', 'video'].includes(this.heroBackground);
    },
    // its height: a share of the device's screen, "auto" as its content
    heroHeightPx() {
      const height = this.heroHeight || this.setting('style', 'height');
      if (height === 'fullscreen') return SCREEN_HEIGHTS[this.bp] + 'px';
      // small, medium, large: the design values (vh) at the shown device
      const vh = parseFloat(this.itemValueAt('height-' + height));
      return vh ? Math.round(SCREEN_HEIGHTS[this.bp] * vh / 100) + 'px' : null;
    },
    // the paddings' edge inside the grid item
    heroPadStyle() {
      const st = this.itemStyle;
      const v = (x) => x || 0;
      return { inset: [v(st.paddingTop), v(st.paddingRight), v(st.paddingBottom), v(st.paddingLeft)].join(' ') };
    },
    // the content's place (as the frontend's data-h / data-v margins)
    heroContentStyle() {
      const h = this.setting('layout', 'position-horizontal') || 'left';
      const v = this.setting('layout', 'position-vertical') || 'middle';
      return {
        display: 'flex',
        flexDirection: 'column',
        marginLeft: h === 'left' ? 0 : 'auto',
        marginRight: h === 'right' ? 0 : 'auto',
        marginTop: v === 'top' ? 0 : 'auto',
        marginBottom: v === 'bottom' ? 0 : 'auto',
      };
    },
    isCardlets() {
      return this.blockType === 'pwcardlets';
    },
    // the cards: columns at the shown device (at most two samples), the gap
    // between them as in its CSS
    cardColumns() {
      if (!this.hasGrid) return 1;
      return Math.min(Number(this.setting('layout', 'columns-' + GRID_BP[this.bp])) || 1, 2);
    },
    // the gap to the intro above (alone: the intro's last element has no space below there)
    cardTextGap() {
      return this.introGap('items');
    },
    cardItemsStyle() {
      const marginTop = this.guides ? 0 : this.cardTextGap;
      const gap = this.itemValueAt('item-gap');
      const cols = this.cardColumns;
      // guides: the gap is an element of its own (a track between the columns)
      if (this.guides) {
        if (cols > 1) return { marginTop, display: 'grid', gridTemplateColumns: Array.from({ length: cols }, () => 'minmax(0, 1fr)').join(' ' + gap + ' ') };
        return { marginTop, display: 'flex', flexDirection: 'column' };
      }
      if (!this.hasGrid) return { marginTop, display: 'flex', flexDirection: 'column', gap };
      return { marginTop, display: 'grid', gridTemplateColumns: 'repeat(' + cols + ', minmax(0, 1fr))', gap };
    },
    // a card: background, border (switched on), the corners switched on
    cardStyle() {
      // form round: the radii (top-left, top-right, bottom-left, bottom-right)
      const r = this.setting('layout', 'item-shape') === 'square' ? [] : (this.itemValue('item-radius') || []);
      const corner = (key, idx) => r[idx] || 0;
      return {
        display: 'flex',
        flexDirection: 'column',
        overflow: 'hidden',
        // on the image: the card in its ratio, the image fills it
        position: this.cardOverlay ? 'relative' : null,
        aspectRatio: this.cardOverlay ? (this.setting('layout', { default: 'item-ratio', lg: 'item-ratio-lg', xl: 'item-ratio-xl' }[this.bp] || 'item-ratio') || '4/5').replace('/', ' / ') : null,
        backgroundColor: this.itemColor('item-background'),
        border: this.setting('layout', 'item-border') === true ? this.itemValue('item-border-width') + ' solid ' + this.itemColor('item-border-color') : 0,
        // the shadow step (as the buttons')
        boxShadow: { sm: '0 1px 2px rgba(0, 0, 0, 0.12)', md: '0 4px 10px rgba(0, 0, 0, 0.15)', lg: '0 10px 24px rgba(0, 0, 0, 0.18)' }[this.setting('layout', 'item-shadow')] || null,
        borderRadius: [corner('top-left', 0), corner('top-right', 1), corner('bottom-right', 3), corner('bottom-left', 2)].join(' '),
        // the image standing out: the card drawn in two pieces (see
        // cardOverhangStyle and the content), the card itself bare
        ...(this.cardOverhang ? { overflow: 'visible', backgroundColor: 'transparent', border: 0, boxShadow: 'none', borderRadius: 0 } : {}),
        // a glow: the shadow from the variables (the pieces' when standing out)
        ...(this.glow ? { boxShadow: this.cardOverhang ? 'none' : null } : {}),
        ...this.glowVars(this.cardPiece.shadow),
      };
    },
    // its content inside the card's padding, the link at the bottom
    cardContentStyle() {
      const x = this.itemValue('item-padding-x');
      const y = this.itemValue('item-padding-y');
      const style = { flex: 1, display: 'flex', flexDirection: 'column', padding: y + ' ' + x, position: 'relative', '--pw-card-px': x, '--pw-card-py': y };
      // the image standing out: the lower piece of the card (without the
      // joint's border and shadow)
      if (this.cardOverhang) {
        const piece = this.cardPiece;
        Object.assign(style, {
          backgroundColor: piece.backgroundColor,
          border: piece.border,
          borderTopWidth: 0,
          borderRadius: '0 0 ' + piece.radius[2] + ' ' + piece.radius[3],
          boxShadow: this.glow ? null : [piece.shadow, style.boxShadow].filter(Boolean).join(', ') || null,
          clipPath: this.glow ? 'inset(0 -5rem -5rem -5rem)' : 'inset(0 -3rem -3rem -3rem)',
        });
      }
      // on the image: above the image, the texts at the top or bottom
      if (this.cardOverlay) {
        Object.assign(style, { position: 'relative', justifyContent: this.cardTextTop ? 'flex-start' : 'flex-end' });
      }
      // a padding hovered: tinted on its two sides (horizontal magenta, vertical green)
      if (this.guides && this.highlight === 'item-padding-x') {
        // (with the outer edges as lines, the inner ones are the guides')
        style.boxShadow = this.padTint('x', x, 'item-padding-x');
      } else if (this.guides && this.highlight === 'item-padding-y') {
        style.boxShadow = this.padTint('y', y, 'item-padding-y');
      }
      return style;
    },

    // the display on the image (start value), the texts at the top
    cardOverlay() {
      return (this.cardDisplay || this.setting('style', 'card-display')) === 'overlay';
    },
    // image above / standing out: the images' ratio at the device shown
    // (Original: the sample's own 16:9); standing out the whole cut-out
    // image at the bottom of its box
    cardImageStyle() {
      if (this.cardOverlay) return null;
      const key = this.cardOverhang ? 'item-cutout-ratio' : 'item-image-ratio';
      const ratio = this.setting('layout', { default: key, lg: key + '-lg', xl: key + '-xl' }[this.bp] || key);
      if (!ratio || ratio === 'auto') return null;
      const style = { aspectRatio: ratio.replace('/', ' / ') };
      if (this.cardOverhang) Object.assign(style, { backgroundSize: 'contain', backgroundRepeat: 'no-repeat', backgroundPosition: 'center bottom' });
      return style;
    },
    cardOverhang() {
      return (this.cardDisplay || this.setting('style', 'card-display')) === 'overhang';
    },
    // the card's look shared by its two pieces: background, border, corners
    // (top-left, top-right, bottom-right, bottom-left), shadow
    cardPiece() {
      const r = this.setting('layout', 'item-shape') === 'square' ? [] : (this.itemValue('item-radius') || []);
      return {
        backgroundColor: this.itemColor('item-background'),
        border: this.setting('layout', 'item-border') === true ? this.itemValue('item-border-width') + ' solid ' + this.itemColor('item-border-color') : 0,
        radius: [r[0] || 0, r[1] || 0, r[3] || 0, r[2] || 0],
        shadow: { sm: '0 1px 2px rgba(0, 0, 0, 0.12)', md: '0 4px 10px rgba(0, 0, 0, 0.15)', lg: '0 10px 24px rgba(0, 0, 0, 0.18)' }[this.setting('layout', 'item-shadow')] || null,
      };
    },
    // the upper piece: behind the image, from the overhang down
    cardOverhangStyle() {
      const piece = this.cardPiece;
      return {
        top: this.itemValueAt('item-overhang'),
        backgroundColor: piece.backgroundColor,
        border: piece.border,
        borderBottomWidth: 0,
        borderRadius: piece.radius[0] + ' ' + piece.radius[1] + ' 0 0',
        boxShadow: this.glow ? null : piece.shadow,
        clipPath: this.glow ? 'inset(-5rem -5rem 0 -5rem)' : 'inset(-3rem -3rem 0 -3rem)',
      };
    },
    cardTextTop() {
      return this.setting('style', 'card-text-position') === 'top';
    },
    // the overlay in the variant's colour with its strength, from the
    // texts' side
    cardOverlayStyle() {
      const color = this.overlayColor('item-overlay');
      // (the project's value; in the panel the block's own when set)
      const own = this.content ? this.content.cardoverlay : null;
      const raw = own !== undefined && own !== null && own !== '' ? own : this.itemValue('item-overlay-strength');
      const strength = isNaN(parseFloat(raw)) ? 50 : parseFloat(raw);
      // full strength behind the texts (the first 35 %), then easing out in
      // steps (as in the frontend)
      const stops = [[1, 0], [1, 35], [0.85, 45], [0.62, 55], [0.4, 65], [0.2, 75], [0.07, 87]]
        .map(([k, at]) => 'color-mix(in srgb, ' + color + ' ' + (strength * k) + '%, transparent) ' + at + '%');
      return { background: 'linear-gradient(to ' + (this.cardTextTop ? 'bottom' : 'top') + ', ' + stops.join(', ') + ', transparent 100%)' };
    },
    // the card's texts shown (as switched on in the block)
    cardFields() {
      return ['tagline', 'heading', 'editor'].filter(el => this.hasField('item-' + el));
    },
    // the link: text (link colour, underline, icon) or a button
    cardCtaStyle() {
      // at the card's bottom, or right after the text
      const base = { '--pw-card-icon-stroke': { thin: 1.25, normal: 2, bold: 2.75 }[this.setting('layout', 'item-link-icon-stroke')] || 2, display: 'inline-flex', alignItems: 'center', gap: '0.4em', width: 'max-content', marginTop: this.setting('layout', 'item-link-position') === 'inline' || this.cardOverlay ? 0 : 'auto' };
      if (this.setting('layout', 'item-link-style') !== 'button') {
        return {
          ...base,
          ...this.typography('editor'),
          // medium, or bold as the block links
          fontWeight: this.linkValue('block-link-weight') === 'bold' ? 700 : 500,
          color: this.itemColor('item-link'),
          textDecoration: this.setting('layout', 'item-link-decoration') === 'underline' ? 'underline' : 'none',
        };
      }
      const style = this.setting('layout', 'item-button-style') || 'default';
      const color = (name) => ((this.elementOverrides.global || {})[style] || {})[name] || this.elementDefaults.button?.colors?.[name]?.[style] || '';
      return { ...this.buttonStyle, display: 'inline-flex', width: 'max-content', marginTop: base.marginTop, color: color('element-button-text'), backgroundColor: color('element-button-background'), borderColor: color('element-button-border') };
    },
    // the link's icon (text style): the chosen one of its icon choice
    cardCtaIcon() {
      if (this.setting('layout', 'item-link-style') === 'button') return '';
      const def = this.nested(this.config.defaults || {}, 'settings.fields.layout.item-link-icon');
      const key = this.setting('layout', 'item-link-icon');
      const opt = def && Array.isArray(def.options) ? def.options.find(o => o.value === key) : null;
      return opt ? opt.svg : '';
    },
    isMulticolumn() {
      return this.blockType === 'pwmulticolumn';
    },
    // side by side from the device whose distribution is set (mobile stacked)
    mcDist() {
      const key = GRID_BP[this.bp];
      return key ? this.setting('layout', 'columns-' + key) || '' : '';
    },
    mcSide() {
      return /^dist-\d-\d$/.test(this.mcDist);
    },
    // the columns: side by side (a distribution set for the device) in equal
    // halves with the gap between them (with guides a track of its own);
    // stacked below each other with the row gap
    mcStyle() {
      if (!this.mcSide) {
        return { display: 'flex', flexDirection: 'column', gap: this.guides ? 0 : this.itemValueAt('row-gap') };
      }
      // (always two equal columns: the distribution's shares do not fit the
      // narrow preview)
      const a = 1;
      const b = 1;
      const gap = this.itemValueAt('column-gap');
      return this.guides
        ? { display: 'grid', gridTemplateColumns: 'minmax(0, ' + a + 'fr) ' + gap + ' minmax(0, ' + b + 'fr)' }
        : { display: 'grid', gridTemplateColumns: 'minmax(0, ' + a + 'fr) minmax(0, ' + b + 'fr)', columnGap: gap };
    },
    // the list in a column: the text's type, the lists' indent, gap, marker
    // (Elements › Lists); its space below the block's own or the lists'
    mcListStyle() {
      // its start values: style (bullets, numbers, none), alignment, size
      const kind = this.preset('list', 'style') || 'bullet';
      const marker = kind === 'none' ? 'none'
        : kind === 'ordered' ? ({ decimal: 'decimal', 'decimal-paren': 'pw-decimal-paren', 'lower-alpha': 'lower-alpha', 'lower-roman': 'lower-roman' }[this.elementValue('list', 'number-format')] || 'decimal')
        : ({ disc: 'disc', circle: 'circle', box: 'square', dash: '"–  "', arrow: '"→  "', chevron: '"›  "', check: '"✓  "', star: '"★  "' }[this.elementValue('list', 'marker')] || 'disc');
      const size = this.preset('list', 'sizes') || 'normal';
      const step = size !== 'normal' ? this.sizeStep('editor', size) : '';
      return {
        ...this.typography('editor'),
        ...(step ? { fontSize: step } : {}),
        color: this.elementColor('editor', 'element-editor-text'),
        textAlign: this.preset('list', 'align') || 'left',
        margin: 0,
        marginBottom: this.guides ? 0 : this.mcListSpacing,
        paddingLeft: kind === 'none' ? 0 : this.elementValue('list', kind === 'ordered' ? 'number-indent' : 'indent'),
        listStyleType: marker,
        '--pw-list-gap': this.elementValue('list', 'item-spacing'),
        '--pw-list-marker': this.elementColor('list', kind === 'ordered' ? 'element-list-number' : 'element-list-marker'),
        '--pw-list-marker-size': kind === 'ordered' ? '100%' : (this.elementValue('list', 'marker-size') || '100%'),
      };
    },
    // the quote in a column: the quote's type and colour, its start values
    // (alignment, size), its space below
    mcQuoteStyle() {
      const step = this.sizeStep('quote', this.preset('quote', 'sizes') || 'lg');
      return { ...this.typography('quote'), ...(step ? { fontSize: step } : {}), color: this.elementColor('quote', 'element-quote-text'), textAlign: this.preset('quote', 'align') || 'left', margin: 0, marginBottom: this.guides ? 0 : this.spaceAfter('quote') };
    },
    // the sample list in the intro (elements tab): as a column's, its gap
    // above as the other fields'
    introListStyle() {
      return { ...this.mcListStyle, marginBottom: 0, marginTop: this.spaceBand('list') ? 0 : this.gapBefore('list') };
    },
    mcListSpacing() {
      if (this.ownSpacing) {
        const own = this.itemValue('list-spacing');
        if (own) return own;
      }
      return this.elementValue('list', 'spacing');
    },
    isFaq() {
      return this.blockType === 'pwfaq';
    },
    // faq: the style shown, its icon (chevron, plus, none) and stroke
    currentFaqStyle() {
      return this.faqStyle || this.setting('style', 'faq-style') || 'lines';
    },
    faqIcon() {
      return this.setting('layout', 'item-icon') || 'chevron';
    },
    // its drawing from the icon choice (none: no icon); a plus turns into a
    // minus when open, the others turn down
    faqIconSvg() {
      if (this.faqIcon === 'none') return '';
      const def = this.nested(this.config.defaults || {}, 'settings.fields.layout.item-icon');
      const opt = def && Array.isArray(def.options) ? def.options.find(o => o && o.value === this.faqIcon) : null;
      return opt && opt.svg ? '<svg viewBox="0 0 24 24" aria-hidden="true">' + opt.svg + '</svg>' : '';
    },
    faqIconKind() {
      return ['plus', 'circle-plus'].includes(this.faqIcon) ? 'plus' : 'turn';
    },
    faqStroke() {
      return { thin: 1, normal: 1.5, bold: 2.5 }[this.setting('layout', 'item-icon-stroke')] || 1.5;
    },
    // the gap to the intro above (beside it in the split layout: none)
    faqTextGap() {
      if (this.featureSplit && this.hasGrid) return 0;
      return this.introGap('items');
    },
    faqListStyle() {
      // (with guides the gap is an element of its own above)
      const style = { marginTop: this.guides ? 0 : this.faqTextGap };
      if (this.currentFaqStyle === 'cards') Object.assign(style, { display: 'flex', flexDirection: 'column', gap: this.itemValueAt('item-gap') });
      return style;
    },
    // the question's row: the question and the icon (left: before it)
    faqSummaryStyle() {
      // (the icon in the middle of the entry: its room kept free in the row)
      const room = this.setting('layout', 'item-icon-align') === 'item' && this.faqIconSvg && !this.faqAlwaysOpen
        ? 'calc(' + this.itemValueAt('item-icon-size') + ' + ' + this.itemValue('item-icon-gap') + ')'
        : null;
      return {
        [this.setting('layout', 'item-icon-position') === 'left' ? 'paddingLeft' : 'paddingRight']: room,
        display: 'flex',
        // (the icon on the question's first line: at the top)
        alignItems: this.setting('layout', 'item-icon-align') === 'top' ? 'flex-start' : 'center',
        gap: this.itemValue('item-icon-gap'),
        paddingTop: this.itemValueAt('item-padding-y'),
        paddingBottom: this.itemValueAt('item-padding-y'),
        flexDirection: this.setting('layout', 'item-icon-position') === 'left' ? 'row-reverse' : 'row',
        justifyContent: 'space-between',
      };
    },
    faqQuestionStyle() {
      return { ...this.entryTypography('title'), color: this.itemColor('item-question'), flex: 1, margin: 0 };
    },
    // the answer: the entries' text, below the question; up to the icon or
    // across the full width
    faqAnswerStyle() {
      const pad = this.itemValueAt('item-padding-y');
      const style = {
        ...this.entryTypography('text'),
        color: this.itemColor('item-answer') || this.elementColor('editor', 'element-editor-text'),
        paddingBottom: pad,
        marginTop: 'calc(' + (this.itemValue('item-answer-gap') || '0rem') + ' - ' + pad + ')',
      };
      if (this.setting('layout', 'item-answer-width') !== 'full' && this.faqIconSvg && !this.faqAlwaysOpen) {
        const room = 'calc(' + this.itemValueAt('item-icon-size') + ' + ' + this.itemValue('item-icon-gap') + ')';
        style[this.setting('layout', 'item-icon-position') === 'left' ? 'paddingLeft' : 'paddingRight'] = room;
      }
      return style;
    },
    faqAlwaysOpen() {
      return this.setting('style', 'faq-behavior') === 'open';
    },
    isFeaturelist() {
      return this.blockType === 'pwfeaturelist';
    },
    featureIcons() {
      return FEATURE_ICONS;
    },
    // split layout (from tablet on): intro one third, the items two thirds
    featureSplit() {
      return (this.isFeaturelist || this.isFaq) && (this.featureLayout || this.setting('style', 'section-layout')) === 'split';
    },
    contentStyle() {
      if (this.isHero) return this.heroContentStyle;
      if (!this.featureSplit || !this.hasGrid) return {};
      const gap = this.itemValue('item-offset-gap');
      // the intro at the top or centred to the features
      const alignItems = this.setting('layout', 'item-offset-align') === 'center' ? 'center' : 'start';
      // guides: the offset is a track of its own (for its lines)
      if (this.guides) return { display: 'grid', gridTemplateColumns: 'minmax(0, 1fr) ' + gap + ' minmax(0, 2fr)', alignItems };
      return { display: 'grid', gridTemplateColumns: 'minmax(0, 1fr) minmax(0, 2fr)', columnGap: gap, alignItems };
    },
    // columns of the features at the shown device (mobile: one below the other)
    // (at most as many as sample features shown: no empty column; split:
    // one below the other, so the layout reads in the narrow sidebar)
    featureColumns() {
      if (!this.hasGrid || this.featureSplit) return 1;
      return Math.min(Number(this.setting('layout', 'columns-' + GRID_BP[this.bp])) || 1, 2);
    },
    featureItemsStyle() {
      const gap = this.itemValueAt('item-gap');
      // above the items: the gap to the text (with guides an element of its
      // own); split: none beside the intro
      const marginTop = this.guides ? 0 : this.featureTextGap;
      const cols = this.featureColumns;
      // guides: the gap is an element of its own – side by side a track
      // between the columns, else one below the other
      if (this.guides) {
        if (cols > 1) {
          const tracks = Array.from({ length: cols }, () => 'minmax(0, 1fr)').join(' ' + gap + ' ');
          return { marginTop, display: 'grid', gridTemplateColumns: tracks };
        }
        return { marginTop, display: 'flex', flexDirection: 'column' };
      }
      // the gap only between the features (none below the last)
      if (!this.hasGrid) return { marginTop, display: 'flex', flexDirection: 'column', gap };
      return { marginTop, display: 'grid', gridTemplateColumns: 'repeat(' + cols + ', minmax(0, 1fr))', gap };
    },
    // the gap between the text above and the features (none without text,
    // none beside the intro); the text's space below meets it, the larger wins
    featureTextGap() {
      if (this.featureSplit && this.hasGrid) return 0;
      return this.introGap('items');
    },
    // the gap between two features: as high (one below the other) or as
    // wide (side by side) as the gap
    featureGapStyle() {
      const gap = this.itemValueAt('item-gap');
      return this.featureColumns > 1 ? { width: gap } : { height: gap };
    },
    // icon position "none": the features without icons
    featureNoIcon() {
      return this.setting('layout', 'item-icon-position') === 'none';
    },
    // icon beside the content: top (with its offset) or centre
    featureIconAlign() {
      return this.setting('layout', 'item-icon-align') || 'top';
    },
    featureIconTop() {
      return this.setting('layout', 'item-icon-position') === 'top';
    },
    featureTile() {
      return this.setting('layout', 'item-icon-style') === 'tile';
    },
    // icon beside the content, centred to its first line: the line (the
    // title's, or the text's with a run-in title) and the icon's box (its
    // tile included)
    featureFirstLine() {
      if (this.featureIconTop || this.featureNoIcon || this.featureIconAlign !== 'firstline') return null;
      const t = this.entryTypography(this.featureTitleInline ? 'text' : 'title');
      const size = this.itemValueAt('item-icon-size');
      return {
        line: 'calc(' + t.fontSize + ' * ' + t.lineHeight + ')',
        box: this.featureTile ? 'calc(' + size + ' + 2 * ' + this.itemValue('item-icon-tile-padding') + ')' : size,
      };
    },
    featureContentStyle() {
      const f = this.featureFirstLine;
      return f ? { paddingTop: 'max(0px, calc((' + f.box + ' - ' + f.line + ') / 2))' } : {};
    },
    // the gap between icon and text: beside as wide, above as high as it is
    featureIconGapStyle() {
      const gap = this.itemValue('item-icon-gap');
      return this.featureIconTop ? { height: gap, alignSelf: 'stretch' } : { width: gap, alignSelf: 'stretch', flexShrink: 0 };
    },
    featureItemStyle() {
      return {
        display: 'flex',
        flexDirection: this.featureIconTop ? 'column' : 'row',
        // with guides the gap is an element of its own (two lines)
        gap: this.guides ? 0 : this.itemValue('item-icon-gap'),
        // icon beside the content: at the top or centred to it
        alignItems: !this.featureIconTop && this.featureIconAlign === 'center' ? 'center' : 'flex-start',
      };
    },
    // the icon: plain, or on a tile (padding, background, shape)
    featureIconStyle() {
      const style = { display: 'flex', flexShrink: 0, position: 'relative' };
      // beside the content at the top: its fine vertical offset
      if (!this.featureIconTop && this.featureIconAlign !== 'center') style.translate = '0 ' + (this.itemValue('item-icon-offset') || '0rem');
      // on the first line: moved down while the line is higher than the icon
      if (this.featureFirstLine) style.marginTop = 'max(0px, calc((' + this.featureFirstLine.line + ' - ' + this.featureFirstLine.box + ') / 2))';
      if (!this.featureTile) return style;
      const shape = this.setting('layout', 'item-shape') || 'custom';
      const r = this.itemValue('item-radius') || [];
      const custom = Array.isArray(r) && r.length === 4 ? [r[0], r[1], r[3], r[2]].join(' ') : 0;
      const pad = this.itemValue('item-icon-tile-padding');
      return {
        ...style,
        padding: pad,
        // its padding hovered: tinted all around
        boxShadow: this.guides && this.highlight === 'item-icon-tile-padding' ? 'inset 0 0 0 ' + pad + ' ' + this.guideFill('item-icon-tile-padding') : null,
        backgroundColor: this.itemColor('item-icon-tile-background'),
        borderRadius: { square: 0, round: '50%' }[shape] ?? custom,
      };
    },
    featureSvgStyle() {
      const size = this.itemValueAt('item-icon-size');
      return { width: size, height: size, fill: this.itemColor('item-icon-fill') };
    },
    featureTitleInline() {
      return this.setting('layout', 'item-title-style') === 'inline';
    },
    // title and description: Elements › Items (the block's own values when
    // switched on)
    featureTitleStyle() {
      return { ...this.entryTypography('title'), textAlign: this.preset('blocks', 'align') || 'left' };
    },
    featureTitleInlineStyle() {
      const heading = this.typography('heading');
      return { fontFamily: heading.fontFamily, fontWeight: heading.fontWeight, color: this.elementColor('heading', 'element-heading-text') };
    },
    // the text below the title: the title gap above it
    featureTextBelowStyle() {
      // (with guides the gap is an element of its own)
      return { ...this.featureTextStyle, marginTop: this.guides ? 0 : this.entryValue('item-title-spacing') };
    },
    featureTextStyle() {
      return { ...this.entryTypography('text'), textAlign: this.preset('blocks', 'align') || 'left' };
    },
    // the sample quote, with the element's quote marks (or none)
    // the quote with an image (the block's, else in the design view a sample)
    quoteImageUrl() {
      const list = this.content && Array.isArray(this.content.image) ? this.content.image : [];
      const f = list[0];
      return f ? (f.url || (f.image && (f.image.src || f.image.url)) || '') : '';
    },
    quoteMediaShown() {
      return this.isQuote && (!!this.quoteImageUrl || this.designView);
    },
    quoteStacked() {
      return ['default', 'sm'].includes(this.bp);
    },
    quoteMediaStyle() {
      if (this.quoteStacked) return { display: 'flex', flexDirection: 'column', width: '100%' };
      const width = this.itemValueAt('image-width') || '45%';
      const right = this.content && this.content.imageposition === 'right';
      const pos = this.setting('layout', 'item-box-position') || 'middle';
      return {
        display: 'grid',
        width: '100%',
        gridTemplateColumns: right ? 'minmax(0, 1fr) ' + width : width + ' minmax(0, 1fr)',
        alignItems: { top: 'start', bottom: 'end' }[pos] || 'center',
      };
    },
    quoteImageStyle() {
      const ratio = this.setting('layout', 'item-image-ratio') || '3-4';
      const right = !this.quoteStacked && this.content && this.content.imageposition === 'right';
      return {
        display: 'block',
        width: '100%',
        aspectRatio: { '3-4': '3 / 4', '4-5': '4 / 5', '1-1': '1 / 1' }[ratio] || (this.quoteImageUrl ? null : '3 / 4'),
        objectFit: 'cover',
        borderRadius: this.itemValue('image-radius') || 0,
        ...(right ? { gridColumn: 2, gridRow: 1 } : {}),
      };
    },
    quoteBoxStyle() {
      if (this.quoteStacked) return { paddingTop: '1.5rem' };
      const overlap = 'calc(-1 * ' + (this.itemValueAt('box-overlap') || '4rem') + ')';
      const right = this.content && this.content.imageposition === 'right';
      return {
        position: 'relative',
        zIndex: 1,
        padding: this.itemValueAt('box-padding') || '2.5rem',
        backgroundColor: this.globalColor('block-background'),
        ...(right ? { gridColumn: 1, gridRow: 1, marginRight: overlap } : { marginLeft: overlap }),
      };
    },
    quoteText() {
      const text = this.$t('prw.sample.quote').replace(/^[„"“«»]+|[“"”«»]+$/g, '');
      const marks = this.elementValue('quote', 'marks') !== 'disabled';
      return marks ? '\u201E' + text + '\u201C' : text;
    },
    quoteStyle() {
      const size = this.preset('quote', 'sizes') || 'lg';
      return {
        ...this.typography('quote'),
        fontSize: this.sizeStep('quote', size) || this.sizeStep('quote', 'lg'),
        color: this.elementColor('quote', 'element-quote-text'),
        textAlign: this.preset('quote', 'align') || 'left',
        margin: 0,
      };
    },
    citeStyle() {
      return {
        ...this.typography('cite'),
        display: 'block',
        color: this.elementColor('cite', 'element-cite-text'),
        textAlign: this.preset('author', 'align') || 'left',
        marginTop: this.elementValue('cite', 'spacing'),
      };
    },
    isSteplist() {
      return this.blockType === 'pwsteplist';
    },
    // steplist: item style (default, centered, connected, minimal), number
    // alignment, the items' grid and their parts as in its CSS
    // steps shown in the preview
    stepCount() {
      return 2;
    },
    currentStepStyle() {
      return this.stepStyle || this.setting('style', 'item-style') || 'default';
    },
    // columns of the steps at the shown device (no grid: one; connected: one)
    stepColumns() {
      if (!this.hasGrid || this.currentStepStyle === 'connected') return 1;
      return Number(this.setting('layout', 'columns-' + GRID_BP[this.bp])) || 1;
    },
    // the gap to the intro above (alone: the intro's last element has no space below there)
    stepTextGap() {
      return this.introGap('items');
    },
    stepItemsStyle() {
      const gap = this.itemValue('item-gap');
      // (with a band of its own above: none)
      const style = { marginTop: this.guides ? 0 : this.stepTextGap };
      const cols = this.stepColumns;
      if (this.guides) {
        // guides: the gaps are elements of their own – side by side a track
        // between the columns, else one below the other
        if (cols > 1) {
          const tracks = Array.from({ length: cols }, () => 'minmax(0, 1fr)').join(' ' + gap + ' ');
          return { ...style, display: 'grid', gridTemplateColumns: tracks };
        }
        return { ...style, display: 'flex', flexDirection: 'column' };
      }
      // the gap only between the steps (none below the last)
      if (!this.hasGrid) return { ...style, display: 'flex', flexDirection: 'column', gap };
      return { ...style, display: 'grid', gridTemplateColumns: 'repeat(' + cols + ', minmax(0, 1fr))', gap };
    },
    // the gap between two steps: as high (one below the other) or as wide
    // (side by side) as the gap
    stepStepGapStyle() {
      const gap = this.itemValue('item-gap');
      return this.stepColumns > 1 ? { width: gap } : { height: gap };
    },
    // the number's alignment of the shown style (centered: always centre)
    stepAlign() {
      if (this.currentStepStyle === 'centered') return 'center';
      const key = 'item-number-align' + (this.currentStepStyle === 'default' ? '' : '-' + this.currentStepStyle);
      return this.setting('layout', key) || 'center';
    },
    stepItemStyle() {
      const centered = this.currentStepStyle === 'centered';
      const align = this.stepAlign;
      return {
        display: 'flex',
        flexDirection: centered ? 'column' : 'row',
        alignItems: centered || align === 'center' ? 'center' : (this.currentStepStyle === 'minimal' ? 'baseline' : 'flex-start'),
        textAlign: centered ? 'center' : null,
        // with guides the gap is an element of its own (two lines)
        gap: this.guides ? 0 : this.stepValue('item-content-gap'),
      };
    },
    // the gap element: as wide (beside) or as high (centered) as the gap
    stepGapStyle() {
      const gap = this.stepValue('item-content-gap');
      return this.currentStepStyle === 'centered'
        ? { height: gap, alignSelf: 'stretch' }
        : { width: gap, alignSelf: 'stretch', flexShrink: 0 };
    },
    stepNumberStyle() {
      const size = this.stepValue('item-number-size');
      if (this.currentStepStyle === 'minimal') {
        return { color: this.itemColor('item-number-background'), fontSize: this.stepValue('item-number-size'), fontWeight: 700, translate: '0 ' + this.stepOffset };
      }
      const shape = this.setting('layout', 'item-shape') || 'round';
      const r = this.itemValue('item-radius') || [];
      const custom = Array.isArray(r) && r.length === 4 ? [r[0], r[1], r[3], r[2]].join(' ') : 0;
      return {
        flexShrink: 0,
        width: size,
        height: size,
        fontSize: 'calc(' + size + ' * 0.4)',
        fontWeight: 700,
        lineHeight: 1,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        position: 'relative',
        zIndex: 1,
        backgroundColor: this.itemColor('item-number-background'),
        color: this.itemColor('item-number-text'),
        borderRadius: { round: '50%', square: 0 }[shape] ?? custom,
        translate: '0 ' + this.stepOffset,
      };
    },
    // the number's fine vertical offset
    stepOffset() {
      // only with the number at the top (centre and centered: none)
      if (this.stepAlign !== 'top') return '0rem';
      return this.stepValue('item-number-offset') || '0rem';
    },
    // step title and description: Elements › Items (own values when switched on)
    stepHeadingStyle() {
      return this.entryTypography('title');
    },
    stepTextStyle() {
      // (with guides the gap is a band of its own)
      return { ...this.entryTypography('text'), marginTop: this.guides ? 0 : this.entryValue('item-title-spacing') };
    },
    sectionStyle() {
      const layout = (key) => this.setting('layout', key);
      const radius = this.globalValue('global-') || [];
      const corner = (key, idx) => (layout('radius-' + key) === true ? radius[idx] || 0 : 0);
      return {
        // hero: its height, a sample image as background
        // (a minimum, as in the frontend: more content lets the hero grow; the
        // grid fills it as a flex column)
        ...(this.isHero ? { minHeight: this.heroHeightPx, display: 'flex', flexDirection: 'column' } : {}),
        backgroundColor: this.heroImage ? null : this.globalColor('block-background'),
        // global- values: top-left, top-right, bottom-left, bottom-right
        borderRadius: [corner('top-left', 0), corner('top-right', 1), corner('bottom-right', 3), corner('bottom-left', 2)].join(' '),
      };
    },
    // outer spacing (settings: margin-top / margin-bottom) in page colour
    blockStyle() {
      const margin = (key, name) => (this.setting('settings', key) === true ? this.globalValue(name) || '0px' : '0px');
      const top = margin('margin-top', 'global-margin-top');
      const bottom = margin('margin-bottom', 'global-margin-bottom');
      // a margin's label hovered: its room above / below tinted
      const tint = 'rgba(0, 170, 255, 0.15)';
      const shadow = !this.guides ? null
        : this.highlight === 'margin-top' ? 'inset 0 ' + top + ' 0 0 ' + tint
        : this.highlight === 'margin-bottom' ? 'inset 0 calc(-1 * ' + bottom + ') 0 0 ' + tint
        : null;
      return { paddingTop: top, paddingBottom: bottom, boxShadow: shadow };
    },
    hasGrid() {
      return !!GRID_BP[this.bp];
    },
    gridStyle() {
      // hero: grid and item as high as the section (content placed in it)
      const fill = this.isHero ? { flex: '1 1 auto' } : {};
      if (!this.hasGrid) return { display: 'block', ...fill };
      return {
        ...fill,
        display: 'grid',
        gridTemplateColumns: 'repeat(12, minmax(0, 1fr))',
        columnGap: GRID_GAP[this.bp],
      };
    },
    // the grid item: its columns and the block's paddings (as in the frontend)
    itemStyle() {
      const layout = (key) => this.setting('layout', key);
      const pair = (name, which) => {
        const v = this.globalValue(name);
        return Array.isArray(v) ? v[which === 'large' ? 1 : 0] : v;
      };
      const top = layout('padding-top');
      const bottom = layout('padding-bottom');
      const style = {
        paddingTop: top === 'small' || top === 'large' ? pair('global-padding-top', top) : 0,
        paddingBottom: bottom === 'small' || bottom === 'large' ? pair('global-padding-bottom', bottom) : 0,
        paddingLeft: layout('padding-left') === true ? this.globalValue('global-padding-left') : 0,
        paddingRight: layout('padding-right') === true ? this.globalValue('global-padding-right') : 0,
      };
      // a padding's label hovered: that side's padding tinted
      const tint = ' 0 0 rgba(255, 0, 170, 0.15)';
      const sides = {
        'padding-top': () => 'inset 0 ' + style.paddingTop + tint,
        'padding-bottom': () => 'inset 0 calc(-1 * ' + style.paddingBottom + ')' + tint,
        'padding-left': () => 'inset ' + style.paddingLeft + ' 0' + tint,
        'padding-right': () => 'inset calc(-1 * ' + style.paddingRight + ') 0' + tint,
      };
      const value = { 'padding-top': style.paddingTop, 'padding-bottom': style.paddingBottom, 'padding-left': style.paddingLeft, 'padding-right': style.paddingRight }[this.highlight];
      if (this.guides && sides[this.highlight] && value) style.boxShadow = sides[this.highlight]();
      if (this.isHero) {
        style.display = 'flex';
        style.height = '100%';
        style.boxSizing = 'border-box';
        style.position = 'relative';
      }
      if (this.hasGrid) {
        const gbp = GRID_BP[this.bp];
        const size = Number(this.setting('grid', 'grid-size-' + gbp)) || 12;
        const offset = Number(this.setting('grid', 'grid-offset-' + gbp)) || 0;
        style.gridColumn = (offset + 1) + ' / span ' + Math.min(size, 12 - offset);
      }
      return style;
    },
    buttonsStyle() {
      const align = this.preset('buttons', 'align') || 'left';
      return {
        display: 'flex',
        justifyContent: { left: 'flex-start', center: 'center', right: 'flex-end' }[align] || 'flex-start',
        marginTop: this.spaceBand('buttons') ? 0 : this.gapBefore('buttons'),
      };
    },
    buttonStyle() {
      const vars = this.elementDefaults.button?.vars || {};
      const quad = (name) => {
        const ov = (this.elementOverrides.global || {})[name];
        const v = Array.isArray(ov) ? ov : (vars[name]?.value || []);
        return Array.isArray(v) ? v.join(' ') : v;
      };
      const color = (name) => this.elementColor('button', name);
      return {
        ...this.typography('button'),
        color: color('element-button-text'),
        backgroundColor: color('element-button-background'),
        border: ((this.elementOverrides.global || {})['button-border-width'] || vars['button-border-width']?.value || '1px') + ' solid ' + color('element-button-border'),
        boxShadow: vars['button-shadow']?.generates?.['button-shadow']?.[(this.elementOverrides.global || {})['button-shadow'] || vars['button-shadow']?.value] || 'none',
        padding: quad('button-padding'),
        // corners: square, round or the custom radii (button-shape)
        borderRadius: { square: '0', round: '999px' }[(this.elementOverrides.global || {})['button-shape'] || vars['button-shape']?.value] || quad('button-border-radius'),
        display: 'inline-block',
      };
    },
  },
  methods: {
    // the block brings a value for an element's space below (e.g. "list")
    hasSpacingValue(element) {
      return Object.values(this.valueDefaults || {}).some(g => g && g.vars && g.vars[element + '-spacing']);
    },
    // a value's guide colours (its line, its tinted area): the variables the
    // preview gets from the open tab, clear for a value of another tab
    guideLine(name) {
      return 'var(--pwg-' + name + ', transparent)';
    },
    guideFill(name) {
      return 'var(--pwgf-' + name + ', transparent)';
    },
    // a padding hovered: its edges as lines, its two sides tinted
    padTint(axis, size, name) {
      const line = this.guideLine(name);
      const fill = this.guideFill(name);
      return axis === 'x'
        ? 'inset 1px 0 0 0 ' + line + ', inset -1px 0 0 0 ' + line + ', inset ' + size + ' 0 0 0 ' + fill + ', inset calc(-1 * ' + size + ') 0 0 0 ' + fill
        : 'inset 0 1px 0 0 ' + line + ', inset 0 -1px 0 0 ' + line + ', inset 0 ' + size + ' 0 0 ' + fill + ', inset 0 calc(-1 * ' + size + ') 0 0 ' + fill;
    },
    // a logo's tile; with guides one of the four corners of the 3×3 tracks
    logoTileStyle(index) {
      const cells = ['1 / 1', '1 / 3', '3 / 1', '3 / 3'];
      const style = this.guides && !this.logosFlexible && cells[index] ? { ...this.logoStyle, gridArea: cells[index] } : { ...this.logoStyle };
      // flexible (no gap elements): a gap hovered – half of it tinted on
      // either side of each tile, two halves make the gap between two tiles
      if (this.guides && this.logosFlexible && (this.highlight === 'item-gap' || this.highlight === 'item-row-gap')) {
        // (the gap between the rows: bands of the logos' area, see logosStyle)
        if (this.highlight === 'item-gap') {
          const half = 'calc(' + this.itemValue('item-gap') + ' / 2)';
          style.boxShadow = half + ' 0 0 0 ' + this.guideFill('item-gap') + ', calc(-1 * ' + half + ') 0 0 0 ' + this.guideFill('item-gap');
        }
      }
      return style;
    },
    // steplist "connected": the line through all numbers, from the first
    // number's centre to the last one's
    stepConnectorStyle(n) {
      const size = this.stepValue('item-number-size');
      const width = this.itemValue('item-connector-width');
      const offset = this.stepOffset;
      const centre = this.stepAlign === 'center'
        ? 'calc(50% + ' + offset + ')'
        : 'calc(' + size + ' / 2 + ' + offset + ')';
      return {
        left: 'calc(' + size + ' / 2 - ' + width + ' / 2)',
        width,
        top: n === 1 ? centre : 0,
        bottom: n === this.stepCount ? 'calc(100% - ' + centre + ')' : 'calc(' + this.itemValue('item-gap') + ' * -1)',
        background: this.itemColor('item-connector'),
      };
    },
    // a value of the shown item style ("default": the plain name)
    stepValue(name) {
      const style = this.currentStepStyle;
      return this.itemValue(style === 'default' ? name : name + '-' + style);
    },
    // a responsive value of the block's own (item-size …) at the shown device
    itemValueAt(name) {
      const ov = (this.valueOverrides || {})[name];
      if (ov && typeof ov === 'object' && !Array.isArray(ov) && ov[this.bp]) return ov[this.bp];
      for (const group of Object.values(this.valueDefaults || {})) {
        const def = group && group.vars && group.vars[name];
        if (def) return def[this.bp] || def.default || def.value;
      }
      return undefined;
    },
    // a value of the block's own (item-gap, item-radius …): override, else the plugin's
    itemValue(name) {
      const ov = (this.valueOverrides || {})[name];
      if (ov !== undefined && ov !== '') return ov;
      for (const group of Object.values(this.valueDefaults || {})) {
        if (group && group.vars && group.vars[name]) return group.vars[name].value;
      }
      return undefined;
    },
    // the overlay colour: in the panel a custom block's own (hero:
    // overlaycolor, cards: cardoverlaycolor), else the variant's
    overlayColor(name) {
      const c = this.content;
      const own = c && c.theme === 'custom' ? c[name === 'item-overlay' ? 'cardoverlaycolor' : 'overlaycolor'] : '';
      return own || this.itemColor(name) || '#000000';
    },
    // a field colour of the shown variant (custom: the default's)
    cfColor(name) {
      return this.itemColor(name) || { 'field-background': '#FAFAFA', 'field-border': '#D4D4D8', 'field-text': '#16171A', 'field-focus': '#2563EB', 'field-error': '#C1121F' }[name];
    },
    // a box: ticked in the focus colour (a radio: the others of its group off)
    // a box or dot as the website draws it: the fields' background, border
    // and corners; ticked: the border in the focus colour, the tick in the
    // input's colour
    cfCheckStyle(key) {
      const on = this.cfChecked && this.cfChecked[key];
      const radius = this.itemValue('field-radius') || '0.375rem';
      return {
        backgroundColor: this.cfColor('field-background'),
        borderWidth: this.itemValue('field-border-width') || '1px',
        borderColor: on ? this.cfColor('field-focus') : this.cfColor('field-border'),
        '--pw-cf-radius': 'min(' + radius + ', 0.3em)',
        '--pw-cf-mark': this.cfColor('field-text'),
      };
    },
    cfToggle(key, group = null) {
      if (!this.cfInteractive) return;
      const next = { ...this.cfChecked };
      if (group !== null) Object.keys(next).forEach((k) => { if (k.startsWith(group + '-')) delete next[k]; });
      next[key] = !this.cfChecked[key];
      this.cfChecked = next;
    },
    // the error below a required field (errors shown in the Form Wizard's preview)
    cfError(field) {
      if (!this.cfErrors || !field.required) return '';
      return this.$t(field.type === 'fwconsent' ? 'formwizard.error.consent' : 'formwizard.error.required');
    },
    itemColor(name) {
      const ov = ((this.valueOverrides || {})[this.currentTheme] || {})[name];
      if (ov) return ov;
      for (const group of Object.values(this.valueDefaults || {})) {
        if (group && group.colors && group.colors[name]) return group.colors[name][this.currentTheme] || '';
      }
      return '';
    },
    toggleGuides() {
      this.$emit('update:guides', !this.guides);
    },
    nested(obj, path) {
      return path.split('.').reduce((o, k) => (o && o[k] !== undefined ? o[k] : undefined), obj);
    },
    // a block setting (category field) default: override, else the plugin's
    setting(category, key) {
      const path = 'settings.fields.' + category + '.' + key;
      const ov = this.nested(this.overrides || {}, path + '.default');
      const value = ov !== undefined ? ov : this.nested(this.config.defaults || {}, path + '.default');
      return validStart(value, this.nested(this.config.defaults || {}, path + '.options'), this.nested(this.config.defaults || {}, path + '.empty'));
    },
    // a content field preset (align, sizes, …)
    preset(field, prop) {
      const path = 'settings.fields.content.' + field + '.' + prop;
      const ov = this.nested(this.overrides || {}, path + '.default');
      const value = ov !== undefined ? ov : this.nested(this.config.defaults || {}, path + '.default');
      return validStart(value, this.nested(this.config.defaults || {}, path + '.options'), this.nested(this.config.defaults || {}, path + '.empty'));
    },
    // a content field of the block, unless hidden from the editors (then
    // nobody fills it in)
    hasField(field) {
      // (the multicolumn has no intro: its tagline, headline … are the
      // columns' elements, shown in its own preview)
      if (this.isMulticolumn) return false;
      const content = this.nested(this.config.defaults || {}, 'settings.fields.content') || {};
      const hidden = this.nested(this.overrides || {}, 'settings.hidden');
      if (Array.isArray(hidden) && hidden.includes(field)) return false;
      return content[field] !== undefined && content[field] !== false;
    },
    // a value of the block links (override, else the plugin's)
    linkValue(name) {
      const ov = (this.globalOverrides.global || {})[name];
      if (ov !== undefined && ov !== '') return ov;
      return this.globalDefaults.links?.vars?.[name]?.value || '';
    },
    globalValue(name) {
      const ov = (this.globalOverrides.global || {})[name];
      if (ov !== undefined && ov !== '') return ov;
      return this.globalDefaults.layout?.vars?.[name]?.value;
    },
    globalColor(name) {
      return ((this.globalOverrides.global || {})[this.currentTheme] || {})[name]
        || this.globalDefaults.colors?.colors?.[name]?.[this.currentTheme] || '';
    },
    // the tagline's line: its attributes and variables for the tagline shown –
    // own and style: the tagline's form and style (none: as once set for all
    // taglines), align: the tagline's; its look from Elements › Tagline
    leadline(own, align = 'left', style) {
      const get = (name) => this.elementValue('tagline', name.replace(/^tagline-/, ''));
      const state = leadlineState(get, own, align || this.preset('tagline', 'align') || 'left', style);
      if (!state) return { attrs: {}, style: {} };
      const color = ((this.elementOverrides.global || {})[this.currentTheme] || {})['element-tagline-leadline']
        || this.elementColor('tagline', 'element-tagline-text');
      // (to the preview's edge – it cuts the line off; the grid's edge: a gutter)
      const binding = leadlineBinding(state, get, color, state.reach === 'grid' ? '24px' : '2000px');
      const base = this.fieldStyle('tagline').marginTop || 0;
      binding.style.marginTop = 'calc(' + (typeof base === 'number' ? base + 'px' : base) + ' + ' + leadlineTop(state, get) + ')';
      return binding;
    },
    // the sample tagline: the line the block starts with
    sampleLeadline() {
      return this.leadline(this.preset('tagline', 'leadline'), null, this.preset('tagline', 'leadlinestyle'));
    },
    // the button style shown (the custom theme: its own, see PanelRender)
    buttonTheme() {
      return this.currentTheme;
    },
    elementColor(element, name) {
      return ((this.elementOverrides.global || {})[this.currentTheme] || {})[name]
        || this.elementDefaults[element]?.colors?.[name]?.[this.currentTheme] || '';
    },
    // element value: responsive ones at the current device
    elementValue(element, prop) {
      const name = element + '-' + prop;
      const def = this.elementDefaults[element]?.vars?.[name];
      const ov = this.elementOverrides.global || {};
      if (def && def.default !== undefined) {
        return (ov[this.bp] || {})[name] || def[this.bp] || def.default;
      }
      return ov[name] || (def ? def.value : '') || '';
    },
    // size step (heading-size-lg, editor-size-xl …) at the current device
    sizeStep(element, size) {
      const name = element + '-size-' + size;
      const def = this.fontDefaults[element]?.vars?.[name];
      if (!def) return '';
      return ((this.fontOverrides.global || {})[this.bp] || {})[name] || def[this.bp] || def.default || '';
    },
    typography(element) {
      let family = this.elementValue(element, 'font-family');
      if (!family || family === 'default') family = this.bodyDefaultFont;
      const all = { ...(this.fonts.builtin || {}), ...(this.fonts.project || {}) };
      const font = Object.values(all).find(f => f.family === family);
      return {
        fontFamily: "'" + family + "', " + ((font && font.category) || 'sans-serif'),
        fontWeight: this.elementValue(element, 'font-weight'),
        fontStyle: this.elementValue(element, 'font-style'),
        fontSize: this.elementValue(element, 'font-size'),
        lineHeight: this.elementValue(element, 'line-height'),
        letterSpacing: this.elementValue(element, 'letter-spacing'),
        textTransform: this.elementValue(element, 'text-transform'),
      };
    },
    // the gap above a field: the element before keeps its "space after"
    // (tagline, heading, text); before the block's own content (items,
    // media, logos) the block's CSS sets the gap – margins meet there, the
    // larger one wins as in the frontend
    // the gap between the intro and what follows it (entries, logos, media):
    // the space below the intro's last element plus the block's own
    // enlargement (as the frontend: its padding above them)
    // its two parts, for the guides: the last element and its space below,
    // the enlargement (none: 0)
    // a gallery's place: one large two columns and rows wide; the masonry's
    // gap as padding (a margin would move to the next column's top)
    galleryCellStyle(n) {
      const g = this.galleryShown;
      if (g.display === 'masonry') return { paddingBottom: 'var(--gap)', breakInside: 'avoid' };
      if (g.large && n === 1) return { gridColumn: 'span 2', gridRow: 'span 2' };
      return {};
    },
    // its photo: the format (masonry: alternating ones in the samples, the
    // image's own in the panel), the corners; the large one filling its place
    galleryPhotoStyle(n) {
      const g = this.galleryShown;
      const masonry = ['4 / 3', '3 / 4', '1 / 1', '3 / 2', '2 / 3', '16 / 9'];
      const style = { overflow: 'hidden', borderRadius: g.radius };
      if (g.display === 'masonry') style.aspectRatio = this.content && this.content.mediatype ? 'auto' : masonry[(n - 1) % masonry.length];
      else if (g.large && n === 1) style.height = '100%';
      else style.aspectRatio = g.ratio.replace('/', ' / ');
      return style;
    },
    introGapParts(field) {
      const idx = this.fields.indexOf(field);
      const prev = idx > 0 ? this.fields[idx - 1] : '';
      const space = ['tagline', 'heading', 'editor', 'list'].includes(prev) ? this.spaceAfter(prev) : '';
      const more = this.itemValue('item-text-gap');
      return { prev, space, more: more && parseFloat(more) !== 0 ? more : '' };
    },
    introGap(field) {
      const idx = this.fields.indexOf(field);
      if (idx <= 0) return 0;
      const prev = this.fields[idx - 1];
      const after = ['tagline', 'heading', 'editor', 'list'].includes(prev) ? this.spaceAfter(prev) : '';
      const more = this.itemValue('item-text-gap');
      if (after && more && parseFloat(more) !== 0) return 'calc(' + after + ' + ' + more + ')';
      return after || more || 0;
    },
    gapBefore(field) {
      const idx = this.fields.indexOf(field);
      if (idx <= 0) return 0;
      const prev = this.fields[idx - 1];
      const after = ['tagline', 'heading', 'editor', 'list'].includes(prev) ? this.spaceAfter(prev) : '';
      let own = GAPS[prev + '>' + field];
      // (buttons: their own space above, the larger of it and the one below the element above)
      if (field === 'buttons') {
        const above = this.elementValue('button', 'spacing-top');
        if (parseFloat(above)) own = own ? 'max(' + own + ', ' + above + ')' : above;
      }
      if (own && after) return 'max(' + own + ', ' + after + ')';
      return own || after || 0;
    },
    // a value of the entries: the block's own (switched on: item-entry own),
    // else the global items' (Elements › Items), at the shown device
    entryValue(name) {
      // (the title's and the description's own values each on their own; an
      // older project: one switch for both)
      const part = name.startsWith('item-text-') ? 'text' : 'title';
      const own = this.setting('layout', 'item-entry-' + part) || this.setting('layout', 'item-entry');
      if (own === 'own') {
        const ov = (this.valueOverrides || {})[name];
        if (ov && typeof ov === 'object') { if (ov[this.bp]) return ov[this.bp]; } else if (ov) return ov;
        for (const group of Object.values(this.valueDefaults || {})) {
          const def = group && group.vars && group.vars[name];
          if (def) return def[this.bp] || def.default || def.value;
        }
      }
      return this.elementValue('item', name.replace(/^item-/, ''));
    },
    // title or description of an entry: the type of Elements › Items, its
    // colour from the variant
    entryTypography(part) {
      const g = (prop) => this.elementValue('item', part + '-' + prop);
      let family = g('font-family');
      if (!family || family === 'default') family = this.bodyDefaultFont;
      const all = { ...(this.fonts.builtin || {}), ...(this.fonts.project || {}) };
      const font = Object.values(all).find(f => f.family === family);
      return {
        fontFamily: "'" + family + "', " + ((font && font.category) || 'sans-serif'),
        fontWeight: g('font-weight'),
        fontStyle: g('font-style'),
        fontSize: this.entryValue('item-' + part + '-font-size'),
        lineHeight: part === 'title' ? this.entryValue('item-title-line-height') : g('line-height'),
        letterSpacing: g('letter-spacing'),
        textTransform: g('text-transform'),
        color: this.elementColor('item', 'element-item-' + part + '-text'),
      };
    },
    // the space below an element: the block's own (switched on in its design
    // tab) or the element's
    spaceAfter(element) {
      if (this.ownSpacing) {
        const own = this.itemValue(element + '-spacing');
        if (own) return own;
      }
      return this.elementValue(element, 'spacing');
    },
    // guides with the block's own space below: the gap above a field as a
    // band of its own, coloured by the element above (tagline cyan, heading
    // violet, text orange)
    spaceBand(field) {
      // (blocks with values for it: the hero – own or the global elements')
      if (!this.guides || !this.hasOwnSpacingValues) return null;
      const idx = this.fields.indexOf(field);
      const prev = idx > 0 ? this.fields[idx - 1] : '';
      if (!['tagline', 'heading', 'editor', 'list'].includes(prev)) return null;
      const height = this.gapBefore(field);
      return height ? { height, prev } : null;
    },
    // faq: a sample question
    faqSampleQuestion(n) {
      return this.$t('prw.preview.faq.question.' + n);
    },
    // the first question open (always open: all)
    faqOpen(n) {
      return this.faqAlwaysOpen || n === 1;
    },
    // a question: lines between them, or each a card
    faqItemStyle(n) {
      // (a padding hovered: tinted on its two sides – above and below the
      // entry green, left and right of a card magenta)
      const padY = this.itemValueAt('item-padding-y');
      const tintY = this.guides && this.highlight === 'item-padding-y'
        ? 'inset 0 ' + padY + ' 0 0 ' + this.guideFill('item-padding-y') + ', inset 0 calc(-1 * ' + padY + ') 0 0 ' + this.guideFill('item-padding-y')
        : null;
      if (this.currentFaqStyle === 'cards') {
        const r = this.setting('layout', 'item-shape') === 'square' ? [] : (this.itemValue('item-radius') || []);
        const padX = this.itemValueAt('item-padding-x');
        return {
          position: 'relative',
          boxShadow: this.guides && this.highlight === 'item-padding-x'
            ? 'inset ' + padX + ' 0 0 0 ' + this.guideFill('item-padding-x') + ', inset calc(-1 * ' + padX + ') 0 0 0 ' + this.guideFill('item-padding-x')
            : tintY,
          backgroundColor: this.itemColor('item-background'),
          paddingLeft: this.itemValueAt('item-padding-x'),
          paddingRight: this.itemValueAt('item-padding-x'),
          borderRadius: [r[0] || 0, r[1] || 0, r[3] || 0, r[2] || 0].join(' '),
        };
      }
      if (n > 1 && this.setting('layout', 'item-divider') !== 'disabled') {
        return { position: 'relative', boxShadow: tintY, borderTop: (this.itemValue('item-divider-width') || '1px') + ' solid ' + this.itemColor('item-divider') };
      }
      return { position: 'relative', boxShadow: tintY };
    },
    // the icon: its size and colour, turned when open (a chevron down; a
    // plus loses its vertical line)
    faqIconStyle(open) {
      const size = this.itemValueAt('item-icon-size');
      // on the first line: as high as one line of the question, the drawing
      // centred in it
      const title = this.entryTypography('title');
      const line = this.setting('layout', 'item-icon-align') === 'top' && title.fontSize && title.lineHeight
        ? 'max(' + size + ', calc(' + title.fontSize + ' * ' + title.lineHeight + '))'
        : size;
      // in the middle of the whole entry: out of the question's row
      const onItem = this.setting('layout', 'item-icon-align') === 'item';
      const left = this.setting('layout', 'item-icon-position') === 'left';
      const inset = this.currentFaqStyle === 'cards' ? this.itemValueAt('item-padding-x') : 0;
      return {
        ...(onItem ? { position: 'absolute', top: '50%', translate: '0 -50%', [left ? 'left' : 'right']: inset } : {}),
        display: 'flex',
        alignItems: 'center',
        flexShrink: 0,
        width: size,
        height: line,
        '--pw-faq-size': size,
        color: this.itemColor('item-icon'),
        '--pw-faq-stroke': this.faqStroke,
        transform: open ? (this.faqIconKind === 'plus' ? 'rotate(180deg)' : 'rotate(90deg)') : null,
      };
    },
    // tagline, heading and text in a card: the element's type, the card's
    // text colours, the preset size step and alignment
    // the gap below a text in the card: to the next one, or (the last) to the link
    cardGapVar(el) {
      const i = this.cardFields.indexOf(el);
      if (i === this.cardFields.length - 1) return 'item-cta-gap';
      return el === 'tagline' ? 'item-tagline-spacing' : el === 'heading' ? 'item-heading-spacing' : '';
    },
    cardGapAfter(el) {
      const name = this.cardGapVar(el);
      return name ? this.itemValue(name) : 0;
    },
    // its guide colour: tagline violet, heading gold, to the link teal
    cardGapKind(el) {
      return { 'item-tagline-spacing': 'tagline', 'item-heading-spacing': 'heading', 'item-cta-gap': 'cta' }[this.cardGapVar(el)] || '';
    },
    cardFieldText(el, n) {
      if (el === 'tagline') return this.$t('prw.preview.tagline');
      if (el === 'heading') return this.$t('prw.preview.card.title') + ' ' + n;
      // the first card with a longer text: side by side the cards differ in
      // height, so the link's position (bottom / after the text) shows
      return this.$t(n === 1 ? 'prw.preview.card.textLong' : 'prw.preview.card.text');
    },
    cardFieldStyle(el) {
      const style = {
        ...this.typography(el),
        color: this.itemColor('item-' + el + '-text'),
        textAlign: this.preset('item-' + el, 'align') || 'left',
        margin: 0,
        // the gap below it (with guides a band of its own)
        marginBottom: this.guides ? 0 : this.cardGapAfter(el),
      };
      const size = this.preset('item-' + el, 'sizes');
      if (size && size !== 'normal') {
        const step = this.sizeStep(el, size);
        if (step) style.fontSize = step;
      } else if (!style.fontSize) {
        style.fontSize = this.sizeStep(el, 'md');
      }
      return style;
    },
    // a column: its vertical position next to the other (start value)
    mcColumnStyle(side) {
      if (!this.mcSide) return null;
      return { alignSelf: { top: 'start', middle: 'center', bottom: 'end' }[this.setting('layout', 'multicolumn-' + side)] || 'start' };
    },
    // a text in a column: the element's type and colour, the preset size step
    // (headline lg, text normal), its space below (with guides a band instead)
    mcTextStyle(element, spaceOf) {
      // (the column's fields: tagline, headline, text – their start values)
      const field = { tagline: 'tagline', heading: 'headline', editor: 'text' }[element];
      const style = { ...this.typography(element), color: this.elementColor(element, 'element-' + element + '-text'), margin: 0, textAlign: this.preset(field, 'align') || 'left' };
      const preset = element === 'heading' ? (this.preset('headline', 'sizes') || 'lg') : element === 'editor' ? (this.preset('text', 'sizes') || 'normal') : 'normal';
      if (preset !== 'normal') {
        const step = this.sizeStep(element, preset);
        if (step) style.fontSize = step;
      }
      if (spaceOf && !this.guides) style.marginBottom = this.spaceAfter(spaceOf);
      return style;
    },
    fieldStyle(field) {
      const style = {
        ...this.typography(field),
        color: this.elementColor(field, 'element-' + field + '-text'),
        textAlign: this.preset(field, 'align') || 'left',
        margin: 0,
        // (with a band of its own above: none)
        marginTop: this.spaceBand(field) ? 0 : this.gapBefore(field),
      };
      // the preset size step (heading and editor); "normal" keeps the element
      // size; a heading without a step gets "lg", as in the frontend
      const size = this.preset(field, 'sizes') || (style.fontSize ? '' : 'lg');
      if (size && size !== 'normal') {
        const step = this.sizeStep(field, size);
        if (step) style.fontSize = step;
      }
      return style;
    },
  },
};
</script>

<style>
/* the tagline's line in the previews – as kirby-pagewizard elements.css (generated from it): a line from the
   screen edge or the grid's edge to a circle above the tagline, or bent down to
   it – the tagline's own pseudo elements, nothing in the layout moves. --pw-ll-lead
   (from the tagline's start to the edge) comes from 05_leadline.js; until then
   nothing shows. The space above the tagline grows by the line */
.pw-leadline[data-leadline] {
  position: relative;
}
.pw-leadline[data-leadline]::before,
.pw-leadline[data-leadline]::after {
  content: "";
  position: absolute;
  pointer-events: none;
  box-sizing: border-box;
  opacity: var(--pw-ll-opacity, 1);
}
/* (not measured yet: nothing) */
.pw-leadline[data-leadline]:not([data-leadline-ready])::before,
.pw-leadline[data-leadline]:not([data-leadline-ready])::after {
  visibility: hidden;
}
/* the circle: its centre --pw-ll-x right of the text start, --pw-ll-offset above it */
.pw-leadline[data-leadline]::after {
  width: var(--pw-ll-dot);
  height: var(--pw-ll-dot);
  left: calc(var(--pw-ll-x) - var(--pw-ll-dot) / 2);
  top: calc(-1 * var(--pw-ll-offset) - var(--pw-ll-dot) / 2);
  border: var(--pw-ll-stroke) solid var(--pw-ll-color);
  border-radius: 50%;
}
/* straight: from the edge to the circle */
.pw-leadline[data-leadline="straight"]::before {
  --pw-ll-h: var(--pw-ll-stroke);
  left: calc(-1 * var(--pw-ll-length));
  width: calc(var(--pw-ll-length) + var(--pw-ll-x) - var(--pw-ll-dot) / 2);
  top: calc(-1 * var(--pw-ll-offset) - var(--pw-ll-h) / 2);
  height: var(--pw-ll-h);
  background: var(--pw-ll-color);
}
/* bent: in higher up, a round corner, down to the circle */
.pw-leadline[data-leadline="bent"]::before {
  left: calc(-1 * var(--pw-ll-length));
  width: calc(var(--pw-ll-length) + var(--pw-ll-x) + var(--pw-ll-stroke) / 2);
  top: calc(-1 * var(--pw-ll-offset) - var(--pw-ll-bend));
  height: calc(var(--pw-ll-bend) - var(--pw-ll-dot) / 2);
  border: var(--pw-ll-stroke) solid var(--pw-ll-color);
  border-left: 0;
  border-bottom: 0;
  border-top-right-radius: calc(var(--pw-ll-stroke) * 9);
}
/* the styles: on the straight line drawn (round dots, even dashes, the wave in
   the line's colour – colors.css), on the bent one the border's own */
.pw-leadline[data-leadline="straight"][data-leadline-style="dashed"]::before {
  background: repeating-linear-gradient(90deg, var(--pw-ll-color) 0 calc(var(--pw-ll-stroke) * 5), transparent calc(var(--pw-ll-stroke) * 5) calc(var(--pw-ll-stroke) * 8.5));
}
.pw-leadline[data-leadline="straight"][data-leadline-style="dotted"]::before {
  --pw-ll-h: calc(var(--pw-ll-stroke) * 2);
  background: radial-gradient(circle, var(--pw-ll-color) 0 calc(var(--pw-ll-stroke) * 0.9), transparent calc(var(--pw-ll-stroke) + 0.5px)) 0 50% / calc(var(--pw-ll-stroke) * 4) 100% repeat-x;
}
.pw-leadline[data-leadline="straight"][data-leadline-style="wavy"]::before {
  --pw-ll-h: calc(var(--pw-ll-stroke) * 4);
  background: var(--pw-leadline-wave) 0 50% / calc(var(--pw-ll-stroke) * 8) calc(var(--pw-ll-stroke) * 4) repeat-x;
}
.pw-leadline[data-leadline="bent"][data-leadline-style="dashed"]::before { border-style: dashed; }
.pw-leadline[data-leadline="bent"][data-leadline-style="dotted"]::before { border-style: dotted; }
/* the glow */
.pw-leadline[data-leadline][data-leadline-glow]::before,
.pw-leadline[data-leadline][data-leadline-glow]::after {
  filter: drop-shadow(0 0 4px var(--pw-ll-color)) drop-shadow(0 0 10px color-mix(in srgb, var(--pw-ll-color) 50%, transparent));
}
/* running in once it comes into view (room for the glow around it), then the circle */
.pw-leadline[data-leadline-motion="in"][data-leadline-play="wait"]::before { clip-path: inset(-30px 100% -30px -30px); }
.pw-leadline[data-leadline-motion="in"][data-leadline-play="wait"]::after { opacity: 0; transform: scale(0); }
.pw-leadline[data-leadline-motion="in"][data-leadline-play="run"]::before {
  clip-path: inset(-30px 100% -30px -30px);
  animation: pw-prev-ll-run 1.1s cubic-bezier(0.6, 0, 0.3, 1) forwards;
}
.pw-leadline[data-leadline-motion="in"][data-leadline-play="run"]::after {
  opacity: 0;
  transform: scale(0);
  animation: pw-prev-ll-pop 0.35s ease-out 1s forwards;
}
@keyframes pw-prev-ll-run { to { clip-path: inset(-30px -30px -30px -30px); } }
@keyframes pw-prev-ll-pop { 60% { opacity: var(--pw-ll-opacity, 1); transform: scale(1.35); } to { opacity: var(--pw-ll-opacity, 1); transform: scale(1); } }
/* flowing: the pattern moves towards the circle */
.pw-leadline[data-leadline-motion="flow"][data-leadline-style="dashed"]::before { animation: pw-prev-ll-flow-dash 1.2s linear infinite; }
.pw-leadline[data-leadline-motion="flow"][data-leadline-style="dotted"]::before { animation: pw-prev-ll-flow-dot 0.8s linear infinite; }
.pw-leadline[data-leadline-motion="flow"][data-leadline-style="wavy"]::before { animation: pw-prev-ll-flow-wave 1s linear infinite; }
@keyframes pw-prev-ll-flow-dash { to { background-position-x: calc(var(--pw-ll-stroke) * 8.5); } }
@keyframes pw-prev-ll-flow-dot { to { background-position-x: calc(var(--pw-ll-stroke) * 4); } }
@keyframes pw-prev-ll-flow-wave { to { background-position-x: calc(var(--pw-ll-stroke) * 8); } }
@media (prefers-reduced-motion: reduce) {
  .pw-leadline[data-leadline]::before,
  .pw-leadline[data-leadline]::after { animation: none !important; clip-path: none !important; opacity: var(--pw-ll-opacity, 1) !important; transform: none !important; }
}

/* the buttons' glow (Elements › Buttons) – not on the cards' links */
.pw-glow-button[data-glow] {
  --pw-glow: var(--pw-glow-rest);
  box-shadow: var(--pw-glow), var(--pw-glow-base, 0 0 #0000);
  transition: box-shadow 0.35s ease;
}
.pw-glow-button[data-glow]:hover {
  --pw-glow: var(--pw-glow-on);
}
/* the glow (cards, tiles): at rest, stronger on hover – shared with the page editor's previews */
.pw-cardlets-item[data-glow],
.pw-stats-item[data-glow],
.pw-cardlets-item[data-glow-pieces] .pw-cardlets-overhang,
.pw-cardlets-item[data-glow-pieces] .pw-cardlets-content {
  --pw-glow: var(--pw-glow-rest);
  box-shadow: var(--pw-glow), var(--pw-glow-base, 0 0 #0000);
  transition: box-shadow 0.35s ease;
}
.pw-cardlets-item[data-glow]:hover,
.pw-stats-item[data-glow]:hover {
  --pw-glow: var(--pw-glow-on);
}
.pw-cardlets-item[data-glow-pieces]:hover .pw-cardlets-overhang,
.pw-cardlets-item[data-glow-pieces]:hover .pw-cardlets-content {
  --pw-glow: var(--pw-glow-on);
}
/* the guides' colours: each value's line and area colour as variables on
   the preview (--pwg-<value>, --pwgf-<value>), given in the order of the
   open tab's rows; a value of another tab has none – its guide stays clear */
/* faq guides: where the paddings end – above and below the question, left
   and right of a card; another value hovered: only its lines */
.pw-faq-answer-gap {
  position: absolute;
  inset-inline: 0;
  box-sizing: border-box;
  pointer-events: none;
  border-block: 1px solid var(--pwg-item-answer-gap, transparent);
}
.pw-faq-answer-gap.is-hot {
  background: var(--pwgf-item-answer-gap, transparent);
}
.pw-block-live-preview.has-focus .pw-faq-answer-gap:not(.is-hot) {
  border-color: transparent;
}
.pw-faq-pad-y,
.pw-faq-pad-x {
  position: absolute;
  pointer-events: none;
  box-sizing: border-box;
}
.pw-faq-pad-y {
  border-block: 1px solid var(--pwg-item-padding-y, transparent);
}
.pw-faq-pad-x {
  border-inline: 1px solid var(--pwg-item-padding-x, transparent);
}
.pw-block-live-preview.has-focus :is(.pw-faq-pad-y, .pw-faq-pad-x):not(.is-hot) {
  border-color: transparent;
}

/* faq: the icon's drawing fills its box (size and colour set inline), the
   stroke chosen over the drawing's own; an open plus without its vertical */
.pw-faq-icon svg {
  width: 100%;
  height: var(--pw-faq-size, 100%);
}
.pw-faq-icon svg [stroke] {
  stroke-width: var(--pw-faq-stroke, 1.5);
}
.pw-faq-icon.is-open[data-kind="plus"] [data-vertical] {
  opacity: 0;
}

.pw-block-live-body {
  padding: var(--spacing-6) var(--spacing-3);
}
.pw-block-live-section {
  position: relative;
  overflow: hidden;
}
.pw-block-live-block {
  position: relative;
}
/* guides: the edge to the neighbouring blocks as fixed horizontal lines
   across the whole preview, each only while its outer spacing is on; the
   outer spacing is the room between line and block */
.pw-block-live-block.has-guide-top::before,
.pw-block-live-block.has-guide-bottom::after {
  content: "";
  position: absolute;
  z-index: 1;
  /* edge to edge: past the preview's own padding and the sidebar's */
  inset-inline: calc(-1 * (var(--spacing-3) + var(--spacing-6)));
  height: 0;
  border-top: 1px solid rgba(0, 170, 255, 0.8);
  pointer-events: none;
}
.pw-block-live-block.has-guide-top::before {
  top: 0;
}
.pw-block-live-block.has-guide-bottom::after {
  bottom: 0;
}
/* block size "fullscreen": the block runs edge to edge of the sidebar */
.pw-block-live-block.is-fullscreen {
  margin-inline: calc(-1 * (var(--spacing-3) + var(--spacing-6)));
}
.pw-block-live-block.is-fullscreen::before,
.pw-block-live-block.is-fullscreen::after {
  inset-inline: 0;
}
.pw-block-live-item {
  box-sizing: border-box;
  min-width: 0;
  /* (a too long word breaks, as in the frontend) */
  overflow-wrap: break-word;
}
/* guides: the content edge (where the paddings end) as a fine line – as in
   Photoshop / Figma */
.pw-block-live-section.has-guides .pw-block-live-content {
  outline: 1px solid rgba(255, 0, 170, 0.6);
}
/* the gap between two steps: two cyan lines around it (one below the
   other: above and below, side by side: left and right) */
.pw-steplist-step-gap {
  display: block;
  box-sizing: border-box;
  border-block: 1px solid var(--pwg-item-gap, transparent);
}
.pw-steplist-items.is-row .pw-steplist-step-gap {
  border-block: 0;
  border-inline: 1px solid var(--pwg-item-gap, transparent);
}
/* the gap between number and text, the second gap: two violet lines
   around it (beside: left and right, centered: above and below) */
.pw-steplist-gap {
  box-sizing: border-box;
  border-inline: 1px solid var(--pwg-item-content-gap, transparent);
}
.pw-steplist-item.is-centered .pw-steplist-gap {
  border-inline: 0;
  border-block: 1px solid var(--pwg-item-content-gap, transparent);
}
/* logocloud guides: the gap between the logos (cyan, a line on either
   side), the logo's area inside the tile's padding (magenta) */
.pw-logocloud-gap {
  box-sizing: border-box;
}
.pw-logocloud-gap.is-column {
  border-inline: 1px solid var(--pwg-item-gap, transparent);
}
/* the gap between the rows in orange, told apart from the one between
   the logos of a row (cyan) */
.pw-logocloud-gap.is-row {
  border-block: 1px solid var(--pwg-item-row-gap, transparent);
}
/* the block's own space below (guides): a band between two lines, below
   the tagline cyan, the heading violet, the text orange */
/* multicolumn: the columns; guides as bands inside a column (heading
   violet, text orange, after the image gold) and the gap between the
   columns (cyan, side by side a track, stacked a band violet) */
.pw-mc-column {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.pw-mc-image {
  aspect-ratio: 16 / 9;
  background-size: cover;
  background-position: center;
}
.pw-mc-band,
.pw-mc-gap {
  display: block;
  flex-shrink: 0;
  box-sizing: border-box;
}
.pw-mc-band {
  border-block: 1px solid transparent;
}
.pw-mc-band.is-tagline { border-color: var(--pwg-tagline-spacing, transparent); }
.pw-mc-band.is-heading { border-color: var(--pwg-heading-spacing, transparent); }
.pw-mc-band.is-editor { border-color: var(--pwg-editor-spacing, transparent); }
.pw-mc-band.is-list { border-color: var(--pwg-list-spacing, transparent); }
.pw-mc-band.is-quote { border-color: var(--pwg-quote-spacing, transparent); }
.pw-mc-band.is-media { border-color: var(--pwg-media-spacing, transparent); }
.pw-mc-band.is-button { border-color: var(--pwg-button-spacing, transparent); }
.pw-mc-band.is-tagline.is-hot { background: var(--pwgf-tagline-spacing, transparent); }
.pw-mc-band.is-heading.is-hot { background: var(--pwgf-heading-spacing, transparent); }
.pw-mc-band.is-editor.is-hot { background: var(--pwgf-editor-spacing, transparent); }
.pw-mc-band.is-list.is-hot { background: var(--pwgf-list-spacing, transparent); }
.pw-mc-band.is-quote.is-hot { background: var(--pwgf-quote-spacing, transparent); }
.pw-mc-band.is-media.is-hot { background: var(--pwgf-media-spacing, transparent); }
.pw-mc-band.is-button.is-hot { background: var(--pwgf-button-spacing, transparent); }
.pw-mc-list > li + li { margin-top: var(--pw-list-gap); }
.pw-mc-list > li::marker { color: var(--pw-list-marker); font-size: var(--pw-list-marker-size); }
.pw-mc-gap {
  border-inline: 1px solid var(--pwg-column-gap, transparent);
}
.pw-mc-gap.is-row {
  border-inline: 0;
  border-block: 1px solid var(--pwg-row-gap, transparent);
}
.pw-mc-gap.is-hot { background: var(--pwgf-column-gap, transparent); }
.pw-mc-gap.is-row.is-hot { background: var(--pwgf-row-gap, transparent); }
.pw-block-live-preview.has-focus :is(.pw-mc-band, .pw-mc-gap):not(.is-hot) {
  border-color: transparent;
}
.pw-space-band {
  position: relative;
  align-self: stretch;
}
/* lines and tint across the whole block (cut off at its edge) */
.pw-space-band::before {
  content: "";
  position: absolute;
  inset: 0 -100vw;
  box-sizing: border-box;
  border-block: 1px solid transparent;
  pointer-events: none;
}
.pw-space-band.is-tagline::before { border-color: var(--pwg-tagline-spacing, transparent); }
.pw-space-band.is-heading::before { border-color: var(--pwg-heading-spacing, transparent); }
.pw-space-band.is-editor::before { border-color: var(--pwg-editor-spacing, transparent); }
.pw-space-band.is-list::before { border-color: var(--pwg-list-spacing, transparent); }
.pw-space-band.is-quote::before { border-color: var(--pwg-quote-spacing, transparent); }
.pw-space-band.is-media::before { border-color: var(--pwg-media-spacing, transparent); }
.pw-space-band.is-button::before { border-color: var(--pwg-button-spacing, transparent); }
.pw-space-band.is-tagline.is-hot::before { background: var(--pwgf-tagline-spacing, transparent); }
.pw-space-band.is-heading.is-hot::before { background: var(--pwgf-heading-spacing, transparent); }
.pw-space-band.is-editor.is-hot::before { background: var(--pwgf-editor-spacing, transparent); }
.pw-space-band.is-list.is-hot::before { background: var(--pwgf-list-spacing, transparent); }
.pw-space-band.is-quote.is-hot::before { background: var(--pwgf-quote-spacing, transparent); }
.pw-space-band.is-media.is-hot::before { background: var(--pwgf-media-spacing, transparent); }
.pw-space-band.is-button.is-hot::before { background: var(--pwgf-button-spacing, transparent); }
.pw-block-live-preview.has-focus .pw-space-band:not(.is-hot)::before {
  border-color: transparent;
}
/* the sample text's link: as the block links */
.pw-block-live-link {
  color: var(--pw-link);
  text-decoration-line: none;
  cursor: pointer;
}
.pw-block-live-link:hover {
  color: var(--pw-link-hover);
}
.pw-block-live-link[data-decoration="always"],
.pw-block-live-link[data-decoration="hover"]:hover {
  text-decoration-line: underline;
}
/* hero guides: the paddings' edge (magenta) in place of the content's frame */
.pw-hero-pad {
  position: absolute;
  outline: 1px solid rgba(255, 0, 170, 0.6);
  pointer-events: none;
}
.pw-block-live-section.is-hero.has-guides .pw-block-live-content {
  outline: 0;
}
.pw-block-live-preview.has-focus:not([data-focus^="padding-"]) .pw-hero-pad {
  display: none;
}
/* hero: its overlay over the background, below the content */
.pw-hero-overlay {
  position: absolute;
  inset: 0;
  pointer-events: none;
}
.pw-block-live-section.is-hero .pw-block-live-grid {
  position: relative;
}
/* hero: a video background marked by a play symbol */
.pw-block-live-section.is-hero {
  background-size: cover;
  background-position: center;
}
.pw-hero-video-mark {
  position: absolute;
  top: var(--spacing-2);
  right: var(--spacing-2);
  display: flex;
  width: 1.5rem;
  height: 1.5rem;
  padding: 0.25rem;
  border-radius: 50%;
  color: #fff;
  background: rgba(0, 0, 0, 0.45);
}
/* cardlets guides: the gaps inside the card, below the tagline violet,
   below the heading gold, to the link teal (a line above and below) */
.pw-card-gap {
  display: block;
  flex-shrink: 0;
  /* across the whole card (past the horizontal padding) */
  margin-inline: calc(-1 * var(--pw-card-px, 0px));
  box-sizing: border-box;
  border-block: 1px solid transparent;
}
.pw-card-gap.is-tagline { border-color: var(--pwg-item-tagline-spacing, transparent); }
.pw-card-gap.is-heading { border-color: var(--pwg-item-heading-spacing, transparent); }
.pw-card-gap.is-cta { border-color: var(--pwg-item-cta-gap, transparent); }
.pw-card-gap.is-tagline.is-hot { background: var(--pwgf-item-tagline-spacing, transparent); }
.pw-card-gap.is-heading.is-hot { background: var(--pwgf-item-heading-spacing, transparent); }
.pw-card-gap.is-cta.is-hot { background: var(--pwgf-item-cta-gap, transparent); }
.pw-block-live-preview.has-focus .pw-card-gap:not(.is-hot) {
  border-color: transparent;
}
/* cardlets: the image flush at the top of the card, the link's icon */
.pw-cardlets-image {
  aspect-ratio: 16 / 9;
  background-size: cover;
  background-position: center;
}
/* on the image: the image fills the card, the overlay above it */
.pw-cardlets-image.is-overlay,
.pw-cardlets-overlay {
  position: absolute;
  inset: 0;
  aspect-ratio: auto;
}
/* cardlets guides: where the paddings end – left/right magenta (through the
   card's content from top to bottom), top/bottom green (from side to side);
   a padding's field with the cursor: only its lines stay */
.pw-cardlets-content.has-pad-guides::before,
.pw-cardlets-content.has-pad-guides::after {
  content: "";
  position: absolute;
  box-sizing: border-box;
  pointer-events: none;
}
.pw-cardlets-content.has-pad-guides::before {
  inset: 0 var(--pw-card-px);
  border-inline: 1px solid var(--pwg-item-padding-x, transparent);
}
.pw-cardlets-content.has-pad-guides::after {
  inset: var(--pw-card-py) 0;
  border-block: 1px solid var(--pwg-item-padding-y, transparent);
}
.pw-block-live-preview.has-focus .pw-cardlets-content:not(.is-hot-x)::before,
.pw-block-live-preview.has-focus .pw-cardlets-content:not(.is-hot-y)::after {
  border-color: transparent;
}
/* standing out: the image above the card's upper piece */
.pw-cardlets-image-wrap.is-overhang {
  position: relative;
  isolation: isolate;
}
.pw-cardlets-overhang {
  position: absolute;
  inset-inline: 0;
  bottom: 0;
  z-index: -1;
}
/* standing out: the landscape's mountains cut out (without sky and sun),
   their peaks rising out of the card */
.pw-cardlets-image.is-cutout {
  background-color: transparent;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 160 90' preserveAspectRatio='xMidYMid slice'%3E%3Cpath d='M0 90 L0 58 L40 12 L70 42 L100 4 L138 48 L160 34 L160 90Z' fill='%235f7f6b'/%3E%3Cpath d='M0 90 L0 72 L32 50 L62 68 L102 42 L142 68 L160 60 L160 90Z' fill='%23405c4c'/%3E%3C/svg%3E");
}
/* guides: the overhang as a band from the image's top to the card's (red,
   a kind of its own) */
.pw-card-overhang {
  position: absolute;
  inset-inline: 0;
  top: 0;
  z-index: 1;
  box-sizing: border-box;
  border-block: 1px solid var(--pwg-item-overhang, transparent);
  pointer-events: none;
}
.pw-card-overhang.is-hot { background: var(--pwgf-item-overhang, transparent); }
.pw-block-live-preview.has-focus .pw-card-overhang:not(.is-hot) {
  border-color: transparent;
}
.pw-cardlets-cta svg {
  width: 1em;
  height: 1em;
  flex: 0 0 auto;
  fill: none;
  stroke: currentColor;
  stroke-width: var(--pw-card-icon-stroke, 2);
  stroke-linecap: round;
  stroke-linejoin: round;
}
.pw-cardlets-cta svg [stroke] {
  stroke-width: var(--pw-card-icon-stroke, 2);
}
/* featurelist: a feature and its content may shrink to their column,
   long words break (the narrow sidebar) */
.pw-featurelist-item,
.pw-featurelist-content {
  min-width: 0;
}
.pw-featurelist-content {
  flex: 1;
  overflow-wrap: break-word;
  hyphens: auto;
}
.pw-block-live-intro {
  min-width: 0;
}
/* split (intro in a narrow column): tagline and heading on one line, the
   text on three, each cut off with "…" – the layout reads, not the words */
.pw-block-live-content.is-split .pw-block-live-intro > * {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pw-block-live-content.is-split .pw-block-live-intro > .pw-block-live-text {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
  white-space: normal;
}
.pw-block-live-intro {
  overflow-wrap: break-word;
  hyphens: auto;
}
/* featurelist guides: between the features cyan, between icon and text
   violet, between title and text gold (to the text above: orange; a line
   on either side), the
   icon's area inside the tile's padding magenta */
.pw-featurelist-gap,
.pw-featurelist-icon-gap,
.pw-featurelist-title-gap {
  display: block;
  box-sizing: border-box;
}
.pw-featurelist-gap {
  border-block: 1px solid var(--pwg-item-gap, transparent);
}
.pw-featurelist-items.is-row .pw-featurelist-gap {
  border-block: 0;
  border-inline: 1px solid var(--pwg-item-gap, transparent);
}
.pw-featurelist-icon-gap {
  border-inline: 1px solid var(--pwg-item-icon-gap, transparent);
}
.pw-featurelist-item.is-top .pw-featurelist-icon-gap {
  border-inline: 0;
  border-block: 1px solid var(--pwg-item-icon-gap, transparent);
}
.pw-featurelist-title-gap {
  border-block: 1px solid var(--pwg-item-title-spacing, transparent);
}
/* the offset (split layout) */
.pw-featurelist-offset-gap {
  align-self: stretch;
  box-sizing: border-box;
  border-inline: 1px solid var(--pwg-item-offset-gap, transparent);
}
.pw-featurelist-offset-gap.is-hot { background: var(--pwgf-item-offset-gap, transparent); }
.pw-featurelist-pad {
  position: absolute;
  outline: 1px solid var(--pwg-item-icon-tile-padding, transparent);
  pointer-events: none;
}
.pw-block-live-preview.has-focus .pw-featurelist-offset-gap:not(.is-hot),
.pw-block-live-preview.has-focus .pw-featurelist-gap:not(.is-hot),
.pw-block-live-preview.has-focus .pw-featurelist-icon-gap:not(.is-hot),
.pw-block-live-preview.has-focus .pw-featurelist-title-gap:not(.is-hot) {
  border-color: transparent;
}
.pw-block-live-preview.has-focus:not([data-focus="item-icon-tile-padding"]) .pw-featurelist-pad {
  display: none;
}
.pw-featurelist-gap.is-hot { background: var(--pwgf-item-gap, transparent); }
.pw-featurelist-icon-gap.is-hot { background: var(--pwgf-item-icon-gap, transparent); }
.pw-featurelist-title-gap.is-hot { background: var(--pwgf-item-title-spacing, transparent); }
/* a value's field with the cursor: its area tinted with its lines, every
   other guide hidden (each rule prefixed with the preview's class, so it
   beats the guides' own, e.g. the gaps side by side or with the icon on
   top) – the block's own lines, the other gaps, the padding frames, the
   flexible tiles' edges */
.pw-block-live-preview.has-focus:not([data-focus="margin-top"]) .pw-block-live-block::before,
.pw-block-live-preview.has-focus:not([data-focus="margin-bottom"]) .pw-block-live-block::after {
  display: none;
}
.pw-block-live-preview.has-focus:not([data-focus^="padding-"]) .pw-block-live-section.has-guides .pw-block-live-content {
  outline: 0;
}
.pw-block-live-preview.has-focus .pw-steplist-step-gap:not(.is-hot),
.pw-block-live-preview.has-focus .pw-steplist-gap:not(.is-hot),
.pw-block-live-preview.has-focus .pw-logocloud-gap:not(.is-hot),
.pw-block-live-preview.has-focus .pw-logocloud-text-gap:not(.is-hot)::before {
  border-color: transparent;
}
.pw-block-live-preview.has-focus:not([data-focus="item-padding"]):not([data-focus="item-padding-y"]) .pw-logocloud-preview.has-guides .pw-logocloud-pad,
.pw-block-live-preview.has-focus:not([data-focus="item-gap"]) .pw-logocloud-preview.is-flexible .pw-logocloud-item::before {
  display: none;
}
/* a value's row hovered (guides on): its area tinted in its colour */
/* media as a gallery: the sample photos; guides – the gaps between them
   tinted (the photos cover the rest), stronger while the gap's row is
   hovered; "Show all" as a pill */
.pw-gallery-preview.has-guides { background: color-mix(in srgb, var(--pwgf-gallery-gap, #f97316) 25%, transparent); }
.pw-gallery-preview.has-guides.is-hot { background: var(--pwgf-gallery-gap, #f97316); }
.pw-gallery-preview.has-guides[data-display="masonry"] { background: none; }
.pw-gallery-more { margin: 0; text-align: center; font-size: 0.75rem; }
.pw-gallery-more span { display: inline-block; padding: 0.35rem 0.9rem; border-radius: 999px; border: 1px solid color-mix(in srgb, currentColor 30%, transparent); }
.pw-logocloud-text-gap.is-hot::before { background: var(--pwgf-item-text-gap, transparent); }
.pw-logocloud-gap.is-column.is-hot,
.pw-steplist-step-gap.is-hot { background: var(--pwgf-item-gap, transparent); }
.pw-logocloud-gap.is-row.is-hot { background: var(--pwgf-item-row-gap, transparent); }
.pw-steplist-gap.is-hot { background: var(--pwgf-item-content-gap, transparent); }
/* the gap between the text and the items (logos, features, cards):
   lines and tint across the whole block (cut off at its edge), as the
   elements' space below */
.pw-logocloud-text-gap {
  position: relative;
}
/* the enlargement of the gap to the intro (the last element's own space
   below: its band in the elements tab) */
.pw-logocloud-text-gap::before {
  content: "";
  position: absolute;
  inset: 0 -100vw;
  box-sizing: border-box;
  border-block: 1px solid var(--pwg-item-text-gap, transparent);
  pointer-events: none;
}
/* flexible (the logos wrap freely): the gaps shown at each tile's outer
   edge – left and right cyan (between the logos), top and bottom orange
   (between the rows); square, also around a pill */
.pw-logocloud-preview.is-flexible.has-guides .pw-logocloud-item {
  position: relative;
}
.pw-logocloud-preview.is-flexible.has-guides .pw-logocloud-item::before {
  content: "";
  position: absolute;
  inset: 0;
  border-inline: 1px solid var(--pwg-item-gap, transparent);
  pointer-events: none;
}
/* the logo's area inside the padding: left and right magenta (horizontal
   padding) from top to bottom of the tile, top and bottom green (vertical
   padding) from side to side – cut off at the tile's box (a rectangle, so
   a round tile shows them over its whole height and width too) */
.pw-logocloud-preview.has-guides .pw-logocloud-item {
  clip-path: inset(0);
}
.pw-logocloud-preview.has-guides .pw-logocloud-pad::before,
.pw-logocloud-preview.has-guides .pw-logocloud-pad::after {
  content: "";
  position: absolute;
  box-sizing: border-box;
  pointer-events: none;
}
.pw-logocloud-preview.has-guides .pw-logocloud-pad::before {
  inset: -100vh 0;
  border-inline: 1px solid var(--pwg-item-padding, transparent);
}
.pw-logocloud-preview.has-guides .pw-logocloud-pad::after {
  inset: 0 -100vw;
  border-block: 1px solid var(--pwg-item-padding-y, transparent);
}
/* a padding's field with the cursor: only its own lines */
.pw-block-live-preview.has-focus[data-focus="item-padding"] .pw-logocloud-pad::after,
.pw-block-live-preview.has-focus[data-focus="item-padding-y"] .pw-logocloud-pad::before {
  display: none;
}
/* logocloud: a sample logo in its tile (as "contain" in the frontend) */
.pw-logocloud-item {
  display: flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
  color: var(--color-gray-400);
}
.pw-logocloud-item {
  position: relative;
}
.pw-logocloud-item svg {
  width: 100%;
  height: 100%;
}
/* square tiles: the logo fills the area inside the padding – WebKit
   (Safari, KirbyDesk) would size a tile by a logo of 100 % height, the
   tile then taller than wide */
.pw-logocloud-preview:not(.is-flexible) .pw-logocloud-item svg {
  position: absolute;
  inset: 0;
  /* (as wide or as high as fits inside the padding, centred) */
  margin: auto;
  width: auto;
  height: auto;
  max-width: calc(100% - 2 * var(--pw-logo-pad-x, 1.25rem));
  max-height: calc(100% - 2 * var(--pw-logo-pad-y, 1.25rem));
}
.pw-logocloud-pad,
.pw-logocloud-box {
  position: absolute;
  pointer-events: none;
}
.pw-logocloud-box {
  inset: 0;
}
/* flexible: the logo as wide as its height allows */
.pw-logocloud-preview.is-flexible .pw-logocloud-item svg {
  width: auto;
  max-width: 100%;
}
/* steplist: the connector line sits behind the numbers */
.pw-steplist-item {
  position: relative;
}
.pw-steplist-connector {
  position: absolute;
  opacity: 0.4;
}
.pw-steplist-content {
  flex: 1;
}
/* order of the toolbar: see Overview (variants left, guides right) */

/* stats: the icon's svg at its box's size */
.pw-stats-icon svg {
  width: 100%;
  height: 100%;
}
/* logocloud as a marquee: one running row, its edges soft as set */
.pw-logocloud-marquee {
  overflow: hidden;
}
.pw-logocloud-marquee.is-soft {
  -webkit-mask-image: linear-gradient(to right, transparent, #000 var(--pw-lc-edge, 5rem), #000 calc(100% - var(--pw-lc-edge, 5rem)), transparent);
  mask-image: linear-gradient(to right, transparent, #000 var(--pw-lc-edge, 5rem), #000 calc(100% - var(--pw-lc-edge, 5rem)), transparent);
}
.pw-logocloud-marquee-track {
  display: flex;
  align-items: center;
  width: max-content;
  animation: pw-logocloud-marquee 60s linear infinite;
}
.pw-logocloud-marquee:hover .pw-logocloud-marquee-track {
  animation-play-state: paused;
}
.pw-logocloud-marquee .pw-logocloud-item {
  display: grid;
  place-items: center;
  box-sizing: border-box;
}
.pw-logocloud-marquee .pw-logocloud-item svg {
  max-width: 100%;
  max-height: 100%;
}
@keyframes pw-logocloud-marquee {
  to { transform: translateX(-50%); }
}

/* the form: two columns, a full field over both; the narrower widths
   as set on tablet and desktop (as on the website from
   1024 px; twelve columns) */
.pw-cf-preview {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
}
/* a phone: the fields one below the other (as on the website below 768 px) */
.pw-cf-preview.is-narrow {
  grid-template-columns: minmax(0, 1fr);
}
.pw-cf-field {
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
  min-width: 0;
  grid-column: span 6;
}
.pw-cf-preview.is-wide .pw-cf-field[data-width="1/4"] { grid-column: span 3; }
.pw-cf-preview.is-wide .pw-cf-field[data-width="1/3"] { grid-column: span 4; }
.pw-cf-preview.is-wide .pw-cf-field[data-width="2/3"] { grid-column: span 8; }
.pw-cf-preview.is-wide .pw-cf-field[data-width="3/4"] { grid-column: span 9; }
.pw-cf-preview.is-narrow .pw-cf-field,
.pw-cf-field[data-width="full"],
.pw-cf-consent,
.pw-cf-submit {
  grid-column: 1 / -1;
}
.pw-cf-label {
  font-size: 0.875em;
  font-weight: 600;
}
.pw-cf-input {
  display: block;
  box-sizing: border-box;
  min-height: calc(1.5em + 2 * var(--pw-cf-pad, 0.75rem) + 2 * var(--pw-cf-border, 1px));
  line-height: 1.5;
}
.pw-cf-input.is-text {
  min-height: 7rem;
}
/* a dropdown (the Form Wizard's): room for its arrow on the right */
.pw-cf-input.is-select {
  position: relative;
  padding-right: 2.5em !important;
}
.pw-cf-chevron {
  position: absolute;
  top: 50%;
  right: 0.75em;
  width: 1em;
  height: 1em;
  transform: translateY(-50%);
}
/* errors shown: the note above all fields, an error below a field */
.pw-cf-message {
  grid-column: 1 / -1;
  padding: 0.75rem 1rem;
  font-size: 0.875em;
}
.pw-cf-error {
  font-size: 0.8125em;
}
.pw-cf-error.is-consent {
  flex-basis: 100%;
  margin-top: -0.3rem;
  padding-left: calc(1rem + 0.6rem);
}
/* a field's help below it: smaller, paler (its own colour as set) */
.pw-cf-help {
  font-size: 0.8125em;
  opacity: 0.75;
}
.pw-cf-help.is-own {
  opacity: 1;
}
/* a field's placeholder: paler, as the browser shows it */
.pw-cf-placeholder {
  display: block;
  opacity: 0.5;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pw-cf-input.is-text .pw-cf-placeholder {
  white-space: normal;
}
.pw-cf-placeholder.is-own {
  opacity: 1;
}
/* the Form Wizard's preview: a field to click (active), its sample text */
.pw-cf-preview .pw-cf-input,
.pw-cf-preview .pw-cf-check {
  transition: border-color 0.15s, box-shadow 0.15s;
}
.pw-cf-sample {
  display: block;
}
.pw-cf-consent {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  align-items: flex-start;
  font-size: 0.875em;
}
/* (its text beside the box, an error below both) */
.pw-cf-consent > span:not(.pw-cf-check):not(.pw-cf-error) {
  line-height: 1.5;
  flex: 1;
  min-width: 0;
}
.pw-cf-heading {
  grid-column: 1 / -1;
}
/* its text: as a help text (paler, unless a colour is set) */
.pw-cf-info-text {
  opacity: 0.75;
}
.pw-cf-info-text.is-own {
  opacity: 1;
}
.pw-cf-field.is-when {
  opacity: 0.55;
}
.pw-cf-options {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem 1.25rem;
  align-items: center;
  align-content: center;
  min-height: calc(1.5em + 2 * var(--pw-cf-pad, 0.75rem) + 2 * var(--pw-cf-border, 1px));
}
.pw-cf-options > span {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}
.pw-cf-check.is-round {
  border-radius: 50%;
}
.pw-cf-check {
  flex: none;
  display: inline-grid;
  place-content: center;
  box-sizing: border-box;
  width: 1.25em;
  height: 1.25em;
  margin-top: 0.075em;
  border: 1px solid;
  border-radius: var(--pw-cf-radius, 3px);
}
/* a consent's box: at the middle of its text's first line (1.5 high) */
.pw-cf-consent > .pw-cf-check {
  margin-top: 0.125em;
}
/* the tick (a dot in a round one): shown when ticked */
.pw-cf-check::before {
  content: "";
  width: 0.7em;
  height: 0.7em;
  background: var(--pw-cf-mark, currentColor);
  clip-path: polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%);
  transform: scale(0);
  transition: transform 0.12s ease;
}
.pw-cf-check.is-on::before {
  transform: scale(1);
}
.pw-cf-check.is-round::before {
  width: 0.55em;
  height: 0.55em;
  border-radius: 50%;
  clip-path: none;
}
</style>

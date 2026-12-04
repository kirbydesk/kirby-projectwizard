// The project values for the panel's block previews: loaded once per panel
// session (one request for all blocks of a page), shared by every preview,
// dropped when the Project Wizard saves (this tab and others).
import { injectFontFaces } from './fonts.js';
import { reactive } from 'vue';

// the size chosen above the blocks (null: by the browser window),
// remembered in the browser: the frontend's breakpoints, XS (below 640 px,
// no grid) as "default"
const DEVICE_KEY = 'pw-panel-device';
export const PANEL_SIZES = ['default', 'sm', 'md', 'lg', 'xl'];
const readDevice = () => {
  try {
    const d = window.localStorage.getItem(DEVICE_KEY);
    return PANEL_SIZES.includes(d) ? d : null;
  } catch (e) {
    return null;
  }
};

// the grid's lines over the previews (on/off), remembered in the browser
const GRID_KEY = 'pw-panel-grid';
const readGrid = () => {
  try {
    return window.localStorage.getItem(GRID_KEY) === '1';
  } catch (e) {
    return false;
  }
};

const state = reactive({ data: null, error: null, version: 0, device: readDevice(), windowDevice: null, gridLines: readGrid(), theme: null, designBp: null });

// the device of a block's design and the preview beside it (as on the
// wizard's block pages: the values' device icons switch the preview too)
export function setDesignBp(bp) {
  state.designBp = bp || null;
}

// the variant shown: a block's design (pw-block-design) and the preview
// beside it show the same one
export function setPreviewTheme(theme) {
  state.theme = theme || null;
}

export function setGridLines(on) {
  state.gridLines = !!on;
  try {
    if (state.gridLines) window.localStorage.setItem(GRID_KEY, '1');
    else window.localStorage.removeItem(GRID_KEY);
  } catch (e) { /* not remembered */ }
}

// the device by the browser window (frontend breakpoints: the grid from
// 640 px)
export function windowDevice() {
  const w = window.innerWidth;
  if (w >= 1280) return 'xl';
  if (w >= 1024) return 'lg';
  if (w >= 768) return 'md';
  if (w >= 640) return 'sm';
  return 'default';
}

// crossing a breakpoint while resizing the window: the window rules again
// (a device chosen by hand holds until then)
let lastWindowDevice = windowDevice();
state.windowDevice = lastWindowDevice;
window.addEventListener('resize', () => {
  const now = windowDevice();
  if (now === lastWindowDevice) return;
  lastWindowDevice = now;
  state.windowDevice = now;
  if (state.device) setPreviewDevice(null);
  markShownDevice();
});

// the devices from narrow to wide: one wider than the window cannot be shown
const RANK = { default: 0, sm: 1, md: 2, lg: 3, xl: 4 };
export function deviceFits(device) {
  return RANK[device] <= RANK[state.windowDevice || 'xl'];
}

// the device the previews show: the one chosen while it fits the window,
// else the window's
export function shownDevice() {
  return state.device && deviceFits(state.device) ? state.device : (state.windowDevice || 'xl');
}

// the device shown, on the page's root element (data-pw-device): the
// drawers mark the values of that device (columns, grid, logos per row)
export function markShownDevice() {
  try { document.documentElement.dataset.pwDevice = shownDevice(); } catch (e) { /* no document */ }
}

export function setPreviewDevice(device) {
  state.device = PANEL_SIZES.includes(device) ? device : null;
  markShownDevice();
  try {
    if (state.device) window.localStorage.setItem(DEVICE_KEY, state.device);
    else window.localStorage.removeItem(DEVICE_KEY);
  } catch (e) { /* not remembered */ }
}
let loading = null;

// (an empty object may come as [] from PHP)
const obj = (v) => (v && typeof v === 'object' && !Array.isArray(v) ? v : {});

export function previewState() {
  return state;
}

export function ensurePreviewData(api) {
  if (state.data || loading) return loading || Promise.resolve(state.data);
  loading = api.get('projectwizard/preview')
    .then((res) => {
      const blocks = {};
      for (const [type, b] of Object.entries(obj(res.blocks))) {
        blocks[type] = {
          config: b.config || { defaults: {} },
          overrides: obj(b.overrides),
          valueDefaults: obj(b.valueDefaults),
          valueOverrides: obj(b.valueOverrides),
        };
      }
      state.data = {
        variants: res.variants || [],
        global: { defaults: obj(res.global && res.global.defaults), overrides: obj(res.global && res.global.overrides) },
        elements: { defaults: obj(res.elements && res.elements.defaults), overrides: obj(res.elements && res.elements.overrides) },
        fontsizes: { defaults: obj(res.fontsizes && res.fontsizes.defaults), overrides: obj(res.fontsizes && res.fontsizes.overrides) },
        fonts: obj(res.fonts),
        blocks,
      };
      state.error = null;
      injectFontFaces(state.data.fonts);
      return state.data;
    })
    .catch((e) => {
      state.error = e && e.message ? e.message : String(e);
      return null;
    })
    .finally(() => {
      loading = null;
    });
  return loading;
}

// the saved values changed: previews load them again
export function invalidatePreviewData() {
  state.data = null;
  state.version++;
}

// tell the other tabs (the wizard saved)
let channel = null;
try {
  channel = new BroadcastChannel('pw-preview');
  channel.onmessage = (e) => {
    if (e.data === 'saved') invalidatePreviewData();
  };
} catch (e) { /* no BroadcastChannel */ }

export function announcePreviewSaved() {
  invalidatePreviewData();
  try { channel && channel.postMessage('saved'); } catch (e) { /* ignore */ }
}

markShownDevice();

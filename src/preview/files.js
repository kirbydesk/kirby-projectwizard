/* A block's files for the previews: Kirby 5 gives a files field's value as
   files (URL, link, thumbnail), Kirby 6 as IDs only – those loaded once
   (pagewizard/files) and kept here; until then (or missing) none */
import { reactive } from 'vue';

const cache = reactive({});
const waiting = new Set();
let queue = [];
let timer = null;

const load = async () => {
  const ids = queue;
  queue = [];
  let files = {};
  try {
    files = (await window.panel.api.get('pagewizard/files', { ids: ids.join(',') })) || {};
  } catch (e) { /* none */ }
  ids.forEach((id) => {
    cache[id] = files[id] || { missing: true };
    waiting.delete(id);
  });
};

// a file of a files field's value (a file or its ID)
export const pwFile = (file) => {
  if (!file) return null;
  if (typeof file === 'object') return file;
  const known = cache[file];
  if (known) return known.missing ? null : known;
  if (!waiting.has(file)) {
    waiting.add(file);
    queue.push(file);
    clearTimeout(timer);
    timer = setTimeout(load, 0);
  }
  return null;
};

// the files of a files field's value
export const pwFiles = (list) => (Array.isArray(list) ? list : []).map(pwFile).filter(Boolean);

// (the blocks' own previews too)
window.pwPanelFile = pwFile;
window.pwPanelFiles = pwFiles;

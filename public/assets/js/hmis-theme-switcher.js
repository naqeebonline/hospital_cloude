(function (window, document) {
  'use strict';

  var STORAGE_KEY = 'hmis_color_theme';
  var CUSTOM_KEY = 'hmis_custom_color';
  var DEFAULT_THEME = 'blue';
  var THEMES = [
    'blue', 'teal', 'emerald', 'indigo', 'slate',
    'crimson', 'orange', 'cyan', 'rose', 'olive', 'custom'
  ];

  function isValid(theme) {
    return THEMES.indexOf(theme) !== -1;
  }

  function clamp(n, min, max) {
    return Math.min(max, Math.max(min, n));
  }

  function hexToRgb(hex) {
    var h = String(hex || '').replace('#', '').trim();
    if (h.length === 3) {
      h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
    }
    if (!/^[0-9a-fA-F]{6}$/.test(h)) {
      return null;
    }
    return {
      r: parseInt(h.slice(0, 2), 16),
      g: parseInt(h.slice(2, 4), 16),
      b: parseInt(h.slice(4, 6), 16)
    };
  }

  function rgbToHex(r, g, b) {
    function to(v) {
      var s = clamp(Math.round(v), 0, 255).toString(16);
      return s.length === 1 ? '0' + s : s;
    }
    return '#' + to(r) + to(g) + to(b);
  }

  function mix(rgb, toward, amount) {
    return {
      r: rgb.r + (toward.r - rgb.r) * amount,
      g: rgb.g + (toward.g - rgb.g) * amount,
      b: rgb.b + (toward.b - rgb.b) * amount
    };
  }

  function clearCustomVars(root) {
    var keys = [
      '--hmis-ink', '--hmis-ink-soft', '--hmis-teal', '--hmis-teal-deep',
      '--hmis-mint', '--hmis-mint-soft', '--hmis-paper', '--hmis-line',
      '--hmis-muted', '--hmis-menu-bg', '--hmis-menu-bg-deep',
      '--hmis-menu-hover', '--hmis-menu-open', '--hmis-navbar-from',
      '--hmis-navbar-mid', '--hmis-navbar-to', '--hmis-primary-rgb',
      '--hmis-mint-rgb', '--bs-primary', '--bs-primary-rgb'
    ];
    for (var i = 0; i < keys.length; i++) {
      root.style.removeProperty(keys[i]);
    }
  }

  function applyCustomPalette(hex) {
    var rgb = hexToRgb(hex);
    if (!rgb) {
      return false;
    }
    var root = document.documentElement;
    var deep = mix(rgb, { r: 0, g: 0, b: 0 }, 0.22);
    var ink = mix(rgb, { r: 0, g: 0, b: 0 }, 0.55);
    var inkSoft = mix(rgb, { r: 0, g: 0, b: 0 }, 0.38);
    var mint = mix(rgb, { r: 255, g: 255, b: 255 }, 0.28);
    var mintSoft = mix(rgb, { r: 255, g: 255, b: 255 }, 0.55);
    var paper = mix(rgb, { r: 255, g: 255, b: 255 }, 0.94);

    root.setAttribute('data-hmis-theme', 'custom');
    root.style.setProperty('--hmis-teal', rgbToHex(rgb.r, rgb.g, rgb.b));
    root.style.setProperty('--hmis-teal-deep', rgbToHex(deep.r, deep.g, deep.b));
    root.style.setProperty('--hmis-ink', rgbToHex(ink.r, ink.g, ink.b));
    root.style.setProperty('--hmis-ink-soft', rgbToHex(inkSoft.r, inkSoft.g, inkSoft.b));
    root.style.setProperty('--hmis-mint', rgbToHex(mint.r, mint.g, mint.b));
    root.style.setProperty('--hmis-mint-soft', rgbToHex(mintSoft.r, mintSoft.g, mintSoft.b));
    root.style.setProperty('--hmis-paper', rgbToHex(paper.r, paper.g, paper.b));
    root.style.setProperty('--hmis-line', 'rgba(' + Math.round(ink.r) + ', ' + Math.round(ink.g) + ', ' + Math.round(ink.b) + ', 0.12)');
    root.style.setProperty('--hmis-muted', rgbToHex(mix(ink, { r: 120, g: 130, b: 140 }, 0.55).r, mix(ink, { r: 120, g: 130, b: 140 }, 0.55).g, mix(ink, { r: 120, g: 130, b: 140 }, 0.55).b));
    root.style.setProperty('--hmis-menu-bg', rgbToHex(inkSoft.r, inkSoft.g, inkSoft.b));
    root.style.setProperty('--hmis-menu-bg-deep', rgbToHex(ink.r, ink.g, ink.b));
    root.style.setProperty('--hmis-menu-hover', rgbToHex(mix(rgb, { r: 0, g: 0, b: 0 }, 0.12).r, mix(rgb, { r: 0, g: 0, b: 0 }, 0.12).g, mix(rgb, { r: 0, g: 0, b: 0 }, 0.12).b));
    root.style.setProperty('--hmis-menu-open', rgbToHex(deep.r, deep.g, deep.b));
    root.style.setProperty('--hmis-navbar-from', rgbToHex(ink.r, ink.g, ink.b));
    root.style.setProperty('--hmis-navbar-mid', rgbToHex(deep.r, deep.g, deep.b));
    root.style.setProperty('--hmis-navbar-to', rgbToHex(rgb.r, rgb.g, rgb.b));
    root.style.setProperty('--hmis-primary-rgb', Math.round(rgb.r) + ', ' + Math.round(rgb.g) + ', ' + Math.round(rgb.b));
    root.style.setProperty('--hmis-mint-rgb', Math.round(mint.r) + ', ' + Math.round(mint.g) + ', ' + Math.round(mint.b));
    root.style.setProperty('--bs-primary', rgbToHex(rgb.r, rgb.g, rgb.b));
    root.style.setProperty('--bs-primary-rgb', Math.round(rgb.r) + ', ' + Math.round(rgb.g) + ', ' + Math.round(rgb.b));

    try {
      localStorage.setItem(STORAGE_KEY, 'custom');
      localStorage.setItem(CUSTOM_KEY, rgbToHex(rgb.r, rgb.g, rgb.b));
    } catch (e) {}

    syncSwatches('custom');
    syncCustomInputs(rgbToHex(rgb.r, rgb.g, rgb.b));
    return true;
  }

  function getSavedTheme() {
    try {
      var saved = localStorage.getItem(STORAGE_KEY);
      return isValid(saved) ? saved : DEFAULT_THEME;
    } catch (e) {
      return DEFAULT_THEME;
    }
  }

  function getSavedCustom() {
    try {
      return localStorage.getItem(CUSTOM_KEY) || '#1f5daa';
    } catch (e) {
      return '#1f5daa';
    }
  }

  function applyTheme(theme) {
    if (theme === 'custom') {
      return applyCustomPalette(getSavedCustom());
    }
    if (!isValid(theme)) {
      theme = DEFAULT_THEME;
    }
    clearCustomVars(document.documentElement);
    document.documentElement.setAttribute('data-hmis-theme', theme);
    try {
      localStorage.setItem(STORAGE_KEY, theme);
    } catch (e) {}
    syncSwatches(theme);
    syncCustomInputs(getSavedCustom());
  }

  function syncSwatches(theme) {
    var nodes = document.querySelectorAll('[data-hmis-theme-swatch]');
    for (var i = 0; i < nodes.length; i++) {
      var btn = nodes[i];
      var value = btn.getAttribute('data-theme');
      var active = value === theme;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    }
  }

  function syncCustomInputs(hex) {
    var pickers = document.querySelectorAll('[data-hmis-color-picker]');
    for (var i = 0; i < pickers.length; i++) {
      pickers[i].value = hex;
    }
    var texts = document.querySelectorAll('[data-hmis-color-hex]');
    for (var j = 0; j < texts.length; j++) {
      texts[j].value = hex;
    }
  }

  function bindPickers() {
    document.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-hmis-theme-swatch]');
      if (!btn) {
        return;
      }
      event.preventDefault();
      applyTheme(btn.getAttribute('data-theme'));
    });

    document.addEventListener('input', function (event) {
      var el = event.target;
      if (el.matches('[data-hmis-color-picker]')) {
        applyCustomPalette(el.value);
      }
    });

    document.addEventListener('change', function (event) {
      var el = event.target;
      if (el.matches('[data-hmis-color-hex]')) {
        var val = el.value.trim();
        if (val.charAt(0) !== '#') {
          val = '#' + val;
        }
        if (hexToRgb(val)) {
          applyCustomPalette(val);
        }
      }
    });
  }

  // Apply ASAP to avoid flash of wrong color
  applyTheme(getSavedTheme());

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      syncSwatches(getSavedTheme());
      syncCustomInputs(getSavedCustom());
      bindPickers();
    });
  } else {
    syncSwatches(getSavedTheme());
    syncCustomInputs(getSavedCustom());
    bindPickers();
  }

  window.HmisTheme = {
    apply: applyTheme,
    applyCustom: applyCustomPalette,
    get: getSavedTheme,
    getCustom: getSavedCustom,
    themes: THEMES.slice()
  };
})(window, document);

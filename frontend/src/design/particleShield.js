// Three.js particle field for the home hero (UI Sinematik "Konstelasi"): scattered points drift like a busy
// marketplace, flee the pointer, and gather into a shield with a check mark as `progress` goes 0 → 1.
// The scene (particleScene.js) is imported lazily so only the home page pays for three.js. `deps` is swappable in tests (jsdom has no WebGL).

export function hasWebGL() {
  try {
    const c = document.createElement('canvas')
    return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')))
  } catch {
    return false
  }
}

const createShield = (canvas, opts) => import('./particleScene').then((m) => m.createShield(canvas, opts))

export const deps = { hasWebGL, createShield }

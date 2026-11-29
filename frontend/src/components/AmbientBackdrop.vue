<script setup>
// Slow teal/amber glows and a faint grid behind every public page (UI Sinematik). Decorative only.
// Two moving glows at most per view (UI/UX Pro Max: excessive motion); frozen under reduced motion via main.css.
</script>

<template>
  <div data-ambient aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
    <div class="glow glow-a" />
    <div class="glow glow-b" />
    <div class="grid-lines" />
  </div>
</template>

<style scoped>
.glow { position: absolute; border-radius: 9999px; filter: blur(90px); opacity: .5; will-change: transform; }
.glow-a { width: 620px; height: 520px; right: -160px; top: -180px; background: var(--primary); opacity: .22; animation: drift-a 22s ease-in-out infinite alternate; }
.glow-b { width: 520px; height: 420px; left: -200px; bottom: -160px; background: var(--accent); opacity: .1; animation: drift-b 26s ease-in-out infinite alternate; }
:global(:root:not(.dark)) .glow-a { opacity: .16; }
:global(:root:not(.dark)) .glow-b { opacity: .08; }
.grid-lines {
  position: absolute; inset: 0;
  background-image: linear-gradient(rgb(143 211 197 / .05) 1px, transparent 1px), linear-gradient(90deg, rgb(143 211 197 / .05) 1px, transparent 1px);
  background-size: 56px 56px;
  mask-image: radial-gradient(ellipse 70% 55% at 70% 0%, #000 10%, transparent 70%);
}
@keyframes drift-a { to { transform: translate(-120px, 90px) scale(1.15); } }
@keyframes drift-b { to { transform: translate(140px, -70px) scale(1.2); } }
</style>

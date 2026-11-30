// Three.js scene for ParticleShield, loaded lazily by particleShield.js. Named imports keep the chunk tree-shaken.
import {
  AdditiveBlending,
  BufferAttribute,
  BufferGeometry,
  CanvasTexture,
  Color,
  PerspectiveCamera,
  Plane,
  Points,
  PointsMaterial,
  Raycaster,
  Scene,
  Vector2,
  Vector3,
  WebGLRenderer,
} from 'three'

// Points inside a shield with the check mark cut out, sampled from a 2D canvas, centred on (0, 0).
function shieldPoints(step = 3) {
  const size = 200
  const c = document.createElement('canvas')
  c.width = c.height = size
  const g = c.getContext('2d')
  g.fillStyle = '#fff'
  g.beginPath()
  g.moveTo(100, 12)
  g.lineTo(172, 40)
  g.quadraticCurveTo(170, 140, 100, 190)
  g.quadraticCurveTo(30, 140, 28, 40)
  g.closePath()
  g.fill()
  g.globalCompositeOperation = 'destination-out'
  g.lineWidth = 18
  g.lineCap = g.lineJoin = 'round'
  g.beginPath()
  g.moveTo(66, 100)
  g.lineTo(92, 126)
  g.lineTo(138, 76)
  g.stroke()
  const data = g.getImageData(0, 0, size, size).data
  const pts = []
  for (let y = 0; y < size; y += step) for (let x = 0; x < size; x += step) if (data[(y * size + x) * 4 + 3] > 128) pts.push([(x - 100) / 30, -(y - 100) / 30])
  return pts
}

export function createShield(canvas, { count, offsetX = 2.6 }) {
  const renderer = new WebGLRenderer({ canvas, antialias: false, alpha: true, powerPreference: 'low-power' })
  const camera = new PerspectiveCamera(55, 1, 0.1, 100)
  camera.position.z = 9
  const scene = new Scene()

  const targets = shieldPoints()
  const pos = new Float32Array(count * 3)
  const from = new Float32Array(count * 3)
  const to = new Float32Array(count * 3)
  const col = new Float32Array(count * 3)
  const palette = [new Color('#5CC4B0'), new Color('#D8FFF6'), new Color('#F2A93B')]
  for (let i = 0; i < count; i++) {
    from.set([(Math.random() - 0.5) * 22, (Math.random() - 0.5) * 12, (Math.random() - 0.5) * 8], i * 3)
    const [tx, ty] = targets[i % targets.length]
    to.set([tx + offsetX + (Math.random() - 0.5) * 0.06, ty + (Math.random() - 0.5) * 0.06, (Math.random() - 0.5) * 0.4], i * 3)
    const c = palette[Math.random() < 0.08 ? 2 : Math.random() < 0.5 ? 0 : 1] // a few amber "red flags"
    col.set([c.r, c.g, c.b], i * 3)
  }
  pos.set(from)
  const geometry = new BufferGeometry()
  geometry.setAttribute('position', new BufferAttribute(pos, 3))
  geometry.setAttribute('color', new BufferAttribute(col, 3))

  const dot = document.createElement('canvas')
  dot.width = dot.height = 64
  const dg = dot.getContext('2d')
  const grad = dg.createRadialGradient(32, 32, 0, 32, 32, 32)
  grad.addColorStop(0, 'rgba(255,255,255,1)')
  grad.addColorStop(0.3, 'rgba(255,255,255,.6)')
  grad.addColorStop(1, 'rgba(255,255,255,0)')
  dg.fillStyle = grad
  dg.fillRect(0, 0, 64, 64)
  const texture = new CanvasTexture(dot)
  const material = new PointsMaterial({ size: 0.075, vertexColors: true, map: texture, transparent: true, depthWrite: false, blending: AdditiveBlending })
  const points = new Points(geometry, material)
  scene.add(points)

  let progress = 0
  let running = true
  let frame = 0
  const pointer = new Vector2(9, 9)
  const ray = new Raycaster()
  const plane = new Plane(new Vector3(0, 0, 1), 0)
  const hit = new Vector3(99, 99, 0)

  function resize() {
    const w = canvas.clientWidth
    const h = canvas.clientHeight
    if (!w || !h) return
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.25)) // full-screen canvas: fill rate matters more than crispness of glowing dots
    renderer.setSize(w, h, false)
    camera.aspect = w / h
    camera.updateProjectionMatrix()
  }
  const onMove = (e) => {
    const r = canvas.getBoundingClientRect()
    pointer.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1)
  }
  const onLeave = () => pointer.set(9, 9)
  window.addEventListener('resize', resize)
  window.addEventListener('pointermove', onMove, { passive: true })
  document.addEventListener('pointerleave', onLeave)
  resize()

  function tick(t) {
    frame = 0
    if (!running) return
    const time = t * 0.001
    const k = progress
    ray.setFromCamera(pointer, camera)
    if (!ray.ray.intersectPlane(plane, hit)) hit.set(99, 99, 0)
    for (let i = 0; i < count; i++) {
      const ix = i * 3
      let x = from[ix] + Math.sin(time * 0.3 + i) * 0.25
      let y = from[ix + 1] + Math.cos(time * 0.25 + i * 1.3) * 0.25
      let z = from[ix + 2]
      x += (to[ix] - x) * k
      y += (to[ix + 1] - y) * k
      z += (to[ix + 2] - z) * k
      const dx = x - hit.x
      const dy = y - hit.y
      const d2 = dx * dx + dy * dy
      if (d2 < 1.6) {
        const f = (1.6 - d2) * 0.9
        x += dx * f
        y += dy * f
      }
      pos[ix] += (x - pos[ix]) * 0.09
      pos[ix + 1] += (y - pos[ix + 1]) * 0.09
      pos[ix + 2] += (z - pos[ix + 2]) * 0.09
    }
    geometry.attributes.position.needsUpdate = true
    points.rotation.y = Math.sin(time * 0.2) * 0.15 * (1 - k)
    renderer.render(scene, camera)
    frame = requestAnimationFrame(tick)
  }
  frame = requestAnimationFrame(tick)

  return {
    setProgress(p) {
      progress = Math.max(0, Math.min(1, p))
    },
    // pause when off screen or in a hidden tab
    setRunning(on) {
      if (on === running) return
      running = on
      if (on && !frame) frame = requestAnimationFrame(tick)
    },
    dispose() {
      running = false
      cancelAnimationFrame(frame)
      window.removeEventListener('resize', resize)
      window.removeEventListener('pointermove', onMove)
      document.removeEventListener('pointerleave', onLeave)
      geometry.dispose()
      material.dispose()
      texture.dispose()
      renderer.dispose()
    },
  }
}


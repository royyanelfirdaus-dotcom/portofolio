/**
 * Hero 3D Scene - Three.js (ES Module via CDN)
 * Tema: Kecepatan (Pace), Elevasi Rute (Elevation Wave), & Ritme Olahraga
 * Palet: #E35252, #EC5F4A, #FB7B52, #FC9E42 di atas background terang & bersih.
 */

import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';

const PALETTE_HEX = [0xe35252, 0xec5f4a, 0xfb7b52, 0xfc9e42];

/**
 * Membuat tekstur lingkaran lembut untuk partikel agar tidak kotak.
 */
function createSoftCircleTexture() {
  const size = 64;
  const spriteCanvas = document.createElement('canvas');
  spriteCanvas.width = size;
  spriteCanvas.height = size;

  const ctx = spriteCanvas.getContext('2d');
  if (!ctx) return null;

  const half = size / 2;
  const gradient = ctx.createRadialGradient(half, half, 2, half, half, half);
  gradient.addColorStop(0, 'rgba(255, 255, 255, 1)');
  gradient.addColorStop(0.45, 'rgba(255, 255, 255, 0.85)');
  gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

  ctx.fillStyle = gradient;
  ctx.fillRect(0, 0, size, size);

  const texture = new THREE.CanvasTexture(spriteCanvas);
  texture.needsUpdate = true;
  return texture;
}

/**
 * Memberikan warna gradasi 4-stop (#E35252 -> #EC5F4A -> #FB7B52 -> #FC9E42)
 * pada setiap vertex geometri berdasarkan posisinya.
 */
function applyWarmVertexGradient(geometry) {
  const posAttr = geometry.attributes.position;
  const count = posAttr.count;
  const colors = new Float32Array(count * 3);
  const stops = PALETTE_HEX.map((hex) => new THREE.Color(hex));
  const tempColor = new THREE.Color();

  for (let i = 0; i < count; i++) {
    const x = posAttr.getX(i);
    const y = posAttr.getY(i);
    const t = THREE.MathUtils.clamp((x + y + 2.4) / 4.8, 0, 1);

    const scaled = t * (stops.length - 1);
    const idx = Math.min(Math.floor(scaled), stops.length - 2);
    const localT = scaled - idx;

    tempColor.copy(stops[idx]).lerp(stops[idx + 1], localT);
    colors[i * 3] = tempColor.r;
    colors[i * 3 + 1] = tempColor.g;
    colors[i * 3 + 2] = tempColor.b;
  }

  geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));
}

/**
 * Membuat lintasan cincin bergelombang untuk merepresentasikan elevasi rute (climbing/rolling hills).
 */
function createElevationRingGeometry(radius, amplitude, peaks, tubularSegments) {
  const points = [];
  const sampleCount = 72;

  for (let i = 0; i < sampleCount; i++) {
    const angle = (i / sampleCount) * Math.PI * 2;
    const elevation =
      Math.sin(angle * peaks) * amplitude +
      Math.cos(angle * (peaks - 1)) * (amplitude * 0.45);
    const r = radius + Math.cos(angle * 2) * 0.08;

    points.push(
      new THREE.Vector3(
        Math.cos(angle) * r,
        elevation,
        Math.sin(angle) * r
      )
    );
  }

  const curve = new THREE.CatmullRomCurve3(points, true);
  return new THREE.TubeGeometry(curve, tubularSegments, 0.026, 10, true);
}

function initHeroThreeScene() {
  const container = document.getElementById('hero-canvas-container');
  const canvas = document.getElementById('hero-three-canvas');
  if (!container || !canvas) return;

  const isMobile = window.matchMedia('(max-width: 767px)').matches;
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({
      canvas,
      alpha: true,
      antialias: !isMobile,
      powerPreference: 'high-performance',
    });
  } catch (err) {
    // Fallback diam-diam jika WebGL tidak tersedia di browser
    console.warn('[ThreeScene] WebGL tidak tersedia:', err);
    return;
  }

  const initialW = container.clientWidth || 420;
  const initialH = container.clientHeight || 380;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(42, initialW / initialH, 0.1, 100);
  camera.position.set(0, 0.1, isMobile ? 6.1 : 5.4);

  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.5 : 2));
  renderer.setSize(initialW, initialH, false);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.15;

  // Pencahayaan terang & hangat agar menyatu sempurna dengan latar putih bersih
  const hemiLight = new THREE.HemisphereLight(0xffffff, 0xffece3, 1.45);
  scene.add(hemiLight);

  const keyLight = new THREE.DirectionalLight(0xffffff, 1.35);
  keyLight.position.set(5, 6, 6);
  scene.add(keyLight);

  const warmRimLight = new THREE.DirectionalLight(0xfc9e42, 1.1);
  warmRimLight.position.set(-5, 3, 4);
  scene.add(warmRimLight);

  const coralFillLight = new THREE.DirectionalLight(0xe35252, 0.85);
  coralFillLight.position.set(3, -5, 3);
  scene.add(coralFillLight);

  // Grup utama untuk interaksi parallax yang mulus
  const sculptureGroup = new THREE.Group();
  scene.add(sculptureGroup);

  // 1. Torus Knot dinamis bergradasi hangat (simbol ritme & kecepatan berkesinambungan)
  const knotGeo = new THREE.TorusKnotGeometry(
    1.02,
    0.23,
    isMobile ? 96 : 160,
    isMobile ? 16 : 24,
    2,
    3
  );
  applyWarmVertexGradient(knotGeo);

  const knotMat = new THREE.MeshStandardMaterial({
    vertexColors: true,
    roughness: 0.24,
    metalness: 0.22,
  });
  const knotMesh = new THREE.Mesh(knotGeo, knotMat);
  sculptureGroup.add(knotMesh);

  // 2. Cincin lintasan aerodinamis (simbol roda roadbike & lintasan lari)
  const aeroRingGeo = new THREE.TorusGeometry(
    1.78,
    0.026,
    12,
    isMobile ? 64 : 110
  );
  const aeroRingMat = new THREE.MeshStandardMaterial({
    color: 0xfc9e42,
    roughness: 0.28,
    metalness: 0.35,
  });
  const aeroRing = new THREE.Mesh(aeroRingGeo, aeroRingMat);
  aeroRing.rotation.set(Math.PI / 2.8, Math.PI / 8, 0);
  sculptureGroup.add(aeroRing);

  // 3. Cincin gelombang elevasi rute (tanjakan & turunan)
  const elevationGeo = createElevationRingGeometry(
    2.02,
    0.22,
    4,
    isMobile ? 72 : 120
  );
  applyWarmVertexGradient(elevationGeo);
  const elevationMat = new THREE.MeshStandardMaterial({
    vertexColors: true,
    roughness: 0.3,
    metalness: 0.25,
  });
  const elevationRing = new THREE.Mesh(elevationGeo, elevationMat);
  elevationRing.rotation.set(-Math.PI / 6, 0, Math.PI / 10);
  sculptureGroup.add(elevationRing);

  // 4. Node pengukur ritme (orbiting speed markers)
  const paceNodes = [];
  const nodeGeo = new THREE.SphereGeometry(0.075, 16, 16);
  const nodeColors = [0xe35252, 0xfb7b52, 0xfc9e42];

  nodeColors.forEach((hex, idx) => {
    const mat = new THREE.MeshStandardMaterial({
      color: hex,
      emissive: hex,
      emissiveIntensity: 0.25,
      roughness: 0.2,
      metalness: 0.2,
    });
    const node = new THREE.Mesh(nodeGeo, mat);
    node.userData = {
      angleOffset: (idx * Math.PI * 2) / nodeColors.length,
      radius: 1.78,
      speed: 0.9 + idx * 0.15,
    };
    aeroRing.add(node);
    paceNodes.push(node);
  });

  // 5. Partikel halus melayang (energi & aliran udara)
  const particleCount = isMobile ? 65 : 135;
  const positions = new Float32Array(particleCount * 3);
  const particleColors = new Float32Array(particleCount * 3);
  const paletteColors = PALETTE_HEX.map((hex) => new THREE.Color(hex));

  for (let i = 0; i < particleCount; i++) {
    positions[i * 3] = (Math.random() - 0.5) * 6.4;
    positions[i * 3 + 1] = (Math.random() - 0.5) * 5.0;
    positions[i * 3 + 2] = (Math.random() - 0.5) * 3.8;

    const c = paletteColors[i % paletteColors.length];
    particleColors[i * 3] = c.r;
    particleColors[i * 3 + 1] = c.g;
    particleColors[i * 3 + 2] = c.b;
  }

  const particleGeo = new THREE.BufferGeometry();
  particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  particleGeo.setAttribute('color', new THREE.BufferAttribute(particleColors, 3));

  const circleSprite = createSoftCircleTexture();
  const particleMat = new THREE.PointsMaterial({
    size: isMobile ? 0.11 : 0.13,
    map: circleSprite,
    vertexColors: true,
    transparent: true,
    opacity: 0.78,
    alphaTest: 0.02,
    depthWrite: false,
  });

  const particles = new THREE.Points(particleGeo, particleMat);
  scene.add(particles);

  // Interaksi parallax mouse yang halus pada area Hero
  const pointer = { targetX: 0, targetY: 0, currentX: 0, currentY: 0 };
  const interactionTarget = container.closest('.hero') || container;

  const onPointerMove = (event) => {
    const rect = interactionTarget.getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    pointer.targetX = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
    pointer.targetY = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
  };

  const onPointerLeave = () => {
    pointer.targetX = 0;
    pointer.targetY = 0;
  };

  interactionTarget.addEventListener('pointermove', onPointerMove, { passive: true });
  interactionTarget.addEventListener('pointerleave', onPointerLeave, { passive: true });

  // Responsif saat container atau window berubah ukuran
  const updateSize = () => {
    const w = container.clientWidth;
    const h = container.clientHeight;
    if (!w || !h) return;
    const mobileNow = window.matchMedia('(max-width: 767px)').matches;
    camera.aspect = w / h;
    camera.position.z = mobileNow ? 6.1 : 5.4;
    camera.updateProjectionMatrix();
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobileNow ? 1.5 : 2));
    renderer.setSize(w, h, false);
  };

  let resizeObserver = null;
  if (typeof ResizeObserver !== 'undefined') {
    resizeObserver = new ResizeObserver(updateSize);
    resizeObserver.observe(container);
  }
  window.addEventListener('resize', updateSize, { passive: true });

  // Loop animasi dengan clock agar kecepatan konsisten di semua refresh rate
  const clock = new THREE.Clock();
  let animationFrameId = null;

  const renderFrame = () => {
    const elapsed = clock.getElapsedTime();

    // Easing parallax kursor
    pointer.currentX += (pointer.targetX - pointer.currentX) * 0.06;
    pointer.currentY += (pointer.targetY - pointer.currentY) * 0.06;

    if (!prefersReducedMotion) {
      // Rotasi otomatis halus
      knotMesh.rotation.y = elapsed * 0.42;
      knotMesh.rotation.x = Math.sin(elapsed * 0.35) * 0.22;

      aeroRing.rotation.z = -elapsed * 0.32;
      elevationRing.rotation.y = elapsed * 0.24;

      // Gerakan melayang ringan (breathing rhythm)
      sculptureGroup.position.y = Math.sin(elapsed * 1.1) * 0.08;

      // Gerak node kecepatan sepanjang cincin aero
      paceNodes.forEach((node) => {
        const theta = elapsed * node.userData.speed + node.userData.angleOffset;
        node.position.set(
          Math.cos(theta) * node.userData.radius,
          Math.sin(theta) * node.userData.radius,
          0
        );
      });

      particles.rotation.y = -elapsed * 0.06;
      particles.rotation.x = Math.sin(elapsed * 0.15) * 0.06;
    }

    // Parallax interaktif dari gerakan kursor
    sculptureGroup.rotation.y = pointer.currentX * 0.35;
    sculptureGroup.rotation.x = pointer.currentY * 0.25;
    camera.position.x = pointer.currentX * 0.22;
    camera.position.y = 0.1 - pointer.currentY * 0.16;
    camera.lookAt(0, 0, 0);

    renderer.render(scene, camera);
    animationFrameId = requestAnimationFrame(renderFrame);
  };

  const startLoop = () => {
    if (animationFrameId === null) {
      clock.start();
      animationFrameId = requestAnimationFrame(renderFrame);
    }
  };

  const stopLoop = () => {
    if (animationFrameId !== null) {
      cancelAnimationFrame(animationFrameId);
      animationFrameId = null;
    }
  };

  // Hemat baterai & CPU saat tab tidak aktif
  const onVisibilityChange = () => {
    if (document.hidden) {
      stopLoop();
    } else {
      startLoop();
    }
  };
  document.addEventListener('visibilitychange', onVisibilityChange);

  startLoop();

  window.addEventListener('beforeunload', () => {
    stopLoop();
    if (resizeObserver) resizeObserver.disconnect();
    document.removeEventListener('visibilitychange', onVisibilityChange);
    interactionTarget.removeEventListener('pointermove', onPointerMove);
    interactionTarget.removeEventListener('pointerleave', onPointerLeave);
    window.removeEventListener('resize', updateSize);

    knotGeo.dispose();
    knotMat.dispose();
    aeroRingGeo.dispose();
    aeroRingMat.dispose();
    elevationGeo.dispose();
    elevationMat.dispose();
    nodeGeo.dispose();
    particleGeo.dispose();
    particleMat.dispose();
    if (circleSprite) circleSprite.dispose();
    renderer.dispose();
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initHeroThreeScene);
} else {
  initHeroThreeScene();
}

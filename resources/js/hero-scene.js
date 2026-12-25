/**
 * Diorama 3D interaktif di hero beranda publik: RSU Sehat Bersama, Puskesmas Sukamaju, jalan dengan
 * ambulans, dan papan dasbor yang menerima "aliran data" dari kedua fasilitas (dari loket sampai laporan).
 *
 * - Seret untuk memutar (OrbitControls, tanpa zoom/geser agar tidak mengganggu scroll halaman).
 * - Arahkan ke gedung untuk menyorot, klik untuk membuka halaman unitnya.
 * - Layar sentuh/HP: versi ringan (tanpa bayangan, resolusi lebih rendah), tidak bisa diseret agar scroll
 *   halaman tetap lancar; ketuk gedung sekali untuk menyorot, ketuk lagi untuk membuka unitnya.
 * - Hormati prefers-reduced-motion: tanpa putar otomatis dan tanpa gerak kendaraan.
 * - Uji kelancaran: bila perangkat hanya mampu < 24 fps, options.onSlow() dipanggil (app.js lalu
 *   menggantinya dengan gambar ilustrasi).
 * - Berhenti menggambar saat hero tidak terlihat atau tab disembunyikan.
 * Warna dibaca dari token CSS (AGENT.md §8.1) dengan nilai cadangan.
 */
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

const css = getComputedStyle(document.documentElement);
const token = (name, fallback) => css.getPropertyValue(`--color-${name}`).trim() || fallback;

const C = {
    p900: token('primary-900', '#2b1760'),
    p800: token('primary-800', '#462494'),
    p700: token('primary-700', '#5a2fba'),
    primary: token('primary', '#6d3fd8'),
    p500: token('primary-500', '#8b5cf0'),
    p300: token('primary-300', '#b9a0f5'),
    p200: token('primary-200', '#d7c8fb'),
    p100: token('primary-100', '#ebe3fd'),
    p50: token('primary-50', '#f5f1fe'),
    line: token('line', '#e6e2ee'),
    road: token('zinc-300', '#d3cde0'),
    ink: token('ink', '#1b1726'),
    ink2: token('ink-2', '#3e3850'),
    teal: token('teal', '#0e8f8a'),
    tealBg: token('teal-bg', '#e2f5f4'),
    success: token('success', '#0f9f5f'),
    successBg: token('success-bg', '#e3f8ee'),
    warning: token('warning', '#f5a524'),
    warningBg: token('warning-bg', '#fff4de'),
    danger: token('danger', '#d92d20'),
    sky: token('sky', '#0b7bc4'),
    white: '#ffffff',
};

/** Tinggi permukaan alas (tempat gedung, pohon, dan orang berdiri). */
const GROUND = 0.03;

const materials = new Map();
function mat(color, options = {}) {
    const key = color + JSON.stringify(options);
    if (!materials.has(key)) {
        materials.set(key, new THREE.MeshStandardMaterial({ color, roughness: 0.82, metalness: 0, ...options }));
    }
    return materials.get(key);
}

function box(w, h, d, color, { radius = 0, options = {} } = {}) {
    const geometry = radius > 0 ? new RoundedBoxGeometry(w, h, d, 3, radius) : new THREE.BoxGeometry(w, h, d);
    const mesh = new THREE.Mesh(geometry, mat(color, options));
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
}

function at(mesh, x, y, z) {
    mesh.position.set(x, y, z);
    return mesh;
}

/** Tanda tambah (plus) di atas pelat; bukan lambang palang merah. */
function plusSign(plateColor, crossColor, size = 0.7) {
    const group = new THREE.Group();
    group.add(box(size, size, 0.08, plateColor, { radius: 0.04 }));
    const arm = size * 0.62;
    const thick = size * 0.2;
    group.add(at(box(arm, thick, 0.1, crossColor), 0, 0, 0.03));
    group.add(at(box(thick, arm, 0.1, crossColor), 0, 0, 0.03));
    return group;
}

function windowRow(group, { count, width, y, z, x0 = 0, gap, w = 0.36, h = 0.3, color, warm = [] }) {
    const start = x0 - ((count - 1) * gap) / 2;
    for (let i = 0; i < count; i++) {
        const lit = warm.includes(i);
        const pane = box(w, h, 0.05, lit ? C.warningBg : color, {
            options: lit ? { emissive: C.warning, emissiveIntensity: 0.18 } : {},
        });
        pane.castShadow = false;
        group.add(at(pane, start + i * gap, y, z));
    }
    return width;
}

function buildHospital() {
    const g = new THREE.Group();

    // Podium (lantai dasar: loket, poli, kasir) dengan pita ungu.
    g.add(at(box(5.2, 1.1, 3.3, C.p50, { radius: 0.08 }), 0, 0.55, 0));
    g.add(at(box(5.26, 0.14, 3.36, C.primary), 0, 1.12, 0));

    // Menara utama.
    g.add(at(box(3.3, 2.9, 2.4, C.white, { radius: 0.08 }), -0.55, 2.62, -0.25));
    g.add(at(box(3.36, 0.12, 2.46, C.p200), -0.55, 4.1, -0.25));

    // Sayap rawat inap.
    g.add(at(box(1.55, 2.0, 2.2, C.white, { radius: 0.08 }), 1.75, 2.15, -0.35));
    g.add(at(box(1.6, 0.1, 2.26, C.p200), 1.75, 3.18, -0.35));

    // Jendela menara (depan) dan sayap.
    for (let floor = 0; floor < 4; floor++) {
        windowRow(g, { count: 5, gap: 0.6, x0: -0.55, y: 1.55 + floor * 0.66, z: 0.97, color: C.p300, warm: floor === 1 ? [1] : floor === 3 ? [3] : [] });
    }
    for (let floor = 0; floor < 3; floor++) {
        windowRow(g, { count: 2, gap: 0.6, x0: 1.75, y: 1.6 + floor * 0.55, z: 0.77, color: C.p300, warm: floor === 0 ? [0] : [] });
    }
    // Jendela podium.
    windowRow(g, { count: 3, gap: 0.62, x0: -1.75, y: 0.62, z: 1.67, w: 0.46, h: 0.42, color: C.p200 });
    windowRow(g, { count: 2, gap: 0.62, x0: 1.6, y: 0.62, z: 1.67, w: 0.46, h: 0.42, color: C.p200 });

    // Pintu kaca + kanopi lobi.
    g.add(at(box(1.0, 0.75, 0.06, C.p200, { options: { emissive: C.p300, emissiveIntensity: 0.15 } }), 0.15, 0.42, 1.67));
    g.add(at(box(1.9, 0.1, 1.0, C.primary, { radius: 0.03 }), 0.15, 1.0, 2.1));
    for (const x of [-0.65, 0.95]) {
        g.add(at(new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.05, 0.95, 10), mat(C.p200)), x, 0.5, 2.5));
    }

    // Papan tanda RS di menara.
    const sign = plusSign(C.white, C.primary, 0.72);
    sign.position.set(-0.55, 3.75, 0.98);
    g.add(sign);

    // Helipad di atap.
    const pad = new THREE.Mesh(new THREE.CylinderGeometry(0.85, 0.85, 0.06, 40), mat(C.p800));
    pad.position.set(-0.55, 4.2, -0.25);
    pad.receiveShadow = true;
    g.add(pad);
    const hColor = C.white;
    g.add(at(box(0.09, 0.02, 0.62, hColor), -0.75, 4.24, -0.25));
    g.add(at(box(0.09, 0.02, 0.62, hColor), -0.35, 4.24, -0.25));
    g.add(at(box(0.4, 0.02, 0.09, hColor), -0.55, 4.24, -0.25));

    g.userData = { key: 'rs', anchor: new THREE.Vector3(-0.55, 4.9, -0.25), dataOut: new THREE.Vector3(-0.55, 4.3, -0.25) };
    return g;
}

function buildPuskesmas() {
    const g = new THREE.Group();
    g.add(at(box(2.9, 1.15, 1.9, C.white, { radius: 0.06 }), 0, 0.58, 0));

    // Atap pelana (prisma segitiga).
    const shape = new THREE.Shape();
    shape.moveTo(-1.65, 0);
    shape.lineTo(1.65, 0);
    shape.lineTo(0, 0.85);
    shape.closePath();
    const roof = new THREE.Mesh(new THREE.ExtrudeGeometry(shape, { depth: 2.2, bevelEnabled: false }), mat(C.teal));
    roof.position.set(0, 1.15, -1.1);
    roof.castShadow = true;
    g.add(roof);

    // Teras, pintu, jendela.
    g.add(at(box(1.2, 0.08, 0.7, C.tealBg), 0, 0.04, 1.25));
    g.add(at(box(0.55, 0.8, 0.06, C.teal), 0, 0.42, 0.97));
    windowRow(g, { count: 2, gap: 0.55, x0: -0.95, y: 0.66, z: 0.97, w: 0.38, h: 0.34, color: C.tealBg });
    windowRow(g, { count: 2, gap: 0.55, x0: 0.95, y: 0.66, z: 0.97, w: 0.38, h: 0.34, color: C.tealBg, warm: [1] });

    const sign = plusSign(C.white, C.success, 0.5);
    sign.position.set(0, 1.55, 0.95);
    g.add(sign);

    g.userData = { key: 'pkm', anchor: new THREE.Vector3(0, 2.6, 0), dataOut: new THREE.Vector3(0, 2.05, 0) };
    return g;
}

function buildDashboard() {
    const g = new THREE.Group();
    g.add(box(2.5, 1.55, 0.12, C.p900, { radius: 0.06 }));
    g.add(at(box(2.28, 1.33, 0.02, C.p800), 0, 0, 0.065));
    const bars = [];
    const colors = [C.p300, C.warning, C.p300, C.teal, C.p500];
    colors.forEach((color, i) => {
        const bar = box(0.26, 1, 0.03, color, { options: { emissive: color, emissiveIntensity: 0.25 } });
        bar.castShadow = false;
        bar.position.set(-0.8 + i * 0.4, -0.5, 0.09);
        bar.userData.base = [0.45, 0.75, 0.55, 0.95, 0.7][i];
        bars.push(bar);
        g.add(bar);
    });
    // Tiang.
    const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.05, 1.2, 10), mat(C.p200));
    pole.position.set(0, -1.35, -0.02);
    g.add(pole);
    g.userData = { key: 'dash', bars, anchor: new THREE.Vector3(0, 1.15, 0), dataIn: new THREE.Vector3(0, 0, 0.1) };
    return g;
}

function buildAmbulance() {
    const g = new THREE.Group();
    g.add(at(box(0.95, 0.48, 0.5, C.white, { radius: 0.06 }), -0.05, 0.36, 0));
    g.add(at(box(0.35, 0.36, 0.48, C.white, { radius: 0.05 }), 0.55, 0.3, 0));
    g.add(at(box(0.3, 0.2, 0.5, C.p200), 0.6, 0.38, 0));
    g.add(at(box(0.97, 0.08, 0.52, C.primary), -0.05, 0.34, 0));
    const light = box(0.16, 0.07, 0.24, C.danger, { options: { emissive: C.danger, emissiveIntensity: 0.6 } });
    light.position.set(0.1, 0.64, 0);
    g.add(light);
    const wheelGeo = new THREE.CylinderGeometry(0.11, 0.11, 0.08, 14);
    for (const [x, z] of [[-0.35, 0.25], [-0.35, -0.25], [0.45, 0.25], [0.45, -0.25]]) {
        const wheel = new THREE.Mesh(wheelGeo, mat(C.ink));
        wheel.rotation.x = Math.PI / 2;
        wheel.position.set(x, 0.11, z);
        g.add(wheel);
    }
    g.userData.light = light;
    return g;
}

function buildCar(color) {
    const g = new THREE.Group();
    g.add(at(box(0.75, 0.24, 0.42, color, { radius: 0.05 }), 0, 0.22, 0));
    g.add(at(box(0.42, 0.2, 0.38, C.p100, { radius: 0.05 }), -0.04, 0.42, 0));
    const wheelGeo = new THREE.CylinderGeometry(0.09, 0.09, 0.06, 12);
    for (const [x, z] of [[-0.24, 0.21], [-0.24, -0.21], [0.24, 0.21], [0.24, -0.21]]) {
        const wheel = new THREE.Mesh(wheelGeo, mat(C.ink));
        wheel.rotation.x = Math.PI / 2;
        wheel.position.set(x, 0.09, z);
        g.add(wheel);
    }
    return g;
}

function buildPerson(color) {
    const g = new THREE.Group();
    const body = new THREE.Mesh(new THREE.CapsuleGeometry(0.085, 0.16, 4, 8), mat(color));
    body.position.y = 0.2;
    body.castShadow = true;
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.075, 12, 10), mat(C.p100));
    head.position.y = 0.42;
    head.castShadow = true;
    g.add(body, head);
    return g;
}

function buildTree(color, scale = 1) {
    const g = new THREE.Group();
    const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.07, 0.4, 6), mat(C.ink2));
    trunk.position.y = 0.2;
    trunk.castShadow = true;
    const crown = new THREE.Mesh(new THREE.IcosahedronGeometry(0.38, 0), mat(color, { flatShading: true }));
    crown.position.y = 0.66;
    crown.castShadow = true;
    g.add(trunk, crown);
    g.scale.setScalar(scale);
    g.userData.crown = crown;
    return g;
}

function buildCloud() {
    const g = new THREE.Group();
    const material = new THREE.MeshStandardMaterial({ color: C.white, roughness: 1, transparent: true, opacity: 0.92 });
    [[0, 0, 0, 0.45], [0.45, 0.05, 0.05, 0.36], [-0.45, -0.02, 0, 0.32], [0.15, 0.25, 0, 0.3]].forEach(([x, y, z, r]) => {
        const puff = new THREE.Mesh(new THREE.SphereGeometry(r, 14, 12), material);
        puff.position.set(x, y, z);
        g.add(puff);
    });
    return g;
}

/** Garis tengah jalan: persegi panjang bersudut bulat, dipakai untuk jalan, marka, dan lintasan kendaraan. */
function roadShape(halfW, halfD, r) {
    const s = new THREE.Shape();
    s.moveTo(-halfW + r, -halfD);
    s.lineTo(halfW - r, -halfD);
    s.absarc(halfW - r, -halfD + r, r, -Math.PI / 2, 0, false);
    s.lineTo(halfW, halfD - r);
    s.absarc(halfW - r, halfD - r, r, 0, Math.PI / 2, false);
    s.lineTo(-halfW + r, halfD);
    s.absarc(-halfW + r, halfD - r, r, Math.PI / 2, Math.PI, false);
    s.lineTo(-halfW, -halfD + r);
    s.absarc(-halfW + r, -halfD + r, r, Math.PI, Math.PI * 1.5, false);
    return s;
}

export function mountHeroScene(stage, { onSlow } = {}) {
    const canvasHost = stage.querySelector('[data-scene-canvas]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const lite = !finePointer || window.innerWidth < 768;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    } catch {
        return null;
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lite ? 1.5 : 1.75));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.shadowMap.enabled = !lite;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.domElement.setAttribute('aria-hidden', 'true');
    canvasHost.appendChild(renderer.domElement);

    const scene = new THREE.Scene();

    // Kamera ortografis agar tampak seperti ilustrasi isometrik.
    const VIEW = 12.5;
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 200);
    const target = new THREE.Vector3(0.3, 1.1, 0);
    const HOME_AZIMUTH = THREE.MathUtils.degToRad(38);
    const HOME_POLAR = THREE.MathUtils.degToRad(57);
    camera.position.copy(target).add(new THREE.Vector3().setFromSphericalCoords(40, HOME_POLAR, HOME_AZIMUTH));
    camera.lookAt(target);

    // Cahaya lembut bernuansa ungu.
    scene.add(new THREE.HemisphereLight(C.white, C.p300, 1.9));
    const sun = new THREE.DirectionalLight(C.white, 2.3);
    sun.position.set(9, 16, 8);
    sun.castShadow = !lite;
    sun.shadow.mapSize.set(1024, 1024);
    Object.assign(sun.shadow.camera, { left: -11, right: 11, top: 11, bottom: -11, near: 1, far: 50 });
    sun.shadow.bias = -0.0008;
    sun.shadow.normalBias = 0.02;
    scene.add(sun);

    const world = new THREE.Group();
    scene.add(world);

    // Alas diorama berlapis.
    const base = box(14.6, 0.5, 10.6, C.p300, { radius: 0.35 });
    base.position.y = -0.55;
    world.add(base);
    const ground = box(14, 0.5, 10, C.white, { radius: 0.3 });
    ground.position.y = -0.22;
    world.add(ground);

    // Rumput.
    [[-4.2, -2.4, 4.6, 3.4], [3.5, -2.2, 5.2, 3.2], [-4.4, 2.6, 4, 1.4], [4.8, 2.4, 3.4, 1.6]].forEach(([x, z, w, d]) => {
        const grass = box(w, 0.06, d, C.successBg, { radius: 0.03 });
        grass.position.set(x, 0.06, z);
        grass.castShadow = false;
        world.add(grass);
    });

    // Jalan melingkar (cincin) + marka putus-putus.
    const HALF_W = 5.9;
    const HALF_D = 3.9;
    const R = 1.6;
    const ROAD = 0.95;
    const outer = roadShape(HALF_W + ROAD / 2, HALF_D + ROAD / 2, R + ROAD / 2);
    outer.holes.push(roadShape(HALF_W - ROAD / 2, HALF_D - ROAD / 2, R - ROAD / 2));
    const road = new THREE.Mesh(new THREE.ExtrudeGeometry(outer, { depth: 0.06, bevelEnabled: false, curveSegments: 18 }), mat(C.road));
    road.rotation.x = -Math.PI / 2;
    road.position.y = 0.04;
    road.receiveShadow = true;
    world.add(road);

    const centerPoints = roadShape(HALF_W, HALF_D, R).getSpacedPoints(240).map((p) => new THREE.Vector3(p.x, 0.105, -p.y));
    const path = new THREE.CatmullRomCurve3(centerPoints.slice(0, -1), true);
    for (let i = 0; i < 64; i++) {
        const t = i / 64;
        const point = path.getPointAt(t);
        const tangent = path.getTangentAt(t);
        const dash = box(0.26, 0.012, 0.05, C.white);
        dash.castShadow = false;
        dash.position.copy(point);
        dash.rotation.y = Math.atan2(-tangent.z, tangent.x);
        world.add(dash);
    }

    // Parkir depan RS.
    for (let i = 0; i < 4; i++) {
        const line = box(0.05, 0.012, 0.7, C.p200);
        line.castShadow = false;
        line.position.set(-4.4 + i * 0.7, GROUND + 0.006, 2.35);
        world.add(line);
    }
    const parked = buildCar(C.sky);
    parked.position.set(-4.05, GROUND, 2.35);
    parked.rotation.y = Math.PI / 2;
    world.add(parked);

    // Gedung.
    const hospital = buildHospital();
    hospital.position.set(-1.7, GROUND, -0.55);
    world.add(hospital);

    const puskesmas = buildPuskesmas();
    puskesmas.position.set(3.45, GROUND, 0.75);
    world.add(puskesmas);

    const dashboard = buildDashboard();
    dashboard.position.set(3.2, 3.2, -1.9);
    dashboard.rotation.y = -0.35;
    world.add(dashboard);

    // Pohon di luar jalan.
    const trees = [];
    [[-6.4, -4.3, C.success, 1], [-5.4, -4.6, C.teal, 0.8], [6.4, -4.3, C.success, 1.1], [5.5, -4.6, C.teal, 0.75],
        [-6.5, 4.4, C.teal, 0.9], [6.4, 4.35, C.success, 1], [0.4, 4.6, C.success, 0.7], [-1.6, 4.6, C.teal, 0.85],
        [2.2, 4.55, C.teal, 0.8], [-6.6, 0.2, C.success, 0.85], [6.6, 0.4, C.teal, 0.9], [1.9, -1.9, C.success, 0.7], [5.0, -1.6, C.teal, 0.65]]
        .forEach(([x, z, color, s]) => {
            const tree = buildTree(color, s);
            tree.position.set(x, GROUND, z);
            tree.userData.phase = Math.random() * Math.PI * 2;
            world.add(tree);
            trees.push(tree);
        });

    // Kendaraan berkeliling.
    const ambulance = buildAmbulance();
    world.add(ambulance);
    const car = buildCar(C.warning);
    world.add(car);
    const vehicles = [
        { mesh: ambulance, t: 0.08, speed: 0.022, lane: -0.22 },
        { mesh: car, t: 0.58, speed: 0.017, lane: -0.22 },
    ];

    // Orang berjalan bolak-balik.
    const people = [
        { color: C.primary, from: [-2.4, 2.75], to: [-0.5, 2.75] },
        { color: C.teal, from: [-1.0, 3.05], to: [-2.9, 3.05] },
        { color: C.warning, from: [2.9, 2.3], to: [4.2, 2.3] },
        { color: C.p500, from: [3.9, 2.6], to: [2.6, 2.0] },
    ].map((def, i) => {
        const mesh = buildPerson(def.color);
        world.add(mesh);
        return { ...def, mesh, phase: i * 1.7, speed: 0.22 + i * 0.03 };
    });

    // Awan.
    const clouds = [buildCloud(), buildCloud()];
    clouds[0].position.set(-4.5, 5.6, -3.5);
    clouds[1].position.set(4.8, 6.3, 2.8);
    clouds[1].scale.setScalar(0.8);
    clouds.forEach((c) => world.add(c));

    // Aliran data: busur dari atap RS & Puskesmas ke papan dasbor, dengan butir cahaya.
    world.updateMatrixWorld(true);
    const flows = [hospital, puskesmas].map((building, i) => {
        const start = building.localToWorld(building.userData.dataOut.clone());
        const end = dashboard.localToWorld(dashboard.userData.dataIn.clone());
        const mid = start.clone().lerp(end, 0.5).add(new THREE.Vector3(0, 1.8 + i * 0.3, 0));
        const curve = new THREE.QuadraticBezierCurve3(start, mid, end);
        const line = new THREE.Line(
            new THREE.BufferGeometry().setFromPoints(curve.getPoints(48)),
            new THREE.LineDashedMaterial({ color: i === 0 ? C.p300 : C.teal, dashSize: 0.18, gapSize: 0.14, transparent: true, opacity: 0.85 }),
        );
        line.computeLineDistances();
        world.add(line);
        const dots = [0, 0.33, 0.66].map((offset) => {
            const dot = new THREE.Mesh(
                new THREE.SphereGeometry(0.07, 10, 8),
                new THREE.MeshBasicMaterial({ color: i === 0 ? C.warning : C.white }),
            );
            world.add(dot);
            return { dot, offset };
        });
        return { curve, dots };
    });

    // Gedung yang bisa disorot/diklik.
    const interactive = [hospital, puskesmas, dashboard];
    interactive.forEach((group) => {
        group.userData.baseY = group.position.y;
        group.userData.lift = 0;
    });

    // Label HTML yang mengikuti posisi gedung.
    const labels = new Map([...stage.querySelectorAll('[data-scene-label]')].map((el) => [el.dataset.sceneLabel, el]));
    let hovered = null;
    const setHovered = (key) => {
        if (hovered === key) return;
        hovered = key;
        labels.forEach((el, k) => el.classList.toggle('is-active', k === key));
        renderer.domElement.style.cursor = key ? 'pointer' : '';
        requestRender();
    };
    labels.forEach((el, key) => {
        el.addEventListener('mouseenter', () => setHovered(key));
        el.addEventListener('mouseleave', () => setHovered(null));
        el.addEventListener('focus', () => setHovered(key));
        el.addEventListener('blur', () => setHovered(null));
    });

    // Kontrol putar.
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.target.copy(target);
    controls.enableZoom = false;
    controls.enablePan = false;
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.rotateSpeed = 0.55;
    controls.minPolarAngle = THREE.MathUtils.degToRad(36);
    controls.maxPolarAngle = THREE.MathUtils.degToRad(68);
    controls.enabled = finePointer;
    // OrbitControls memasang touch-action: none; di layar sentuh kembalikan agar halaman tetap bisa di-scroll.
    renderer.domElement.style.touchAction = finePointer ? 'none' : 'pan-y pinch-zoom';
    // Putaran dibatasi ke sisi depan agar fasad gedung dan label selalu terbaca.
    controls.minAzimuthAngle = THREE.MathUtils.degToRad(-25);
    controls.maxAzimuthAngle = THREE.MathUtils.degToRad(100);

    // Saat diam, kamera berayun pelan di sekitar sudut depan; setelah diputar pengguna, kembali perlahan.
    let dragging = false;
    let idleSince = performance.now() - 2500;
    let swayTime = 0;
    const offset = new THREE.Vector3();
    const spherical = new THREE.Spherical();
    controls.addEventListener('start', () => {
        dragging = true;
        stage.classList.add('is-touched');
    });
    controls.addEventListener('end', () => {
        dragging = false;
        idleSince = performance.now();
    });
    const sway = (dt) => {
        if (reduceMotion || dragging || performance.now() - idleSince < 3500) return;
        swayTime += dt;
        offset.copy(camera.position).sub(controls.target);
        spherical.setFromVector3(offset);
        const goalTheta = HOME_AZIMUTH + Math.sin(swayTime * 0.22) * THREE.MathUtils.degToRad(22);
        const goalPhi = HOME_POLAR + Math.sin(swayTime * 0.15) * THREE.MathUtils.degToRad(3);
        const k = Math.min(1, dt * 0.9);
        spherical.theta += (goalTheta - spherical.theta) * k;
        spherical.phi += (goalPhi - spherical.phi) * k;
        camera.position.copy(controls.target).add(offset.setFromSpherical(spherical));
    };
    controls.addEventListener('change', () => requestRender());

    // Sorot & klik.
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let downAt = null;
    const pick = (event) => {
        const rect = renderer.domElement.getBoundingClientRect();
        pointer.set(((event.clientX - rect.left) / rect.width) * 2 - 1, -((event.clientY - rect.top) / rect.height) * 2 + 1);
        raycaster.setFromCamera(pointer, camera);
        const hit = raycaster.intersectObjects(interactive, true)[0];
        if (!hit) return null;
        let node = hit.object;
        while (node && !interactive.includes(node)) node = node.parent;
        return node?.userData.key ?? null;
    };
    const onMove = (event) => {
        if (event.buttons) return;
        setHovered(pick(event));
    };
    const onDown = (event) => (downAt = [event.clientX, event.clientY]);
    const onUp = (event) => {
        if (!downAt) return;
        const moved = Math.hypot(event.clientX - downAt[0], event.clientY - downAt[1]);
        downAt = null;
        if (moved > 6) return;
        const key = pick(event);
        // Layar sentuh: ketukan pertama menyorot gedung + keterangannya, ketukan kedua membuka unitnya.
        if (event.pointerType !== 'mouse' && key !== hovered) {
            setHovered(key);
            stage.classList.add('is-touched');
            return;
        }
        const href = key && labels.get(key)?.getAttribute('href');
        if (!href) return;
        if (window.Livewire?.navigate) window.Livewire.navigate(href);
        else window.location.href = href;
    };
    const onLeave = () => setHovered(null);
    renderer.domElement.addEventListener('pointerdown', onDown);
    renderer.domElement.addEventListener('pointerup', onUp);
    renderer.domElement.addEventListener('pointercancel', () => (downAt = null));
    if (finePointer) {
        renderer.domElement.addEventListener('pointermove', onMove);
        renderer.domElement.addEventListener('pointerleave', onLeave);
    }

    // Ukuran mengikuti wadah.
    const resize = () => {
        const { clientWidth: w, clientHeight: h } = canvasHost;
        if (!w || !h) return;
        const aspect = w / h;
        const view = aspect < 1.05 ? VIEW * (1.05 / aspect) * 0.92 : VIEW;
        Object.assign(camera, { left: (-view * aspect) / 2, right: (view * aspect) / 2, top: view / 2, bottom: -view / 2 });
        camera.updateProjectionMatrix();
        renderer.setSize(w, h, false);
        requestRender();
    };
    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(canvasHost);

    // Posisi label di layar.
    const projected = new THREE.Vector3();
    const placeLabels = () => {
        const { clientWidth: w, clientHeight: h } = canvasHost;
        interactive.forEach((group) => {
            const el = labels.get(group.userData.key);
            if (!el) return;
            projected.copy(group.userData.anchor);
            group.localToWorld(projected);
            projected.project(camera);
            const x = (projected.x * 0.5 + 0.5) * w;
            const y = (-projected.y * 0.5 + 0.5) * h;
            el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) translate(-50%, -100%)`;
        });
    };

    // Animasi.
    const clock = new THREE.Clock();
    let elapsed = 0;
    let frame = null;
    let visible = true;
    let needsRender = true;
    let destroyed = false;
    const animated = !reduceMotion;

    // Uji kelancaran: lewati frame awal (kompilasi shader), lalu ukur ±1,6 detik selama animasi berjalan.
    // Di bawah 24 fps perangkat dianggap belum kuat merender 3D dengan nyaman.
    const perf = { warmup: 12, frames: 0, time: 0, done: !animated || typeof onSlow !== 'function' };
    function measure(rawDt) {
        if (perf.done) return;
        if (perf.warmup > 0) {
            perf.warmup--;
            return;
        }
        perf.frames++;
        perf.time += rawDt;
        if (perf.time < 1.6) return;
        perf.done = true;
        const fps = perf.frames / perf.time;
        if (fps < 24) setTimeout(() => onSlow(fps), 0);
    }

    function requestRender() {
        if (destroyed) return;
        needsRender = true;
        if (!frame && visible) frame = requestAnimationFrame(tick);
    }

    function update(dt) {
        elapsed += dt;

        vehicles.forEach((v) => {
            v.t = (v.t + v.speed * dt) % 1;
            const p = path.getPointAt(v.t);
            const tangent = path.getTangentAt(v.t);
            const side = new THREE.Vector3(-tangent.z, 0, tangent.x).multiplyScalar(v.lane);
            v.mesh.position.set(p.x + side.x, 0.1, p.z + side.z);
            v.mesh.rotation.y = Math.atan2(-tangent.z, tangent.x);
        });
        ambulance.userData.light.material.emissiveIntensity = 0.35 + 0.35 * (Math.sin(elapsed * 3) > 0 ? 1 : 0);

        people.forEach((person) => {
            const k = (Math.sin(elapsed * person.speed * 2 + person.phase) + 1) / 2;
            const dir = Math.cos(elapsed * person.speed * 2 + person.phase) >= 0 ? 1 : -1;
            const [x1, z1] = person.from;
            const [x2, z2] = person.to;
            person.mesh.position.set(x1 + (x2 - x1) * k, GROUND + Math.abs(Math.sin(elapsed * 6 + person.phase)) * 0.03, z1 + (z2 - z1) * k);
            person.mesh.rotation.y = Math.atan2(-(z2 - z1) * dir, (x2 - x1) * dir);
        });

        trees.forEach((tree) => {
            tree.userData.crown.rotation.z = Math.sin(elapsed * 0.9 + tree.userData.phase) * 0.05;
        });
        clouds.forEach((cloud, i) => {
            cloud.position.x += dt * (i === 0 ? 0.12 : -0.09);
            if (cloud.position.x > 8) cloud.position.x = -8;
            if (cloud.position.x < -8) cloud.position.x = 8;
        });

        dashboard.position.y = 3.2 + Math.sin(elapsed * 1.1) * 0.08;
        dashboard.userData.bars.forEach((bar, i) => {
            const height = bar.userData.base + Math.sin(elapsed * 0.9 + i) * 0.12;
            bar.scale.y = height;
            bar.position.y = -0.55 + height / 2;
        });

        flows.forEach(({ curve, dots }) => {
            dots.forEach(({ dot, offset }) => {
                const t = (elapsed * 0.22 + offset) % 1;
                dot.position.copy(curve.getPointAt(t));
                dot.scale.setScalar(0.6 + Math.sin(t * Math.PI) * 0.6);
            });
        });
    }

    function placeStatic() {
        update(0);
        flows.forEach(({ curve, dots }) => dots.forEach(({ dot, offset }) => dot.position.copy(curve.getPointAt(offset))));
        dashboard.userData.bars.forEach((bar) => {
            bar.scale.y = bar.userData.base;
            bar.position.y = -0.55 + bar.userData.base / 2;
        });
    }

    function tick() {
        frame = null;
        if (destroyed) return;
        const rawDt = clock.getDelta();
        const dt = Math.min(rawDt, 0.05);
        measure(rawDt);
        if (animated) update(dt);

        // Angkat gedung yang disorot.
        let lifting = false;
        interactive.forEach((group) => {
            const goal = hovered === group.userData.key ? 1 : 0;
            group.userData.lift += (goal - group.userData.lift) * Math.min(1, dt * 10 || 0.3);
            if (Math.abs(goal - group.userData.lift) > 0.002) lifting = true;
            const s = 1 + group.userData.lift * 0.035;
            group.scale.setScalar(s);
            if (group !== dashboard) group.position.y = group.userData.baseY + group.userData.lift * 0.22;
        });

        sway(dt);
        const controlsMoving = controls.update();
        placeLabels();
        renderer.render(scene, camera);
        needsRender = false;

        // Satu putaran saja: requestRender() yang terpanggil di tengah tick (mis. event 'change') sudah menjadwalkan frame.
        if (!frame && visible && (animated || controlsMoving || lifting || needsRender)) {
            frame = requestAnimationFrame(tick);
        }
    }

    // Hemat daya: berhenti saat tidak terlihat.
    const visibility = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting && !document.hidden;
        if (visible) {
            clock.getDelta();
            requestRender();
        }
    });
    visibility.observe(stage);
    const onVisibility = () => {
        visible = !document.hidden;
        if (visible) {
            clock.getDelta();
            requestRender();
        }
    };
    document.addEventListener('visibilitychange', onVisibility);

    if (!animated) placeStatic();
    resize();
    requestRender();
    requestAnimationFrame(() => stage.classList.add('is-ready'));

    return {
        destroy() {
            destroyed = true;
            cancelAnimationFrame(frame);
            resizeObserver.disconnect();
            visibility.disconnect();
            document.removeEventListener('visibilitychange', onVisibility);
            controls.dispose();
            const disposable = new Set();
            scene.traverse((obj) => {
                obj.geometry?.dispose();
                if (obj.material) disposable.add(obj.material);
            });
            disposable.forEach((m) => m.dispose());
            materials.clear();
            renderer.dispose();
            renderer.domElement.remove();
        },
    };
}

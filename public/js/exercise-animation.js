/**
 * 3D-Übungsanimationen mit three.js – ohne Build (liegt direkt unter public/, three.js unter public/vendor/three/).
 *
 * Sucht alle Elemente mit `data-exercise-animation` (JSON aus App\Support\Training\ExerciseAnimation, Daten in
 * config/exercise_animations.php) und spielt die Haltungen als Schleife ab. Die Figur (Kapseln + Kugeln) und die
 * Darstellung stecken nur hier; neue Übungen brauchen nur Daten.
 *
 * - Farben aus den Theme-Variablen (--color-ink, --color-ink-soft, --color-accent, --color-line), bei
 *   Theme-Wechsel (data-theme, Dunkelmodus des Geräts) neu gelesen.
 * - Läuft nur, solange sichtbar (IntersectionObserver, Tab im Hintergrund); bei „Bewegung reduzieren“ Standbild.
 * - Antippen (Bild oder Knopf) = Pause/Weiter.
 * - Fehler oder kein WebGL → nichts ändern, die SVG-Grafik (data-animation-fallback) bleibt stehen.
 */
import {
    BoxGeometry,
    CapsuleGeometry,
    CircleGeometry,
    Color,
    DirectionalLight,
    Euler,
    Group,
    HemisphereLight,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PerspectiveCamera,
    Quaternion,
    Scene,
    SphereGeometry,
    Vector3,
    WebGLRenderer,
} from '../vendor/three/three.module.js';

/** Muss zu App\Support\Training\ExerciseAnimation::JOINTS passen. */
const JOINTS = [
    'root', 'spine', 'neck',
    'shoulder_l', 'elbow_l', 'shoulder_r', 'elbow_r',
    'hip_l', 'knee_l', 'ankle_l', 'hip_r', 'knee_r', 'ankle_r',
];

/** Maße der Figur in Metern (~1,75 m). */
const BODY = {
    spine: 0.5,
    torso: 0.11,
    neck: 0.1,
    head: 0.095,
    shoulderHeight: 0.45,
    shoulderWidth: 0.19,
    hipWidth: 0.1,
    upperArm: 0.3,
    forearm: 0.27,
    hand: 0.045,
    arm: 0.045,
    thigh: 0.45,
    shin: 0.43,
    leg: 0.058,
    foot: 0.15,
};

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const darkScheme = window.matchMedia('(prefers-color-scheme: dark)');

/** CSS-Farbe (auch oklch o. Ä.) über einen 1×1-Canvas in eine three.js-Farbe umrechnen. */
const probe = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
function themeColor(name, fallback) {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
    probe.clearRect(0, 0, 1, 1);
    probe.fillStyle = fallback;
    probe.fillStyle = value;
    probe.fillRect(0, 0, 1, 1);
    const [r, g, b] = probe.getImageData(0, 0, 1, 1).data;

    return new Color().setRGB(r / 255, g / 255, b / 255, 'srgb');
}

/** Glied als Kapsel vom Gelenk aus nach unten (−Y) bzw. oben (+Y). */
function segment(length, radius, material, direction = -1) {
    const mesh = new Mesh(new CapsuleGeometry(radius, length, 4, 12), material);
    mesh.position.y = (direction * length) / 2;

    return mesh;
}

function joint(parent, x = 0, y = 0, z = 0) {
    const group = new Group();
    group.position.set(x, y, z);
    parent.add(group);

    return group;
}

/** Figur aus Gelenk-Gruppen; Grundhaltung = aufrecht stehen, Blick in +X, rechte Seite = +Z. */
function buildFigure(near, far) {
    const joints = {};
    const root = new Group();
    joints.root = root;

    // Becken (quer)
    const pelvis = new Mesh(new CapsuleGeometry(BODY.leg * 1.1, BODY.hipWidth * 2, 4, 12), near);
    pelvis.rotation.x = Math.PI / 2;
    root.add(pelvis);

    joints.spine = joint(root);
    const torso = segment(BODY.spine - BODY.torso, BODY.torso, near, 1);
    torso.scale.set(0.8, 1, 1.35);
    joints.spine.add(torso);
    const chest = new Mesh(new CapsuleGeometry(BODY.arm * 1.2, BODY.shoulderWidth * 2, 4, 12), near);
    chest.rotation.x = Math.PI / 2;
    chest.position.y = BODY.shoulderHeight;
    joints.spine.add(chest);

    joints.neck = joint(joints.spine, 0, BODY.spine);
    joints.neck.add(segment(BODY.neck, 0.035, near, 1));
    const head = new Mesh(new SphereGeometry(BODY.head, 24, 16), near);
    head.position.set(0.015, BODY.neck + BODY.head * 0.8, 0);
    joints.neck.add(head);

    for (const [side, z, material] of [['r', 1, near], ['l', -1, far]]) {
        const shoulder = joint(joints.spine, 0, BODY.shoulderHeight, z * BODY.shoulderWidth);
        shoulder.add(segment(BODY.upperArm, BODY.arm, material));
        const elbow = joint(shoulder, 0, -BODY.upperArm);
        elbow.add(segment(BODY.forearm, BODY.arm * 0.9, material));
        const hand = new Mesh(new SphereGeometry(BODY.hand, 16, 12), material);
        hand.position.y = -BODY.forearm;
        elbow.add(hand);

        const hip = joint(root, 0, 0, z * BODY.hipWidth);
        hip.add(segment(BODY.thigh, BODY.leg, material));
        const knee = joint(hip, 0, -BODY.thigh);
        knee.add(segment(BODY.shin, BODY.leg * 0.85, material));
        const ankle = joint(knee, 0, -BODY.shin);
        const foot = segment(BODY.foot, BODY.leg * 0.7, material, 1);
        // Fuß zeigt in der Grundhaltung nach vorne (+X)
        const footPivot = new Group();
        footPivot.rotation.z = -Math.PI / 2;
        footPivot.add(foot);
        ankle.add(footPivot);

        Object.assign(joints, {
            [`shoulder_${side}`]: shoulder,
            [`elbow_${side}`]: elbow,
            [`hip_${side}`]: hip,
            [`knee_${side}`]: knee,
            [`ankle_${side}`]: ankle,
        });
    }

    return joints;
}

const toQuaternion = (degrees = [0, 0, 0]) => new Quaternion().setFromEuler(
    new Euler(...degrees.map((d) => MathUtils.degToRad(d)), 'XYZ'),
);

/** Haltungen vorberechnen: Quaternion je Gelenk + Beckenposition. */
function compilePoses(poses) {
    const compiled = {};
    for (const [name, pose] of Object.entries(poses)) {
        compiled[name] = {
            position: new Vector3(...(pose.root?.pos ?? [0, 0.95, 0])),
            rotations: Object.fromEntries(JOINTS.map((j) => [j, toQuaternion(j === 'root' ? pose.root?.rot : pose[j])])),
        };
    }

    return compiled;
}

/** Schleife → Abschnitte (Bewegung bzw. Halten) mit Start- und Endzeit. */
function compileTimeline(timeline) {
    const parts = [];
    let time = 0;
    timeline.forEach((step, i) => {
        const from = timeline[(i - 1 + timeline.length) % timeline.length].pose;
        if (step.move > 0) {
            parts.push({ from, to: step.pose, start: time, end: (time += step.move), label: step.label });
        }
        parts.push({ from: step.pose, to: step.pose, start: time, end: (time += Math.max(step.hold, 0.001)), label: step.label, still: true });
    });

    return { parts, duration: time };
}

const ease = (t) => 0.5 - Math.cos(Math.PI * t) / 2;

class ExerciseAnimation {
    constructor(root, data) {
        this.root = root;
        this.stage = root.querySelector('[data-animation-stage]');
        this.box = root.querySelector('[data-animation-canvas]');
        this.labelEl = root.querySelector('[data-animation-label]');
        this.toggleButton = root.querySelector('[data-animation-toggle]');
        this.fallback = root.querySelector('[data-animation-fallback]');

        this.poses = compilePoses(data.poses);
        this.timeline = compileTimeline(data.timeline);
        this.cameraData = data.camera ?? {};
        this.time = 0;
        this.playing = !reducedMotion.matches;
        this.visible = false;
        this.frame = null;
        this.last = null;

        // Standbild: Ende des zweiten Schritts (z. B. „gestreckt“), sonst der Anfang
        const stillPart = this.timeline.parts.filter((p) => p.still)[1] ?? this.timeline.parts[0];
        if (!this.playing) {
            this.time = (stillPart.start + stillPart.end) / 2;
        }

        this.renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        this.renderer.setClearColor(0x000000, 0);
        this.canvas = this.renderer.domElement;
        this.canvas.style.display = 'block';
        this.canvas.style.width = '100%';
        this.canvas.style.height = '100%';
        this.canvas.style.cursor = 'pointer';
        this.canvas.setAttribute('aria-hidden', 'true');

        this.scene = new Scene();
        this.camera = new PerspectiveCamera(30, 16 / 10, 0.1, 50);

        this.materials = {
            near: new MeshStandardMaterial({ roughness: 0.55, metalness: 0 }),
            far: new MeshStandardMaterial({ roughness: 0.55, metalness: 0 }),
            mat: new MeshStandardMaterial({ roughness: 0.9, transparent: true, opacity: 0.45 }),
            floor: new MeshBasicMaterial({ transparent: true, opacity: 0.7 }),
        };
        this.sky = new HemisphereLight(0xffffff, 0x000000, 1.6);
        this.sun = new DirectionalLight(0xffffff, 1.6);
        this.sun.position.set(1.5, 3, 2.5);
        this.scene.add(this.sky, this.sun);

        // Boden: Matte oder ein flacher Fleck unter der Figur (statt Schatten, spart Leistung)
        const target = new Vector3(...(this.cameraData.target ?? [0, 0.5, 0]));
        if (data.scene === 'mat') {
            const mat = new Mesh(new BoxGeometry(2.4, 0.012, 0.8), this.materials.mat);
            mat.position.set(target.x, 0.006, 0);
            this.scene.add(mat);
        } else {
            const floor = new Mesh(new CircleGeometry(1, 48), this.materials.floor);
            floor.rotation.x = -Math.PI / 2;
            floor.scale.set(1.25, 0.55, 1);
            floor.position.set(target.x, 0.001, 0);
            this.scene.add(floor);
        }

        this.joints = buildFigure(this.materials.near, this.materials.far);
        this.scene.add(this.joints.root);

        this.applyTheme();
        this.box.insertBefore(this.canvas, this.box.firstChild);
        this.bind();
        this.resize();
        this.update(0);
        this.render();

        // Erst nach dem ersten fertigen Bild die SVG-Grafik ersetzen
        this.stage.hidden = false;
        this.fallback.hidden = true;
        this.resize();
        this.render();
        this.syncButton();
    }

    applyTheme() {
        this.materials.near.color.copy(themeColor('--color-ink', '#2b2420'));
        this.materials.far.color.copy(themeColor('--color-ink-soft', '#6b5f57'));
        this.materials.mat.color.copy(themeColor('--color-accent', '#c8553d'));
        this.materials.floor.color.copy(themeColor('--color-line', '#e6dccd'));
        // Helle Figur (dunkles Design) etwas weniger anstrahlen, sonst wirkt sie ausgebrannt
        const light = this.materials.near.color.getHSL({}).l > 0.5;
        this.sky.intensity = light ? 1.1 : 1.8;
        this.sun.intensity = light ? 1.1 : 1.8;
    }

    bind() {
        const toggle = () => {
            this.playing = !this.playing;
            this.syncButton();
            this.schedule();
        };
        this.canvas.addEventListener('click', toggle);
        this.toggleButton.addEventListener('click', toggle);

        new ResizeObserver(() => {
            this.resize();
            this.render();
        }).observe(this.box);

        new IntersectionObserver(([entry]) => {
            this.visible = entry.isIntersecting;
            this.schedule();
        }).observe(this.box);

        document.addEventListener('visibilitychange', () => this.schedule());

        const recolor = () => {
            this.applyTheme();
            this.render();
        };
        new MutationObserver(recolor).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
        darkScheme.addEventListener('change', recolor);

        this.canvas.addEventListener('webglcontextlost', (event) => {
            event.preventDefault();
            this.stop();
            this.stage.hidden = true;
            this.fallback.hidden = false;
        });
    }

    syncButton() {
        const label = this.playing ? 'Anhalten' : 'Abspielen';
        this.toggleButton.setAttribute('aria-label', `Animation ${label.toLowerCase()}`);
        this.toggleButton.querySelector('[data-animation-toggle-text]').textContent = label;
        this.toggleButton.querySelector('[data-animation-icon]').textContent = this.playing ? '❚❚' : '▶︎'; // ︎ = als Text, nicht als Emoji
    }

    /** Kamera so weit zurücksetzen, dass der Bereich `size` bei jedem Seitenverhältnis ganz sichtbar ist. */
    resize() {
        const width = this.box.clientWidth;
        const height = this.box.clientHeight;
        if (!width || !height) {
            return;
        }
        this.renderer.setSize(width, height, false);
        this.camera.aspect = width / height;

        const [sizeX, sizeY] = this.cameraData.size ?? [2, 2];
        const target = new Vector3(...(this.cameraData.target ?? [0, 0.5, 0]));
        const direction = new Vector3(...(this.cameraData.direction ?? [0.4, 0.4, 1])).normalize();
        const tan = Math.tan(MathUtils.degToRad(this.camera.fov / 2));
        const distance = Math.max(sizeY / 2 / tan, sizeX / 2 / (tan * this.camera.aspect)) * 1.05 + 0.2;
        this.camera.position.copy(target).addScaledVector(direction, distance);
        this.camera.lookAt(target);
        this.camera.updateProjectionMatrix();
    }

    /** Figur auf den Zeitpunkt `time` (Sekunden in der Schleife) stellen. */
    update(delta) {
        const { parts, duration } = this.timeline;
        this.time = (this.time + delta) % duration;
        const part = parts.find((p) => this.time < p.end) ?? parts[parts.length - 1];
        const t = part.still ? 1 : ease((this.time - part.start) / (part.end - part.start));
        const from = this.poses[part.from];
        const to = this.poses[part.to];

        for (const name of JOINTS) {
            this.joints[name].quaternion.slerpQuaternions(from.rotations[name], to.rotations[name], t);
        }
        this.joints.root.position.lerpVectors(from.position, to.position, t);

        const label = part.label ?? '';
        if (this.labelEl.textContent !== label) {
            this.labelEl.textContent = label || ' ';
        }
    }

    render() {
        this.renderer.render(this.scene, this.camera);
    }

    schedule() {
        const run = this.playing && this.visible && document.visibilityState === 'visible';
        if (run && this.frame === null) {
            this.last = null;
            this.frame = requestAnimationFrame((now) => this.tick(now));
        } else if (!run) {
            this.stop();
        }
    }

    stop() {
        if (this.frame !== null) {
            cancelAnimationFrame(this.frame);
            this.frame = null;
        }
    }

    tick(now) {
        // Große Sprünge (z. B. nach dem Aufwachen) nicht nachholen
        const delta = this.last === null ? 0 : Math.min((now - this.last) / 1000, 0.1);
        this.last = now;
        this.update(delta);
        this.render();
        this.frame = requestAnimationFrame((next) => this.tick(next));
    }
}

for (const root of document.querySelectorAll('[data-exercise-animation]')) {
    try {
        new ExerciseAnimation(root, JSON.parse(root.dataset.exerciseAnimation));
    } catch (error) {
        // SVG-Grafik bleibt stehen
        console.warn('3D-Animation nicht verfügbar:', error);
        root.querySelector('[data-animation-stage]')?.setAttribute('hidden', '');
        root.querySelector('[data-animation-fallback]')?.removeAttribute('hidden');
    }
}

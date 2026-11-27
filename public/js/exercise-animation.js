/**
 * 3D-Übungsanimationen mit three.js – ohne Build (liegt direkt unter public/, three.js unter public/vendor/three/).
 *
 * Sucht alle Elemente mit `data-exercise-animation` (JSON aus App\Support\Training\ExerciseAnimation, Daten in
 * config/exercise_animations.php) und spielt die Haltungen als Schleife ab. Die Figur (Kapseln + Kugeln), Geräte,
 * Szene und Kamera stecken nur hier; neue Übungen brauchen nur Daten.
 *
 * - Becken ohne feste Position: pro Haltung so gesetzt, dass der tiefste Körperpunkt auf dem Boden liegt und die
 *   Anker-Gelenke (Standard: Knöchel) bei x = 0 bleiben – Füße rutschen nicht.
 * - Kamera ohne feste Werte: Ausschnitt aus allen Haltungen berechnet, Abstand passt sich dem Seitenverhältnis an.
 * - Farben aus den Theme-Variablen (--color-ink, --color-ink-soft, --color-accent, --color-accent-dark,
 *   --color-line), bei Theme-Wechsel (data-theme, Dunkelmodus des Geräts) neu gelesen.
 * - Läuft nur, solange sichtbar (IntersectionObserver, Tab im Hintergrund); bei „Bewegung reduzieren“ Standbild.
 * - Antippen (Bild oder Knopf) = Pause/Weiter.
 * - Fehler oder kein WebGL → nichts ändern, die SVG-Grafik (data-animation-fallback) bleibt stehen.
 */
import {
    Box3,
    BoxGeometry,
    BufferGeometry,
    CapsuleGeometry,
    CircleGeometry,
    Color,
    CylinderGeometry,
    DirectionalLight,
    Euler,
    Group,
    HemisphereLight,
    Line,
    LineBasicMaterial,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PerspectiveCamera,
    Quaternion,
    Scene,
    SphereGeometry,
    TorusGeometry,
    Vector3,
    WebGLRenderer,
} from '../vendor/three/three.module.js';

/** Muss zu App\Support\Training\ExerciseAnimation::JOINTS passen. */
const JOINTS = [
    'root', 'spine', 'neck',
    'shoulder_l', 'elbow_l', 'wrist_l', 'shoulder_r', 'elbow_r', 'wrist_r',
    'hip_l', 'knee_l', 'ankle_l', 'hip_r', 'knee_r', 'ankle_r',
];

/** Maße der Figur in Metern (~1,75 m) – müssen zu scripts/dev/animation-poses.py passen. */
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

/** Rudergerät (Szene „rower“): Schiene, Fußbrett, Schwungrad – Lage passend zu den Rudern-Haltungen. */
const ROWER = { railY: 0.3, seatY: 0.37, railFrom: -0.6, railTo: 1.4, footX: 0.74, flywheel: [1.38, 0.48] };

const MAT_HEIGHT = 0.012;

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

/** Körperteil (zählt für Bodenkontakt). */
function bodyMesh(geometry, material) {
    const mesh = new Mesh(geometry, material);
    mesh.userData.body = true;

    return mesh;
}

/** Glied als Kapsel vom Gelenk aus nach unten (−Y) bzw. oben (+Y). */
function segment(length, radius, material, direction = -1) {
    const mesh = bodyMesh(new CapsuleGeometry(radius, length, 4, 12), material);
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
    const pelvis = bodyMesh(new CapsuleGeometry(BODY.leg * 1.1, BODY.hipWidth * 2, 4, 12), near);
    pelvis.rotation.x = Math.PI / 2;
    root.add(pelvis);

    joints.spine = joint(root);
    const torso = segment(BODY.spine - BODY.torso, BODY.torso, near, 1);
    torso.scale.set(0.8, 1, 1.35);
    joints.spine.add(torso);
    const chest = bodyMesh(new CapsuleGeometry(BODY.arm * 1.2, BODY.shoulderWidth * 2, 4, 12), near);
    chest.rotation.x = Math.PI / 2;
    chest.position.y = BODY.shoulderHeight;
    joints.spine.add(chest);

    joints.neck = joint(joints.spine, 0, BODY.spine);
    joints.neck.add(segment(BODY.neck, 0.035, near, 1));
    const head = bodyMesh(new SphereGeometry(BODY.head, 24, 16), near);
    head.position.set(0.015, BODY.neck + BODY.head * 0.8, 0);
    joints.neck.add(head);

    for (const [side, z, material] of [['r', 1, near], ['l', -1, far]]) {
        const shoulder = joint(joints.spine, 0, BODY.shoulderHeight, z * BODY.shoulderWidth);
        shoulder.add(segment(BODY.upperArm, BODY.arm, material));
        const elbow = joint(shoulder, 0, -BODY.upperArm);
        elbow.add(segment(BODY.forearm, BODY.arm * 0.9, material));
        // Handgelenk: dreht Hand und Geräte (z. B. Kettlebell auf dem Unterarm in der Rack-Position)
        const wrist = joint(elbow, 0, -BODY.forearm);
        wrist.add(bodyMesh(new SphereGeometry(BODY.hand, 16, 12), material));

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
            [`wrist_${side}`]: wrist,
            [`hip_${side}`]: hip,
            [`knee_${side}`]: knee,
            [`ankle_${side}`]: ankle,
        });
    }

    return joints;
}

/** Geräte: Kettlebell, Kurzhantel, Liegestützgriffe, Ruder-Griff. `axis` = Richtung des Griffs. */
function buildProp(type, materials, axis = 'z') {
    const group = new Group();
    if (type === 'kettlebell') {
        const bell = new Mesh(new SphereGeometry(0.085, 20, 14), materials.prop);
        bell.position.y = -0.07;
        const handle = new Mesh(new TorusGeometry(0.05, 0.014, 8, 20, Math.PI), materials.propDark);
        handle.position.y = -0.01;
        group.add(bell, handle);
        // Griff liegt in der Grundform entlang X
        if (axis === 'z') {
            group.rotation.y = Math.PI / 2;
        }
    } else if (type === 'dumbbell') {
        const bar = new Mesh(new CylinderGeometry(0.014, 0.014, 0.2, 8), materials.propDark);
        group.add(bar);
        for (const end of [-0.075, 0.075]) {
            const plate = new Mesh(new CylinderGeometry(0.045, 0.045, 0.05, 16), materials.prop);
            plate.position.y = end;
            group.add(plate);
        }
        // Zylinder stehen entlang Y → quer legen
        group.rotation.set(axis === 'z' ? Math.PI / 2 : 0, 0, axis === 'x' ? Math.PI / 2 : 0);
    } else if (type === 'handles') {
        for (const z of [-BODY.shoulderWidth, BODY.shoulderWidth]) {
            const grip = new Mesh(new CylinderGeometry(0.016, 0.016, 0.13, 8), materials.propDark);
            grip.rotation.z = Math.PI / 2;
            grip.position.set(0, 0.055, z);
            const foot = new Mesh(new BoxGeometry(0.15, 0.03, 0.05), materials.prop);
            foot.position.set(0, 0.015, z);
            group.add(grip, foot);
            for (const x of [-0.06, 0.06]) {
                const post = new Mesh(new BoxGeometry(0.02, 0.05, 0.03), materials.prop);
                post.position.set(x, 0.035, z);
                group.add(post);
            }
        }
    } else if (type === 'bar') {
        const bar = new Mesh(new CylinderGeometry(0.018, 0.018, 0.5, 10), materials.propDark);
        bar.rotation.x = Math.PI / 2;
        group.add(bar);
    }

    return group;
}

/** Rudergerät; der Sitz folgt dem Becken (siehe ExerciseAnimation.update). */
function buildRower(materials) {
    const rower = new Group();
    const length = ROWER.railTo - ROWER.railFrom;
    const rail = new Mesh(new BoxGeometry(length, 0.05, 0.1), materials.machine);
    rail.position.set((ROWER.railFrom + ROWER.railTo) / 2, ROWER.railY, 0);
    for (const x of [ROWER.railFrom + 0.05, ROWER.flywheel[0]]) {
        const leg = new Mesh(new BoxGeometry(0.06, ROWER.railY, 0.32), materials.machine);
        leg.position.set(x, ROWER.railY / 2, 0);
        rower.add(leg);
    }
    const footplate = new Mesh(new BoxGeometry(0.03, 0.24, 0.34), materials.machine);
    footplate.position.set(ROWER.footX + 0.08, 0.3, 0);
    footplate.rotation.z = MathUtils.degToRad(-35);
    const flywheel = new Mesh(new CylinderGeometry(0.2, 0.2, 0.14, 28), materials.machine);
    flywheel.rotation.x = Math.PI / 2;
    flywheel.position.set(ROWER.flywheel[0], ROWER.flywheel[1], 0);
    const seat = new Mesh(new BoxGeometry(0.26, 0.04, 0.24), materials.propDark);
    rower.add(rail, footplate, flywheel, seat);

    const chain = new Line(new BufferGeometry().setFromPoints([new Vector3(), new Vector3()]), materials.chain);
    rower.add(chain);

    return { group: rower, seat, chain };
}

const toQuaternion = (degrees = [0, 0, 0]) => new Quaternion().setFromEuler(
    new Euler(...degrees.map((d) => MathUtils.degToRad(d)), 'XYZ'),
);

/**
 * Schleife → Abschnitte (Bewegung bzw. Halten) mit Start- und Endzeit. Haltezeit 0 nach einer Bewegung = kein Halt:
 * aufeinanderfolgende Bewegungen bilden einen Lauf (`run`), der nur am Anfang und Ende abbremst (z. B. Kreise).
 */
function compileTimeline(timeline) {
    const parts = [];
    let time = 0;
    timeline.forEach((step, i) => {
        const from = timeline[(i - 1 + timeline.length) % timeline.length].pose;
        const moves = step.move > 0 && from !== step.pose;
        if (moves) {
            parts.push({ from, to: step.pose, start: time, end: (time += step.move), label: step.label });
        }
        if (!moves || step.hold > 0) {
            parts.push({ from: step.pose, to: step.pose, start: time, end: (time += Math.max(step.hold, 0.001)), label: step.label, still: true });
        }
    });

    // Läufe = mindestens zwei Bewegungen direkt hintereinander; u0/u1 = Anteil am ganzen Lauf
    let group = [];
    const closeRun = () => {
        if (group.length > 1) {
            const run = { start: group[0].start, end: group[group.length - 1].end, parts: group };
            for (const p of group) {
                p.run = run;
                p.u0 = (p.start - run.start) / (run.end - run.start);
                p.u1 = (p.end - run.start) / (run.end - run.start);
            }
        }
        group = [];
    };
    for (const part of parts) {
        if (part.still) {
            closeRun();
        } else {
            group.push(part);
        }
    }
    closeRun();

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

        this.data = data;
        this.timeline = compileTimeline(data.timeline);
        this.time = 0;
        this.playing = !reducedMotion.matches;
        this.visible = false;
        this.frame = null;
        this.last = null;

        // Standbild: Ende des zweiten Schritts (z. B. „gestreckt“), sonst der Anfang
        const stills = this.timeline.parts.filter((p) => p.still);
        const stillPart = stills[1] ?? stills[0];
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
            prop: new MeshStandardMaterial({ roughness: 0.45, metalness: 0.1 }),
            propDark: new MeshStandardMaterial({ roughness: 0.45, metalness: 0.1 }),
            machine: new MeshStandardMaterial({ roughness: 0.7, metalness: 0 }),
            mat: new MeshStandardMaterial({ roughness: 0.9, transparent: true, opacity: 0.45 }),
            floor: new MeshBasicMaterial({ transparent: true, opacity: 0.7 }),
            chain: new LineBasicMaterial(),
        };
        this.sky = new HemisphereLight(0xffffff, 0x000000, 1.6);
        this.sun = new DirectionalLight(0xffffff, 1.6);
        this.sun.position.set(1.5, 3, 2.5);
        this.scene.add(this.sky, this.sun);

        this.joints = buildFigure(this.materials.near, this.materials.far);
        this.scene.add(this.joints.root);
        this.props = (data.props ?? []).map((prop) => this.addProp(prop));
        this.rower = data.scene === 'rower' ? buildRower(this.materials) : null;
        if (this.rower) {
            this.scene.add(this.rower.group);
        }

        this.poses = this.compilePoses(data.poses);
        this.cameraData = this.frameCamera(data.camera ?? {});
        this.addGround(data.scene);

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

    addProp({ type, on = null, offset = [0, 0, 0], axis = 'z' }) {
        const prop = buildProp(type, this.materials, axis);
        prop.position.set(...offset);
        (on ? this.joints[on] : this.scene).add(prop);

        return { type, object: prop };
    }

    /** Boden: Matte oder ein flacher Fleck unter der Figur (statt Schatten, spart Leistung). */
    addGround(scene) {
        const { target, size } = this.cameraData;
        if (scene === 'mat') {
            const mat = new Mesh(new BoxGeometry(Math.max(size[0] + 0.2, 1.9), MAT_HEIGHT, 0.8), this.materials.mat);
            mat.position.set(target[0], MAT_HEIGHT / 2, 0);
            this.scene.add(mat);
        } else if (scene !== 'rower') {
            const floor = new Mesh(new CircleGeometry(1, 48), this.materials.floor);
            floor.rotation.x = -Math.PI / 2;
            floor.scale.set(Math.max(size[0] * 0.55, 0.5), 0.45, 1);
            floor.position.set(target[0], 0.001, 0);
            this.scene.add(floor);
        }
    }

    /** Gelenke auf eine Haltung stellen (Becken im Ursprung). */
    applyRotations(rotations) {
        for (const name of JOINTS) {
            this.joints[name].quaternion.copy(rotations[name]);
        }
    }

    /** Box der Körperteile (ohne Geräte) bzw. der ganzen Figur mit Geräten. */
    figureBox(withProps = false) {
        const box = new Box3();
        this.joints.root.updateMatrixWorld(true);
        this.joints.root.traverse((object) => {
            if (object.isMesh && (withProps || object.userData.body)) {
                box.expandByObject(object, true);
            }
        });

        return box;
    }

    /**
     * Haltungen vorberechnen: Quaternion je Gelenk + Beckenposition. Ohne feste y-Position liegt der tiefste
     * Körperpunkt auf dem Boden (bzw. der Matte), ohne feste x-Position stehen die Anker-Gelenke bei x = 0.
     */
    compilePoses(poses) {
        const compiled = {};
        const groundY = this.data.scene === 'mat' ? MAT_HEIGHT : 0;
        for (const [name, pose] of Object.entries(poses)) {
            const rotations = Object.fromEntries(JOINTS.map((j) => [j, toQuaternion(j === 'root' ? pose.root?.rot : pose[j])]));
            const [x = null, y = null, z = 0] = pose.root?.pos ?? [];
            const position = new Vector3(x ?? 0, y ?? 0, z ?? 0);

            if (x === null || y === null) {
                this.joints.root.position.set(0, 0, 0);
                this.applyRotations(rotations);
                const box = this.figureBox();
                const anchors = pose.anchor ?? this.data.anchor ?? ['ankle_l', 'ankle_r'];
                const anchorX = anchors.reduce((sum, a) => sum + this.joints[a].getWorldPosition(new Vector3()).x, 0) / anchors.length;
                if (x === null) {
                    position.x = -anchorX;
                }
                if (y === null) {
                    position.y = groundY - box.min.y;
                }
            }
            compiled[name] = { position, rotations };
        }

        return compiled;
    }

    /** Kamera-Ausschnitt: aus den Daten oder aus allen Haltungen (Figur mit Geräten, Rudergerät) berechnet. */
    frameCamera(camera) {
        const all = new Box3();
        for (const pose of Object.values(this.poses)) {
            this.joints.root.position.copy(pose.position);
            this.applyRotations(pose.rotations);
            all.union(this.figureBox(true));
        }
        if (this.rower) {
            all.expandByObject(this.rower.group, true);
        }
        all.min.y = Math.min(all.min.y, 0);
        const center = all.getCenter(new Vector3());

        return {
            direction: camera.direction ?? [0.4, 0.3, 1],
            target: camera.target ?? [center.x, center.y, 0],
            size: camera.size ?? [all.max.x - all.min.x + 0.15, all.max.y - all.min.y + 0.1],
        };
    }

    applyTheme() {
        const ink = themeColor('--color-ink', '#2b2420');
        this.materials.near.color.copy(ink);
        this.materials.far.color.copy(themeColor('--color-ink-soft', '#6b5f57'));
        this.materials.prop.color.copy(themeColor('--color-accent', '#c8553d'));
        this.materials.propDark.color.copy(themeColor('--color-accent-dark', '#a5402b'));
        this.materials.mat.color.copy(themeColor('--color-accent', '#c8553d'));
        this.materials.machine.color.copy(themeColor('--color-line', '#e6dccd'));
        this.materials.floor.color.copy(themeColor('--color-line', '#e6dccd'));
        this.materials.chain.color.copy(themeColor('--color-ink-soft', '#6b5f57'));
        // Helle Figur (dunkles Design) etwas weniger anstrahlen, sonst wirkt sie ausgebrannt
        const light = ink.getHSL({}).l > 0.5;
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

        const [sizeX, sizeY] = this.cameraData.size;
        const target = new Vector3(...this.cameraData.target);
        const direction = new Vector3(...this.cameraData.direction).normalize();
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
        let part = parts.find((p) => this.time < p.end) ?? parts[parts.length - 1];
        let t;
        if (part.still) {
            t = 1;
        } else if (part.run) {
            const { run } = part;
            const u = ease((this.time - run.start) / (run.end - run.start));
            part = run.parts.find((p) => u <= p.u1) ?? run.parts[run.parts.length - 1];
            t = (u - part.u0) / (part.u1 - part.u0);
        } else {
            t = ease((this.time - part.start) / (part.end - part.start));
        }
        const from = this.poses[part.from];
        const to = this.poses[part.to];

        for (const name of JOINTS) {
            this.joints[name].quaternion.slerpQuaternions(from.rotations[name], to.rotations[name], t);
        }
        this.joints.root.position.lerpVectors(from.position, to.position, t);

        if (this.rower) {
            this.updateRower();
        }

        const label = part.label ?? '';
        if (this.labelEl.textContent !== label) {
            this.labelEl.textContent = label || ' ';
        }
    }

    /** Sitz unter dem Becken, Kette vom Schwungrad zum Griff. */
    updateRower() {
        this.rower.seat.position.set(this.joints.root.position.x, ROWER.seatY, 0);
        const bar = this.props.find((p) => p.type === 'bar');
        if (bar) {
            this.joints.root.updateMatrixWorld(true);
            const handle = bar.object.getWorldPosition(new Vector3());
            this.rower.chain.geometry.setFromPoints([new Vector3(ROWER.flywheel[0] - 0.12, ROWER.flywheel[1], 0), handle]);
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

    /** Zum Prüfen im Browser: Figur auf Sekunde `time` der Schleife stellen und zeichnen. */
    seek(time) {
        this.time = time;
        this.update(0);
        this.render();
    }
}

for (const root of document.querySelectorAll('[data-exercise-animation]')) {
    try {
        root.exerciseAnimation = new ExerciseAnimation(root, JSON.parse(root.dataset.exerciseAnimation));
    } catch (error) {
        // SVG-Grafik bleibt stehen
        console.warn('3D-Animation nicht verfügbar:', error);
        root.querySelector('[data-animation-stage]')?.setAttribute('hidden', '');
        root.querySelector('[data-animation-fallback]')?.removeAttribute('hidden');
    }
}

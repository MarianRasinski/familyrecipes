"""
Rechnet die Haltungen aus config/exercise_animations.php nach (Vorwärtskinematik wie public/js/exercise-animation.js)
und zeigt die Lage der wichtigsten Punkte – zum Bauen neuer Übungen ohne ständige Screenshots.

Aufruf (im Projektordner):
    python scripts/dev/animation-poses.py                 # alle Übungen
    python scripts/dev/animation-poses.py goblet-squat    # eine Übung

Ausgabe je Haltung: Beckenposition (bei automatischer Lage berechnet: tiefster Körperpunkt auf dem Boden,
`anchor`-Gelenke bei x = 0) und x/y/z der Gelenke in Metern. „Boden“ = tiefster Punkt je Glied (inkl. Radius),
0.00 heißt: berührt den Boden. Maße müssen zu BODY im JS passen.
"""

import json
import math
import subprocess
import sys

BODY = dict(spine=0.5, torso=0.11, neck=0.1, head=0.095, shoulderHeight=0.45, shoulderWidth=0.19, hipWidth=0.1,
            upperArm=0.3, forearm=0.27, hand=0.045, arm=0.045, thigh=0.45, shin=0.43, leg=0.058, foot=0.15)


def rot(deg):
    x, y, z = (math.radians(d) for d in deg)
    cx, sx, cy, sy, cz, sz = math.cos(x), math.sin(x), math.cos(y), math.sin(y), math.cos(z), math.sin(z)
    rx = [[1, 0, 0], [0, cx, -sx], [0, sx, cx]]
    ry = [[cy, 0, sy], [0, 1, 0], [-sy, 0, cy]]
    rz = [[cz, -sz, 0], [sz, cz, 0], [0, 0, 1]]
    return mul(mul(rx, ry), rz)


def mul(a, b):
    return [[sum(a[i][k] * b[k][j] for k in range(3)) for j in range(3)] for i in range(3)]


def apply(m, v):
    return [sum(m[i][k] * v[k] for k in range(3)) for i in range(3)]


def add(a, b):
    return [a[i] + b[i] for i in range(3)]


def points(pose):
    """Weltpunkte bei Becken im Ursprung."""
    g = lambda j: pose.get(j) or [0, 0, 0]
    root = pose.get('root') or {}
    r0 = rot(root.get('rot') or [0, 0, 0])
    p = {'root': [0, 0, 0]}
    rs = mul(r0, rot(g('spine')))
    p['chest'] = apply(rs, [0, BODY['shoulderHeight'], 0])
    p['neck'] = apply(rs, [0, BODY['spine'], 0])
    rn = mul(rs, rot(g('neck')))
    p['head'] = add(p['neck'], apply(rn, [0.015, BODY['neck'] + BODY['head'] * 0.8, 0]))
    for side, z in (('r', 1), ('l', -1)):
        sh = apply(rs, [0, BODY['shoulderHeight'], z * BODY['shoulderWidth']])
        r1 = mul(rs, rot(g('shoulder_' + side)))
        el = add(sh, apply(r1, [0, -BODY['upperArm'], 0]))
        r2 = mul(r1, rot(g('elbow_' + side)))
        p['shoulder_' + side], p['elbow_' + side] = sh, el
        p['hand_' + side] = add(el, apply(r2, [0, -BODY['forearm'], 0]))
        hip = apply(r0, [0, 0, z * BODY['hipWidth']])
        r3 = mul(r0, rot(g('hip_' + side)))
        kn = add(hip, apply(r3, [0, -BODY['thigh'], 0]))
        r4 = mul(r3, rot(g('knee_' + side)))
        an = add(kn, apply(r4, [0, -BODY['shin'], 0]))
        r5 = mul(r4, rot(g('ankle_' + side)))
        p['hip_' + side], p['knee_' + side], p['ankle_' + side] = hip, kn, an
        p['toe_' + side] = add(an, apply(r5, [BODY['foot'], 0, 0]))
    return p


RADIUS = dict(head=BODY['head'], hand=BODY['hand'], elbow=BODY['arm'], knee=BODY['leg'], ankle=BODY['leg'] * 0.85,
              toe=BODY['leg'] * 0.7, root=BODY['leg'] * 1.1, hip=BODY['leg'], chest=BODY['torso'] * 0.8,
              neck=BODY['torso'] * 0.8, shoulder=BODY['arm'] * 1.2)


def radius(name):
    return RADIUS.get(name.split('_')[0], 0.05)


def resolve(poses, name):
    pose = dict(poses[name])
    base = resolve(poses, pose.pop('extends')) if 'extends' in pose else {}
    return {**base, **pose}


def main():
    config = json.loads(subprocess.check_output(
        ['php', '-r', "echo json_encode(require 'config/exercise_animations.php');"]))
    only = sys.argv[1:]
    for slug, definition in config.items():
        if only and slug not in only:
            continue
        anchor = definition.get('anchor') or ['ankle_l', 'ankle_r']
        print(f'== {slug} (Anker: {", ".join(anchor)})')
        for name in definition['poses']:
            pose = resolve(definition['poses'], name)
            p = points(pose)
            pos = (pose.get('root') or {}).get('pos')
            if pos is None or None in pos:
                anchors = pose.get('anchor') or anchor
                ax = sum(p[a.replace('wrist', 'hand')][0] for a in anchors) / len(anchors)
                ground = min(v[1] - radius(k) for k, v in p.items())
                floor = 0.012 if definition.get('scene') == 'mat' else 0
                pos = [-ax if not pos or pos[0] is None else pos[0],
                       floor - ground if not pos or pos[1] is None else pos[1], (pos or [0, 0, 0])[2] or 0]
            world = {k: add(v, pos) for k, v in p.items()}
            low = sorted(((v[1] - radius(k)), k) for k, v in world.items())[:3]
            print(f'  {name}: Becken {fmt(pos)}  tiefste: ' + ', '.join(f'{k} {y:.2f}' for y, k in low))
            for k in ('head', 'chest', 'shoulder_r', 'elbow_r', 'hand_r', 'shoulder_l', 'elbow_l', 'hand_l', 'hip_r',
                      'knee_r', 'ankle_r', 'toe_r', 'knee_l', 'ankle_l', 'toe_l'):
                print(f'      {k:<11} {fmt(world[k])}')


def fmt(v):
    return '(' + ', '.join(f'{c:5.2f}' for c in v) + ')'


if __name__ == '__main__':
    main()

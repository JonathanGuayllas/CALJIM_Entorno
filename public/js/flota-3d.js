import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const REDUCED_MOTION = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const MODELS_BASE_URL = new URL('../models/', import.meta.url).href;
const gltfLoader = new GLTFLoader();

function crearMateriales() {
    return {
        amarillo: new THREE.MeshPhysicalMaterial({ color: 0xf59e0b, roughness: 0.28, metalness: 0.22, clearcoat: 0.65, clearcoatRoughness: 0.18 }),
        amarilloOsc: new THREE.MeshPhysicalMaterial({ color: 0xd97706, roughness: 0.38, metalness: 0.24, clearcoat: 0.4 }),
        azulHino: new THREE.MeshPhysicalMaterial({ color: 0x2563eb, roughness: 0.24, metalness: 0.32, clearcoat: 0.85, clearcoatRoughness: 0.12 }),
        azulOsc: new THREE.MeshPhysicalMaterial({ color: 0x1d4ed8, roughness: 0.30, metalness: 0.30, clearcoat: 0.75, clearcoatRoughness: 0.16 }),
        acero: new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.48, metalness: 0.68 }),
        aceroClaro: new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 0.38, metalness: 0.68 }),
        caucho: new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.92, metalness: 0.04 }),
        cromo: new THREE.MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.10, metalness: 0.96 }),
        vidrio: new THREE.MeshPhysicalMaterial({
            color: 0xbae6fd,
            roughness: 0.06,
            metalness: 0.15,
            clearcoat: 1.0,
            transparent: true,
            opacity: 0.62,
        }),
        faro: new THREE.MeshStandardMaterial({ color: 0xfef9c3, emissive: 0xfde047, emissiveIntensity: 0.8, roughness: 0.15 }),
        luzRoja: new THREE.MeshStandardMaterial({ color: 0xef4444, emissive: 0xdc2626, emissiveIntensity: 0.55, roughness: 0.25 }),
        baliza: new THREE.MeshStandardMaterial({ color: 0xf97316, emissive: 0xf97316, emissiveIntensity: 0.75, roughness: 0.2 }),
        arena: new THREE.MeshStandardMaterial({ color: 0x9b9081, roughness: 0.98, metalness: 0.02, flatShading: true }),
        reflectiva: new THREE.MeshStandardMaterial({ color: 0xfacc15, emissive: 0xeab308, emissiveIntensity: 0.25, roughness: 0.3 }),
        sombra: new THREE.ShadowMaterial({ opacity: 0.22 }),
    };
}

function addBox(parent, w, h, d, mat, x, y, z, rx = 0, ry = 0, rz = 0) {
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
    mesh.position.set(x, y, z);
    mesh.rotation.set(rx, ry, rz);
    parent.add(mesh);
    return mesh;
}

function addCyl(parent, rt, rb, h, segs, mat, x, y, z, rx = 0, ry = 0, rz = 0) {
    const mesh = new THREE.Mesh(new THREE.CylinderGeometry(rt, rb, h, segs), mat);
    mesh.position.set(x, y, z);
    mesh.rotation.set(rx, ry, rz);
    parent.add(mesh);
    return mesh;
}

function crearRueda(radio, ancho, matCaucho, matAro, matCubo) {
    const g = new THREE.Group();
    const llanta = new THREE.Mesh(new THREE.CylinderGeometry(radio, radio, ancho, 20), matCaucho);
    llanta.rotation.x = Math.PI / 2;
    g.add(llanta);

    const aro = new THREE.Mesh(new THREE.CylinderGeometry(radio * 0.56, radio * 0.56, ancho + 0.025, 16), matAro);
    aro.rotation.x = Math.PI / 2;
    g.add(aro);

    const cubo = new THREE.Mesh(new THREE.CylinderGeometry(radio * 0.22, radio * 0.22, ancho + 0.05, 12), matCubo);
    cubo.rotation.x = Math.PI / 2;
    g.add(cubo);

    return g;
}

function crearCilindroHidraulico(p1, p2, matCamisa, matVastago, radio = 0.055) {
    const g = new THREE.Group();
    const dir = new THREE.Vector3().subVectors(p2, p1);
    const len = dir.length();
    if (len < 0.05) return g;

    const mid = new THREE.Vector3().addVectors(p1, p2).multiplyScalar(0.5);
    const quat = new THREE.Quaternion().setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir.clone().normalize());

    const camisaLen = len * 0.58;
    const camisa = new THREE.Mesh(new THREE.CylinderGeometry(radio, radio, camisaLen, 10), matCamisa);
    camisa.position.copy(p1).addScaledVector(dir.clone().normalize(), camisaLen * 0.5);
    camisa.quaternion.copy(quat);
    g.add(camisa);

    const vastago = new THREE.Mesh(new THREE.CylinderGeometry(radio * 0.58, radio * 0.58, len * 0.92, 10), matVastago);
    vastago.position.copy(mid);
    vastago.quaternion.copy(quat);
    g.add(vastago);

    return g;
}

function addSombraBase(parent, radioX, radioZ, matSombra) {
    const disco = new THREE.Mesh(new THREE.CircleGeometry(1, 32), matSombra);
    disco.rotation.x = -Math.PI / 2;
    disco.scale.set(radioX, radioZ, 1);
    disco.position.y = 0.006;
    parent.add(disco);
}

/* =========================================================================
   1. VOLQUETA HINO GH 12 m³
   ========================================================================= */
function buildVolqueta() {
    const m = crearMateriales();
    const root = new THREE.Group();

    addSombraBase(root, 2.75, 1.35, m.sombra);

    // Largueros del chasis
    addBox(root, 4.45, 0.22, 0.22, m.acero, 0.05, 0.72, 0.42);
    addBox(root, 4.45, 0.22, 0.22, m.acero, 0.05, 0.72, -0.42);
    addBox(root, 0.22, 0.18, 1.12, m.acero, 2.18, 0.70, 0); // Parachoques delantero
    addBox(root, 0.22, 0.20, 1.56, m.acero, -2.14, 0.68, 0); // Parachoques trasero

    // Tanque de combustible y caja de batería
    addCyl(root, 0.22, 0.22, 0.78, 14, m.aceroClaro, 0.45, 0.68, 0.76, 0, 0, Math.PI / 2);
    addBox(root, 0.52, 0.34, 0.36, m.aceroClaro, 0.45, 0.68, -0.74);

    // Faros y luces traseras
    addBox(root, 0.06, 0.16, 0.26, m.faro, 2.28, 0.74, 0.56);
    addBox(root, 0.06, 0.16, 0.26, m.faro, 2.28, 0.74, -0.56);
    addBox(root, 0.06, 0.12, 0.26, m.luzRoja, -2.25, 0.70, 0.62);
    addBox(root, 0.06, 0.12, 0.26, m.luzRoja, -2.25, 0.70, -0.62);

    // Cabina azul Hino
    addBox(root, 1.42, 1.02, 1.52, m.azulHino, 1.52, 1.32, 0);
    addBox(root, 1.24, 0.56, 1.44, m.azulOsc, 1.42, 2.02, 0);
    // Parrilla frontal
    addBox(root, 0.08, 0.48, 0.94, m.acero, 2.23, 1.22, 0);
    addBox(root, 0.09, 0.07, 0.84, m.cromo, 2.24, 1.32, 0);
    addBox(root, 0.09, 0.07, 0.84, m.cromo, 2.24, 1.14, 0);
    // Parabrisas y ventanas laterales
    addBox(root, 0.06, 0.48, 1.28, m.vidrio, 2.05, 1.98, 0, 0, 0, -0.2);
    addBox(root, 0.78, 0.40, 0.05, m.vidrio, 1.48, 1.98, 0.72);
    addBox(root, 0.78, 0.40, 0.05, m.vidrio, 1.48, 1.98, -0.72);
    // Espejos y tubo de escape
    addBox(root, 0.08, 0.28, 0.10, m.acero, 1.88, 1.92, 0.88);
    addBox(root, 0.08, 0.28, 0.10, m.acero, 1.88, 1.92, -0.88);
    addCyl(root, 0.055, 0.055, 1.48, 10, m.cromo, 0.74, 1.66, -0.74);

    // Tolva amarilla basculante
    const tolva = new THREE.Group();
    tolva.position.set(-0.68, 0.92, 0);
    addBox(tolva, 3.05, 0.14, 1.64, m.amarilloOsc, 0, 0, 0); // Piso
    addBox(tolva, 3.05, 1.06, 0.12, m.amarillo, 0, 0.56, 0.78); // Pared der
    addBox(tolva, 3.05, 1.06, 0.12, m.amarillo, 0, 0.56, -0.78); // Pared izq
    addBox(tolva, 0.12, 1.18, 1.66, m.amarillo, 1.48, 0.62, 0); // Pared frontal
    addBox(tolva, 0.72, 0.10, 1.66, m.amarilloOsc, 1.72, 1.24, 0, 0, 0, 0.16); // Visera sobre cabina
    addBox(tolva, 0.12, 1.04, 1.64, m.amarilloOsc, -1.48, 0.56, 0, 0, 0, -0.06); // Compuerta trasera

    // Costillas laterales de refuerzo
    for (const rx of [-1.05, -0.35, 0.35, 1.05]) {
        addBox(tolva, 0.10, 0.98, 0.06, m.amarilloOsc, rx, 0.56, 0.85);
        addBox(tolva, 0.10, 0.98, 0.06, m.amarilloOsc, rx, 0.56, -0.85);
    }

    // Carga de material pétreo irregular dentro de la tolva
    const cargaGeo = new THREE.SphereGeometry(0.95, 18, 12);
    const pos = cargaGeo.attributes.position;
    for (let i = 0; i < pos.count; i++) {
        const vx = pos.getX(i);
        const vy = pos.getY(i);
        const vz = pos.getZ(i);
        const ruido = 0.04 * Math.sin(vx * 7) * Math.cos(vz * 8);
        pos.setY(i, vy > 0 ? vy * 0.42 + ruido : 0);
    }
    cargaGeo.computeVertexNormals();
    const carga = new THREE.Mesh(cargaGeo, m.arena);
    carga.scale.set(1.42, 0.9, 0.72);
    carga.position.set(-0.08, 0.78, 0);
    tolva.add(carga);

    // Franjas reflectivas laterales de seguridad
    for (const side of [0.85, -0.85]) {
        for (const rx of [-1.15, -0.35, 0.45, 1.15]) {
            addBox(tolva, 0.38, 0.055, 0.02, m.reflectiva, rx, 0.06, side);
        }
    }

    root.add(tolva);

    // Pistón hidráulico frontal cromado
    root.add(crearCilindroHidraulico(
        new THREE.Vector3(0.55, 0.78, 0),
        new THREE.Vector3(0.76, 1.62, 0),
        m.acero, m.cromo, 0.08
    ));

    // 3 ejes (1 delantero + tándem trasero doble)
    const posEjes = [1.56, -0.92, -1.78];
    for (const ex of posEjes) {
        const wR = crearRueda(0.46, 0.28, m.caucho, m.cromo, m.acero);
        wR.position.set(ex, 0.46, 0.78);
        root.add(wR);

        const wL = crearRueda(0.46, 0.28, m.caucho, m.cromo, m.acero);
        wL.position.set(ex, 0.46, -0.78);
        root.add(wL);

        addCyl(root, 0.07, 0.07, 1.56, 8, m.acero, ex, 0.46, 0, Math.PI / 2, 0, 0);
    }

    root.position.set(0, 0, 0);
    return root;
}

/* =========================================================================
   2. RETROEXCAVADORA CAT 420F
   ========================================================================= */
function buildRetroexcavadora() {
    const m = crearMateriales();
    const root = new THREE.Group();

    addSombraBase(root, 2.85, 1.32, m.sombra);

    // Chasis y capó delantero
    addBox(root, 2.35, 0.34, 1.08, m.acero, 0.05, 0.86, 0);
    addBox(root, 1.24, 0.62, 0.94, m.amarillo, 0.74, 1.28, 0, 0, 0, -0.06);
    addBox(root, 0.06, 0.42, 0.74, m.acero, 1.36, 1.24, 0); // Rejilla frontal
    addBox(root, 0.05, 0.12, 0.18, m.faro, 1.37, 1.36, 0.28);
    addBox(root, 0.05, 0.12, 0.18, m.faro, 1.37, 1.36, -0.28);
    addCyl(root, 0.045, 0.05, 0.68, 8, m.acero, 0.92, 1.88, -0.24); // Escape

    // Cabina ROPS acristalada
    addBox(root, 1.18, 0.16, 1.18, m.acero, -0.34, 1.12, 0); // Piso
    addBox(root, 1.24, 0.10, 1.22, m.amarilloOsc, -0.34, 2.40, 0); // Techo
    addBox(root, 0.12, 0.16, 0.12, m.baliza, -0.34, 2.52, 0); // Baliza
    // Postes
    for (const [px, pz] of [[-0.88, 0.54], [-0.88, -0.54], [0.20, 0.54], [0.20, -0.54]]) {
        addBox(root, 0.07, 1.22, 0.07, m.acero, px, 1.76, pz);
    }
    // Cristales
    addBox(root, 0.04, 1.10, 1.02, m.vidrio, 0.20, 1.76, 0);
    addBox(root, 0.04, 1.10, 1.02, m.vidrio, -0.88, 1.76, 0);
    addBox(root, 1.02, 1.10, 0.04, m.vidrio, -0.34, 1.76, 0.54);
    addBox(root, 1.02, 1.10, 0.04, m.vidrio, -0.34, 1.76, -0.54);
    // Asiento interior
    addBox(root, 0.34, 0.42, 0.38, m.acero, -0.36, 1.48, 0);

    // Ruedas asimétricas (delanteras medianas, traseras grandes)
    for (const side of [1, -1]) {
        const wF = crearRueda(0.42, 0.26, m.caucho, m.amarillo, m.acero);
        wF.position.set(1.06, 0.42, side * 0.72);
        root.add(wF);

        const wR = crearRueda(0.62, 0.36, m.caucho, m.amarillo, m.acero);
        wR.position.set(-0.56, 0.62, side * 0.78);
        root.add(wR);
    }

    // Pala cargadora frontal
    for (const side of [1, -1]) {
        addBox(root, 1.45, 0.14, 0.10, m.amarillo, 1.46, 0.94, side * 0.56, 0, 0, -0.44);
        root.add(crearCilindroHidraulico(
            new THREE.Vector3(0.95, 1.18, side * 0.56),
            new THREE.Vector3(1.56, 0.90, side * 0.56),
            m.acero, m.cromo, 0.045
        ));
    }
    // Cucharón frontal ancho
    const pala = new THREE.Group();
    pala.position.set(2.18, 0.54, 0);
    addBox(pala, 0.10, 0.62, 1.66, m.acero, -0.14, 0.10, 0, 0, 0, 0.22);
    addBox(pala, 0.56, 0.09, 1.66, m.acero, 0.12, -0.16, 0, 0, 0, 0.08);
    addBox(pala, 0.46, 0.56, 0.08, m.aceroClaro, 0.08, 0.08, 0.80);
    addBox(pala, 0.46, 0.56, 0.08, m.aceroClaro, 0.08, 0.08, -0.80);
    root.add(pala);

    // Estabilizadores traseros
    for (const side of [1, -1]) {
        addBox(root, 0.14, 0.56, 0.12, m.amarilloOsc, -1.24, 0.58, side * 0.80, 0.28 * side, 0, 0);
        addBox(root, 0.28, 0.06, 0.24, m.acero, -1.24, 0.30, side * 0.88);
    }

    // Brazo retroexcavador trasero
    addBox(root, 0.34, 0.42, 0.42, m.acero, -1.26, 0.96, 0);
    // Pluma curva (boom)
    addBox(root, 1.38, 0.22, 0.18, m.amarillo, -1.66, 1.56, 0, 0, 0, -0.82);
    root.add(crearCilindroHidraulico(
        new THREE.Vector3(-1.26, 0.94, 0.18),
        new THREE.Vector3(-1.58, 1.64, 0.18),
        m.acero, m.cromo, 0.048
    ));
    // Brazo secundario (stick)
    addBox(root, 1.12, 0.16, 0.14, m.amarillo, -2.38, 1.62, 0, 0, 0, 0.86);
    root.add(crearCilindroHidraulico(
        new THREE.Vector3(-1.60, 2.02, 0),
        new THREE.Vector3(-2.14, 1.98, 0),
        m.acero, m.cromo, 0.044
    ));
    // Cucharón retroexcavador con dientes
    const cucha = new THREE.Group();
    cucha.position.set(-2.72, 1.02, 0);
    cucha.rotation.z = 0.45;
    addBox(cucha, 0.46, 0.38, 0.42, m.acero, 0, 0, 0);
    for (const tz of [-0.15, 0, 0.15]) {
        addBox(cucha, 0.16, 0.05, 0.05, m.cromo, -0.26, -0.14, tz, 0, 0, -0.25);
    }
    root.add(cucha);

    root.position.set(0.25, 0, 0);
    return root;
}

/* =========================================================================
   3. EXCAVADORA KOMATSU PC200
   ========================================================================= */
function buildExcavadora() {
    const m = crearMateriales();
    const root = new THREE.Group();

    addSombraBase(root, 2.9, 1.5, m.sombra);

    // Tren de rodaje en H con 2 orugas
    for (const side of [1, -1]) {
        const z = side * 0.88;
        addBox(root, 2.38, 0.56, 0.46, m.caucho, 0, 0.28, z);
        addCyl(root, 0.28, 0.28, 0.48, 18, m.caucho, 1.18, 0.28, z, Math.PI / 2, 0, 0);
        addCyl(root, 0.28, 0.28, 0.48, 18, m.caucho, -1.18, 0.28, z, Math.PI / 2, 0, 0);
        addCyl(root, 0.14, 0.14, 0.52, 12, m.aceroClaro, 1.18, 0.28, z, Math.PI / 2, 0, 0);
        addCyl(root, 0.14, 0.14, 0.52, 12, m.aceroClaro, -1.18, 0.28, z, Math.PI / 2, 0, 0);
        addBox(root, 2.15, 0.18, 0.22, m.aceroClaro, 0, 0.28, z - side * 0.14);
        // Eslabones superiores
        for (let lx = -1.0; lx <= 1.0; lx += 0.25) {
            addBox(root, 0.12, 0.04, 0.48, m.acero, lx, 0.57, z);
        }
    }
    addBox(root, 0.92, 0.26, 1.48, m.acero, 0, 0.36, 0); // Puente central
    addCyl(root, 0.62, 0.66, 0.22, 20, m.aceroClaro, 0, 0.60, 0); // Tornamesa

    // Superestructura girada ligeramente para pose 3D
    const turret = new THREE.Group();
    turret.position.set(0, 0.72, 0);
    turret.rotation.y = 0.22;

    // Plataforma y cuerpo de motor
    addBox(turret, 2.25, 0.26, 1.88, m.acero, -0.18, 0.12, 0);
    addBox(turret, 1.98, 0.76, 1.78, m.amarillo, -0.24, 0.62, 0);
    // Contrapeso trasero oscuro redondeado
    addBox(turret, 0.56, 0.80, 1.80, m.acero, -1.36, 0.62, 0);
    addBox(turret, 0.28, 0.14, 0.96, m.amarillo, -1.60, 0.42, 0);
    // Tapa motor y escape
    addBox(turret, 0.92, 0.16, 0.96, m.aceroClaro, -0.56, 1.06, -0.22);
    addCyl(turret, 0.055, 0.055, 0.52, 10, m.acero, -0.78, 1.24, -0.46);

    // Cabina del operador (lado izquierdo)
    addBox(turret, 0.96, 1.22, 0.72, m.acero, 0.24, 0.86, 0.56);
    addBox(turret, 1.00, 0.08, 0.76, m.amarilloOsc, 0.24, 1.48, 0.56);
    addBox(turret, 0.05, 0.92, 0.60, m.vidrio, 0.72, 0.90, 0.56);
    addBox(turret, 0.72, 0.80, 0.05, m.vidrio, 0.26, 0.92, 0.92);
    addBox(turret, 0.10, 0.14, 0.10, m.baliza, 0.18, 1.56, 0.56);

    // Pluma monoboom curva
    addBox(turret, 1.72, 0.34, 0.26, m.amarillo, 1.18, 1.38, -0.18, 0, 0, 0.66);
    addBox(turret, 1.44, 0.26, 0.24, m.amarillo, 2.28, 1.84, -0.18, 0, 0, -0.16);
    // Doble cilindro hidráulico principal
    for (const cz of [-0.36, 0.00]) {
        turret.add(crearCilindroHidraulico(
            new THREE.Vector3(0.58, 0.42, cz),
            new THREE.Vector3(1.52, 1.58, cz),
            m.acero, m.cromo, 0.055
        ));
    }
    // Cilindro superior del brazo
    turret.add(crearCilindroHidraulico(
        new THREE.Vector3(1.76, 2.02, -0.18),
        new THREE.Vector3(2.86, 1.98, -0.18),
        m.acero, m.cromo, 0.052
    ));

    // Brazo excavador (stick)
    addBox(turret, 1.58, 0.22, 0.20, m.amarillo, 3.06, 1.24, -0.18, 0, 0, -1.24);
    // Cilindro del cucharón
    turret.add(crearCilindroHidraulico(
        new THREE.Vector3(3.12, 1.52, -0.18),
        new THREE.Vector3(3.38, 0.66, -0.18),
        m.acero, m.cromo, 0.045
    ));

    // Cucharón profundo con 5 dientes
    const cucha = new THREE.Group();
    cucha.position.set(3.24, 0.28, -0.18);
    cucha.rotation.z = 0.35;
    addBox(cucha, 0.68, 0.56, 0.72, m.acero, 0, 0, 0);
    addBox(cucha, 0.44, 0.08, 0.74, m.aceroClaro, -0.26, -0.24, 0, 0, 0, 0.32);
    for (const tz of [-0.28, -0.14, 0, 0.14, 0.28]) {
        addBox(cucha, 0.20, 0.06, 0.055, m.cromo, -0.52, -0.26, tz, 0, 0, -0.22);
    }
    turret.add(cucha);

    root.add(turret);
    root.position.set(-0.55, 0, 0);
    return root;
}

/* =========================================================================
   Constructores adicionales (Cargadora / Rodillo)
   ========================================================================= */
function buildCargadora() {
    const m = crearMateriales();
    const root = new THREE.Group();
    addSombraBase(root, 2.4, 1.25, m.sombra);
    addBox(root, 2.4, 0.55, 1.12, m.amarillo, -0.2, 0.96, 0);
    addBox(root, 1.0, 0.92, 1.04, m.acero, -0.1, 1.62, 0);
    addBox(root, 0.92, 0.56, 0.96, m.vidrio, 0.02, 1.68, 0);
    for (const ex of [-0.85, 0.68]) {
        for (const side of [1, -1]) {
            const w = crearRueda(0.52, 0.32, m.caucho, m.amarillo, m.acero);
            w.position.set(ex, 0.52, side * 0.72);
            root.add(w);
        }
    }
    for (const side of [1, -1]) {
        addBox(root, 1.2, 0.16, 0.10, m.amarillo, 1.18, 0.92, side * 0.52, 0, 0, -0.35);
    }
    addBox(root, 0.52, 0.62, 1.65, m.acero, 1.88, 0.56, 0, 0, 0, 0.18);
    return root;
}

function buildRodillo() {
    const m = crearMateriales();
    const root = new THREE.Group();
    addSombraBase(root, 2.2, 1.25, m.sombra);
    const tambor = new THREE.Mesh(new THREE.CylinderGeometry(0.58, 0.58, 1.48, 24), m.aceroClaro);
    tambor.rotation.x = Math.PI / 2;
    tambor.position.set(1.02, 0.58, 0);
    root.add(tambor);
    addBox(root, 1.75, 0.52, 1.08, m.amarillo, -0.46, 0.92, 0);
    addBox(root, 0.88, 0.92, 0.96, m.acero, -0.18, 1.62, 0);
    addBox(root, 0.76, 0.56, 0.88, m.vidrio, -0.12, 1.68, 0);
    for (const side of [1, -1]) {
        const w = crearRueda(0.50, 0.32, m.caucho, m.amarillo, m.acero);
        w.position.set(-0.96, 0.50, side * 0.68);
        root.add(w);
    }
    return root;
}

const BUILDERS = {
    volqueta: buildVolqueta,
    retroexcavadora: buildRetroexcavadora,
    excavadora: buildExcavadora,
    cargadora: buildCargadora,
    rodillo: buildRodillo,
};

const GLB_TYPES = new Set(['volqueta', 'retroexcavadora', 'excavadora']);
const glbCache = new Map();

function cargarGlb(tipo) {
    if (!GLB_TYPES.has(tipo)) return Promise.resolve(null);
    if (!glbCache.has(tipo)) {
        const url = `${MODELS_BASE_URL}${tipo}.glb?v=blender2`;
        const promise = new Promise((resolve) => {
            gltfLoader.load(
                url,
                (gltf) => resolve(gltf.scene),
                undefined,
                () => resolve(null)
            );
        });
        glbCache.set(tipo, promise);
    }
    return glbCache.get(tipo);
}

function normalizarModelo(obj, targetSize = 4.6) {
    const gb = new THREE.Box3().setFromObject(obj);
    const gs = gb.getSize(new THREE.Vector3());
    const gMax = Math.max(gs.x, gs.y, gs.z) || 1;
    obj.scale.setScalar(targetSize / gMax);
    const gb2 = new THREE.Box3().setFromObject(obj);
    const gc2 = gb2.getCenter(new THREE.Vector3());
    obj.position.x -= gc2.x;
    obj.position.z -= gc2.z;
    obj.position.y -= gb2.min.y;
    obj.traverse((o) => {
        if (o.isMesh) {
            o.castShadow = true;
            o.receiveShadow = true;
        }
    });
    return obj;
}

function crearEscenaModelo(container, tipo, { zoom = false, autoRotate = true, cameraPos = [5.1, 2.7, 5.1] } = {}) {
    const builder = BUILDERS[tipo] || buildExcavadora;
    const width = Math.max(container.clientWidth, 240);
    const height = Math.max(container.clientHeight, 140);

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    } catch (e) {
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const scene = new THREE.Scene();

    // Iluminación de estudio realista con RoomEnvironment
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    pmrem.dispose();

    const hemi = new THREE.HemisphereLight(0xffffff, 0x94a3b8, 1.25);
    scene.add(hemi);

    const key = new THREE.DirectionalLight(0xffffff, 2.2);
    key.position.set(7, 11, 7);
    key.castShadow = true;
    key.shadow.mapSize.set(1024, 1024);
    key.shadow.camera.near = 1;
    key.shadow.camera.far = 30;
    const d = 4.6;
    key.shadow.camera.left = -d;
    key.shadow.camera.right = d;
    key.shadow.camera.top = d;
    key.shadow.camera.bottom = -d;
    key.shadow.bias = -0.0005;
    scene.add(key);

    const rim = new THREE.DirectionalLight(0x93c5fd, 0.95);
    rim.position.set(-6, 5, -5);
    scene.add(rim);

    // Plano receptor de sombra real
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(14, 14), new THREE.ShadowMaterial({ opacity: 0.22 }));
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    let model = null;
    let center = new THREE.Vector3(0, 1.1, 0);
    let size = new THREE.Vector3(4.6, 2.2, 2.4);
    let maxDim = 4.6;

    const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 100);
    let defaultPos = new THREE.Vector3(...cameraPos).normalize().multiplyScalar(maxDim * 1.45).add(center);
    camera.position.copy(defaultPos);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.target.copy(center);

    const aplicarModelo = (obj) => {
        if (model) scene.remove(model);
        model = obj;
        scene.add(model);
        const nb = new THREE.Box3().setFromObject(model);
        center = nb.getCenter(new THREE.Vector3());
        size = nb.getSize(new THREE.Vector3());
        maxDim = Math.max(size.x, size.y, size.z);
        defaultPos = new THREE.Vector3(...cameraPos).normalize().multiplyScalar(maxDim * 1.46).add(center);
        camera.position.copy(defaultPos);
        controls.target.copy(center);
        controls.minDistance = maxDim * 0.72;
        controls.maxDistance = maxDim * 3.0;
        controls.update();
    };

    if (GLB_TYPES.has(tipo)) {
        cargarGlb(tipo).then((glbScene) => {
            if (glbScene) {
                aplicarModelo(normalizarModelo(glbScene.clone(true), 4.6));
            } else {
                const fallback = builder();
                fallback.traverse((o) => {
                    if (o.isMesh && !(o.material instanceof THREE.ShadowMaterial) && !(o.material instanceof THREE.MeshBasicMaterial)) {
                        o.castShadow = true;
                        o.receiveShadow = true;
                    }
                });
                aplicarModelo(fallback);
            }
        });
    } else {
        const proc = builder();
        proc.traverse((o) => {
            if (o.isMesh && !(o.material instanceof THREE.ShadowMaterial) && !(o.material instanceof THREE.MeshBasicMaterial)) {
                o.castShadow = true;
                o.receiveShadow = true;
            }
        });
        aplicarModelo(proc);
    }
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enablePan = false;
    controls.enableZoom = zoom;
    controls.minDistance = maxDim * 0.75;
    controls.maxDistance = maxDim * 3.0;
    controls.minPolarAngle = 0.35;
    controls.maxPolarAngle = Math.PI / 2.02;
    controls.autoRotate = autoRotate && !REDUCED_MOTION;
    controls.autoRotateSpeed = 1.1;
    controls.update();

    // Pausar autorotación mientras el usuario gira manualmente
    controls.addEventListener('start', () => { controls.autoRotate = false; });

    container.appendChild(renderer.domElement);

    let rafId = null;
    let visible = true;

    function animate() {
        if (!visible) {
            rafId = null;
            return;
        }
        rafId = requestAnimationFrame(animate);
        controls.update();
        renderer.render(scene, camera);
    }

    const resizeObserver = new ResizeObserver(() => {
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (w < 10 || h < 10) return;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    });
    resizeObserver.observe(container);

    const intersectionObserver = new IntersectionObserver((entries) => {
        visible = entries[0]?.isIntersecting ?? true;
        if (visible && rafId === null) {
            animate();
        }
    }, { threshold: 0.05 });
    intersectionObserver.observe(container);

    animate();

    return {
        reset() {
            camera.position.copy(defaultPos);
            controls.target.copy(center);
            controls.update();
        },
        dispose() {
            visible = false;
            if (rafId !== null) cancelAnimationFrame(rafId);
            resizeObserver.disconnect();
            intersectionObserver.disconnect();
            controls.dispose();
            renderer.dispose();
            if (renderer.domElement.parentNode === container) {
                container.removeChild(renderer.domElement);
            }
        },
    };
}

// Montar modelos 3D en todas las tarjetas de maquinaria
document.querySelectorAll('.flota-model-box[data-model-3d]').forEach((box) => {
    const tipo = box.getAttribute('data-model-3d');
    const instancia = crearEscenaModelo(box, tipo, {
        zoom: false,
        autoRotate: true,
        cameraPos: tipo === 'volqueta' ? [5.0, 2.5, 5.1] : [5.2, 2.9, 5.4],
    });
    if (instancia) {
        box.classList.add('three-ready');
    }
});

// Visor 3D ampliado en <dialog> nativo
let visorActivo = null;
const dialogVisor = document.getElementById('modalVisor3d');
const wrapVisor = document.getElementById('visor3dCanvasWrap');
const titleVisor = document.getElementById('visor3dTitle');
const btnReset = document.getElementById('btnVisorReset');

window.abrirVisor3D = function (tipo, nombre) {
    if (!dialogVisor || !wrapVisor) return;
    if (visorActivo) {
        visorActivo.dispose();
        visorActivo = null;
    }
    if (titleVisor) titleVisor.textContent = nombre || 'Modelo 3D';
    if (!dialogVisor.open) {
        dialogVisor.showModal();
    }
    requestAnimationFrame(() => {
        visorActivo = crearEscenaModelo(wrapVisor, tipo, {
            zoom: true,
            autoRotate: true,
            cameraPos: tipo === 'volqueta' ? [5.0, 2.3, 4.6] : [5.2, 2.6, 5.0],
        });
    });
};

if (btnReset) {
    btnReset.addEventListener('click', () => {
        if (visorActivo) visorActivo.reset();
    });
}

if (dialogVisor) {
    dialogVisor.addEventListener('close', () => {
        if (visorActivo) {
            visorActivo.dispose();
            visorActivo = null;
        }
    });
}

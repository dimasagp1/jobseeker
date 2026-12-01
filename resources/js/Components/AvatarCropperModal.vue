<script setup>
import { ref, watch, computed, onBeforeUnmount } from 'vue';
import { X, ZoomIn, ZoomOut, RotateCw, RotateCcw, Check, Move } from 'lucide-vue-next';

const props = defineProps({
    open: { type: Boolean, default: false },
    imageSrc: { type: String, default: null },
    fileName: { type: String, default: 'avatar.jpg' },
});

const emit = defineEmits(['close', 'cropped']);

const VIEWPORT = 280;
const OUTPUT_SIZE = 512;

const imgEl = ref(null);
const naturalW = ref(0);
const naturalH = ref(0);
const zoom = ref(1);
const rotation = ref(0); // 0, 90, 180, 270
const offsetX = ref(0);
const offsetY = ref(0);

const dragging = ref(false);
let dragStartX = 0;
let dragStartY = 0;
let originOffsetX = 0;
let originOffsetY = 0;

// Effective dimensions after 90/270 rotation
const rotatedW = computed(() => (rotation.value % 180 === 0 ? naturalW.value : naturalH.value));
const rotatedH = computed(() => (rotation.value % 180 === 0 ? naturalH.value : naturalW.value));

// Base scale so the shortest side fills the 280x280 viewport
const baseScale = computed(() => {
    if (!rotatedW.value || !rotatedH.value) return 1;
    return Math.max(VIEWPORT / rotatedW.value, VIEWPORT / rotatedH.value);
});

const effectiveScale = computed(() => baseScale.value * zoom.value);

function clampOffsets() {
    if (!rotatedW.value || !rotatedH.value) return;
    const dispW = rotatedW.value * effectiveScale.value;
    const dispH = rotatedH.value * effectiveScale.value;
    const maxX = Math.max(0, (dispW - VIEWPORT) / 2);
    const maxY = Math.max(0, (dispH - VIEWPORT) / 2);
    offsetX.value = Math.min(maxX, Math.max(-maxX, offsetX.value));
    offsetY.value = Math.min(maxY, Math.max(-maxY, offsetY.value));
}

function resetTransform() {
    zoom.value = 1;
    rotation.value = 0;
    offsetX.value = 0;
    offsetY.value = 0;
}

function onImageLoad(e) {
    naturalW.value = e.target.naturalWidth || 1;
    naturalH.value = e.target.naturalHeight || 1;
    resetTransform();
}

watch(
    () => props.imageSrc,
    () => {
        resetTransform();
    }
);

watch([zoom, rotation], () => {
    clampOffsets();
});

function rotateRight() {
    rotation.value = (rotation.value + 90) % 360;
}

function adjustZoom(delta) {
    zoom.value = Number(Math.min(3, Math.max(1, zoom.value + delta)).toFixed(2));
}

function onPointerDown(e) {
    dragging.value = true;
    dragStartX = e.clientX;
    dragStartY = e.clientY;
    originOffsetX = offsetX.value;
    originOffsetY = offsetY.value;
    e.currentTarget.setPointerCapture?.(e.pointerId);
}

function onPointerMove(e) {
    if (!dragging.value) return;
    offsetX.value = originOffsetX + (e.clientX - dragStartX);
    offsetY.value = originOffsetY + (e.clientY - dragStartY);
    clampOffsets();
}

function onPointerUp() {
    dragging.value = false;
}

function onWheel(e) {
    e.preventDefault();
    adjustZoom(e.deltaY < 0 ? 0.1 : -0.1);
}

const imageStyle = computed(() => {
    if (!naturalW.value || !naturalH.value) return {};
    return {
        width: `${naturalW.value}px`,
        height: `${naturalH.value}px`,
        maxWidth: 'none',
        maxHeight: 'none',
        transform: `translate(-50%, -50%) translate(${offsetX.value}px, ${offsetY.value}px) scale(${effectiveScale.value}) rotate(${rotation.value}deg)`,
        transformOrigin: 'center center',
    };
});

function applyCrop() {
    if (!imgEl.value || !naturalW.value) return;

    const canvas = document.createElement('canvas');
    canvas.width = OUTPUT_SIZE;
    canvas.height = OUTPUT_SIZE;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    // White background for transparent PNGs exported as JPEG
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);

    const ratio = OUTPUT_SIZE / VIEWPORT;
    ctx.save();
    ctx.translate(OUTPUT_SIZE / 2 + offsetX.value * ratio, OUTPUT_SIZE / 2 + offsetY.value * ratio);
    ctx.scale(effectiveScale.value * ratio, effectiveScale.value * ratio);
    ctx.rotate((rotation.value * Math.PI) / 180);
    ctx.drawImage(imgEl.value, -naturalW.value / 2, -naturalH.value / 2, naturalW.value, naturalH.value);
    ctx.restore();

    canvas.toBlob(
        (blob) => {
            if (!blob) return;
            const cleanBase = (props.fileName || 'avatar').replace(/\.[^/.]+$/, '');
            const croppedFile = new File([blob], `${cleanBase}_cropped.jpg`, { type: 'image/jpeg' });
            const previewUrl = URL.createObjectURL(blob);
            emit('cropped', { file: croppedFile, previewUrl });
            emit('close');
        },
        'image/jpeg',
        0.92
    );
}

onBeforeUnmount(() => {
    dragging.value = false;
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open && imageSrc"
            class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/75 p-4 backdrop-blur-sm"
            @click.self="$emit('close')"
        >
            <div class="w-full max-w-md overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-xl dark:border-zinc-800 dark:bg-zinc-950">
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                    <div>
                        <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Atur &amp; Crop Foto Profil</h3>
                        <p class="text-[11px] text-zinc-500">Geser foto dan atur zoom agar posisi wajah pas di tengah.</p>
                    </div>
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-900 dark:hover:text-zinc-200"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- Interactive Crop Stage -->
                <div class="flex flex-col items-center gap-4 p-5">
                    <div
                        class="relative select-none overflow-hidden rounded-lg border border-zinc-300 bg-zinc-900 touch-none dark:border-zinc-700"
                        :class="dragging ? 'cursor-grabbing' : 'cursor-grab'"
                        :style="{ width: `${VIEWPORT}px`, height: `${VIEWPORT}px` }"
                        @pointerdown="onPointerDown"
                        @pointermove="onPointerMove"
                        @pointerup="onPointerUp"
                        @pointercancel="onPointerUp"
                        @wheel="onWheel"
                    >
                        <img
                            ref="imgEl"
                            :src="imageSrc"
                            alt="Crop source"
                            crossorigin="anonymous"
                            draggable="false"
                            @load="onImageLoad"
                            class="pointer-events-none absolute left-1/2 top-1/2 select-none"
                            :style="imageStyle"
                        />

                        <!-- Circular Frame Mask Guide -->
                        <div
                            class="pointer-events-none absolute inset-0 rounded-full ring-2 ring-white/90"
                            style="box-shadow: 0 0 0 9999px rgba(9, 9, 11, 0.55);"
                        />

                        <!-- Subtle Rule-of-Thirds Crosshair -->
                        <div class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3 opacity-25">
                            <div class="border-b border-r border-white/70" />
                            <div class="border-b border-r border-white/70" />
                            <div class="border-b border-white/70" />
                            <div class="border-b border-r border-white/70" />
                            <div class="border-b border-r border-white/70" />
                            <div class="border-b border-white/70" />
                            <div class="border-r border-white/70" />
                            <div class="border-r border-white/70" />
                            <div />
                        </div>
                    </div>

                    <p class="inline-flex items-center gap-1.5 text-[11px] text-zinc-500">
                        <Move class="h-3 w-3" /> Seret foto untuk menggeser · Scroll atau gunakan slider untuk zoom
                    </p>

                    <!-- Controls -->
                    <div class="w-full space-y-3 rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-2.5">
                            <button
                                type="button"
                                @click="adjustZoom(-0.15)"
                                class="inline-flex h-7 w-7 items-center justify-center rounded border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                                title="Perkecil"
                            >
                                <ZoomOut class="h-3.5 w-3.5" />
                            </button>
                            <input
                                v-model.number="zoom"
                                type="range"
                                min="1"
                                max="3"
                                step="0.02"
                                class="h-1.5 flex-1 cursor-pointer accent-brand"
                            />
                            <button
                                type="button"
                                @click="adjustZoom(0.15)"
                                class="inline-flex h-7 w-7 items-center justify-center rounded border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                                title="Perbesar"
                            >
                                <ZoomIn class="h-3.5 w-3.5" />
                            </button>
                            <span class="w-10 text-right font-mono text-[11px] font-semibold tabular-nums text-zinc-700 dark:text-zinc-300">
                                {{ Math.round(zoom * 100) }}%
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <button
                                type="button"
                                @click="rotateRight"
                                class="inline-flex h-7 items-center gap-1.5 rounded border border-zinc-300 bg-white px-2.5 text-[11px] font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                            >
                                <RotateCw class="h-3 w-3" /> Putar 90°
                            </button>
                            <button
                                type="button"
                                @click="resetTransform"
                                class="inline-flex h-7 items-center gap-1.5 rounded border border-zinc-300 bg-white px-2.5 text-[11px] font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                            >
                                <RotateCcw class="h-3 w-3" /> Reset Posisi
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-2 border-t border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-900/60">
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="h-8 rounded-md border border-zinc-300 bg-white px-3.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="applyCrop"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-4 text-xs font-semibold text-white hover:bg-brand-hover"
                    >
                        <Check class="h-3.5 w-3.5" /> Terapkan Hasil Crop
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

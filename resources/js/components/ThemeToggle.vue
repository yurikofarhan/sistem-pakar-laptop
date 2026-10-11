<template>
    <div
        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-1"
        role="group"
        aria-label="Pilih tema tampilan"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            :class="buttonClass(option.value)"
            :aria-pressed="theme === option.value"
            :title="option.label"
            @click="setTheme(option.value)"
        >
            <component :is="option.icon" class="h-4 w-4" aria-hidden="true" />
            <span class="sr-only">{{ option.label }}</span>
        </button>
    </div>
</template>

<script setup lang="ts">
import { h, type FunctionalComponent } from 'vue';
import { useTheme } from '@/composables/useTheme';
import type { ThemePreference } from '@/types/theme';

interface ThemeOption {
    value: ThemePreference;
    label: string;
    icon: FunctionalComponent;
}

const svgProps = {
    viewBox: '0 0 24 24',
    fill: 'none',
    stroke: 'currentColor',
    'stroke-width': '2',
    'stroke-linecap': 'round',
    'stroke-linejoin': 'round',
    'aria-hidden': 'true',
};

const SunIcon: FunctionalComponent = () =>
    h('svg', { ...svgProps }, [
        h('circle', { cx: '12', cy: '12', r: '4' }),
        h('path', {
            d: 'M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41',
        }),
    ]);

const MoonIcon: FunctionalComponent = () =>
    h('svg', { ...svgProps }, [
        h('path', { d: 'M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z' }),
    ]);

const MonitorIcon: FunctionalComponent = () =>
    h('svg', { ...svgProps }, [
        h('rect', { x: '3', y: '4', width: '18', height: '12', rx: '2' }),
        h('path', { d: 'M8 20h8m-4-4v4' }),
    ]);

const options: ThemeOption[] = [
    { value: 'light', label: 'Mode Terang', icon: SunIcon },
    { value: 'dark', label: 'Mode Gelap', icon: MoonIcon },
    { value: 'system', label: 'Ikuti Sistem', icon: MonitorIcon },
];

const { theme, setTheme } = useTheme();

const buttonClass = (value: ThemePreference): string => {
    const base =
        'inline-flex items-center justify-center rounded-md p-1.5 transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500';
    const active = 'bg-indigo-600 text-white';
    const inactive =
        'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white';

    return `${base} ${theme.value === value ? active : inactive}`;
};
</script>

import { onMounted, ref } from 'vue';

export function updateTheme() {
    document.documentElement.classList.remove('dark');
    localStorage.setItem('appearance', 'light');
}

export function initializeTheme() {
    updateTheme();
}

export function useAppearance() {
    const appearance = ref('light');

    onMounted(() => {
        initializeTheme();
    });

    function updateAppearance() {
        appearance.value = 'light';
        updateTheme();
    }

    return {
        appearance,
        updateAppearance,
    };
}

import { ref } from 'vue';

// The class is already on the page, see the script in app.blade.php.
const dark = ref(document.documentElement.classList.contains('dark'));

export function useAppearance() {
    function toggle() {
        dark.value = !dark.value;
        document.documentElement.classList.toggle('dark', dark.value);
        localStorage.setItem('appearance', dark.value ? 'dark' : 'light');
    }

    return { dark, toggle };
}

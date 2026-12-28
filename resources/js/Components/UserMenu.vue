<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { LogOut, Moon, Sun, UserCog } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { route } from 'ziggy-js';
import { Button } from '@/Components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { useAccount } from '@/composables/useAccount';
import { useAppearance } from '@/composables/useAppearance';
import { languageName } from '@/lib/i18n';

const { t } = useI18n();
const page = usePage();
const { account } = useAccount();
const { dark, toggle } = useAppearance();

const initials = computed(() =>
    account.value.name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toLocaleUpperCase(),
);

function switchTo(locale: unknown) {
    router.post(route('locale.update'), { locale: String(locale) }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <DropdownMenu :modal="false">
        <DropdownMenuTrigger as-child>
            <Button variant="ghost" class="gap-2.5 px-1.5">
                <span
                    aria-hidden="true"
                    class="grid size-8 place-items-center rounded-full bg-primary text-xs font-semibold text-primary-foreground ring-1 ring-white/20"
                >
                    {{ initials }}
                </span>
                <span class="sr-only md:not-sr-only md:max-w-40 md:truncate">{{ account.name }}</span>
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-64">
            <DropdownMenuLabel>
                <span class="block truncate font-medium text-foreground">{{ account.name }}</span>
                <span class="block truncate font-normal">{{ account.email }}</span>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuItem as-child>
                <Link :href="route('profile.edit')"><UserCog />{{ t('navigation.account') }}</Link>
            </DropdownMenuItem>
            <DropdownMenuItem @select.prevent="toggle">
                <Sun v-if="dark" /><Moon v-else />{{ dark ? t('account.lightMode') : t('account.darkMode') }}
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuRadioGroup
                :model-value="page.props.locale"
                :aria-label="t('account.language')"
                @update:model-value="switchTo"
            >
                <DropdownMenuRadioItem
                    v-for="locale in page.props.locales"
                    :key="locale"
                    :value="locale"
                    :lang="locale"
                >
                    {{ languageName(locale) }}
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem @select="router.post(route('logout'))"
                ><LogOut />{{ t('account.signOut') }}</DropdownMenuItem
            >
        </DropdownMenuContent>
    </DropdownMenu>
</template>

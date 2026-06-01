<script setup>
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { Link, usePage } from '@inertiajs/vue3';
import { BriefcaseBusiness, LayoutGrid } from 'lucide-vue-next';

defineProps({
    breadcrumbs: { type: Array, default: () => [] },
});

const page = usePage();
const mobileNavItems = [
    { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
    { title: 'Applications', href: '/applications', icon: BriefcaseBusiness },
];

const isActive = (href) => {
    const currentPath = page.url.split('?')[0];

    return currentPath === href || (href === '/applications' && currentPath.startsWith('/applications'));
};
</script>

<template>
    <header
        class="flex min-h-16 shrink-0 flex-col gap-2 border-b border-sidebar-border/70 px-4 py-3 transition-[width,height] ease-linear group-has-[[data-collapsible=icon]]/sidebar-wrapper:h-12 lg:h-16 lg:flex-row lg:items-center lg:px-4 lg:py-0"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1 hidden lg:inline-flex" />
            <template v-if="breadcrumbs.length > 0">
                <Breadcrumb>
                    <BreadcrumbList>
                        <template v-for="(item, index) in breadcrumbs" :key="index">
                            <BreadcrumbItem>
                                <template v-if="index === breadcrumbs.length - 1">
                                    <BreadcrumbPage>{{ item.title }}</BreadcrumbPage>
                                </template>
                                <template v-else>
                                    <BreadcrumbLink :href="item.href">
                                        {{ item.title }}
                                    </BreadcrumbLink>
                                </template>
                            </BreadcrumbItem>
                            <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" />
                        </template>
                    </BreadcrumbList>
                </Breadcrumb>
            </template>
        </div>

        <nav class="flex gap-2 lg:hidden" aria-label="Primary navigation">
            <Link
                v-for="item in mobileNavItems"
                :key="item.href"
                :href="item.href"
                :class="[
                    'inline-flex min-w-0 flex-1 items-center justify-center gap-2 rounded-md px-3 py-2 text-sm font-medium',
                    isActive(item.href) ? 'bg-sidebar-accent text-sidebar-accent-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                ]"
            >
                <component :is="item.icon" class="size-4 shrink-0" />
                <span class="truncate">{{ item.title }}</span>
            </Link>
        </nav>
    </header>
</template>

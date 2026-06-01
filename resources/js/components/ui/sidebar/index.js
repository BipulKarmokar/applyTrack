import { PanelLeft } from 'lucide-vue-next';
import { cloneVNode, computed, defineComponent, h, inject, provide } from 'vue';
import { cn } from '@/lib/utils';

const SIDEBAR_KEY = Symbol('sidebar');

function wrapperComponent(name, tag, baseClass) {
    return defineComponent({
        name,
        props: {
            class: { type: null, required: false },
        },
        setup(props, { slots }) {
            return () => h(tag, { class: cn(baseClass, props.class) }, slots.default?.());
        },
    });
}

export const SidebarProvider = defineComponent({
    name: 'SidebarProvider',
    props: {
        defaultOpen: { type: Boolean, default: true },
        open: { type: Boolean, required: false },
        class: { type: null, required: false },
    },
    emits: ['update:open'],
    setup(props, { emit, slots }) {
        const isOpen = computed(() => props.open ?? props.defaultOpen);
        const toggleSidebar = () => emit('update:open', !isOpen.value);

        provide(SIDEBAR_KEY, {
            isOpen,
            toggleSidebar,
        });

        return () =>
            h(
                'div',
                {
                    class: cn('flex min-h-svh w-full bg-background text-foreground', props.class),
                    'data-sidebar-open': String(isOpen.value),
                },
                slots.default?.(),
            );
    },
});

export const Sidebar = defineComponent({
    name: 'Sidebar',
    props: {
        class: { type: null, required: false },
        collapsible: { type: String, required: false },
        variant: { type: String, required: false },
    },
    setup(props, { slots }) {
        return () =>
            h(
                'aside',
                {
                    class: cn(
                        'hidden min-h-svh w-64 shrink-0 border-r bg-sidebar text-sidebar-foreground lg:flex lg:flex-col',
                        props.variant === 'inset' && 'p-2',
                        props.class,
                    ),
                },
                slots.default?.(),
            );
    },
});

export const SidebarContent = wrapperComponent('SidebarContent', 'div', 'flex min-h-0 flex-1 flex-col gap-2 overflow-auto py-2');
export const SidebarFooter = wrapperComponent('SidebarFooter', 'div', 'mt-auto flex flex-col gap-2 p-2');
export const SidebarGroup = wrapperComponent('SidebarGroup', 'div', 'relative flex w-full min-w-0 flex-col p-2');
export const SidebarGroupContent = wrapperComponent('SidebarGroupContent', 'div', 'w-full text-sm');
export const SidebarHeader = wrapperComponent('SidebarHeader', 'div', 'flex flex-col gap-2 p-2');
export const SidebarInset = wrapperComponent('SidebarInset', 'main', 'relative flex min-h-svh flex-1 flex-col bg-background');
export const SidebarMenu = wrapperComponent('SidebarMenu', 'ul', 'flex w-full min-w-0 flex-col gap-1');
export const SidebarMenuItem = wrapperComponent('SidebarMenuItem', 'li', 'group/menu-item relative');

export const SidebarGroupLabel = defineComponent({
    name: 'SidebarGroupLabel',
    props: {
        class: { type: null, required: false },
    },
    setup(props, { slots }) {
        return () => h('div', { class: cn('px-2 py-1.5 text-xs font-medium text-sidebar-foreground/70', props.class) }, slots.default?.());
    },
});

export const SidebarMenuButton = defineComponent({
    name: 'SidebarMenuButton',
    props: {
        asChild: { type: Boolean, default: false },
        isActive: { type: Boolean, default: false },
        size: { type: String, default: 'default' },
        class: { type: null, required: false },
    },
    setup(props, { slots }) {
        return () => {
            const className = cn(
                'flex w-full items-center gap-2 rounded-md px-2 py-2 text-left text-sm outline-none transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                props.size === 'lg' && 'min-h-12',
                props.isActive && 'bg-sidebar-accent font-medium text-sidebar-accent-foreground',
                props.class,
            );

            if (props.asChild) {
                const child = slots.default?.()[0];

                return child ? cloneVNode(child, { class: cn(className, child.props?.class) }) : null;
            }

            return h(
                'button',
                {
                    type: 'button',
                    class: className,
                },
                slots.default?.(),
            );
        };
    },
});

export const SidebarTrigger = defineComponent({
    name: 'SidebarTrigger',
    props: {
        class: { type: null, required: false },
    },
    setup(props) {
        const sidebar = inject(SIDEBAR_KEY, null);

        return () =>
            h(
                'button',
                {
                    type: 'button',
                    class: cn('inline-flex size-9 items-center justify-center rounded-md hover:bg-accent hover:text-accent-foreground', props.class),
                    onClick: () => sidebar?.toggleSidebar?.(),
                },
                [h(PanelLeft, { class: 'size-4' })],
            );
    },
});

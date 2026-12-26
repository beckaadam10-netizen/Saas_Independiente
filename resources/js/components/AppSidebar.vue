<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, BadgeCheck, Bell, Briefcase, ChartColumn, Crown, ScrollText, Star, Users, Handshake, Inbox, MapPin, Megaphone, Search, Shapes, Shield, SlidersHorizontal, Receipt, Tag, UserRound, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();

// El menú depende del rol; el backend igual protege cada ruta con role:.
const mainNavItems = computed<NavItem[]>(() => {
    const unread = (page.props as { unreadNotifications?: number }).unreadNotifications ?? 0;
    const bell = { title: unread ? `Notificaciones (${unread})` : 'Notificaciones', href: '/notificaciones', icon: Bell };
    return [...itemsFor(page.props.auth.user?.role), bell];
});

function itemsFor(role: string | undefined): NavItem[] {
    switch (role) {
        case 'admin':
            return [
                { title: 'Administración', href: '/admin', icon: Shield },
                { title: 'Reportes', href: '/admin/reportes', icon: ChartColumn },
                { title: 'Usuarios', href: '/admin/usuarios', icon: Users },
                { title: 'Verificaciones', href: '/admin/verificaciones', icon: BadgeCheck },
                { title: 'Reclamos', href: '/admin/reclamos', icon: AlertTriangle },
                { title: 'Reseñas', href: '/admin/resenas', icon: Star },
                { title: 'Auditoría', href: '/admin/auditoria', icon: ScrollText },
                { title: 'Catálogo', href: '/admin/catalogo', icon: Shapes },
                { title: 'Pagos', href: '/admin/pagos', icon: Receipt },
                { title: 'Billeteras', href: '/admin/billeteras', icon: Wallet },
                { title: 'Premium', href: '/admin/premium', icon: Crown },
                { title: 'Tarifas', href: '/admin/tarifas', icon: Tag },
                { title: 'Parámetros', href: '/admin/parametros', icon: SlidersHorizontal },
            ];
        case 'professional':
            return [
                { title: 'Panel profesional', href: '/profesional', icon: Briefcase },
                { title: 'Solicitudes', href: '/profesional/solicitudes', icon: Inbox },
                { title: 'Contrataciones', href: '/profesional/contrataciones', icon: Handshake },
                { title: 'Billetera', href: '/profesional/billetera', icon: Wallet },
                { title: 'Estadísticas', href: '/profesional/estadisticas', icon: ChartColumn },
                { title: 'Promociones', href: '/profesional/promociones', icon: Megaphone },
                { title: 'Premium', href: '/profesional/premium', icon: Crown },
                { title: 'Mi perfil', href: '/profesional/perfil', icon: UserRound },
                { title: 'Zonas y horario', href: '/profesional/zonas', icon: MapPin },
            ];
        default:
            return [
                { title: 'Inicio', href: '/cliente', icon: Search },
                { title: 'Mis solicitudes', href: '/cliente/solicitudes', icon: Inbox },
                { title: 'Cerca de mí', href: '/cliente/cerca', icon: MapPin },
            ];
    }
}
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavSection, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle, BadgeCheck, Bell, Briefcase, ChartColumn, Crown, Handshake, Inbox, LayoutDashboard, MapPin, Megaphone, Receipt,
    ScrollText, Search, Shapes, SlidersHorizontal, Star, Tag, UserRound, Users, Wallet,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();

// El menú depende del rol y se agrupa por secciones; el backend igual protege cada ruta con role:.
const sections = computed<NavSection[]>(() => {
    const unread = (page.props as { unreadNotifications?: number }).unreadNotifications ?? 0;
    const account: NavSection = {
        label: 'Cuenta',
        tone: 'slate',
        items: [{ title: 'Notificaciones', href: '/notificaciones', icon: Bell, badge: unread || undefined }],
    };
    return [...sectionsFor(page.props.auth.user?.role), account];
});

function sectionsFor(role: string | undefined): NavSection[] {
    switch (role) {
        case 'admin':
            return [
                { label: 'General', tone: 'indigo', items: [
                    { title: 'Resumen', href: '/admin', icon: LayoutDashboard },
                    { title: 'Reportes', href: '/admin/reportes', icon: ChartColumn },
                ] },
                { label: 'Comunidad', tone: 'sky', items: [
                    { title: 'Usuarios', href: '/admin/usuarios', icon: Users },
                    { title: 'Verificaciones', href: '/admin/verificaciones', icon: BadgeCheck },
                    { title: 'Reclamos', href: '/admin/reclamos', icon: AlertTriangle },
                    { title: 'Reseñas', href: '/admin/resenas', icon: Star },
                ] },
                { label: 'Finanzas', tone: 'emerald', items: [
                    { title: 'Pagos', href: '/admin/pagos', icon: Receipt },
                    { title: 'Billeteras', href: '/admin/billeteras', icon: Wallet },
                    { title: 'Premium', href: '/admin/premium', icon: Crown },
                    { title: 'Tarifas', href: '/admin/tarifas', icon: Tag },
                ] },
                { label: 'Configuración', tone: 'amber', items: [
                    { title: 'Catálogo', href: '/admin/catalogo', icon: Shapes },
                    { title: 'Parámetros', href: '/admin/parametros', icon: SlidersHorizontal },
                    { title: 'Auditoría', href: '/admin/auditoria', icon: ScrollText },
                ] },
            ];
        case 'professional':
            return [
                { label: 'Trabajo', tone: 'indigo', items: [
                    { title: 'Panel', href: '/profesional', icon: Briefcase },
                    { title: 'Solicitudes', href: '/profesional/solicitudes', icon: Inbox },
                    { title: 'Contrataciones', href: '/profesional/contrataciones', icon: Handshake },
                ] },
                { label: 'Mi negocio', tone: 'emerald', items: [
                    { title: 'Billetera', href: '/profesional/billetera', icon: Wallet, also: ['/profesional/recargas'] },
                    { title: 'Promociones', href: '/profesional/promociones', icon: Megaphone },
                    { title: 'Premium', href: '/profesional/premium', icon: Crown },
                    { title: 'Estadísticas', href: '/profesional/estadisticas', icon: ChartColumn },
                ] },
                { label: 'Mi perfil', tone: 'fuchsia', items: [
                    { title: 'Perfil y CV', href: '/profesional/perfil', icon: UserRound },
                    { title: 'Zonas y horario', href: '/profesional/zonas', icon: MapPin },
                ] },
            ];
        default:
            return [
                { label: 'Servicios', tone: 'indigo', items: [
                    { title: 'Inicio', href: '/cliente', icon: Search },
                    { title: 'Mis solicitudes', href: '/cliente/solicitudes', icon: Inbox },
                    { title: 'Cerca de mí', href: '/cliente/cerca', icon: MapPin },
                ] },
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
            <NavMain :sections="sections" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

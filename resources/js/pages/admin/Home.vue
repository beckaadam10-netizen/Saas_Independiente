<script setup lang="ts">
import RoleHome from '@/components/RoleHome.vue';
</script>

<template>
    <RoleHome
        title="Administración"
        subtitle="Gestión central del marketplace."
        :upcoming="['Usuarios y verificaciones', 'Categorías y especialidades', 'Tarifas, paquetes y plan Premium', 'Aprobación de recargas', 'Reportes']"
    />
</template>

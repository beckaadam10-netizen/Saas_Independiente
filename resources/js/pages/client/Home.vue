<script setup lang="ts">
import RoleHome from '@/components/RoleHome.vue';
</script>

<template>
    <RoleHome
        title="¿Qué servicio necesitas?"
        subtitle="Publica tu solicitud con tu presupuesto y recibe ofertas de profesionales cercanos."
        :upcoming="['Elegir categoría y ubicación', 'Publicar solicitudes con presupuesto', 'Comparar ofertas y elegir profesional']"
    />
</template>

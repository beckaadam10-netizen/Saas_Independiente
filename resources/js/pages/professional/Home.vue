<script setup lang="ts">
import RoleHome from '@/components/RoleHome.vue';
</script>

<template>
    <RoleHome
        title="Panel profesional"
        subtitle="Recibe solicitudes cercanas, envía ofertas y gestiona tus contrataciones."
        :upcoming="['Perfil profesional y CV', 'Especialidades y zonas de atención', 'Billetera de créditos y recargas', 'Plan Anual Premium']"
    />
</template>

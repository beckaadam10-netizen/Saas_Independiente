<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const roles = [
    { value: 'client', title: 'Necesito un servicio', text: 'Publico solicitudes y elijo ofertas' },
    { value: 'professional', title: 'Ofrezco servicios', text: 'Recibo solicitudes y envío ofertas' },
];

const form = useForm({
    // Desde "Ofrezco servicios" llega ?rol=profesional.
    role: typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('rol') === 'profesional' ? 'professional' : 'client',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthBase title="Crea tu cuenta" description="Completa tus datos para empezar">
        <Head title="Registrarse" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">¿Cómo usarás la plataforma?</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <label
                            v-for="option in roles"
                            :key="option.value"
                            :class="[
                                'cursor-pointer rounded-lg border p-3 text-sm transition-colors',
                                form.role === option.value ? 'border-primary bg-primary/5' : 'hover:bg-muted',
                            ]"
                        >
                            <input v-model="form.role" type="radio" name="role" :value="option.value" class="sr-only" />
                            <span class="block font-medium">{{ option.title }}</span>
                            <span class="block text-xs text-muted-foreground">{{ option.text }}</span>
                        </label>
                    </div>
                    <InputError :message="form.errors.role" />
                </fieldset>

                <div class="grid gap-2">
                    <Label for="name">Nombre</Label>
                    <Input id="name" type="text" required autofocus tabindex="1" autocomplete="name" v-model="form.name" placeholder="Nombre completo" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Correo electrónico</Label>
                    <Input id="email" type="email" required tabindex="2" autocomplete="email" v-model="form.email" placeholder="correo@ejemplo.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Contraseña</Label>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="3"
                        autocomplete="new-password"
                        v-model="form.password"
                        placeholder="Contraseña"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirmar contraseña</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        required
                        tabindex="4"
                        autocomplete="new-password"
                        v-model="form.password_confirmation"
                        placeholder="Repite la contraseña"
                    />
                    <InputError :message="form.errors.password_confirmation" />
                </div>

                <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Crear cuenta
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                ¿Ya tienes una cuenta?
                <TextLink :href="route('login')" class="underline underline-offset-4" tabindex="6">Inicia sesión</TextLink>
            </div>
        </form>
    </AuthBase>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { formatBs } from '@/lib/format';
import { Check, Copy, QrCode } from 'lucide-vue-next';
import { ref } from 'vue';

// Ventana de pago por QR: muestra el QR de administración, el monto y el código
// para el concepto. "Ya pagué" solo avisa; administración verifica y acredita.
const open = defineModel<boolean>('open', { required: true });
defineProps<{ title: string; amountBs: string; qrUrl: string | null; instructions: string; payerCode: string; processing: boolean; error?: string }>();
const emit = defineEmits<{ paid: [] }>();

const copied = ref(false);
async function copy(code: string) {
    try {
        await navigator.clipboard.writeText(code);
        copied.value = true;
        setTimeout(() => (copied.value = false), 1500);
    } catch {
        /* sin permiso de portapapeles: el código igual está visible */
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <!-- El botón "Pagar" va como disparador del diálogo: abrirlo desde fuera hace que un clic real lo cierre al instante. -->
        <DialogTrigger as-child><slot name="trigger" /></DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>Escanea el QR con la app de tu banco y paga el monto exacto.</DialogDescription>
            </DialogHeader>

            <div class="flex flex-col items-center gap-4">
                <div class="rounded-2xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 p-1 shadow-lg shadow-indigo-500/20">
                    <img v-if="qrUrl" :src="qrUrl" alt="QR de pago de Metaline" class="size-56 rounded-xl bg-white object-contain p-2" />
                    <div v-else class="grid size-56 place-items-center rounded-xl bg-white p-4 text-center text-sm text-slate-500">
                        <span><QrCode class="mx-auto mb-2 size-10 text-slate-300" />El QR aún no está configurado. Usa los datos de abajo.</span>
                    </div>
                </div>

                <div class="w-full rounded-xl border bg-muted/40 p-3 text-center">
                    <p class="text-xs text-muted-foreground">Monto a pagar</p>
                    <p class="text-3xl font-bold tabular-nums">{{ formatBs(amountBs) }}</p>
                </div>

                <div class="w-full rounded-xl border border-primary/30 bg-primary/5 p-3">
                    <p class="text-xs text-muted-foreground">Escribe este código en el <strong>concepto o glosa</strong> del pago</p>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <span class="font-mono text-xl font-bold tracking-wider text-primary">{{ payerCode }}</span>
                        <Button type="button" variant="ghost" size="sm" @click="copy(payerCode)">
                            <component :is="copied ? Check : Copy" class="size-4" /> {{ copied ? 'Copiado' : 'Copiar' }}
                        </Button>
                    </div>
                </div>

                <p v-if="instructions" class="w-full whitespace-pre-line text-xs text-muted-foreground">{{ instructions }}</p>
                <p v-if="error" class="w-full text-sm text-red-600 dark:text-red-400">{{ error }}</p>
            </div>

            <DialogFooter class="gap-2 sm:gap-0">
                <Button type="button" variant="outline" @click="open = false">Todavía no pagué</Button>
                <Button type="button" :disabled="processing" @click="emit('paid')">
                    <Check class="size-4" /> Ya pagué
                </Button>
            </DialogFooter>
            <p class="text-center text-xs text-muted-foreground">Administración verifica el pago y te avisa por notificación.</p>
        </DialogContent>
    </Dialog>
</template>

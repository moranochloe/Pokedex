<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ErrorState from '@/components/pokedex/ErrorState.vue';

const props = defineProps<{
    status: number;
    title: string;
    message: string;
    retryable: boolean;
}>();
</script>

<template>
    <Head :title="props.title" />
    <ErrorState
        :status="props.status"
        :title="props.title"
        :message="props.message"
        :retryable="props.retryable"
    />
</template>

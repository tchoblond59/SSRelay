<script setup lang="ts">
import { computed } from 'vue'
import { useDevice, useDeviceAction } from '@larahome/sdk'
const item = useDevice()
const { busy, execute } = useDeviceAction()
const on = computed(() => item.value.value === 1)
const command = computed(() => item.value.actions?.find(a => a.id === (on.value ? 'off' : 'on')))
</script>
<template>
  <div class="my-auto flex items-center justify-between gap-2 py-3">
    <strong class="text-xl">{{ item.value == null ? 'État inconnu' : on ? 'Allumé' : 'Éteint' }}</strong>
    <button class="switch" role="switch" :aria-checked="on" :aria-label="item.name" :title="command?.name"
      :disabled="busy || !command" @click="command && execute(command.id)"><span/></button>
  </div>
</template>

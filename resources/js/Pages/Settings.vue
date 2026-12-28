<script setup lang="ts">
import { Form } from '@inertiajs/vue3'
import { SettingsLayout, type Named } from '@larahome/sdk'
defineProps<{
  widget: Named & { dashboard_id: number; sensor_id: number }
  preview: boolean
  config?: Record<string, string | number> | null
  canConfigure?: boolean
  history?: Record<string, number | string>[]
}>()
const labels: Record<string, string> = { day: 'Jour', hour: 'Heure', temp_avg: 'Moyenne (°C)', value: 'Valeur', created_at: 'Date', total: 'Détections', month: 'Mois', kwh: 'kWh', prix: 'Coût' }
</script>
<template>
  <SettingsLayout :widget="widget" :preview="preview">
      <Form v-if="canConfigure" class="panel" method="post" :action="'/SSRelay/update/' + widget.sensor_id">
        <label>Fonctionnement<select name="type" :value="config?.type ?? 'default'"><option value="default">Standard</option><option value="temporisé">Temporisé</option></select></label>
        <label>Délai<input type="number" name="delay" min="0" :value="config?.delay"></label><button>Enregistrer</button>
      </Form>
      <Form class="panel" method="post" :action="'/SSRelay/action/create/' + widget.id">
        <label>Nom<input name="name" required></label><label>État<select name="command"><option value="1">Allumer</option><option value="0">Éteindre</option></select></label><button>Créer la commande</button>
      </Form>
    <section v-if="history" class="panel overflow-auto">
      <h2>Historique</h2><p v-if="!history.length">Aucune mesure.</p>
      <table v-else><thead><tr><th v-for="key in Object.keys(history[0])" :key="key">{{ labels[key] ?? key }}</th></tr></thead>
        <tbody><tr v-for="(row,i) in history" :key="i"><td v-for="(value,key) in row" :key="key">{{ key === 'created_at' ? new Date(value).toLocaleString('fr-FR') : value }}</td></tr></tbody>
      </table>
    </section>
  </SettingsLayout>
</template>

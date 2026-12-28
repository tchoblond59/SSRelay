import { definePlugin } from '@larahome/sdk'

export default definePlugin({
  id: 'tchoblond59/ssrelay',
  widgets: { switch: () => import('./Widgets/SSRelay.vue') },
  pages: { Settings: () => import('./Pages/Settings.vue') },
})

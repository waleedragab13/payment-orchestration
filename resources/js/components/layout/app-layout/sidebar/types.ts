import type { Component } from 'vue'

export type MenuType = 'main' | 'others'

export interface SubItem {
  name: string
  path: string
  pro?: boolean
  new?: boolean
  target?: string
}

export interface NavItem {
  name: string
  icon: Component
  path?: string
  superAdminOnly?: boolean
  platformAdminOnly?: boolean
  gatewayAdminOnly?: boolean
  new?: boolean
  target?: string
  subItems?: SubItem[]
}

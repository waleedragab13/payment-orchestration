import { BoxIcon, LayoutGridIcon, PluginIcon, UserCircleIcon } from '@/icons/layout'
import type { NavItem } from './types'

export const navItems: NavItem[] = [
  {
    icon: LayoutGridIcon,
    name: 'Dashboard',
    path: '/dashboard',
  },
  {
    icon: BoxIcon,
    name: 'Product context',
    path: '/admin/context',
  },
  {
    icon: UserCircleIcon,
    name: 'Users',
    path: '/admin/users',
    platformAdminOnly: true,
  },
  {
    icon: PluginIcon,
    name: 'Products',
    path: '/admin/products',
  },
  {
    icon: PluginIcon,
    name: 'Gateway catalog',
    path: '/admin/gateways',
    gatewayAdminOnly: true,
  },
  { icon: PluginIcon, name: 'Roles', path: '/admin/roles' },
  { icon: PluginIcon, name: 'Permissions', path: '/admin/permissions', platformAdminOnly: true },
]

export const othersItems: NavItem[] = []

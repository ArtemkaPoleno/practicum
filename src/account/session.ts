import { authStore } from '../stores/auth';
import { isAccountRole, roleHome, type AccountRole } from './roles';

export function sessionRole(): AccountRole | null {
  const role = authStore.state.user?.active_role;
  return isAccountRole(role) ? role : null;
}

export function sessionHome(): string {
  const role = sessionRole();
  return role ? roleHome(role) : '/login';
}

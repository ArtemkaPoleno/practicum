import 'vue-router';

declare module 'vue-router' {
  interface RouteMeta {
    title?: string;
    description?: string;
    features?: string[];
    requiresAuth?: boolean;
    requiredRole?: 'customer' | 'driver' | 'loader' | 'admin';
    area?: 'customer' | 'driver' | 'loader' | 'admin';
  }
}

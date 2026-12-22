import { usePage } from '@inertiajs/react';
import { logout } from '@/routes';
import { logout as adminLogout } from '@/routes/admin';
import * as adminLanguage from '@/routes/admin/language';
import * as adminProfile from '@/routes/admin/profile';
import * as adminProfilePhoto from '@/routes/admin/profile-photo';
import * as adminVerification from '@/routes/admin/verification';
import * as language from '@/routes/language';
import * as profile from '@/routes/profile';
import * as profilePhoto from '@/routes/profile-photo';
import * as verification from '@/routes/verification';

/**
 * The admin and the shop have separate logins, so each has its own copy of the
 * account pages: /settings/profile for customers, /admin/settings/profile for
 * admins. These are the routes for the side this page is on.
 */
export function useAccountRoutes() {
    const { adminArea } = usePage().props;

    return adminArea
        ? {
              profile: adminProfile,
              profilePhoto: adminProfilePhoto,
              language: adminLanguage,
              verification: adminVerification,
              logout: adminLogout,
          }
        : { profile, profilePhoto, language, verification, logout };
}
